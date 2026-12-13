<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Security;
use PHPMailer\PHPMailer\PHPMailer;

final class MailService
{
    public function __construct(
        private readonly array $mailConfig,
        private readonly string $appName
    ) {
    }

    public function sendPasswordResetEmail(
        string $toEmail,
        string $firstName,
        string $resetUrl,
        int $expiryMinutes,
        bool $isGoogleOnlyAccount = false
    ): bool {
        $toEmail = trim($toEmail);
        if ($toEmail === '') {
            return false;
        }

        $fromAddress = trim((string) ($this->mailConfig['from_address'] ?? ''))
            ?: trim((string) ($_ENV['MAIL_FROM_ADDRESS'] ?? ''))
            ?: 'info@skvhouston.org';

        $fromName = trim((string) ($this->mailConfig['from_name'] ?? ''))
            ?: trim((string) ($_ENV['MAIL_FROM_NAME'] ?? ''))
            ?: ($this->appName !== '' ? $this->appName : 'Sri Krishna Vrindavana, Houston');

        $replyToAddress = trim((string) ($this->mailConfig['reply_to_address'] ?? ''))
            ?: trim((string) ($_ENV['MAIL_REPLY_TO_ADDRESS'] ?? ''))
            ?: 'techsupport@skvhouston.org';

        $replyToName = trim((string) ($this->mailConfig['reply_to_name'] ?? ''))
            ?: trim((string) ($_ENV['MAIL_REPLY_TO_NAME'] ?? ''))
            ?: 'SKV Houston Tech Support';

        $portalUrl = rtrim(
            (string) ($this->mailConfig['portal_url'] ?? $_ENV['APP_URL'] ?? 'https://portal.skvhouston.org'),
            '/'
        );
        $templeWebsiteUrl = rtrim(
            (string) ($this->mailConfig['temple_website_url'] ?? $_ENV['TEMPLE_WEBSITE_URL'] ?? 'https://skvhouston.org'),
            '/'
        );
        $logoUrl = trim((string) ($this->mailConfig['logo_url'] ?? $_ENV['MAIL_LOGO_URL'] ?? ''));

        $displayFirst = trim($firstName) !== '' ? trim($firstName) : 'Devotee';
        $safeName     = Security::escape($displayFirst);
        $safeUrl      = Security::escape($resetUrl);
        $portalEsc    = Security::escape($portalUrl);
        $websiteEsc   = Security::escape($templeWebsiteUrl);
        $year         = date('Y');

        if ($isGoogleOnlyAccount) {
            $subject        = 'Set a Password for Your SKV Devotee Portal Account';
            $headerSubtitle = 'Set Portal Password';
            $preheader      = "Use this secure link within {$expiryMinutes} minutes to set a local portal password.";
            $buttonLabel    = 'Set Portal Password';
            $introHtml      = <<<HTML
            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#2c1d18;">
                Namaste <strong>{$safeName}</strong>,
            </p>
            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#2c1d18;">
                We received a password recovery request for your <strong>Sri Krishna Vrindavana Devotee Portal</strong> account. Your account currently signs in using Google.
            </p>
            <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#2c1d18;">
                You may continue signing in with Google, or use the secure button below to set a local portal password.
            </p>
            HTML;
            $plainIntro = "Namaste {$displayFirst},\n\n"
                . "We received a password recovery request for your SKV Devotee Portal account (which currently signs in with Google).\n"
                . "You may continue signing in with Google, or open the link below within {$expiryMinutes} minutes to set a local password:\n";
        } else {
            $subject        = 'Reset Your SKV Devotee Portal Password';
            $headerSubtitle = 'Password Reset Request';
            $preheader      = "Use this secure link within {$expiryMinutes} minutes to reset your password.";
            $buttonLabel    = 'Reset Password';
            $introHtml      = <<<HTML
            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#2c1d18;">
                Namaste <strong>{$safeName}</strong>,
            </p>
            <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#2c1d18;">
                We received a request to reset your password for the <strong>Sri Krishna Vrindavana Devotee Portal</strong>. Use the secure button below to choose a new password.
            </p>
            HTML;
            $plainIntro = "Namaste {$displayFirst},\n\n"
                . "We received a request to reset your password for the SKV Devotee Portal.\n"
                . "Open the link below within {$expiryMinutes} minutes to set a new password:\n";
        }

        $subtitleEsc  = Security::escape($headerSubtitle);
        $preheaderEsc = Security::escape($preheader);
        $btnLabelEsc  = Security::escape($buttonLabel);

        $logoBlock = '';
        if ($logoUrl !== '') {
            $logoEsc   = Security::escape($logoUrl);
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
            <title>{$subtitleEsc} &middot; Sri Krishna Vrindavana, Houston</title>
        </head>
        <body style="margin:0;padding:0;background-color:#f8f1e9;font-family:Arial,Helvetica,sans-serif;color:#2c1d18;">
            <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#f8f1e9;">
                {$preheaderEsc}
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
                                                    {$subtitleEsc}
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>

                            <tr>
                                <td style="padding:28px 26px 24px;background-color:#ffffff;">
                                    {$introHtml}

                                    <!-- Expiry Notice -->
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;background-color:#fdf4ec;border-left:4px solid #c9973e;border-radius:6px;">
                                        <tr>
                                            <td style="padding:12px 16px;font-size:13.5px;line-height:1.5;color:#4a1c34;">
                                                <strong>Link Expiration:</strong> For your security, this single-use link expires in <strong>{$expiryMinutes} minutes</strong>.
                                            </td>
                                        </tr>
                                    </table>

                                    <!-- Primary CTA -->
                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 22px;">
                                        <tr>
                                            <td align="center" bgcolor="#842e2b" style="border-radius:8px;">
                                                <a href="{$safeUrl}" target="_blank" style="display:inline-block;padding:12px 28px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:8px;">
                                                    {$btnLabelEsc}
                                                </a>
                                            </td>
                                        </tr>
                                    </table>

                                    <!-- Fallback Link -->
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px;background-color:#fdf8f4;border:1px solid #eadcd2;border-radius:8px;">
                                        <tr>
                                            <td style="padding:14px 16px;font-size:12.5px;line-height:1.55;color:#5c453c;word-break:break-all;">
                                                If the button does not work, copy and paste this link into your browser:<br>
                                                <a href="{$safeUrl}" style="color:#842e2b;text-decoration:underline;">{$safeUrl}</a>
                                            </td>
                                        </tr>
                                    </table>

                                    <p style="margin:0;font-size:12.5px;line-height:1.6;color:#786454;">
                                        If you did not request this, you can safely ignore this email. Your account and password remain unchanged.
                                    </p>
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

        $textBody = $plainIntro . $resetUrl . "\n\n"
            . "If you did not request this, you can safely ignore this email. Your account remains secure.\n\n"
            . "Sri Krishna Vrindavana, Houston\n"
            . "10251 Synott Rd, Sugar Land, TX 77498\n";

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

                $encryption = strtolower(trim((string) ($this->mailConfig['encryption'] ?? $_ENV['SMTP_ENCRYPTION'] ?? 'tls')));
                if ($encryption === 'ssl') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                } elseif ($encryption === 'tls') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                }
            } else {
                // Use Bluehost local mail/sendmail transport when SMTP credentials are blank
                $mail->isMail();
            }

            $mail->setFrom($fromAddress, $fromName);
            $mail->Sender = $fromAddress;
            $mail->addReplyTo($replyToAddress, $replyToName);
            $mail->addAddress($toEmail, $displayFirst);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody;

            return $mail->send();
        } catch (\Throwable $e) {
            Security::logError('MailService password reset email failed', $e);
            return false;
        }
    }
}