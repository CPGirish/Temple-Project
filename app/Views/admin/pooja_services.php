<?php
declare(strict_types=1);

use App\Models\UpcomingSevaBooking;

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

$formatCentral = static function (string $utcString) use ($utcTz, $centralTz): \DateTimeImmutable {
    try {
        return (new \DateTimeImmutable($utcString, $utcTz))->setTimezone($centralTz);
    } catch (\Throwable) {
        return new \DateTimeImmutable('now', $centralTz);
    }
};

/**
 * Resolves the authoritative Pooja DateTimeImmutable in Central Time:
 * 1) DB column seva_date (saved from Jotform or updated by Admin)
 * 2) Extracted from Jotform raw_payload (legacy rows)
 * 3) submitted_at converted from UTC to Central Time
 */
$resolveBookingDateTime = static function (array $b) use ($centralTz, $formatCentral): \DateTimeImmutable {
    $dbDate = trim((string) ($b['seva_date'] ?? ''));
    if ($dbDate !== '') {
        try {
            return new \DateTimeImmutable($dbDate, $centralTz);
        } catch (\Throwable) {
            // fall through
        }
    }

    if (method_exists(UpcomingSevaBooking::class, 'extractSevaDateFromPayload')) {
        $extracted = UpcomingSevaBooking::extractSevaDateFromPayload((string) ($b['raw_payload'] ?? ''));
        if ($extracted !== null && $extracted !== '') {
            try {
                return new \DateTimeImmutable($extracted, $centralTz);
            } catch (\Throwable) {
                // fall through
            }
        }
    }

    return $formatCentral((string) ($b['submitted_at'] ?? ''));
};

$dateCounts = [
    'all'   => count($bookings),
    'today' => 0,
    'week'  => 0,
    'month' => 0,
];

$preparedRows = [];
foreach ($bookings as $b) {
    $dt     = $resolveBookingDateTime($b);
    $rowYmd = $dt->format('Y-m-d');

    $isToday = ($rowYmd === $todayYmd);
    $isWeek  = ($rowYmd >= $weekStartYmd && $rowYmd <= $weekEndYmd);
    $isMonth = (substr($rowYmd, 0, 7) === $currentYm);

    if ($isToday) {
        $dateCounts['today']++;
    }
    if ($isWeek) {
        $dateCounts['week']++;
    }
    if ($isMonth) {
        $dateCounts['month']++;
    }

    $b['_pooja_date_display'] = $dt->format('M j, Y g:i A');
    $b['_pooja_date_ymd']     = $dt->format('Y-m-d');
    $b['_pooja_time_hi']      = $dt->format('H:i');
    $b['_is_today']           = $isToday;
    $b['_is_week']            = $isWeek;
    $b['_is_month']           = $isMonth;
    $preparedRows[]           = $b;
}
?>
<div class="page-head-row">
    <div>
        <h1>Admin &mdash; Pooja Services</h1>
        <p class="welcome-text">Review, reschedule, confirm, or cancel devotee Pooja Service requests. Changes immediately update in the devotee's My Sevas page.</p>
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
    <div class="admin-stat-card admin-stat-cancelled">
        <span class="admin-stat-label">Cancelled</span>
        <strong class="admin-stat-value"><?= (int) ($counts['cancelled'] ?? 0) ?></strong>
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
        <button type="button" class="seva-filter-btn" data-admin-status-filter="cancelled">
            Cancelled (<?= (int) ($counts['cancelled'] ?? 0) ?>)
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
              
                        <th>Approval Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($preparedRows as $b): ?>
                        <?php
                            $approvalStatus = (string) ($b['approval_status'] ?? 'Pending');
                            $statusLower    = strtolower($approvalStatus);
                            $isConfirmed    = ($statusLower === 'confirmed');
                            $isCancelled    = ($statusLower === 'cancelled');
                            $statusSlug     = $isConfirmed ? 'confirmed' : ($isCancelled ? 'cancelled' : 'pending');
                            $txDisplay      = (string) ($b['transaction_id'] ?: $b['jotform_submission_id']);
                            $dateFmt        = (string) $b['_pooja_date_display'];

                            $approvedAtFmt = !empty($b['approved_at'])
                                ? $formatCentral((string) $b['approved_at'])->format('M j, Y g:i A')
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
                            <td>
                                <span class="status-badge status-<?= $e($statusSlug) ?>">
                                    <?= $e($approvalStatus) ?>
                                </span>
                                <?php if (($isConfirmed || $isCancelled) && $approvedAtFmt !== ''): ?>
                                   <!-- <div class="muted-note" style="font-size:11px;margin-top:4px;"><?= $e($approvedAtFmt) ?></div>-->
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="admin-action-group">
                                    <button
                                        type="button"
                                        class="btn btn-icon js-view-seva-details"
                                        data-tooltip="View Details"
                                        aria-label="View Details"
                                        data-booking="<?= $e((string) $detailPayload) ?>"
                                    >
                                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        class="btn btn-icon js-open-edit-seva-date"
                                        data-tooltip="Change Date"
                                        aria-label="Change Date"
                                        data-booking-id="<?= (int) $b['id'] ?>"
                                        data-devotee-name="<?= $e($devoteeName) ?>"
                                        data-seva-summary="<?= $e($sevasOnly) ?>"
                                        data-current-date="<?= $e((string) $b['_pooja_date_ymd']) ?>"
                                        data-current-time="<?= $e((string) $b['_pooja_time_hi']) ?>"
                                    >
                                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                            <line x1="16" y1="2" x2="16" y2="6"/>
                                            <line x1="8" y1="2" x2="8" y2="6"/>
                                            <line x1="3" y1="10" x2="21" y2="10"/>
                                            <path d="M12 14v3l2 1"/>
                                        </svg>
                                    </button>

                                    <?php if (!$isConfirmed): ?>
                                        <button
                                            type="button"
                                            class="btn btn-icon primary js-open-confirm-seva"
                                            data-tooltip="Confirm Seva"
                                            aria-label="Confirm Seva"
                                            data-booking-id="<?= (int) $b['id'] ?>"
                                            data-devotee-name="<?= $e($devoteeName) ?>"
                                            data-seva-summary="<?= $e($sevasOnly) ?>"
                                        >
                                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                        </button>
                                    <?php endif; ?>

                                    <?php if (!$isCancelled): ?>
                                        <button
                                            type="button"
                                            class="btn btn-icon btn-danger js-open-cancel-seva"
                                            data-tooltip="Cancel Seva"
                                            aria-label="Cancel Seva"
                                            data-booking-id="<?= (int) $b['id'] ?>"
                                            data-devotee-name="<?= $e($devoteeName) ?>"
                                            data-seva-summary="<?= $e($sevasOnly) ?>"
                                        >
                                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <line x1="18" y1="6" x2="6" y2="18"/>
                                                <line x1="6" y1="6" x2="18" y2="18"/>
                                            </svg>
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

<dialog id="editSevaDateModal" class="seva-modal" aria-labelledby="editSevaDateModalTitle">
    <div class="seva-modal-header">
        <h2 id="editSevaDateModalTitle">Update Pooja Date &amp; Time</h2>
        <button type="button" class="modal-close-btn" id="closeEditSevaDateModal" aria-label="Close">&times;</button>
    </div>
    <div class="seva-modal-body">
        <p id="editSevaDateSummaryText" class="muted-note" style="margin-top:0;"></p>
        <form method="post" action="<?= $e($url('/admin/pooja-services/update-date')) ?>" id="editSevaDateForm">
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="booking_id" id="editDateBookingId" value="">

            <div class="field">
                <label for="editSevaDateInput">Pooja Date</label>
                <input type="date" id="editSevaDateInput" name="seva_date" required>
            </div>

            <div class="field">
                <label for="editSevaTimeInput">Pooja Time <small>(Central Time)</small></label>
                <select id="editSevaTimeInput" name="seva_time" required>
                    <option value="07:00">Morning 7:00 to 11:30</option>
                    <option value="12:00">Afternoon 12:00 to 4:00</option>
                    <option value="17:00">Evening 5:00 to 8:30</option>
                </select>
            </div>


            <div class="admin-modal-actions">
                <button type="button" class="btn" id="cancelEditSevaDateBtn">Cancel</button>
                <button type="submit" class="btn primary">Confirm Date &amp; Time</button>
            </div>
        </form>
    </div>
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
                <label for="admin_notes">Admin / Priest Notes <small>(optional — emailed &amp; shown in My Sevas)</small></label>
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

<dialog id="cancelSevaModal" class="seva-modal" aria-labelledby="cancelSevaModalTitle">
    <div class="seva-modal-header">
        <h2 id="cancelSevaModalTitle">Cancel Pooja Service</h2>
        <button type="button" class="modal-close-btn" id="closeCancelSevaModal" aria-label="Close">&times;</button>
    </div>
    <div class="seva-modal-body">
        <p id="cancelSevaSummaryText" class="muted-note" style="margin-top:0;"></p>
        <form method="post" action="<?= $e($url('/admin/pooja-services/cancel')) ?>" id="cancelSevaForm">
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="booking_id" id="cancelBookingId" value="">

            <div class="field">
                <label for="cancel_admin_notes">Reason for Cancellation <small>(optional — emailed &amp; shown in My Sevas)</small></label>
                <textarea
                    id="cancel_admin_notes"
                    name="admin_notes"
                    rows="3"
                    maxlength="500"
                    placeholder="e.g., Priest unavailable at requested time; please reschedule."
                ></textarea>
            </div>

            <div class="admin-modal-actions">
                <button type="button" class="btn" id="cancelCancelSevaBtn">Back</button>
                <button type="submit" class="btn btn-danger">Confirm Cancellation</button>
            </div>
        </form>
    </div>
</dialog>