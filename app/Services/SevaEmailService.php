<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Security;
use App\Models\UpcomingSevaBooking;
use DateTimeImmutable;
use DateTimeZone;
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

final class SevaEmailService
{
    private string $portalUrl;
    private string $templeWebsiteUrl;
    private string $logoUrl;

    public function __construct(private array $mailConfig = [])
    {
        $this->portalUrl = rtrim(
            (string) ($mailConfig['portal_url'] ?? $_ENV['APP_URL'] ?? 'https://portal.skvhouston.org'),
            '/'
        );
        $this->templeWebsiteUrl = rtrim(
            (string) ($mailConfig['temple_website_url'] ?? $_ENV['TEMPLE_WEBSITE_URL'] ?? 'https://skvhouston.org'),
            '/'
        );
        $this->logoUrl = (string) ($mailConfig['logo_url'] ?? $_ENV['MAIL_LOGO_URL'] ?? '');
    }

    public function sendSevaConfirmation(array $user, array $booking): bool
    {
        $toEmail = trim((string) ($user['email'] ?? ''));
        if ($toEmail === '') {
            return false;
        }

        $firstName  = trim((string) ($user['first_name'] ?? 'Devotee'));
        $fullName   = trim($firstName . ' ' . ($user['last_name'] ?? '')) ?: 'Devotee';
        $sevas      = json_decode((string) ($booking['selected_sevas_json'] ?? '[]'), true) ?: [];
        $txId       = (string) ($booking['transaction_id'] ?: $booking['jotform_submission_id']);
        $totalFloat = (float) ($booking['total_amount'] ?? 0);
        $currency   = strtoupper((string) ($booking['currency'] ?? 'USD'));
        $total      = '$' . number_format($totalFloat, 2) . ' ' . $currency;
        $sevaType   = (string) ($booking['seva_type'] ?? 'upcoming_event');
        $typeLabel  = UpcomingSevaBooking::labelForType($sevaType);
        $eventName  = (string) ($booking['event_name'] ?? $typeLabel);
        $sevaDate   = $this->resolveSevaDate($booking);
        $status     = (string) ($booking['payment_status'] ?? 'Completed');
        $familyTxt  = trim((string) ($booking['family_details_snapshot'] ?? ''));

        $rowsHtml = '';
        $rowsText = '';
        foreach ($sevas as $idx => $item) {
            $rowBg   = ($idx % 2 === 1) ? '#fdf8f4' : '#ffffff';
            $nameRaw = (string) ($item['name'] ?? 'Seva');
            $name    = $this->esc($nameRaw);
            $qty     = (int) ($item['quantity'] ?? 1);
            $itemAmt = (float) ($item['amount'] ?? 0);
            $amt     = $itemAmt > 0 ? '$' . number_format($itemAmt, 2) : '—';

            $rowsHtml .= <<<HTML
            <tr style="background-color:{$rowBg};">
                <td style="padding:10px;border-top:1px solid #eadcd2;font-size:13.5px;color:#2c1d18;font-weight:bold;">{$name}</td>
                <td align="center" style="padding:10px;border-top:1px solid #eadcd2;font-size:13px;color:#5c453c;">{$qty}</td>
                <td align="right" style="padding:10px;border-top:1px solid #eadcd2;font-size:13.5px;color:#4a1c34;font-weight:bold;">{$amt}</td>
            </tr>
            HTML;

            $rowsText .= "- {$nameRaw} (Qty: {$qty})" . ($itemAmt > 0 ? " - {$amt}" : '') . "\n";
        }

        if ($rowsHtml === '') {
            $summaryRaw = (string) ($booking['selected_sevas_summary'] ?? $eventName);
            $summaryEsc = $this->esc($summaryRaw);
            $rowsHtml   = "<tr><td colspan='3' style='padding:10px;border-top:1px solid #eadcd2;font-size:13.5px;color:#2c1d18;'>{$summaryEsc}</td></tr>";
            $rowsText   = "- {$summaryRaw}\n";
        }

        $familyHtml = '';
        if ($familyTxt !== '') {
            $familyEsc  = nl2br($this->esc($familyTxt));
            $familyHtml = <<<HTML
            <h3 style="margin:22px 0 8px;font-family:Georgia,'Times New Roman',serif;font-size:15px;color:#4a1c34;">
                Seva Sponsor &amp; Nakshatra Details
            </h3>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px;background-color:#fdf8f4;border:1px solid #eadcd2;border-radius:8px;">
                <tr>
                    <td style="padding:14px 16px;font-size:13px;line-height:1.6;color:#2c1d18;">
                        {$familyEsc}
                    </td>
                </tr>
            </table>
            HTML;
        }

        $appointmentNoticeHtml = <<<HTML
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:18px 0 22px;background-color:#fdf4ec;border-left:4px solid #c9973e;border-radius:6px;">
            <tr>
                <td style="padding:14px 16px;font-size:13.5px;line-height:1.6;color:#4a1c34;">
                    The requested date doesn't guarantee the availability. Please contact our priest <strong>Shri Raghurama Bhat</strong> at <a href="tel:7329832390" style="color:#842e2b;font-weight:bold;text-decoration:none;">7329832390</a>, for further details of the Seva Appointment.
                </td>
            </tr>
        </table>
        HTML;

        $appointmentNoticeText = "Note: The requested date doesn't guarantee the availability. Please contact our priest Shri Raghurama Bhat at 7329832390, for further details of the Seva Appointment.\n\n";

        $firstEsc     = $this->esc($firstName);
        $typeLabelEsc = $this->esc($typeLabel);
        $eventEsc     = $this->esc($eventName);
        $sevaDateEsc  = $this->esc($sevaDate);
        $txIdEsc      = $this->esc($txId);
        $subIdEsc     = $this->esc((string) ($booking['jotform_submission_id'] ?? ''));
        $statusEsc    = $this->esc($status);
        $mySevasUrl   = $this->esc($this->portalUrl . '/my-sevas');
        $portalEsc    = $this->esc($this->portalUrl);
        $websiteEsc   = $this->esc($this->templeWebsiteUrl);
        $year         = date('Y');

        $amountRowHtml  = $totalFloat > 0 ? $this->renderDetailRow('Total Amount Paid', '<strong>' . $this->esc($total) . '</strong>') : '';
        $amountTextLine = $totalFloat > 0 ? "Total Amount: {$total}\n" : '';

        $logoBlock = '';
        if ($this->logoUrl !== '') {
            $logoEsc   = $this->esc($this->logoUrl);
            $logoBlock = <<<HTML
            <td width="58" valign="middle" style="padding-right:14px;">
                <img src="{$logoEsc}" alt="SKV Houston Logo" width="48" height="48" style="display:block;border:0;border-radius:6px;">
            </td>
            HTML;
        }

        $htmlBody = <<<HTML
        <!doctype html>
        <html lang="en">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width,initial-scale=1">
            <title>{$typeLabelEsc} Confirmation &middot; Sri Krishna Vrindavana, Houston</title>
        </head>
        <body style="margin:0;padding:0;background-color:#f8f1e9;font-family:Arial,Helvetica,sans-serif;color:#2c1d18;">
            <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#f8f1e9;">
                Your {$typeLabelEsc} booking ({$eventEsc}) has been recorded in My Sevas.
            </div>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f8f1e9;padding:24px 12px;">
                <tr>
                    <td align="center">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:620px;background-color:#ffffff;border:1px solid #eadcd2;border-radius:12px;overflow:hidden;">
                            <tr>
                                <td style="background-color:#5c162e;padding:22px 26px;border-bottom:4px solid #c9973e;">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                        <tr>
                                            {$logoBlock}
                                            <td valign="middle">
                                                <div style="font-family:Georgia,'Times New Roman',serif;font-size:21px;font-weight:bold;color:#ffffff;line-height:1.25;">
                                                    Sri Krishna Vrindavana, Houston
                                                </div>
                                                <div style="font-size:13px;color:#f5dec4;margin-top:4px;">
                                                    {$typeLabelEsc} Confirmation
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>

                            <tr>
                                <td style="padding:28px 26px 24px;background-color:#ffffff;">
                                    <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#2c1d18;">
                                        Namaste <strong>{$firstEsc}</strong>,
                                    </p>
                                    <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#2c1d18;">
                                        Thank you for submitting your <strong>{$typeLabelEsc}</strong> booking for <strong>{$eventEsc}</strong>. Your Seva has been recorded in your Devotee Portal under <strong>My Sevas</strong>.
                                    </p>

                                    <h3 style="margin:0 0 10px;font-family:Georgia,'Times New Roman',serif;font-size:16px;color:#4a1c34;">
                                        Booking Summary
                                    </h3>
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;border-collapse:collapse;border:1px solid #eadcd2;">
                                        {$this->renderDetailRow('Category', $typeLabelEsc)}
                                        {$this->renderDetailRow('Event / Request', $eventEsc)}
                                        {$this->renderDetailRow('Seva Date', $sevaDateEsc)}
                                        {$this->renderDetailRow('Transaction / Ref ID', '<code>' . $txIdEsc . '</code>')}
                                        {$this->renderDetailRow('Submission ID', '<code>' . $subIdEsc . '</code>')}
                                        {$amountRowHtml}
                                        {$this->renderDetailRow('Status', $statusEsc, true)}
                                    </table>

                                    <h3 style="margin:0 0 10px;font-family:Georgia,'Times New Roman',serif;font-size:16px;color:#4a1c34;">
                                        Selected Seva(s)
                                    </h3>
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 10px;border-collapse:collapse;border:1px solid #eadcd2;">
                                        <thead>
                                            <tr style="background-color:#4a1c34;color:#ffffff;">
                                                <th align="left" style="padding:10px;font-size:12px;text-transform:uppercase;letter-spacing:0.4px;">Seva</th>
                                                <th align="center" style="padding:10px;font-size:12px;text-transform:uppercase;letter-spacing:0.4px;">Qty</th>
                                                <th align="right" style="padding:10px;font-size:12px;text-transform:uppercase;letter-spacing:0.4px;">Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {$rowsHtml}
                                        </tbody>
                                    </table>

                                    {$familyHtml}
                                    {$appointmentNoticeHtml}

                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:22px auto 6px;">
                                        <tr>
                                            <td align="center" bgcolor="#842e2b" style="border-radius:8px;">
                                                <a href="{$mySevasUrl}" target="_blank" style="display:inline-block;padding:12px 26px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:8px;">
                                                    View in My Sevas
                                                </a>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>

                            <tr>
                                <td style="background-color:#fdf8f4;border-top:1px solid #eadcd2;padding:18px 26px;text-align:center;">
                                    <div style="font-family:Georgia,'Times New Roman',serif;font-size:13px;font-weight:bold;color:#4a1c34;margin-bottom:4px;">
                                        Sri Krishna Vrindavana, Houston
                                    </div>
                                    <div style="font-size:12px;color:#6b554b;line-height:1.6;">
                                        10251 Synott Rd, Sugar Land, TX 77498<br>
                                        <a href="{$portalEsc}" style="color:#842e2b;text-decoration:none;">Devotee Portal</a>
                                        &nbsp;&middot;&nbsp;
                                        <a href="{$websiteEsc}" style="color:#842e2b;text-decoration:none;">Temple Website</a>
                                    </div>
                                    <div style="font-size:11px;color:#8c766b;margin-top:10px;">
                                        &copy; {$year} Sri Krishna Vrindavana, Houston. All rights reserved.
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>
        HTML;

        $textBody = "Namaste {$firstName},\n\n"
            . "Thank you for submitting your {$typeLabel} booking ({$eventName}).\n"
            . "Category: {$typeLabel}\n"
            . "Event / Request: {$eventName}\n"
            . "Seva Date: {$sevaDate}\n"
            . "Transaction / Reference ID: {$txId}\n"
            . "Submission ID: " . ($booking['jotform_submission_id'] ?? '') . "\n"
            . "Status: {$status}\n"
            . $amountTextLine . "\n"
            . "Selected Sevas:\n{$rowsText}\n"
            . ($familyTxt !== '' ? "Seva Sponsor & Nakshatra Details:\n{$familyTxt}\n\n" : '')
            . $appointmentNoticeText
            . "View your bookings: {$this->portalUrl}/my-sevas\n\n"
            . "Sri Krishna Vrindavana, Houston\n"
            . "10251 Synott Rd, Sugar Land, TX 77498\n";

        return $this->send(
            $toEmail,
            $fullName,
            "{$typeLabel} Confirmation – {$eventName} (Ref: {$txId})",
            $htmlBody,
            $textBody
        );
    }

    /**
     * Sends a Confirmed or Cancelled status notification email to BOTH the devotee and the temple admin.
     */
    public function sendPoojaStatusUpdate(
        array $booking,
        string $newStatus,
        string $adminNotes = '',
        string $adminEmail = ''
    ): bool {
        $isCancelled = strtolower($newStatus) === 'cancelled';
        $statusLabel = $isCancelled ? 'Cancelled' : 'Confirmed';

        $devoteeEmail = trim((string) ($booking['devotee_email'] ?? $booking['email'] ?? ''));
        $firstName    = trim((string) ($booking['devotee_first_name'] ?? $booking['first_name'] ?? 'Devotee'));
        $lastName     = trim((string) ($booking['devotee_last_name'] ?? $booking['last_name'] ?? ''));
        $fullName     = trim($firstName . ' ' . $lastName) ?: 'Devotee';
        $devoteePhone = trim((string) ($booking['devotee_phone'] ?? $booking['phone'] ?? ''));

        $eventName = (string) ($booking['event_name'] ?? 'Pooja Service Request');
        $txId      = (string) ($booking['transaction_id'] ?: ($booking['jotform_submission_id'] ?? ''));
        $sevaDate  = $this->resolveSevaDate($booking);

        $sevas     = json_decode((string) ($booking['selected_sevas_json'] ?? '[]'), true) ?: [];
        $sevaNames = [];
        foreach ($sevas as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            if ($name !== '') {
                $qty         = (int) ($item['quantity'] ?? 1);
                $sevaNames[] = $qty > 1 ? "{$name} (x{$qty})" : $name;
            }
        }
        $sevaSummary = !empty($sevaNames)
            ? implode(', ', $sevaNames)
            : (string) ($booking['selected_sevas_summary'] ?? $eventName);

        $badgeBg    = $isCancelled ? '#fdecea' : '#e8f5e9';
        $badgeColor = $isCancelled ? '#a61c1c' : '#1b5e20';
        $bannerSub  = $isCancelled ? 'Pooja Service Cancellation Notice' : 'Pooja Service Confirmation';
        $introLine  = $isCancelled
            ? 'We are writing to inform you that your <strong>Pooja Service</strong> booking has been <strong>Cancelled</strong> by the temple administration.'
            : 'We are pleased to inform you that your <strong>Pooja Service</strong> booking has been <strong>Confirmed</strong> by the temple administration.';

        $firstEsc    = $this->esc($firstName);
        $fullEsc     = $this->esc($fullName);
        $eventEsc    = $this->esc($eventName);
        $sevasEsc    = $this->esc($sevaSummary);
        $sevaDateEsc = $this->esc($sevaDate);
        $txIdEsc     = $this->esc($txId);
        $statusEsc   = $this->esc($statusLabel);
        $notesTrim   = trim($adminNotes);
        $mySevasUrl  = $this->esc($this->portalUrl . '/my-sevas');
        $adminUrl    = $this->esc($this->portalUrl . '/admin/pooja-services');
        $portalEsc   = $this->esc($this->portalUrl);
        $websiteEsc  = $this->esc($this->templeWebsiteUrl);
        $year        = date('Y');

        $logoBlock = '';
        if ($this->logoUrl !== '') {
            $logoEsc   = $this->esc($this->logoUrl);
            $logoBlock = <<<HTML
            <td width="58" valign="middle" style="padding-right:14px;">
                <img src="{$logoEsc}" alt="SKV Houston Logo" width="48" height="48" style="display:block;border:0;border-radius:6px;">
            </td>
            HTML;
        }

        $notesRowHtml = '';
        $notesText    = '';
        if ($notesTrim !== '') {
            $notesLabel   = $isCancelled ? 'Cancellation Reason / Notes' : 'Admin / Priest Notes';
            $notesRowHtml = $this->renderDetailRow($notesLabel, nl2br($this->esc($notesTrim)));
            $notesText    = "{$notesLabel}: {$notesTrim}\n";
        }

        $priestNoteHtml = <<<HTML
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:18px 0 22px;background-color:#fdf4ec;border-left:4px solid #c9973e;border-radius:6px;">
            <tr>
                <td style="padding:14px 16px;font-size:13.5px;line-height:1.6;color:#4a1c34;">
                    For any questions or rescheduling, please contact our priest <strong>Shri Raghurama Bhat</strong> at
                    <a href="tel:7329832390" style="color:#842e2b;font-weight:bold;text-decoration:none;">7329832390</a>.
                </td>
            </tr>
        </table>
        HTML;

        $buildEmail = function (bool $forAdmin) use (
            $logoBlock, $bannerSub, $introLine, $badgeBg, $badgeColor, $statusEsc, $firstEsc, $fullEsc,
            $devoteeEmail, $devoteePhone, $eventEsc, $sevasEsc, $sevaDateEsc, $txIdEsc,
            $notesRowHtml, $priestNoteHtml, $mySevasUrl, $adminUrl, $portalEsc, $websiteEsc, $year,
            $statusLabel, $fullName, $eventName, $sevaSummary, $sevaDate, $txId, $notesText
        ): array {
            $greeting = $forAdmin ? 'Namaste Admin,' : "Namaste <strong>{$firstEsc}</strong>,";
            $leadHtml = $forAdmin
                ? "The following Pooja Service booking for <strong>{$fullEsc}</strong> has been marked as <strong>{$statusEsc}</strong>."
                : $introLine;

            $devoteeRows = '';
            if ($forAdmin) {
                $contact     = $this->esc($devoteeEmail) . ($devoteePhone !== '' ? ' &middot; ' . $this->esc($devoteePhone) : '');
                $devoteeRows = $this->renderDetailRow('Devotee', $fullEsc)
                    . $this->renderDetailRow('Devotee Contact', $contact);
            }

            $ctaUrl   = $forAdmin ? $adminUrl : $mySevasUrl;
            $ctaLabel = $forAdmin ? 'Open Admin Pooja Services' : 'View in My Sevas';

            $html = <<<HTML
            <!doctype html>
            <html lang="en">
            <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width,initial-scale=1">
                <title>{$bannerSub} &middot; Sri Krishna Vrindavana, Houston</title>
            </head>
            <body style="margin:0;padding:0;background-color:#f8f1e9;font-family:Arial,Helvetica,sans-serif;color:#2c1d18;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f8f1e9;padding:24px 12px;">
                    <tr>
                        <td align="center">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:620px;background-color:#ffffff;border:1px solid #eadcd2;border-radius:12px;overflow:hidden;">
                                <tr>
                                    <td style="background-color:#5c162e;padding:22px 26px;border-bottom:4px solid #c9973e;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                {$logoBlock}
                                                <td valign="middle">
                                                    <div style="font-family:Georgia,'Times New Roman',serif;font-size:21px;font-weight:bold;color:#ffffff;line-height:1.25;">
                                                        Sri Krishna Vrindavana, Houston
                                                    </div>
                                                    <div style="font-size:13px;color:#f5dec4;margin-top:4px;">
                                                        {$bannerSub}
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:28px 26px 24px;background-color:#ffffff;">
                                        <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">{$greeting}</p>
                                        <p style="margin:0 0 18px;font-size:15px;line-height:1.6;">{$leadHtml}</p>

                                        <div style="margin:0 0 18px;">
                                            <span style="display:inline-block;padding:6px 14px;border-radius:20px;background-color:{$badgeBg};color:{$badgeColor};font-size:13px;font-weight:bold;">
                                                Status: {$statusEsc}
                                            </span>
                                        </div>

                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;border-collapse:collapse;border:1px solid #eadcd2;">
                                            {$devoteeRows}
                                            {$this->renderDetailRow('Event / Request', $eventEsc)}
                                            {$this->renderDetailRow('Selected Seva(s)', $sevasEsc)}
                                            {$this->renderDetailRow('Pooja Date & Time', $sevaDateEsc)}
                                            {$this->renderDetailRow('Transaction / Ref ID', '<code>' . $txIdEsc . '</code>')}
                                            {$notesRowHtml}
                                            {$this->renderDetailRow('Status', '<strong>' . $statusEsc . '</strong>', true)}
                                        </table>

                                        {$priestNoteHtml}

                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:22px auto 6px;">
                                            <tr>
                                                <td align="center" bgcolor="#842e2b" style="border-radius:8px;">
                                                    <a href="{$ctaUrl}" target="_blank" style="display:inline-block;padding:12px 26px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:8px;">
                                                        {$ctaLabel}
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="background-color:#fdf8f4;border-top:1px solid #eadcd2;padding:18px 26px;text-align:center;">
                                        <div style="font-family:Georgia,'Times New Roman',serif;font-size:13px;font-weight:bold;color:#4a1c34;margin-bottom:4px;">
                                            Sri Krishna Vrindavana, Houston
                                        </div>
                                        <div style="font-size:12px;color:#6b554b;line-height:1.6;">
                                            10251 Synott Rd, Sugar Land, TX 77498<br>
                                            <a href="{$portalEsc}" style="color:#842e2b;text-decoration:none;">Devotee Portal</a>
                                            &nbsp;&middot;&nbsp;
                                            <a href="{$websiteEsc}" style="color:#842e2b;text-decoration:none;">Temple Website</a>
                                        </div>
                                        <div style="font-size:11px;color:#8c766b;margin-top:10px;">
                                            &copy; {$year} Sri Krishna Vrindavana, Houston. All rights reserved.
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </body>
            </html>
            HTML;

            $text = ($forAdmin
                    ? "Namaste Admin,\n\nPooja Service for {$fullName} has been {$statusLabel}.\n"
                    : "Namaste {$fullName},\n\nYour Pooja Service booking has been {$statusLabel}.\n")
                . "Event / Request: {$eventName}\n"
                . "Selected Seva(s): {$sevaSummary}\n"
                . "Pooja Date & Time: {$sevaDate}\n"
                . "Reference ID: {$txId}\n"
                . "Status: {$statusLabel}\n"
                . $notesText . "\n"
                . "For questions, please contact Shri Raghurama Bhat at 7329832390.\n"
                . "Portal: {$ctaUrl}\n";

            return ['html' => $html, 'text' => $text];
        };

        $sentAny = false;

        // 1. Email the Devotee
        if ($devoteeEmail !== '') {
            $userMsg = $buildEmail(false);
            $userSub = "Pooja Service {$statusLabel} – {$eventName} (Ref: {$txId})";
            if ($this->send($devoteeEmail, $fullName, $userSub, $userMsg['html'], $userMsg['text'])) {
                $sentAny = true;
            }
        }

        // 2. Email the Admin(s): MAIL_ADMIN_ADDRESS (if set) + logged-in admin email (fallback to MAIL_FROM_ADDRESS)
        $adminRecipients = [];
        $configuredAdmin = trim((string) ($this->mailConfig['admin_address'] ?? $_ENV['MAIL_ADMIN_ADDRESS'] ?? ''));
        if ($configuredAdmin !== '') {
            $adminRecipients[strtolower($configuredAdmin)] = $configuredAdmin;
        }
        $trimmedAdmin = trim($adminEmail);
        if ($trimmedAdmin !== '') {
            $adminRecipients[strtolower($trimmedAdmin)] = $trimmedAdmin;
        }
        if (empty($adminRecipients)) {
            $fallbackAdmin = trim((string) ($this->mailConfig['from_address'] ?? $_ENV['MAIL_FROM_ADDRESS'] ?? 'info@skvhouston.org'));
            if ($fallbackAdmin !== '') {
                $adminRecipients[strtolower($fallbackAdmin)] = $fallbackAdmin;
            }
        }

        $adminMsg = $buildEmail(true);
        $adminSub = "[Admin Notice] Pooja Service {$statusLabel} – {$fullName} (Ref: {$txId})";
        foreach ($adminRecipients as $recipient) {
            if ($this->send($recipient, 'SKV Temple Admin', $adminSub, $adminMsg['html'], $adminMsg['text'])) {
                $sentAny = true;
            }
        }

        return $sentAny;
    }

    public function sendPoojaApprovalConfirmation(array $booking, string $adminNotes = '', string $adminEmail = ''): bool
    {
        return $this->sendPoojaStatusUpdate($booking, 'Confirmed', $adminNotes, $adminEmail);
    }

    public function sendPoojaCancellationNotification(array $booking, string $adminNotes = '', string $adminEmail = ''): bool
    {
        return $this->sendPoojaStatusUpdate($booking, 'Cancelled', $adminNotes, $adminEmail);
    }

    /**
     * Resolves the Seva Date & Time from:
     * 1) Explicit DB column `seva_date`
     * 2) Jotform `raw_payload` (Appointment widget `bookyour`, Date Picker `requesteddate`, or generic date fields)
     * 3) Fallback to `submitted_at` in Central Time (America/Chicago)
     */
    private function resolveSevaDate(array $booking): string
    {
        // 1. Direct DB column if present
        $explicit = trim((string) ($booking['seva_date'] ?? ''));
        if ($explicit !== '') {
            return $this->formatDisplayDate($explicit);
        }

        // 2. Inspect Jotform raw_payload
        $rawJson = (string) ($booking['raw_payload'] ?? '');
        if ($rawJson !== '') {
            if (method_exists(UpcomingSevaBooking::class, 'extractSevaDateFromPayload')) {
                $extracted = UpcomingSevaBooking::extractSevaDateFromPayload($rawJson);
                if ($extracted !== null && $extracted !== '') {
                    return $this->formatDisplayDate($extracted);
                }
            }

            $raw = json_decode($rawJson, true);
            if (is_array($raw)) {
                $payload = isset($raw['rawRequest']) && is_string($raw['rawRequest'])
                    ? (json_decode($raw['rawRequest'], true) ?: $raw)
                    : $raw;

                $found = $this->extractDateFromPayload($payload);
                if ($found !== '') {
                    return $this->formatDisplayDate($found);
                }
            }
        }

        // 3. Fallback to booking submission date in America/Chicago
        $submittedAt = trim((string) ($booking['submitted_at'] ?? ''));
        try {
            $tz = new DateTimeZone('America/Chicago');
            $dt = $submittedAt !== ''
                ? new DateTimeImmutable($submittedAt, new DateTimeZone('UTC'))
                : new DateTimeImmutable('now', $tz);
            return $dt->setTimezone($tz)->format('M j, Y g:i A');
        } catch (\Throwable) {
            return date('M j, Y');
        }
    }

    private function extractDateFromPayload(array $payload): string
    {
        foreach ($payload as $key => $val) {
            $keyLow = strtolower((string) preg_replace('/^q\d+_/', '', (string) $key));

            if ($keyLow === 'bookyour' && is_array($val) && !empty($val['date']) && is_string($val['date'])) {
                return trim($val['date']);
            }

            if (!preg_match('/(seva|pooja|puja|event|request|prefer|appoint|start|bookyour).*date|date(?!.*birth)|^requesteddate$/i', $keyLow)) {
                continue;
            }

            if (is_array($val)) {
                if (!empty($val['datetime']) && is_string($val['datetime'])) {
                    return trim($val['datetime']);
                }
                if (!empty($val['date']) && is_string($val['date'])) {
                    return trim($val['date']);
                }
                $m = trim((string) ($val['month'] ?? ''));
                $d = trim((string) ($val['day'] ?? ''));
                $y = trim((string) ($val['year'] ?? ''));
                if ($m !== '' && $d !== '' && $y !== '') {
                    return sprintf('%04d-%02d-%02d', (int) $y, (int) $m, (int) $d);
                }
            } elseif (is_string($val) && trim($val) !== '') {
                return trim($val);
            }
        }

        return '';
    }

    private function formatDisplayDate(string $rawDate): string
    {
        try {
            $tz = new DateTimeZone('America/Chicago');
            $dt = new DateTimeImmutable($rawDate, $tz);
            // Include time when a time component is present
            if (preg_match('/\d{1,2}:\d{2}/', $rawDate)) {
                return $dt->format('M j, Y g:i A');
            }
            return $dt->format('M j, Y');
        } catch (\Throwable) {
            return $rawDate;
        }
    }

    private function renderDetailRow(string $label, string $valueHtml, bool $isLast = false): string
    {
        $border = $isLast ? '' : 'border-bottom:1px solid #f0e4db;';
        return <<<HTML
        <tr>
            <td width="38%" style="padding:10px 14px;background-color:#fdf8f4;font-size:13px;font-weight:bold;color:#4a1c34;{$border}">
                {$this->esc($label)}
            </td>
            <td width="62%" style="padding:10px 14px;background-color:#ffffff;font-size:13.5px;color:#2c1d18;{$border}">
                {$valueHtml}
            </td>
        </tr>
        HTML;
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    private function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody
    ): bool {
        $toEmail = trim($toEmail);
        if ($toEmail === '') {
            return false;
        }

        $mail = new PHPMailer(true);

        try {
            $mail->CharSet  = 'UTF-8';
            $mail->Encoding = 'base64';

            $host     = trim((string) ($this->mailConfig['host'] ?? '')) ?: trim((string) ($_ENV['SMTP_HOST'] ?? ''));
            $username = trim((string) ($this->mailConfig['username'] ?? '')) ?: trim((string) ($_ENV['SMTP_USERNAME'] ?? ''));
            $password = (string) (($this->mailConfig['password'] ?? '') !== '' ? $this->mailConfig['password'] : ($_ENV['SMTP_PASSWORD'] ?? ''));

            if ($host !== '' && $username !== '' && $password !== '') {
                $mail->isSMTP();
                $mail->Host     = $host;
                $mail->Port     = (int) (($this->mailConfig['port'] ?? 0) ?: ($_ENV['SMTP_PORT'] ?? 587));
                $mail->SMTPAuth = true;
                $mail->Username = $username;
                $mail->Password = $password;

                $enc = strtolower(trim((string) ($this->mailConfig['encryption'] ?? $_ENV['SMTP_ENCRYPTION'] ?? 'tls')));
                $mail->SMTPSecure = ($enc === 'ssl')
                    ? PHPMailer::ENCRYPTION_SMTPS
                    : PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                // Use Bluehost local mail/sendmail transport when SMTP credentials are blank
                $mail->isMail();
            }

            $fromAddress = trim((string) ($this->mailConfig['from_address'] ?? ''))
                ?: trim((string) ($_ENV['MAIL_FROM_ADDRESS'] ?? ''))
                ?: 'info@skvhouston.org';

            $fromName = trim((string) ($this->mailConfig['from_name'] ?? ''))
                ?: trim((string) ($_ENV['MAIL_FROM_NAME'] ?? ''))
                ?: 'Sri Krishna Vrindavana, Houston';

            $replyToAddress = trim((string) ($this->mailConfig['reply_to_address'] ?? ''))
                ?: trim((string) ($_ENV['MAIL_REPLY_TO_ADDRESS'] ?? ''))
                ?: 'techsupport@skvhouston.org';

            $replyToName = trim((string) ($this->mailConfig['reply_to_name'] ?? ''))
                ?: trim((string) ($_ENV['MAIL_REPLY_TO_NAME'] ?? ''))
                ?: 'SKV Houston Tech Support';

            $mail->setFrom($fromAddress, $fromName);
            $mail->Sender = $fromAddress;
            $mail->addReplyTo($replyToAddress, $replyToName);
            $mail->addAddress($toEmail, $toName);

            $ccAddress = trim((string) ($this->mailConfig['cc_address'] ?? ''))
                ?: trim((string) ($_ENV['MAIL_CC_ADDRESS'] ?? ''));
            if ($ccAddress !== '' && strcasecmp($ccAddress, $toEmail) !== 0) {
                $mail->addCC($ccAddress);
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody;

            return $mail->send();
        } catch (MailException $e) {
            if (class_exists(Security::class) && method_exists(Security::class, 'logError')) {
                Security::logError('SevaEmailService failed sending email', $e);
            } else {
                error_log('[SevaEmailService] Failed sending email: ' . $e->getMessage());
            }
            return false;
        }
    }
}