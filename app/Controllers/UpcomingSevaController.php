<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\UpcomingSevaBooking;
use App\Services\JotformSevaService;
use App\Services\SevaEmailService;
use PDO;

final class UpcomingSevaController
{
    public function __construct(
        private PDO $pdo,
        private array $jotformConfig,
        private array $mailConfig
    ) {}

    /**
     * Backwards-compatible wrapper for GET /upcoming-seva
     */
    public function index(array $user): array
    {
        return $this->showForm($user, 'upcoming_event');
    }

    /**
     * GET /upcoming-seva | /pooja-services | /annual-pooja
     * Renders the shared Jotform Seva view (app/Views/seva/upcoming.php).
     */
    public function showForm(array $user, string $sevaType): array
    {
        $familyMembers  = $this->fetchFamilyMembers((int) $user['id']);
        $jotformService = new JotformSevaService($this->jotformConfig);
        $formCfg        = $jotformService->getFormConfig($sevaType);
        $sponsorRows    = $jotformService->buildSponsorRows($user, $familyMembers, $sevaType);
        $embedUrl       = $jotformService->buildPrefillUrl($user, $familyMembers, $sevaType);

        return [
            'view'          => 'seva/upcoming',
            'pageTitle'     => (string) $formCfg['page_title'],
            'pageSubtitle'  => (string) $formCfg['subtitle'],
            'breadcrumb'    => (string) $formCfg['label'],
            'activeNav'     => (string) $formCfg['active_nav'],
            'sevaType'      => $sevaType,
            'sevaLabel'     => (string) $formCfg['label'],
            'user'          => $user,
            'familyMembers' => $familyMembers,
            'sponsorRows'   => $sponsorRows,
            'jotformUrl'    => $embedUrl,
            'jotformId'     => (string) $formCfg['form_id'],
        ];
    }

    /**
     * POST /webhooks/jotform-seva?type=upcoming_event|pooja_services|annual_pooja&token=...
     */
    public function webhook(?string $sevaType = null): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $queryType = isset($_GET['type']) ? trim((string) $_GET['type']) : null;
        $resolved  = $sevaType ?: ($queryType !== '' ? $queryType : null);

        $result = $this->processSubmission($_POST, null, $resolved);
        http_response_code($result['status']);
        echo json_encode(['ok' => $result['ok'], 'message' => $result['message']]);
    }

    /**
     * GET|POST /upcoming-seva/complete | /pooja-services/complete | /annual-pooja/complete
     * CSP-safe breakout out of Jotform iframe into /my-sevas?booked=1&type=...
     */
    public function complete(?array $sessionUser, string $basePath = '', string $sevaType = 'upcoming_event'): void
    {
        if (!empty($_POST)) {
            $this->processSubmission($_POST, $sessionUser, $sevaType);
        }

        $target    = rtrim($basePath, '/') . '/my-sevas?booked=1&type=' . rawurlencode($sevaType);
        $scriptSrc = rtrim($basePath, '/') . '/assets/js/portal.js';

        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Completing Seva Booking...</title></head>';
        echo '<body data-top-redirect="' . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '">';
        echo '<p style="font-family:Merriweather,Georgia,serif;text-align:center;margin-top:48px;color:#4a1c34;">';
        echo 'Recording your Seva submission and opening My Sevas... ';
        echo '<a href="' . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '" target="_top">Click here if not redirected</a>';
        echo '</p>';
        echo '<script src="' . htmlspecialchars($scriptSrc, ENT_QUOTES, 'UTF-8') . '" defer></script>';
        echo '</body></html>';
    }

    /**
     * GET /my-sevas
     * Unified grid displaying Daily Seva, Pooja Services, Annual Pooja, and Upcoming Event submissions.
     */
    public function mySevas(array $user): array
    {
        $bookingModel = new UpcomingSevaBooking($this->pdo);
        $bookings     = $bookingModel->listAllMySevasForUser((int) $user['id']);

        $counts = [
            'all'            => count($bookings),
            'daily_seva'     => 0,
            'pooja_services' => 0,
            'annual_pooja'   => 0,
            'upcoming_event' => 0,
        ];
        foreach ($bookings as $b) {
            $t = (string) ($b['seva_type'] ?? 'upcoming_event');
            if (isset($counts[$t])) {
                $counts[$t]++;
            }
        }

        $bookedType = isset($_GET['type']) ? trim((string) $_GET['type']) : '';

        return [
            'view'            => 'seva/my_sevas',
            'pageTitle'       => 'My Sevas',
            'breadcrumb'      => 'My Sevas',
            'activeNav'       => 'my-sevas',
            'user'            => $user,
            'bookings'        => $bookings,
            'counts'          => $counts,
            'justBooked'      => isset($_GET['booked']),
            'justBookedLabel' => $bookedType !== '' ? UpcomingSevaBooking::labelForType($bookedType) : 'Seva',
        ];
    }

    private function processSubmission(array $postData, ?array $sessionUser, ?string $forcedSevaType): array
    {
        $jotformService = new JotformSevaService($this->jotformConfig);
        $parsed         = $jotformService->parseSubmissionPayload($postData, $forcedSevaType);

        if ($parsed === null) {
            return ['ok' => false, 'status' => 400, 'message' => 'Missing submission ID'];
        }

        $user = null;
        if ($jotformService->verifySignature($parsed['portal_uid'], $parsed['portal_ts'], $parsed['portal_sig'])) {
            $user = $this->fetchUserById($parsed['portal_uid']);
        }
        if ($user === null && $sessionUser !== null) {
            $user = $sessionUser;
        }
        if ($user === null && $parsed['email'] !== '') {
            $providedSecret = (string) ($_GET['token'] ?? '');
            $expectedSecret = (string) ($this->jotformConfig['webhook_secret'] ?? '');
            if ($expectedSecret !== '' && hash_equals($expectedSecret, $providedSecret)) {
                $user = $this->fetchUserByEmail($parsed['email']);
            }
        }

        if ($user === null) {
            return ['ok' => false, 'status' => 403, 'message' => 'Unverified portal user'];
        }

        $sevaType       = (string) $parsed['seva_type'];
        $familySnapshot = $parsed['family_details_snapshot'];
        if ($familySnapshot === '') {
            $familyMembers  = $this->fetchFamilyMembers((int) $user['id']);
            $sponsorRows    = $jotformService->buildSponsorRows($user, $familyMembers, $sevaType);
            $familySnapshot = $jotformService->formatSponsorRowsText($sponsorRows);
        }
        $sevaDate = UpcomingSevaBooking::extractSevaDateFromPayload((string) ($parsed['raw_payload'] ?? ''));
        
        $bookingModel = new UpcomingSevaBooking($this->pdo);
        $saveResult   = $bookingModel->createOrFind([
            'user_id'                 => (int) $user['id'],
            'seva_type'               => $sevaType,
            'jotform_submission_id'   => $parsed['submission_id'],
            'transaction_id'          => $parsed['transaction_id'],
            'event_name'              => $parsed['event_name'],
            'seva_date'               => $sevaDate,
            'selected_sevas_json'     => $parsed['selected_sevas_json'],
            'selected_sevas_summary'  => $parsed['selected_sevas_summary'],
            'total_amount'            => $parsed['total_amount'],
            'currency'                => $parsed['currency'],
            'payment_status'          => $parsed['payment_status'],
            'family_details_snapshot' => $familySnapshot,
            'raw_payload'             => $parsed['raw_payload'],
        ]);

        // Send confirmation email strictly once per submission
        $booking = $bookingModel->findBySubmissionId($parsed['submission_id']);
        if ($booking !== null && empty($booking['confirmation_email_sent_at'])) {
            $mailer = new SevaEmailService($this->mailConfig);
            if ($mailer->sendSevaConfirmation($user, $booking)) {
                $bookingModel->markEmailSent((int) $booking['id']);
            }
        }

        return ['ok' => true, 'status' => 200, 'message' => $saveResult['created'] ? 'Created' : 'Already recorded'];
    }

    private function fetchFamilyMembers(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, member_name, relationship, birth_star, gothra, rashi
             FROM family_members
             WHERE user_id = :uid
             ORDER BY id ASC'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function fetchUserById(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, first_name, last_name, email, phone FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function fetchUserByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, first_name, last_name, email, phone FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}