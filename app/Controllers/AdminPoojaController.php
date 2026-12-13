<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Url;
use App\Models\UpcomingSevaBooking;
use App\Services\SevaEmailService;
use PDO;

final class AdminPoojaController
{
    public function __construct(
        private PDO $pdo,
        private array $mailConfig = []
    ) {}

    /**
     * GET /admin/pooja-services
     * Displays ONLY pooja_services bookings for admin review, rescheduling, confirmation & cancellation.
     */
    public function index(array $adminUser): array
    {
        $bookingModel = new UpcomingSevaBooking($this->pdo);
        $bookings     = $bookingModel->listPoojaServicesForAdmin();

        $counts = [
            'all'       => count($bookings),
            'pending'   => 0,
            'confirmed' => 0,
            'cancelled' => 0,
        ];

        foreach ($bookings as $b) {
            $status = strtolower((string) ($b['approval_status'] ?? 'Pending'));
            if ($status === 'confirmed') {
                $counts['confirmed']++;
            } elseif ($status === 'cancelled') {
                $counts['cancelled']++;
            } else {
                $counts['pending']++;
            }
        }

        return [
            'view'       => 'admin/pooja_services',
            'pageTitle'  => 'Admin — Pooja Services',
            'breadcrumb' => 'Admin / Pooja Services',
            'activeNav'  => 'admin-pooja-services',
            'user'       => $adminUser,
            'bookings'   => $bookings,
            'counts'     => $counts,
        ];
    }

    /**
     * POST /admin/pooja-services/confirm
     * Confirms a pooja_services booking and emails both user and admin.
     */
    public function confirm(array $adminUser): void
    {
        $bookingId  = (int) ($_POST['booking_id'] ?? 0);
        $adminNotes = trim((string) ($_POST['admin_notes'] ?? ''));

        if (mb_strlen($adminNotes, 'UTF-8') > 500) {
            $adminNotes = mb_substr($adminNotes, 0, 500, 'UTF-8');
        }

        if ($bookingId <= 0) {
            $_SESSION['_flash_error'] = 'Invalid booking selected.';
            header('Location: ' . Url::to('/admin/pooja-services'));
            exit;
        }

        $bookingModel = new UpcomingSevaBooking($this->pdo);
        $booking      = $bookingModel->findPoojaServiceById($bookingId);

        if ($booking === null) {
            $_SESSION['_flash_error'] = 'Pooja Service booking not found.';
            header('Location: ' . Url::to('/admin/pooja-services'));
            exit;
        }

        $updated = $bookingModel->confirmPoojaService(
            $bookingId,
            (int) $adminUser['id'],
            $adminNotes !== '' ? $adminNotes : null
        );

        if ($updated) {
            $freshBooking = $bookingModel->findPoojaServiceById($bookingId) ?? $booking;
            $mailer       = new SevaEmailService($this->mailConfig);
            $mailer->sendPoojaApprovalConfirmation(
                $freshBooking,
                $adminNotes,
                (string) ($adminUser['email'] ?? '')
            );

            $_SESSION['_flash_success'] = 'Pooja Service booking #' . $bookingId . ' has been confirmed. Notification emails were sent to the devotee and admin.';
        } else {
            $_SESSION['_flash_info'] = 'This Pooja Service booking was already confirmed.';
        }

        header('Location: ' . Url::to('/admin/pooja-services'));
        exit;
    }

    /**
     * POST /admin/pooja-services/cancel
     * Cancels a pooja_services booking and emails both user and admin.
     */
    public function cancel(array $adminUser): void
    {
        $bookingId  = (int) ($_POST['booking_id'] ?? 0);
        $adminNotes = trim((string) ($_POST['admin_notes'] ?? ''));

        if (mb_strlen($adminNotes, 'UTF-8') > 500) {
            $adminNotes = mb_substr($adminNotes, 0, 500, 'UTF-8');
        }

        if ($bookingId <= 0) {
            $_SESSION['_flash_error'] = 'Invalid booking selected.';
            header('Location: ' . Url::to('/admin/pooja-services'));
            exit;
        }

        $bookingModel = new UpcomingSevaBooking($this->pdo);
        $booking      = $bookingModel->findPoojaServiceById($bookingId);

        if ($booking === null) {
            $_SESSION['_flash_error'] = 'Pooja Service booking not found.';
            header('Location: ' . Url::to('/admin/pooja-services'));
            exit;
        }

        $updated = $bookingModel->cancelPoojaService(
            $bookingId,
            (int) $adminUser['id'],
            $adminNotes !== '' ? $adminNotes : null
        );

        if ($updated) {
            $freshBooking = $bookingModel->findPoojaServiceById($bookingId) ?? $booking;
            $mailer       = new SevaEmailService($this->mailConfig);
            $mailer->sendPoojaCancellationNotification(
                $freshBooking,
                $adminNotes,
                (string) ($adminUser['email'] ?? '')
            );

            $_SESSION['_flash_success'] = 'Pooja Service booking #' . $bookingId . ' has been cancelled. Notification emails were sent to the devotee and admin.';
        } else {
            $_SESSION['_flash_info'] = 'This Pooja Service booking was already cancelled.';
        }

        header('Location: ' . Url::to('/admin/pooja-services'));
        exit;
    }

    /**
     * POST /admin/pooja-services/update-date
     * Updates the scheduled seva_date (date + time) in upcoming_seva_bookings.
     */
    public function updateDate(array $adminUser): void
    {
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $dateInput = trim((string) ($_POST['seva_date'] ?? ''));
        $timeInput = trim((string) ($_POST['seva_time'] ?? ''));

        $allowedTimes = [
            '07:00' => 'Morning 7:00 to 11:30',
            '12:00' => 'Afternoon 12:00 to 4:00',
            '17:00' => 'Evening 5:00 to 8:30',
        ];

        if ($bookingId <= 0 || $dateInput === '' || !array_key_exists($timeInput, $allowedTimes)) {
            $_SESSION['_flash_error'] = 'Please select a valid Pooja date and one of the available time slots.';
            header('Location: ' . Url::to('/admin/pooja-services'));
            exit;
        }

        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $dateInput . ' ' . $timeInput);
        if ($dt === false) {
            $_SESSION['_flash_error'] = 'Invalid date or time format provided.';
            header('Location: ' . Url::to('/admin/pooja-services'));
            exit;
        }

        $bookingModel = new UpcomingSevaBooking($this->pdo);
        $booking      = $bookingModel->findPoojaServiceById($bookingId);

        if ($booking === null) {
            $_SESSION['_flash_error'] = 'Pooja Service booking not found.';
            header('Location: ' . Url::to('/admin/pooja-services'));
            exit;
        }

        $bookingModel->updatePoojaServiceDate($bookingId, $dt->format('Y-m-d H:i:s'));

        $_SESSION['_flash_success'] = 'Pooja Date & Time for booking #' . $bookingId
            . ' updated to ' . $dt->format('M j, Y') . ' (' . $allowedTimes[$timeInput] . ').';

        header('Location: ' . Url::to('/admin/pooja-services'));
        exit;
    }
}