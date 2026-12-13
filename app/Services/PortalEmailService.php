<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Security;
use DateTimeImmutable;
use DateTimeZone;
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

final class PortalEmailService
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
        // Use a publicly reachable HTTPS logo URL so Gmail/Outlook can load the image
        $this->logoUrl = (string) ($mailConfig['logo_url'] ?? $_ENV['MAIL_LOGO_URL'] ?? '');
    }

    /**
     * Send welcome & registration confirmation email after a new devotee registers
     * (standard registration or new Google sign-up). Never includes passwords.
     */
    public function sendRegistrationConfirmation(array $user): bool
    {
        $toEmail = trim((string) ($user['email'] ?? ''));
        if ($toEmail === '') {
            return false;
        }

        $firstName = trim((string) ($user['first_name'] ?? 'Devotee'));
        $lastName  = trim((string) ($user['last_name'] ?? ''));
        $fullName  = trim($firstName . ' ' . $lastName) ?: 'Devotee';
        $phone     = trim((string) ($user['phone'] ?? $user['phone_number'] ?? ''));
        $address   = $this->formatAddress($user);
        $timestamp = $this->formatCentralTimestamp($user['created_at'] ?? null);

        $firstEsc   = $this->esc($firstName);
        $fullEsc    = $this->esc($fullName);
        $emailEsc   = $this->esc($toEmail);
        $phoneEsc   = $phone !== '' ? $this->esc($phone) : '<span style="color:#8b756b;">Not provided</span>';
        $timeEsc    = $this->esc($timestamp);
        $familyUrl  = $this->esc($this->portalUrl . '/my-family');
        $portalHref = $this->esc($this->portalUrl . '/dashboard');

        $addressRowHtml = '';
        $addressLineTxt = '';
        if ($address !== '') {
            $addressRowHtml = $this->renderDetailRow('Address', $this->esc($address));
            $addressLineTxt = "Address: {$address}\n";
        }

        $bodyHtml = <<<HTML
        <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#2c1d18;">
            Namaste <strong>{$firstEsc}</strong>,
        </p>
        <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#2c1d18;">
            Welcome to the <strong>Sri Krishna Vrindavana, Houston Devotee Portal</strong>. Your account has been successfully created and is ready to use.
        </p>

        <!-- Highlight Badge -->
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;background-color:#fdf4ec;border-left:4px solid #c9973e;border-radius:6px;">
            <tr>
                <td style="padding:14px 16px;font-size:14px;line-height:1.5;color:#4a1c34;">
                    <strong>Registration Complete</strong> &mdash; You can now save your family members' Nakshatra, Rashi, and Gothra details and book temple Sevas faster.
                </td>
            </tr>
        </table>

        <!-- Account Summary Table -->
        <h3 style="margin:0 0 10px;font-family:Georgia,'Times New Roman',serif;font-size:16px;color:#4a1c34;">
            Registered Account Details
        </h3>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;border-collapse:collapse;border:1px solid #eadcd2;border-radius:8px;">
            {$this->renderDetailRow('Full Name', $fullEsc)}
            {$this->renderDetailRow('Email Address', $emailEsc)}
            {$this->renderDetailRow('Phone Number', $phoneEsc)}
            {$addressRowHtml}
            {$this->renderDetailRow('Registered On', $timeEsc, true)}
        </table>

        <!-- Next Steps Box -->
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;background-color:#fdf8f4;border:1px solid #eadcd2;border-radius:8px;">
            <tr>
                <td style="padding:16px 18px;">
                    <div style="font-family:Georgia,'Times New Roman',serif;font-size:14px;font-weight:bold;color:#4a1c34;margin-bottom:8px;">
                        Suggested Next Steps
                    </div>
                    <div style="font-size:13.5px;line-height:1.6;color:#4e3a32;">
                        &bull; Visit <a href="{$familyUrl}" style="color:#842e2b;text-decoration:underline;">My Family</a> to add yourself and your family members' Birth Stars (Nakshatras), Rashi, and Gothra.<br>
                        &bull; Book upcoming temple Sevas with your family details pre-filled automatically.
                    </div>
                </td>
            </tr>
        </table>

        <!-- Primary CTA -->
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 8px;">
            <tr>
                <td align="center" bgcolor="#842e2b" style="border-radius:8px;">
                    <a href="{$portalHref}" target="_blank" style="display:inline-block;padding:12px 28px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:8px;">
                        Open Devotee Portal
                    </a>
                </td>
            </tr>
        </table>
        HTML;

        $htmlBody = $this->renderLayout(
            'Welcome to the Devotee Portal',
            'Your Sri Krishna Vrindavana Devotee Portal account is ready.',
            $bodyHtml
        );

        $textBody = "Namaste {$firstName},\n\n"
            . "Welcome to the Sri Krishna Vrindavana, Houston Devotee Portal.\n"
            . "Your account has been successfully created.\n\n"
            . "REGISTERED ACCOUNT DETAILS\n"
            . "--------------------------\n"
            . "Full Name: {$fullName}\n"
            . "Email Address: {$toEmail}\n"
            . "Phone Number: " . ($phone !== '' ? $phone : 'Not provided') . "\n"
            . $addressLineTxt
            . "Registered On: {$timestamp}\n\n"
            . "Next Steps:\n"
            . "- Add your family members (Birth Star, Rashi, Gothra): {$this->portalUrl}/my-family\n"
            . "- Open your Dashboard: {$this->portalUrl}/dashboard\n\n"
            . "Sri Krishna Vrindavana, Houston\n"
            . "10251 Synott Rd, Sugar Land, TX 77498\n"
            . "{$this->templeWebsiteUrl}\n";

        return $this->send(
            $toEmail,
            $fullName,
            'Welcome to Sri Krishna Vrindavana Devotee Portal – Registration Confirmed',
            $htmlBody,
            $textBody
        );
    }

    /**
     * Send confirmation email after adding or updating a family member.
     *
     * @param array      $user          Logged-in user record
     * @param array      $familyMembers Full current list of user's family_members rows
     * @param string     $action        'added' or 'updated'
     * @param array|null $changedMember The specific member row that was added or updated
     * @param array      $rashiLabels   Optional map from config/rashis.php (key => label)
     */
    public function sendFamilyUpdateNotification(
        array $user,
        array $familyMembers,
        string $action = 'updated',
        ?array $changedMember = null,
        array $rashiLabels = []
    ): bool {
        $toEmail = trim((string) ($user['email'] ?? ''));
        if ($toEmail === '') {
            return false;
        }

        $firstName = trim((string) ($user['first_name'] ?? 'Devotee'));
        $fullName  = trim($firstName . ' ' . ($user['last_name'] ?? '')) ?: 'Devotee';
        $actionLow = strtolower(trim($action));
        $isAdded   = ($actionLow === 'added' || $actionLow === 'add');
        $verb      = $isAdded ? 'Added' : 'Updated';
        $timestamp = $this->formatCentralTimestamp(null);

        $firstEsc  = $this->esc($firstName);
        $timeEsc   = $this->esc($timestamp);
        $familyUrl = $this->esc($this->portalUrl . '/my-family');
        $sevaUrl   = $this->esc($this->portalUrl . '/book-seva');

        // Highlight box for the specific member that was just added/updated
        $changeBannerHtml = '';
        $changeBannerText = '';
        if ($changedMember !== null) {
            $mName   = trim((string) ($changedMember['member_name'] ?? ''));
            $mRel    = trim((string) ($changedMember['relationship'] ?? ''));
            $mStar   = trim((string) ($changedMember['birth_star'] ?? ''));
            $mRashi  = $this->resolveRashiLabel((string) ($changedMember['rashi'] ?? ''), $rashiLabels);
            $mGothra = trim((string) ($changedMember['gothra'] ?? ''));

            $summaryParts = [];
            if ($mStar !== '') {
                $summaryParts[] = 'Birth Star: ' . $mStar;
            }
            if ($mRashi !== '') {
                $summaryParts[] = 'Rashi: ' . $mRashi;
            }
            if ($mGothra !== '') {
                $summaryParts[] = 'Gothra: ' . $mGothra;
            }

            $memberHeading = $mName . ($mRel !== '' ? " ({$mRel})" : '');
            $metaLine      = implode(' &middot; ', array_map([$this, 'esc'], $summaryParts));
            $metaPlain     = implode(' | ', $summaryParts);
            $badgeColor    = $isAdded ? '#166534' : '#7a4706';
            $badgeBg       = $isAdded ? '#e6f6ec' : '#fef3c7';

            $changeBannerHtml = <<<HTML
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;background-color:#fdf4ec;border-left:4px solid #c9973e;border-radius:6px;">
                <tr>
                    <td style="padding:14px 16px;">
                        <span style="display:inline-block;padding:3px 10px;border-radius:999px;background-color:{$badgeBg};color:{$badgeColor};font-size:11px;font-weight:bold;text-transform:uppercase;letter-spacing:0.4px;margin-bottom:6px;">
                            Member {$verb}
                        </span>
                        <div style="font-size:15px;font-weight:bold;color:#4a1c34;margin-top:2px;">
                            {$this->esc($memberHeading)}
                        </div>
                        <div style="font-size:13px;color:#5c453c;margin-top:4px;">
                            {$metaLine}
                        </div>
                    </td>
                </tr>
            </table>
            HTML;

            $changeBannerText = "CHANGE SUMMARY ({$verb}):\n"
                . "- {$memberHeading}" . ($metaPlain !== '' ? " — {$metaPlain}" : '') . "\n\n";
        }

        // Complete Saved Family Members Table
        $rowsHtml = '';
        $rowsText = '';
        if (empty($familyMembers)) {
            $rowsHtml = '<tr><td colspan="5" style="padding:14px;text-align:center;color:#6b554b;font-size:13.5px;border-top:1px solid #eadcd2;">No family members currently saved.</td></tr>';
            $rowsText = "No family members currently saved.\n";
        } else {
            foreach ($familyMembers as $idx => $m) {
                $rowBg  = ($idx % 2 === 1) ? '#fdf8f4' : '#ffffff';
                $name   = trim((string) ($m['member_name'] ?? ''));
                $rel    = trim((string) ($m['relationship'] ?? '')) ?: '—';
                $star   = trim((string) ($m['birth_star'] ?? '')) ?: '—';
                $rashi  = $this->resolveRashiLabel((string) ($m['rashi'] ?? ''), $rashiLabels) ?: '—';
                $gothra = trim((string) ($m['gothra'] ?? '')) ?: '—';

                $rowsHtml .= <<<HTML
                <tr style="background-color:{$rowBg};">
                    <td style="padding:10px 10px;border-top:1px solid #eadcd2;font-size:13.5px;font-weight:bold;color:#2c1d18;">{$this->esc($name)}</td>
                    <td style="padding:10px 10px;border-top:1px solid #eadcd2;font-size:13px;color:#5c453c;">{$this->esc($rel)}</td>
                    <td style="padding:10px 10px;border-top:1px solid #eadcd2;font-size:13px;color:#4a1c34;font-weight:bold;">{$this->esc($star)}</td>
                    <td style="padding:10px 10px;border-top:1px solid #eadcd2;font-size:13px;color:#5c453c;">{$this->esc($rashi)}</td>
                    <td style="padding:10px 10px;border-top:1px solid #eadcd2;font-size:13px;color:#5c453c;">{$this->esc($gothra)}</td>
                </tr>
                HTML;

                $n = $idx + 1;
                $rowsText .= "{$n}. {$name} ({$rel}) | Birth Star: {$star} | Rashi: {$rashi} | Gothra: {$gothra}\n";
            }
        }

        $memberCount = count($familyMembers);
        $countLabel  = $memberCount === 1 ? '1 Saved Member' : "{$memberCount} Saved Members";

        $bodyHtml = <<<HTML
        <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#2c1d18;">
            Namaste <strong>{$firstEsc}</strong>,
        </p>
        <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#2c1d18;">
            Your family profile in the <strong>Sri Krishna Vrindavana Devotee Portal</strong> was updated on <strong>{$timeEsc}</strong>. Here is a summary of your saved family &amp; Sankalpa details for your records.
        </p>

        {$changeBannerHtml}

        <!-- Complete Family Directory Table -->
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 8px;">
            <tr>
                <td style="font-family:Georgia,'Times New Roman',serif;font-size:16px;font-weight:bold;color:#4a1c34;">
                    Your Saved Family Details
                </td>
                <td align="right" style="font-size:12px;color:#6b554b;">
                    {$this->esc($countLabel)}
                </td>
            </tr>
        </table>

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;border-collapse:collapse;border:1px solid #eadcd2;">
            <thead>
                <tr style="background-color:#4a1c34;color:#ffffff;">
                    <th align="left" style="padding:10px;font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:0.4px;">Name</th>
                    <th align="left" style="padding:10px;font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:0.4px;">Relation</th>
                    <th align="left" style="padding:10px;font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:0.4px;">Birth Star</th>
                    <th align="left" style="padding:10px;font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:0.4px;">Rashi</th>
                    <th align="left" style="padding:10px;font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:0.4px;">Gothra</th>
                </tr>
            </thead>
            <tbody>
                {$rowsHtml}
            </tbody>
        </table>

        <p style="margin:0 0 22px;font-size:13.5px;line-height:1.6;color:#6b554b;">
            These details are automatically used to pre-fill your Sankalpa and sponsor information whenever you book a Seva online.
        </p>

        <!-- Action Buttons -->
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 8px;">
            <tr>
                <td align="center" bgcolor="#842e2b" style="border-radius:8px;">
                    <a href="{$familyUrl}" target="_blank" style="display:inline-block;padding:11px 22px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:8px;">
                        Manage My Family
                    </a>
                </td>
                <td width="12"></td>
                <td align="center" bgcolor="#fdf4ec" style="border-radius:8px;border:1px solid #d9b89c;">
                    <a href="{$sevaUrl}" target="_blank" style="display:inline-block;padding:10px 20px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:bold;color:#4a1c34;text-decoration:none;border-radius:8px;">
                        Book a Seva
                    </a>
                </td>
            </tr>
        </table>
        HTML;

        $subjectVerb = $isAdded ? 'Family Member Added' : 'Family Details Updated';
        $htmlBody = $this->renderLayout(
            $subjectVerb,
            'Your saved family Nakshatra, Rashi, and Gothra details have been updated.',
            $bodyHtml
        );

        $textBody = "Namaste {$firstName},\n\n"
            . "Your family profile in the Sri Krishna Vrindavana Devotee Portal was updated on {$timestamp}.\n\n"
            . $changeBannerText
            . "SAVED FAMILY DETAILS ({$countLabel})\n"
            . "------------------------------------\n"
            . $rowsText . "\n"
            . "Manage your family profile: {$this->portalUrl}/my-family\n"
            . "Book a Seva: {$this->portalUrl}/book-seva\n\n"
            . "Sri Krishna Vrindavana, Houston\n"
            . "10251 Synott Rd, Sugar Land, TX 77498\n";

        return $this->send(
            $toEmail,
            $fullName,
            "{$subjectVerb} – Sri Krishna Vrindavana Devotee Portal",
            $htmlBody,
            $textBody
        );
    }

    /**
     * Shared branded email shell (table-based for Gmail, Outlook, and Apple Mail).
     */
    private function renderLayout(string $headerSubtitle, string $preheader, string $innerHtml): string
    {
        $year          = date('Y');
        $subtitleEsc   = $this->esc($headerSubtitle);
        $preheaderEsc  = $this->esc($preheader);
        $websiteEsc    = $this->esc($this->templeWebsiteUrl);
        $portalEsc     = $this->esc($this->portalUrl);

        $logoBlock = '';
        if ($this->logoUrl !== '') {
            $logoEsc   = $this->esc($this->logoUrl);
            $logoBlock = <<<HTML
            <td width="58" valign="middle" style="padding-right:14px;">
                <img src="{$logoEsc}" alt="SKV Houston Logo" width="48" height="48" style="display:block;border:0;border-radius:6px;">
            </td>
            HTML;
        }

        return <<<HTML
        <!doctype html>
        <html lang="en">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width,initial-scale=1">
            <title>{$subtitleEsc} &middot; Sri Krishna Vrindavana, Houston</title>
        </head>
        <body style="margin:0;padding:0;background-color:#f8f1e9;font-family:Arial,Helvetica,sans-serif;color:#2c1d18;-webkit-text-size-adjust:100%;">
            <!-- Hidden inbox preview text -->
            <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#f8f1e9;">
                {$preheaderEsc}
            </div>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f8f1e9;padding:24px 12px;">
                <tr>
                    <td align="center">
                        <!-- Main Card Container -->
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:620px;background-color:#ffffff;border:1px solid #eadcd2;border-radius:12px;overflow:hidden;">
                            <!-- Header Banner -->
                            <tr>
                                <td style="background-color:#5c162e;padding:22px 26px;border-bottom:4px solid #c9973e;">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                        <tr>
                                            {$logoBlock}
                                            <td valign="middle">
                                                <div style="font-family:Georgia,'Times New Roman',serif;font-size:21px;font-weight:bold;color:#ffffff;line-height:1.25;">
                                                    Sri Krishna Vrindavana, Houston
                                                </div>
                                                <div style="font-size:13px;color:#f5dec4;margin-top:4px;letter-spacing:0.2px;">
                                                    {$subtitleEsc}
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>

                            <!-- Body Content -->
                            <tr>
                                <td style="padding:28px 26px 24px;background-color:#ffffff;">
                                    {$innerHtml}
                                </td>
                            </tr>

                            <!-- Footer -->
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
                                        &copy; {$year} Sri Krishna Vrindavana, Houston. All rights reserved.<br>
                                        If you did not make this change, please contact the temple office.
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

    private function formatAddress(array $user): string
    {
        $street = trim((string) ($user['street_address'] ?? $user['address'] ?? ''));
        $city   = trim((string) ($user['city'] ?? ''));
        $state  = trim((string) ($user['state'] ?? ''));
        $zip    = trim((string) ($user['zip_code'] ?? $user['zip'] ?? ''));

        $cityStateZip = trim(
            implode(', ', array_filter([$city, trim($state . ' ' . $zip)]))
        );

        return implode(', ', array_filter([$street, $cityStateZip]));
    }

    private function resolveRashiLabel(string $value, array $rashiLabels): string
    {
        $val = trim($value);
        if ($val === '') {
            return '';
        }
        return (string) ($rashiLabels[$val] ?? $val);
    }

    private function formatCentralTimestamp(?string $dbDatetime): string
    {
        try {
            $tz = new DateTimeZone('America/Chicago');
            $dt = ($dbDatetime !== null && trim($dbDatetime) !== '')
                ? new DateTimeImmutable($dbDatetime, new DateTimeZone('UTC'))
                : new DateTimeImmutable('now', $tz);
            return $dt->setTimezone($tz)->format('M j, Y \a\t g:i A T');
        } catch (\Throwable) {
            return date('M j, Y');
        }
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
                Security::logError('PortalEmailService failed sending email', $e);
            } else {
                error_log('[PortalEmailService] ' . $e->getMessage());
            }
            return false;
        }
    }
}