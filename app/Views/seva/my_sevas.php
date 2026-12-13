<?php
declare(strict_types=1);

use App\Models\UpcomingSevaBooking;

/** @var array $bookings */
/** @var array $counts */
/** @var bool $justBooked */
/** @var string $justBookedLabel */
/** @var callable $e */
/** @var callable $url */

$centralTz = new \DateTimeZone('America/Chicago');
$utcTz     = new \DateTimeZone('UTC');

$formatSubmittedCentral = static function (string $utcString) use ($utcTz, $centralTz): string {
    try {
        return (new \DateTimeImmutable($utcString, $utcTz))
            ->setTimezone($centralTz)
            ->format('M j, Y g:i A');
    } catch (\Throwable) {
        return date('M j, Y g:i A', strtotime($utcString . ' UTC'));
    }
};

$resolveMySevaDate = static function (array $b, bool $isPoojaService) use ($centralTz, $formatSubmittedCentral): string {
    // 1. Always prefer the DB seva_date column (saved from Jotform or updated by Admin)
    $dbDate = trim((string) ($b['seva_date'] ?? ''));
    if ($dbDate !== '') {
        try {
            return (new \DateTimeImmutable($dbDate, $centralTz))->format('M j, Y g:i A');
        } catch (\Throwable) {
            return $dbDate;
        }
    }

    // 2. Fallback for older Pooja Services rows: parse Jotform raw_payload
    if ($isPoojaService) {
        $extracted = UpcomingSevaBooking::extractSevaDateFromPayload((string) ($b['raw_payload'] ?? ''));
        if ($extracted !== null) {
            try {
                return (new \DateTimeImmutable($extracted, $centralTz))->format('M j, Y g:i A');
            } catch (\Throwable) {
                return $extracted;
            }
        }
    }

    // 3. Final fallback: submitted_at in Central Time
    return $formatSubmittedCentral((string) ($b['submitted_at'] ?? ''));
};
?>
<div class="page-head-row">
    <div>
        <h1>My Sevas</h1>
        <p class="welcome-text">All your submitted Sevas across Pooja Services, Annual Pooja, and Upcoming Events.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn" href="<?= $e($url('/pooja-services')) ?>">+ Pooja Services</a>
        <a class="btn" href="<?= $e($url('/annual-pooja')) ?>">+ Annual Pooja</a>
        <a class="btn primary" href="<?= $e($url('/upcoming-seva')) ?>">+ Upcoming Event</a>
    </div>
</div>

<?php if (!empty($justBooked)): ?>
    <div class="alert alert-success" role="status">
        <strong>Thank you!</strong> Your <?= $e($justBookedLabel ?? 'Seva') ?> submission has been recorded and a confirmation email has been sent to your registered email address.
    </div>
<?php endif; ?>

<div class="seva-filter-bar" role="tablist" aria-label="Filter My Sevas by Category">
    <button type="button" class="seva-filter-btn active" data-seva-filter="all">
        All (<?= (int) ($counts['all'] ?? 0) ?>)
    </button>
    <?php if (!empty($counts['daily_seva'])): ?>
        <button type="button" class="seva-filter-btn" data-seva-filter="daily_seva">
            Daily Seva (<?= (int) $counts['daily_seva'] ?>)
        </button>
    <?php endif; ?>
    <button type="button" class="seva-filter-btn" data-seva-filter="pooja_services">
        Pooja Services (<?= (int) ($counts['pooja_services'] ?? 0) ?>)
    </button>
    <button type="button" class="seva-filter-btn" data-seva-filter="annual_pooja">
        Annual Pooja (<?= (int) ($counts['annual_pooja'] ?? 0) ?>)
    </button>
    <button type="button" class="seva-filter-btn" data-seva-filter="upcoming_event">
        Upcoming Event (<?= (int) ($counts['upcoming_event'] ?? 0) ?>)
    </button>
</div>

<div class="seva-grid-card">
    <?php if (empty($bookings)): ?>
        <div class="empty-state-box">
            <p>You have not submitted any Sevas yet.</p>
            <div class="empty-state-actions">
                <a class="btn" href="<?= $e($url('/pooja-services')) ?>">Pooja Services</a>
                <a class="btn" href="<?= $e($url('/annual-pooja')) ?>">Annual Pooja</a>
                <a class="btn primary" href="<?= $e($url('/upcoming-seva')) ?>">Upcoming Event Seva</a>
            </div>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="sevas-table" id="mySevasTable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <!-- <th>Category</th> -->
                        <th>Event / Request</th>
                        <!-- <th>Selected Seva(s)</th>
                        <th>Transaction / Ref ID</th> -->
                        <th>Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <?php
                            $sevaType       = (string) ($b['seva_type'] ?? 'upcoming_event');
                            $typeLabel      = (string) ($b['seva_type_label'] ?? 'Upcoming Event');
                            $txDisplay      = (string) ($b['transaction_id'] ?: $b['jotform_submission_id']);
                            $isPoojaService = ($sevaType === 'pooja_services');
                            $dateFmt        = $resolveMySevaDate($b, $isPoojaService);

                            // Show only Seva names in the grid (amounts stay inside View Details modal)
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

                            // Approval status applies to pooja_services; other types keep payment_status unchanged
                            
                            $approvalStatus = (string) ($b['approval_status'] ?? 'Pending');
                            $statusLower    = strtolower($approvalStatus);
                            $approvedAtFmt  = !empty($b['approved_at'])
                                ? $formatSubmittedCentral((string) $b['approved_at'])
                                : '';

                            if ($isPoojaService) {
                                if ($statusLower === 'confirmed') {
                                    $statusLabel = 'Confirmed';
                                    $statusClass = 'confirmed';
                                } elseif ($statusLower === 'cancelled') {
                                    $statusLabel = 'Cancelled';
                                    $statusClass = 'cancelled';
                                } else {
                                    $statusLabel = 'Pending Approval';
                                    $statusClass = 'pending';
                                }
                            } else {
                                $statusLabel = (string) ($b['payment_status'] ?? 'Completed');
                                $statusClass = strtolower($statusLabel);
                            }

                            $detailPayload = json_encode([
                                'category'        => $typeLabel,
                                'event_name'      => $b['event_name'],
                                'date'            => $dateFmt,
                                'transaction_id'  => $txDisplay,
                                'submission_id'   => $b['jotform_submission_id'],
                                'total_amount'    => $totalDisplay,
                                'status'          => $b['payment_status'],
                                'approval_status' => $isPoojaService ? $statusLabel : '',
                                'approved_at'     => $isPoojaService ? $approvedAtFmt : '',
                                'admin_notes'     => $isPoojaService ? (string) ($b['admin_notes'] ?? '') : '',
                                'email_sent'      => !empty($b['confirmation_email_sent_at']) ? 'Sent' : 'Pending',
                                'items'           => $b['items'],
                                'family'          => $b['family_details_snapshot'] ?: 'Not recorded',
                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                        ?>
                        <tr data-seva-type="<?= $e($sevaType) ?>">
                            <td><?= $e($dateFmt) ?></td>
                            <!-- <td>
                                <span class="type-badge type-<?= $e(str_replace('_', '-', $sevaType)) ?>">
                                    <?= $e($typeLabel) ?>
                                </span>
                            </td> -->
                            <td><strong><?= $e($b['event_name']) ?></strong></td>
                            <!-- <td><?= $e($sevasOnly) ?></td>
                            <td><code><?= $e($txDisplay) ?></code></td> -->
                            <td>
                                <span class="status-badge status-<?= $e($statusClass) ?>">
                                    <?= $e($statusLabel) ?>
                                </span>
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="btn btn-sm js-view-seva-details"
                                    data-booking="<?= $e((string) $detailPayload) ?>"
                                >
                                    View Details
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p id="mySevasFilterEmpty" class="muted-note" style="display:none;padding:18px;text-align:center;">
            No Sevas found in this category yet.
        </p>
    <?php endif; ?>
</div>

<div>
    <section class="pooja-items-callout" aria-label="Pooja Items List">
        <div class="pooja-items-callout-text">
            <strong>Preparing for your upcoming Pooja or Seva?</strong>
            <p>Check the official temple list of required fruits, flowers, and pooja items (samagri) to bring for your scheduled service.</p>
        </div>
        <a
            class="btn primary pooja-items-btn"
            href="https://skvhouston.org/pooja-items-list/"
            target="_blank"
            rel="noopener noreferrer"
        >
            View Pooja Items List <span aria-hidden="true">&#8599;</span>
        </a>
    </section>
</div>

<dialog id="sevaDetailsModal" class="seva-modal">
    <div class="seva-modal-header">
        <h2 id="modalEventTitle">Seva Booking Details</h2>
        <button type="button" class="modal-close-btn" id="closeSevaModal" aria-label="Close">&times;</button>
    </div>
    <div class="seva-modal-body" id="sevaModalBody"></div>
</dialog>