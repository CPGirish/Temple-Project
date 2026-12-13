<?php
declare(strict_types=1);
/** @var array $bookings */
/** @var array $counts */
/** @var string $csrfToken */
/** @var callable $e */
/** @var callable $url */

$centralTz = new \DateTimeZone('America/Chicago');
$utcTz     = new \DateTimeZone('UTC');

$nowCentral   = new \DateTimeImmutable('now', $centralTz);
$todayYmd     = $nowCentral->format('Y-m-d');
$currentYm    = $nowCentral->format('Y-m');
$dayOfWeek    = (int) $nowCentral->format('w'); // 0 = Sunday, 6 = Saturday
$weekStartYmd = $nowCentral->modify("-{$dayOfWeek} days")->format('Y-m-d');
$weekEndYmd   = $nowCentral->modify('+' . (6 - $dayOfWeek) . ' days')->format('Y-m-d');

/**
 * Extracts the selected Pooja Date & Time from Jotform raw_payload.
 * Returns ['display' => string, 'ymd' => 'YYYY-MM-DD'] or null if no date found.
 */
$extractPoojaDateInfo = static function (array $booking) use ($centralTz): ?array {
    $rawJson = (string) ($booking['raw_payload'] ?? '');
    if ($rawJson === '') {
        return null;
    }

    $decoded = json_decode($rawJson, true);
    if (!is_array($decoded)) {
        return null;
    }

    // Webhook payloads wrap fields inside rawRequest JSON; HTTP POST payloads are flat
    $payload = $decoded;
    if (isset($decoded['rawRequest']) && is_string($decoded['rawRequest'])) {
        $inner = json_decode($decoded['rawRequest'], true);
        if (is_array($inner)) {
            $payload = array_merge($decoded, $inner);
        }
    }

    // Normalize keys (lowercase + strip qXX_ prefix)
    $norm = [];
    foreach ($payload as $k => $v) {
        $clean = strtolower((string) preg_replace('/^q\d+_/', '', (string) $k));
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

    // 3. Generic fallback for any other date / appointment / time fields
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
                            $h    = trim((string) ($val['hour'] ?? $val['hourSelect'] ?? ''));
                            $min  = trim((string) ($val['min'] ?? $val['minuteSelect'] ?? '00'));
                            $ampm = strtoupper(trim((string) ($val['ampm'] ?? '')));
                            if ($h !== '') {
                                $timePart = trim(sprintf('%d:%02d %s', (int) $h, (int) $min, $ampm));
                            }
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

    $dateAlreadyHasTime = (bool) preg_match('/\d{1,2}:\d{2}/', $datePart);

    if ($dateAlreadyHasTime) {
        try {
            $dt = new \DateTimeImmutable($datePart, $centralTz);
            return ['display' => $dt->format('M j, Y g:i A'), 'ymd' => $dt->format('Y-m-d')];
        } catch (\Throwable) {
            return ['display' => $datePart, 'ymd' => ''];
        }
    }

    if ($timePart !== '') {
        try {
            $dt = new \DateTimeImmutable($datePart . ' ' . $timePart, $centralTz);
            return ['display' => $dt->format('M j, Y g:i A'), 'ymd' => $dt->format('Y-m-d')];
        } catch (\Throwable) {
            try {
                $dt = new \DateTimeImmutable($datePart, $centralTz);
                return ['display' => $dt->format('M j, Y') . ' · ' . $timePart, 'ymd' => $dt->format('Y-m-d')];
            } catch (\Throwable) {
                return ['display' => $datePart . ' ' . $timePart, 'ymd' => ''];
            }
        }
    }

    try {
        $dt = new \DateTimeImmutable($datePart, $centralTz);
        return ['display' => $dt->format('M j, Y'), 'ymd' => $dt->format('Y-m-d')];
    } catch (\Throwable) {
        return ['display' => $datePart, 'ymd' => ''];
    }
};

$formatCentral = static function (string $utcString) use ($utcTz, $centralTz): array {
    try {
        $dt = (new \DateTimeImmutable($utcString, $utcTz))->setTimezone($centralTz);
        return ['display' => $dt->format('M j, Y g:i A'), 'ymd' => $dt->format('Y-m-d')];
    } catch (\Throwable) {
        $ts = strtotime($utcString . ' UTC') ?: time();
        return ['display' => date('M j, Y g:i A', $ts), 'ymd' => date('Y-m-d', $ts)];
    }
};

// Pre-compute row dates and date-filter counts
$dateCounts = [
    'all'   => count($bookings),
    'today' => 0,
    'week'  => 0,
    'month' => 0,
];

$preparedRows = [];
foreach ($bookings as $b) {
    $dateInfo = $extractPoojaDateInfo($b) ?? $formatCentral((string) ($b['submitted_at'] ?? ''));
    $rowYmd   = $dateInfo['ymd'];

    $isToday = ($rowYmd !== '' && $rowYmd === $todayYmd);
    $isWeek  = ($rowYmd !== '' && $rowYmd >= $weekStartYmd && $rowYmd <= $weekEndYmd);
    $isMonth = ($rowYmd !== '' && substr($rowYmd, 0, 7) === $currentYm);

    if ($isToday) {
        $dateCounts['today']++;
    }
    if ($isWeek) {
        $dateCounts['week']++;
    }
    if ($isMonth) {
        $dateCounts['month']++;
    }

    $b['_pooja_date_display'] = $dateInfo['display'];
    $b['_is_today']           = $isToday;
    $b['_is_week']            = $isWeek;
    $b['_is_month']           = $isMonth;
    $preparedRows[]           = $b;
}
?>
<div class="page-head-row">
    <div>
        <h1>Admin &mdash; Pooja Services</h1>
        <p class="welcome-text">Review and confirm devotee Pooja Service requests. Confirmed sevas immediately update in the devotee's My Sevas page.</p>
    </div>
</div>

<div class="admin-summary-row" aria-label="Pooja Services Summary">
    <div class="admin-stat-card">
        <span class="admin-stat-label">Total Requests</span>
        <strong class="admin-stat-value"><?= (int) ($counts['all'] ?? 0) ?></strong>
    </div>
    <div class="admin-stat-card admin-stat-pending">
        <span class="admin-stat-label">Pending Approval</span>
        <strong class="admin-stat-value"><?= (int) ($counts['pending'] ?? 0) ?></strong>
    </div>
    <div class="admin-stat-card admin-stat-confirmed">
        <span class="admin-stat-label">Confirmed</span>
        <strong class="admin-stat-value"><?= (int) ($counts['confirmed'] ?? 0) ?></strong>
    </div>
</div>

<div class="admin-filters-wrap">
    <div class="seva-filter-bar" role="tablist" aria-label="Filter Pooja Services by Approval Status">
        <span class="admin-filter-label">Status:</span>
        <button type="button" class="seva-filter-btn active" data-admin-status-filter="all">
            All (<?= (int) ($counts['all'] ?? 0) ?>)
        </button>
        <button type="button" class="seva-filter-btn" data-admin-status-filter="pending">
            Pending (<?= (int) ($counts['pending'] ?? 0) ?>)
        </button>
        <button type="button" class="seva-filter-btn" data-admin-status-filter="confirmed">
            Confirmed (<?= (int) ($counts['confirmed'] ?? 0) ?>)
        </button>
    </div>

    <div class="seva-filter-bar" role="tablist" aria-label="Filter Pooja Services by Date">
        <span class="admin-filter-label">Date:</span>
        <button type="button" class="seva-filter-btn active" data-admin-date-filter="all">
            All Dates (<?= (int) $dateCounts['all'] ?>)
        </button>
        <button type="button" class="seva-filter-btn" data-admin-date-filter="today">
            Today (<?= (int) $dateCounts['today'] ?>)
        </button>
        <button type="button" class="seva-filter-btn" data-admin-date-filter="week">
            This Week (<?= (int) $dateCounts['week'] ?>)
        </button>
        <button type="button" class="seva-filter-btn" data-admin-date-filter="month">
            This Month (<?= (int) $dateCounts['month'] ?>)
        </button>
    </div>
</div>

<div class="seva-grid-card">
    <?php if (empty($preparedRows)): ?>
        <div class="empty-state-box">
            <p>No Pooja Service bookings have been submitted yet.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="sevas-table" id="adminPoojaTable">
                <thead>
                    <tr>
                        <th>Pooja Date &amp; Time</th>
                        <th>Devotee</th>
                        <th>Event / Request</th>
                        <th>Selected Seva(s)</th>
                        <th>Ref / Submission ID</th>
                        <th>Approval Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($preparedRows as $b): ?>
                        <?php
                            $approvalStatus = (string) ($b['approval_status'] ?? 'Pending');
                            $isConfirmed    = strtolower($approvalStatus) === 'confirmed';
                            $statusSlug     = $isConfirmed ? 'confirmed' : 'pending';
                            $txDisplay      = (string) ($b['transaction_id'] ?: $b['jotform_submission_id']);
                            $dateFmt        = (string) $b['_pooja_date_display'];

                            $approvedAtFmt = !empty($b['approved_at'])
                                ? $formatCentral((string) $b['approved_at'])['display']
                                : '';

                            $devoteeName = trim((string) ($b['devotee_first_name'] ?? '') . ' ' . (string) ($b['devotee_last_name'] ?? ''));
                            $devoteeName = $devoteeName !== '' ? $devoteeName : 'Devotee #' . (int) $b['user_id'];

                            // Seva names only in grid
                            $sevaNames = [];
                            if (!empty($b['items']) && is_array($b['items'])) {
                                foreach ($b['items'] as $item) {
                                    $name = trim((string) ($item['name'] ?? ''));
                                    if ($name !== '') {
                                        $qty         = (int) ($item['quantity'] ?? 1);
                                        $sevaNames[] = $qty > 1 ? "{$name} (x{$qty})" : $name;
                                    }
                                }
                            }
                            if (!empty($sevaNames)) {
                                $sevasOnly = implode(', ', $sevaNames);
                            } else {
                                $sevasOnly = trim((string) preg_replace(
                                    '/\s*-\s*\$\s*[0-9]+(?:\.[0-9]{1,2})?/',
                                    '',
                                    (string) $b['selected_sevas_summary']
                                ));
                            }

                            $totalFloat   = (float) ($b['total_amount'] ?? 0);
                            $totalDisplay = $totalFloat > 0
                                ? '$' . number_format($totalFloat, 2) . ' ' . ($b['currency'] ?? 'USD')
                                : 'N/A';

                            $detailPayload = json_encode([
                                'category'        => 'Pooja Services',
                                'event_name'      => $b['event_name'],
                                'date'            => $dateFmt,
                                'devotee_name'    => $devoteeName,
                                'devotee_email'   => (string) ($b['devotee_email'] ?? ''),
                                'devotee_phone'   => (string) ($b['devotee_phone'] ?? ''),
                                'transaction_id'  => $txDisplay,
                                'submission_id'   => $b['jotform_submission_id'],
                                'total_amount'    => $totalDisplay,
                                'status'          => $b['payment_status'],
                                'approval_status' => $approvalStatus,
                                'approved_at'     => $approvedAtFmt,
                                'admin_notes'     => (string) ($b['admin_notes'] ?? ''),
                                'email_sent'      => !empty($b['confirmation_email_sent_at']) ? 'Sent' : 'Pending',
                                'items'           => $b['items'],
                                'family'          => $b['family_details_snapshot'] ?: 'Not recorded',
                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                        ?>
                        <tr
                            data-approval-status="<?= $e($statusSlug) ?>"
                            data-is-today="<?= $b['_is_today'] ? '1' : '0' ?>"
                            data-is-week="<?= $b['_is_week'] ? '1' : '0' ?>"
                            data-is-month="<?= $b['_is_month'] ? '1' : '0' ?>"
                        >
                            <td><?= $e($dateFmt) ?></td>
                            <td>
                                <strong><?= $e($devoteeName) ?></strong><br>
                                <small class="muted-note">
                                    <?= $e((string) ($b['devotee_email'] ?? '')) ?>
                                    <?php if (!empty($b['devotee_phone'])): ?>
                                        &middot; <?= $e((string) $b['devotee_phone']) ?>
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td><strong><?= $e($b['event_name']) ?></strong></td>
                            <td><?= $e($sevasOnly) ?></td>
                            <td><code><?= $e($txDisplay) ?></code></td>
                            <td>
                                <span class="status-badge status-<?= $e($statusSlug) ?>">
                                    <?= $e($approvalStatus) ?>
                                </span>
                                <?php if ($isConfirmed && $approvedAtFmt !== ''): ?>
                                    <div class="muted-note" style="font-size:11px;margin-top:4px;"><?= $e($approvedAtFmt) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="admin-action-group">
                                    <button
                                        type="button"
                                        class="btn btn-sm js-view-seva-details"
                                        data-booking="<?= $e((string) $detailPayload) ?>"
                                    >
                                        View Details
                                    </button>
                                    <?php if (!$isConfirmed): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm primary js-open-confirm-seva"
                                            data-booking-id="<?= (int) $b['id'] ?>"
                                            data-devotee-name="<?= $e($devoteeName) ?>"
                                            data-seva-summary="<?= $e($sevasOnly) ?>"
                                        >
                                            Confirm Seva
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p id="adminPoojaFilterEmpty" class="muted-note" style="display:none;padding:18px;text-align:center;">
            No Pooja Services match the selected filters.
        </p>
    <?php endif; ?>
</div>

<dialog id="sevaDetailsModal" class="seva-modal">
    <div class="seva-modal-header">
        <h2 id="modalEventTitle">Pooja Service Details</h2>
        <button type="button" class="modal-close-btn" id="closeSevaModal" aria-label="Close">&times;</button>
    </div>
    <div class="seva-modal-body" id="sevaModalBody"></div>
</dialog>

<dialog id="confirmSevaModal" class="seva-modal" aria-labelledby="confirmSevaModalTitle">
    <div class="seva-modal-header">
        <h2 id="confirmSevaModalTitle">Confirm Pooja Service</h2>
        <button type="button" class="modal-close-btn" id="closeConfirmSevaModal" aria-label="Close">&times;</button>
    </div>
    <div class="seva-modal-body">
        <p id="confirmSevaSummaryText" class="muted-note" style="margin-top:0;"></p>
        <form method="post" action="<?= $e($url('/admin/pooja-services/confirm')) ?>" id="confirmSevaForm">
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="booking_id" id="confirmBookingId" value="">

            <div class="field">
                <label for="admin_notes">Admin / Priest Notes <small>(optional — shown in devotee's My Sevas)</small></label>
                <textarea
                    id="admin_notes"
                    name="admin_notes"
                    rows="3"
                    maxlength="500"
                    placeholder="e.g., Confirmed for 10:30 AM with Priest Sharma"
                ></textarea>
            </div>

            <div class="admin-modal-actions">
                <button type="button" class="btn" id="cancelConfirmSevaBtn">Cancel</button>
                <button type="submit" class="btn primary">Confirm Seva</button>
            </div>
        </form>
    </div>
</dialog>