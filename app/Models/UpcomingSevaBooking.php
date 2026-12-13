<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use Throwable;

final class UpcomingSevaBooking
{
    public const TYPE_LABELS = [
        'daily_seva'     => 'Daily Seva',
        'pooja_services' => 'Pooja Services',
        'annual_pooja'   => 'Annual Pooja',
        'upcoming_event' => 'Upcoming Event',
    ];

    public function __construct(private PDO $pdo) {}

    public static function labelForType(string $type): string
    {
        return self::TYPE_LABELS[$type] ?? 'Upcoming Event';
    }

    /**
     * Insert booking idempotently by jotform_submission_id.
     * Returns ['id' => int, 'created' => bool].
     */
    public function createOrFind(array $data): array
    {
        $existing = $this->findBySubmissionId((string) $data['jotform_submission_id']);
        if ($existing !== null) {
            return ['id' => (int) $existing['id'], 'created' => false];
        }

        $sevaType = (string) ($data['seva_type'] ?? 'upcoming_event');
        if (!isset(self::TYPE_LABELS[$sevaType])) {
            $sevaType = 'upcoming_event';
        }

        $sql = <<<SQL
            INSERT INTO upcoming_seva_bookings (
                user_id,
                seva_type,
                jotform_submission_id,
                transaction_id,
                event_name,
                seva_date,
                selected_sevas_json,
                selected_sevas_summary,
                total_amount,
                currency,
                payment_status,
                family_details_snapshot,
                raw_payload,
                submitted_at
            ) VALUES (
                :user_id,
                :seva_type,
                :jotform_submission_id,
                :transaction_id,
                :event_name,
                :seva_date,
                :selected_sevas_json,
                :selected_sevas_summary,
                :total_amount,
                :currency,
                :payment_status,
                :family_details_snapshot,
                :raw_payload,
                :submitted_at
            )
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':user_id'                 => (int) $data['user_id'],
            ':seva_type'               => $sevaType,
            ':jotform_submission_id'   => (string) $data['jotform_submission_id'],
            ':transaction_id'          => $data['transaction_id'] ?: null,
            ':event_name'              => (string) $data['event_name'],
            ':seva_date'  => !empty($data['seva_date']) ? (string) $data['seva_date'] : null,
            ':selected_sevas_json'     => (string) $data['selected_sevas_json'],
            ':selected_sevas_summary'  => (string) $data['selected_sevas_summary'],
            ':total_amount'            => number_format((float) $data['total_amount'], 2, '.', ''),
            ':currency'                => strtoupper((string) ($data['currency'] ?? 'USD')),
            ':payment_status'          => (string) ($data['payment_status'] ?? 'Completed'),
            ':family_details_snapshot' => $data['family_details_snapshot'] ?? null,
            ':raw_payload'             => $data['raw_payload'] ?? null,
            ':submitted_at'            => $data['submitted_at'] ?? gmdate('Y-m-d H:i:s'),
        ]);

        return ['id' => (int) $this->pdo->lastInsertId(), 'created' => true];
    }

    public function findBySubmissionId(string $submissionId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM upcoming_seva_bookings WHERE jotform_submission_id = :sid LIMIT 1'
        );
        $stmt->execute([':sid' => $submissionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function listForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM upcoming_seva_bookings WHERE user_id = :uid ORDER BY submitted_at DESC, id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

/**
     * Update the scheduled seva_date (YYYY-MM-DD HH:MM:SS, temple local time) for a pooja_services booking.
     */
    public function updatePoojaServiceDate(int $bookingId, string $sevaDate): bool
    {
        $sql = <<<SQL
            UPDATE upcoming_seva_bookings
            SET seva_date = :seva_date
            WHERE id = :id
              AND seva_type = 'pooja_services'
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':seva_date' => $sevaDate,
            ':id'        => $bookingId,
        ]);

        return $stmt->rowCount() >= 0;
    }

    /**
     * Extracts a normalized 'Y-m-d H:i:s' datetime string from Jotform raw_payload
     * (supports Appointment widget 'bookyour', Date Picker 'requesteddate', and generic date/time fields).
     */
    public static function extractSevaDateFromPayload(?string $rawJson): ?string
    {
        if ($rawJson === null || trim($rawJson) === '') {
            return null;
        }

        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            return null;
        }

        $payload = $decoded;
        if (isset($decoded['rawRequest']) && is_string($decoded['rawRequest'])) {
            $inner = json_decode($decoded['rawRequest'], true);
            if (is_array($inner)) {
                $payload = array_merge($decoded, $inner);
            }
        }

        $norm = [];
        foreach ($payload as $k => $v) {
            $clean        = strtolower((string) preg_replace('/^q\d+_/', '', (string) $k));
            $norm[$clean] = $v;
        }

        $datePart = '';
        $timePart = '';

        // 1. Jotform Appointment widget ("bookyour")
        if (isset($norm['bookyour']) && is_array($norm['bookyour'])) {
            $apptDate = trim((string) ($norm['bookyour']['date'] ?? ''));
            if ($apptDate !== '') {
                $datePart = $apptDate;
            }
        }

        // 2. Jotform Date Picker ("requesteddate")
        if ($datePart === '' && isset($norm['requesteddate'])) {
            $rd = $norm['requesteddate'];
            if (is_array($rd)) {
                $m = trim((string) ($rd['month'] ?? ''));
                $d = trim((string) ($rd['day'] ?? ''));
                $y = trim((string) ($rd['year'] ?? ''));
                if ($m !== '' && $d !== '' && $y !== '') {
                    $datePart = sprintf('%04d-%02d-%02d', (int) $y, (int) $m, (int) $d);
                }
            } elseif (is_string($rd) && trim($rd) !== '') {
                $datePart = trim($rd);
            }
        }

        // 3. Generic fallback for other date/time fields
        if ($datePart === '') {
            foreach ($norm as $keyLow => $val) {
                if (preg_match('/(portal|timestamp|submit|created|updated|birth|dob|formid|submission|slug|ip|build)/i', $keyLow)) {
                    continue;
                }
                if ($datePart === '' && preg_match('/(bookyour|date|appoint|schedule|when|poojaday|sevaday)/i', $keyLow)) {
                    if (is_array($val)) {
                        if (!empty($val['datetime']) && is_string($val['datetime'])) {
                            $datePart = trim($val['datetime']);
                        } elseif (!empty($val['date']) && is_string($val['date'])) {
                            $datePart = trim($val['date']);
                        } else {
                            $m = trim((string) ($val['month'] ?? ''));
                            $d = trim((string) ($val['day'] ?? ''));
                            $y = trim((string) ($val['year'] ?? ''));
                            if ($m !== '' && $d !== '' && $y !== '') {
                                $datePart = sprintf('%04d-%02d-%02d', (int) $y, (int) $m, (int) $d);
                            }
                        }
                    } elseif (is_string($val) && trim($val) !== '') {
                        $datePart = trim($val);
                    }
                }
                if ($timePart === '' && preg_match('/(time|slot|timing|hour)/i', $keyLow) && !str_contains($keyLow, 'zone')) {
                    if (is_array($val)) {
                        $timeInput = trim((string) ($val['timeInput'] ?? ''));
                        $h         = trim((string) ($val['hourSelect'] ?? $val['hour'] ?? ''));
                        $min       = trim((string) ($val['minuteSelect'] ?? $val['min'] ?? '00'));
                        $ampm      = strtoupper(trim((string) ($val['ampm'] ?? '')));
                        if ($timeInput !== '') {
                            $timePart = trim($timeInput . ($ampm !== '' ? ' ' . $ampm : ''));
                        } elseif ($h !== '') {
                            $timePart = trim(sprintf('%d:%02d %s', (int) $h, (int) $min, $ampm));
                        }
                    } elseif (is_string($val) && trim($val) !== '') {
                        $timePart = trim($val);
                    }
                }
            }
        }

        if ($datePart === '') {
            return null;
        }

        $combined = ($timePart !== '' && !preg_match('/\d{1,2}:\d{2}/', $datePart))
            ? $datePart . ' ' . $timePart
            : $datePart;

        try {
            $dt = new \DateTimeImmutable($combined, new \DateTimeZone('America/Chicago'));
            return $dt->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }
    /**
     * Admin list: strictly pooja_services joined with devotee user details.
     */
    public function listPoojaServicesForAdmin(): array
    {
        $sql = <<<SQL
            SELECT
                b.*,
                u.first_name AS devotee_first_name,
                u.last_name  AS devotee_last_name,
                u.email      AS devotee_email,
                u.phone      AS devotee_phone
            FROM upcoming_seva_bookings b
            INNER JOIN users u ON u.id = b.user_id
            WHERE b.seva_type = 'pooja_services'
            ORDER BY COALESCE(b.seva_date, b.submitted_at) DESC, b.id DESC
        SQL;

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $row['items'] = json_decode((string) ($row['selected_sevas_json'] ?? '[]'), true) ?: [];
        }
        unset($row);

        return $rows;
    }

    /**
     * Find a single pooja_services booking by ID for admin confirmation.
     */
    public function findPoojaServiceById(int $bookingId): ?array
    {
        $sql = <<<SQL
            SELECT
                b.*,
                u.first_name AS devotee_first_name,
                u.last_name  AS devotee_last_name,
                u.email      AS devotee_email,
                u.phone      AS devotee_phone
            FROM upcoming_seva_bookings b
            INNER JOIN users u ON u.id = b.user_id
            WHERE b.id = :id AND b.seva_type = 'pooja_services'
            LIMIT 1
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $bookingId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Mark a pooja_services booking as Confirmed by an admin.
     */
    public function confirmPoojaService(int $bookingId, int $adminUserId, ?string $adminNotes = null): bool
    {
        $sql = <<<SQL
            UPDATE upcoming_seva_bookings
            SET
                approval_status = 'Confirmed',
                approved_by     = :admin_id,
                approved_at     = UTC_TIMESTAMP(),
                admin_notes     = :admin_notes
            WHERE id = :id
              AND seva_type = 'pooja_services'
              AND approval_status <> 'Confirmed'
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':admin_id'    => $adminUserId,
            ':admin_notes' => $adminNotes,
            ':id'          => $bookingId,
        ]);

        return $stmt->rowCount() > 0;
    }
    
    /**
     * Mark a pooja_services booking as Cancelled by an admin.
     */
    public function cancelPoojaService(int $bookingId, int $adminUserId, ?string $adminNotes = null): bool
    {
        $sql = <<<SQL
            UPDATE upcoming_seva_bookings
            SET
                approval_status = 'Cancelled',
                approved_by     = :admin_id,
                approved_at     = UTC_TIMESTAMP(),
                admin_notes     = :admin_notes
            WHERE id = :id
              AND seva_type = 'pooja_services'
              AND approval_status <> 'Cancelled'
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':admin_id'    => $adminUserId,
            ':admin_notes' => $adminNotes,
            ':id'          => $bookingId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Unified list for the My Sevas page combining:
     * 1) Upcoming Event, Pooja Services, and Annual Pooja from upcoming_seva_bookings
     * 2) Daily Seva requests from seva_requests + seva_request_items + seva_services
     */
    public function listAllMySevasForUser(int $userId): array
    {
        $combined = [];

        // 1. All Jotform-based Sevas stored in upcoming_seva_bookings
        foreach ($this->listForUser($userId) as $row) {
            $type  = (string) ($row['seva_type'] ?? 'upcoming_event');
            $items = json_decode((string) ($row['selected_sevas_json'] ?? '[]'), true) ?: [];

            $combined[] = [
                'source'                     => 'jotform',
                'seva_type'                  => $type,
                'seva_type_label'            => self::labelForType($type),
                'submitted_at'               => (string) $row['submitted_at'],
                'seva_date'                  => $row['seva_date'] ?? null,
                'event_name'                 => (string) $row['event_name'],
                'selected_sevas_summary'     => (string) $row['selected_sevas_summary'],
                'items'                      => $items,
                'transaction_id'             => $row['transaction_id'] ?: $row['jotform_submission_id'],
                'jotform_submission_id'      => (string) $row['jotform_submission_id'],
                'total_amount'               => (float) $row['total_amount'],
                'currency'                   => (string) ($row['currency'] ?? 'USD'),
                'payment_status'             => (string) ($row['payment_status'] ?? 'Completed'),
                'approval_status'            => (string) ($row['approval_status'] ?? 'Pending'),
                'approved_at'                => $row['approved_at'] ?? null,
                'admin_notes'                => (string) ($row['admin_notes'] ?? ''),
                'family_details_snapshot'    => (string) ($row['family_details_snapshot'] ?? ''),
                'raw_payload'                => (string) ($row['raw_payload'] ?? ''),
                'confirmation_email_sent_at' => $row['confirmation_email_sent_at'] ?? null,
            ];
        }

        // 2. Daily Seva requests submitted on /book-seva (seva_requests + seva_request_items)
        foreach ($this->listDailySevaRequests($userId) as $daily) {
            $combined[] = $daily;
        }

        $resolveSortTimestamp = static function (array $item): int {
            $rawDate = trim((string) ($item['seva_date'] ?? ''));
            if ($rawDate === '' && (($item['seva_type'] ?? '') === 'pooja_services') && method_exists(self::class, 'extractSevaDateFromPayload')) {
                $extracted = self::extractSevaDateFromPayload((string) ($item['raw_payload'] ?? ''));
                if ($extracted !== null && $extracted !== '') {
                    $rawDate = $extracted;
                }
            }
            if ($rawDate === '') {
                $rawDate = (string) ($item['submitted_at'] ?? '');
            }
            $ts = strtotime($rawDate);
            return $ts !== false ? $ts : 0;
        };

        usort(
            $combined,
            static fn(array $a, array $b): int => $resolveSortTimestamp($b) <=> $resolveSortTimestamp($a)
        );

        return $combined;
    }

    public function markEmailSent(int $bookingId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE upcoming_seva_bookings
             SET confirmation_email_sent_at = UTC_TIMESTAMP()
             WHERE id = :id AND confirmation_email_sent_at IS NULL'
        );
        $stmt->execute([':id' => $bookingId]);
    }

    private function listDailySevaRequests(int $userId): array
    {
        try {
            $reqStmt = $this->pdo->prepare(
                'SELECT * FROM seva_requests WHERE user_id = :uid ORDER BY created_at DESC, id DESC'
            );
            $reqStmt->execute([':uid' => $userId]);
            $requests = $reqStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }

        if (empty($requests)) {
            return [];
        }

        // Preload items per seva_request_id
        $itemsByRequest = [];
        try {
            $ids          = array_map(static fn(array $r): int => (int) $r['id'], $requests);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $itemSql      = "
                SELECT sri.seva_request_id, ss.service_name
                FROM seva_request_items sri
                INNER JOIN seva_services ss ON ss.id = sri.seva_service_id
                WHERE sri.seva_request_id IN ({$placeholders})
                ORDER BY sri.id ASC
            ";
            $itemStmt = $this->pdo->prepare($itemSql);
            $itemStmt->execute($ids);
            foreach ($itemStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $rid = (int) $row['seva_request_id'];
                $itemsByRequest[$rid][] = [
                    'name'     => (string) $row['service_name'],
                    'quantity' => 1,
                    'amount'   => 0.0,
                ];
            }
        } catch (Throwable $e) {
            // Fall back to empty item list if schema differs
        }

        $results = [];
        foreach ($requests as $r) {
            $rid   = (int) $r['id'];
            $items = $itemsByRequest[$rid] ?? [];
            $names = array_map(static fn(array $i): string => $i['name'], $items);

            $ref = (string) ($r['request_reference'] ?? $r['reference_code'] ?? ('DAILY-' . $rid));

            $results[] = [
                'source'                     => 'daily_seva',
                'seva_type'                  => 'daily_seva',
                'seva_type_label'            => self::labelForType('daily_seva'),
                'submitted_at'               => (string) ($r['created_at'] ?? gmdate('Y-m-d H:i:s')),
                'event_name'                 => 'Daily Pooja Services',
                'selected_sevas_summary'     => !empty($names) ? implode(', ', $names) : 'Daily Seva Request',
                'items'                      => $items,
                'transaction_id'             => $ref,
                'jotform_submission_id'      => $ref,
                'total_amount'               => (float) ($r['total_amount'] ?? 0.0),
                'currency'                   => 'USD',
                'payment_status'             => (string) ($r['status'] ?? 'Pending'),
                'approval_status'            => '',
                'approved_at'                => null,
                'admin_notes'                => '',
                'family_details_snapshot'    => (string) ($r['notes'] ?? 'Daily Seva request submitted via Devotee Portal.'),
                'confirmation_email_sent_at' => $r['created_at'] ?? null,
            ];
        }

        return $results;
    }
}