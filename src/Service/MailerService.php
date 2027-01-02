<?php

declare(strict_types=1);

namespace App\Service;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Serwis wysyłki wiadomości e-mail przez SMTP (lokalnie Mailpit, na produkcji zewnętrzne SMTP).
 */
final class MailerService
{
    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private string $encryption;
    private string $fromAddress;
    private string $fromName;
    private string $appUrl;

    public function __construct()
    {
        $this->host = $this->readEnv('MAIL_HOST', 'mailpit');
        $rawPort = $this->readEnv('MAIL_PORT', '1025');
        $this->port = ctype_digit($rawPort) ? (int) $rawPort : 1025;
        $this->username = $this->readEnv('MAIL_USERNAME', '');
        $this->password = $this->readEnv('MAIL_PASSWORD', '');
        $this->encryption = strtolower($this->readEnv('MAIL_ENCRYPTION', ''));
        $this->fromAddress = $this->readEnv('MAIL_FROM_ADDRESS', 'no-reply@dogrywka.pl');
        $this->fromName = $this->readEnv('MAIL_FROM_NAME', 'DoGrywka');
        $this->appUrl = rtrim($this->readEnv('APP_URL', 'http://localhost:8080'), '/');
    }

    public function getAppUrl(): string
    {
        return $this->appUrl;
    }

    public function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody,
    ): bool {
        $recipient = trim($toEmail);
        if ($recipient === '' || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->Host = $this->host;
            $mail->Port = $this->port;
            $mail->Timeout = 8;

            if ($this->username !== '' || $this->password !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = $this->username;
                $mail->Password = $this->password;
            } else {
                $mail->SMTPAuth = false;
                $mail->SMTPAutoTLS = false;
            }

            if ($this->encryption === 'tls' || $this->encryption === 'starttls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($this->encryption === 'ssl' || $this->encryption === 'smtps') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = '';
            }

            $mail->setFrom($this->fromAddress, $this->fromName);
            $mail->addAddress($recipient, trim($toName));

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody;

            $mail->send();

            return true;
        } catch (\Throwable $exception) {
            error_log(sprintf(
                '[DOGRYWKA_MAIL_ERROR] to="%s" subject="%s" error="%s"',
                $recipient,
                $subject,
                $exception->getMessage(),
            ));

            return false;
        }
    }

    public function sendWelcomeEmail(string $toEmail, string $nickname): bool
    {
        $safeNick = htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8');
        $loginUrl = $this->appUrl . '/login';
        $safeLoginUrl = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');

        $htmlContent = <<<HTML
            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                Siema <strong>{$safeNick}</strong>! Twoje konto w aplikacji <strong>DoGrywka</strong> zostało utworzone.
            </p>
            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                Na start wrzuciliśmy na Twoją Ścianę Sław powitalną odznakę <strong>Vlepka #01 — Stały Bywalec</strong>.
                Możesz już przeglądać aktywne ustawki w okolicy, dołączać do składów i organizować własne zbiórki na orlikach.
            </p>
            <p style="margin:24px 0;">
                <a href="{$safeLoginUrl}" style="display:inline-block;background:#ff2a5f;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:8px;">
                    Zaloguj się i wejdź do Bazy →
                </a>
            </p>
        HTML;

        $htmlBody = $this->wrapHtmlTemplate(
            heading: 'Witamy na boisku, ' . $nickname . '!',
            contentHtml: $htmlContent,
            footerNote: 'Wiadomość została wysłana automatycznie po rejestracji w DoGrywce.',
        );

        $textBody = "Siema {$nickname}!\n\n"
            . "Twoje konto w aplikacji DoGrywka zostało utworzone.\n"
            . "Na start otrzymałeś powitalną vlepkę #01 — Stały Bywalec.\n\n"
            . "Zaloguj się tutaj: {$loginUrl}\n\n"
            . "Do zobaczenia na boisku!\nDoGrywka";

        return $this->send(
            toEmail: $toEmail,
            toName: $nickname,
            subject: 'DoGrywka — Witamy na rejonie! (Vlepka #01 odblokowana)',
            htmlBody: $htmlBody,
            textBody: $textBody,
        );
    }

    public function sendPasswordResetEmail(
        string $toEmail,
        string $nickname,
        string $rawToken,
        int $ttlMinutes = 30,
    ): bool {
        $safeNick = htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8');
        $resetUrl = $this->appUrl . '/reset-password?token=' . rawurlencode($rawToken);
        $safeResetUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

        $htmlContent = <<<HTML
            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                Cześć <strong>{$safeNick}</strong>, otrzymaliśmy prośbę o zresetowanie hasła do Twojego konta w <strong>DoGrywce</strong>.
            </p>
            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                Kliknij przycisk poniżej, aby ustawić nowe hasło. Link jest jednorazowy i wygaśnie za <strong>{$ttlMinutes} minut</strong>.
            </p>
            <p style="margin:24px 0;">
                <a href="{$safeResetUrl}" style="display:inline-block;background:#ff2a5f;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:8px;">
                    Ustaw nowe hasło →
                </a>
            </p>
            <p style="margin:0;font-size:13px;line-height:1.5;color:#9ca3af;">
                Jeśli to nie Ty wysłałeś prośbę o reset, po prostu zignoruj tę wiadomość — Twoje obecne hasło pozostanie bez zmian.
            </p>
        HTML;

        $htmlBody = $this->wrapHtmlTemplate(
            heading: 'Reset hasła do konta',
            contentHtml: $htmlContent,
            footerNote: 'Jednorazowy link resetujący ważny ' . $ttlMinutes . ' min.',
        );

        $textBody = "Cześć {$nickname},\n\n"
            . "Otrzymaliśmy prośbę o reset hasła do Twojego konta w DoGrywce.\n"
            . "Ustaw nowe hasło (link jednorazowy, ważny {$ttlMinutes} min):\n"
            . "{$resetUrl}\n\n"
            . "Jeśli to nie Ty prosiłeś o reset, zignoruj tę wiadomość.\n"
            . "DoGrywka";

        return $this->send(
            toEmail: $toEmail,
            toName: $nickname,
            subject: 'DoGrywka — Jednorazowy link do resetu hasła',
            htmlBody: $htmlBody,
            textBody: $textBody,
        );
    }

    public function sendTwoFactorCodeEmail(
        string $toEmail,
        string $nickname,
        string $code,
        int $ttlMinutes = 10,
    ): bool {
        $safeNick = htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8');
        $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');

        $htmlContent = <<<HTML
            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                Cześć <strong>{$safeNick}</strong>, wpisz poniższy jednorazowy kod weryfikacyjny, aby dokończyć logowanie do <strong>DoGrywki</strong>:
            </p>
            <div style="margin:22px 0;padding:18px 20px;background:#0f141e;border:1px dashed #ff2a5f;border-radius:10px;text-align:center;">
                <span style="display:inline-block;font-size:32px;font-weight:900;letter-spacing:10px;color:#ffffff;font-family:'Courier New',monospace;">
                    {$safeCode}
                </span>
            </div>
            <p style="margin:0 0 10px;font-size:14px;line-height:1.5;color:#d1d5db;">
                Kod jest jednorazowy i wygasa za <strong>{$ttlMinutes} minut</strong>.
            </p>
            <p style="margin:0;font-size:13px;line-height:1.5;color:#9ca3af;">
                Nigdy nikomu nie podawaj tego kodu. Jeśli to nie Ty próbowałeś się zalogować, zmień swoje hasło.
            </p>
        HTML;

        $htmlBody = $this->wrapHtmlTemplate(
            heading: 'Twój kod weryfikacyjny 2FA',
            contentHtml: $htmlContent,
            footerNote: 'Jednorazowy kod logowania dwuetapowego ważny ' . $ttlMinutes . ' min.',
        );

        $textBody = "Cześć {$nickname},\n\n"
            . "Twój jednorazowy kod weryfikacyjny 2FA do DoGrywki: {$code}\n"
            . "Kod wygasa za {$ttlMinutes} minut.\n\n"
            . "Jeśli to nie Ty próbowałeś się zalogować, zignoruj tę wiadomość i zmień hasło.\n"
            . "DoGrywka";

        return $this->send(
            toEmail: $toEmail,
            toName: $nickname,
            subject: 'DoGrywka — Twój kod weryfikacyjny 2FA: ' . $code,
            htmlBody: $htmlBody,
            textBody: $textBody,
        );
    }

    public function sendMatchReminderEmail(
        string $toEmail,
        string $nickname,
        int $gameId,
        string $gameTitle,
        string $startsAtLabel,
        string $locationLabel,
        int $costPerPerson,
        bool $isPaid,
    ): bool {
        $safeNick = htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars($gameTitle, ENT_QUOTES, 'UTF-8');
        $safeStart = htmlspecialchars($startsAtLabel, ENT_QUOTES, 'UTF-8');
        $safeLocation = htmlspecialchars($locationLabel, ENT_QUOTES, 'UTF-8');
        $lockerUrl = $this->appUrl . '/locker-room?game=' . $gameId;
        $safeLockerUrl = htmlspecialchars($lockerUrl, ENT_QUOTES, 'UTF-8');

        if ($costPerPerson <= 0) {
            $paymentLineHtml = 'Zrzutka: <strong>0 PLN (obiekt bezpłatny)</strong>.';
            $paymentLineText = 'Zrzutka: 0 PLN (obiekt bezpłatny).';
        } elseif ($isPaid) {
            $paymentLineHtml = 'Zrzutka (' . $costPerPerson . ' PLN): <strong style="color:#10b981;">OPŁACONA ✔</strong>.';
            $paymentLineText = 'Zrzutka (' . $costPerPerson . ' PLN): OPŁACONA.';
        } else {
            $paymentLineHtml = 'Zrzutka (' . $costPerPerson . ' PLN): <strong style="color:#f59e0b;">DO ROZLICZENIA (sprawdź BLIK w Szatni)</strong>.';
            $paymentLineText = 'Zrzutka (' . $costPerPerson . ' PLN): DO ROZLICZENIA (sprawdź numer BLIK w Szatni).';
        }

        $htmlContent = <<<HTML
            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                Siema <strong>{$safeNick}</strong>! Przypominamy, że wkrótce zaczyna się Twoja ustawka:
            </p>
            <div style="margin:18px 0;padding:16px 18px;background:#0f141e;border:1px solid #2b364d;border-radius:10px;">
                <p style="margin:0 0 6px;font-size:16px;font-weight:700;color:#ffffff;">{$safeTitle}</p>
                <p style="margin:0 0 4px;font-size:14px;color:#d1d5db;">🕒 Start: <strong>{$safeStart}</strong></p>
                <p style="margin:0 0 4px;font-size:14px;color:#d1d5db;">📍 Miejsce: <strong>{$safeLocation}</strong></p>
                <p style="margin:0;font-size:14px;color:#d1d5db;">💰 {$paymentLineHtml}</p>
            </div>
            <p style="margin:0 0 14px;font-size:14px;line-height:1.5;color:#d1d5db;">
                Bądź na miejscu 10 minut przed gwizdkiem. Jeśli nie możesz przyjść, wypisz się wcześniej, żeby osoba z ławki mogła wskoczyć na Twoje miejsce.
            </p>
            <p style="margin:22px 0;">
                <a href="{$safeLockerUrl}" style="display:inline-block;background:#ff2a5f;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:8px;">
                    Otwórz Szatnię ustawki →
                </a>
            </p>
        HTML;

        $htmlBody = $this->wrapHtmlTemplate(
            heading: 'Alarm meczowy — zbiórka już wkrótce!',
            contentHtml: $htmlContent,
            footerNote: 'Przypomnienie możesz wyłączyć w Ustawieniach (Alarm meczowy 2h przed).',
        );

        $textBody = "Siema {$nickname}!\n\n"
            . "Przypominamy o nadchodzącej ustawce: {$gameTitle}\n"
            . "Start: {$startsAtLabel}\n"
            . "Miejsce: {$locationLabel}\n"
            . "{$paymentLineText}\n\n"
            . "Szatnia ustawki: {$lockerUrl}\n\n"
            . "Do zobaczenia na boisku!\nDoGrywka";

        return $this->send(
            toEmail: $toEmail,
            toName: $nickname,
            subject: 'DoGrywka — Alarm meczowy: ' . $gameTitle,
            htmlBody: $htmlBody,
            textBody: $textBody,
        );
    }

    public function sendBlikReminderEmail(
        string $toEmail,
        string $nickname,
        int $gameId,
        string $gameTitle,
        int $costPerPerson,
        string $organizerNickname,
        string $organizerBlik,
    ): bool {
        $safeNick = htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars($gameTitle, ENT_QUOTES, 'UTF-8');
        $safeOrganizer = htmlspecialchars($organizerNickname, ENT_QUOTES, 'UTF-8');
        $safeBlik = htmlspecialchars($organizerBlik, ENT_QUOTES, 'UTF-8');
        $lockerUrl = $this->appUrl . '/locker-room?game=' . $gameId;
        $safeLockerUrl = htmlspecialchars($lockerUrl, ENT_QUOTES, 'UTF-8');

        $htmlContent = <<<HTML
            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
                Siema <strong>{$safeNick}</strong>! Organizator <strong>{$safeOrganizer}</strong> przypomina o rozliczeniu zrzutki na obiekt:
            </p>
            <div style="margin:18px 0;padding:16px 18px;background:#0f141e;border:1px solid #2b364d;border-radius:10px;">
                <p style="margin:0 0 6px;font-size:16px;font-weight:700;color:#ffffff;">{$safeTitle}</p>
                <p style="margin:0 0 4px;font-size:14px;color:#d1d5db;">💰 Kwota zrzutki: <strong style="color:#f59e0b;">{$costPerPerson} PLN</strong></p>
                <p style="margin:0;font-size:14px;color:#d1d5db;">📱 Numer BLIK organizatora: <strong style="color:#ffffff;">{$safeBlik}</strong></p>
            </div>
            <p style="margin:0 0 14px;font-size:14px;line-height:1.5;color:#d1d5db;">
                Po wykonaniu przelewu organizator potwierdzi Twoją wpłatę w Szatni.
            </p>
            <p style="margin:22px 0;">
                <a href="{$safeLockerUrl}" style="display:inline-block;background:#ff2a5f;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:8px;">
                    Otwórz Szatnię ustawki →
                </a>
            </p>
        HTML;

        $htmlBody = $this->wrapHtmlTemplate(
            heading: 'Przypomnienie o zrzutce BLIK (' . $costPerPerson . ' PLN)',
            contentHtml: $htmlContent,
            footerNote: 'Przypomnienia o zrzutkach BLIK możesz wyłączyć w Ustawieniach konta.',
        );

        $textBody = "Siema {$nickname}!\n\n"
            . "Organizator {$organizerNickname} przypomina o rozliczeniu zrzutki za ustawkę: {$gameTitle}.\n"
            . "Kwota: {$costPerPerson} PLN\n"
            . "Numer BLIK: {$organizerBlik}\n\n"
            . "Otwórz Szatnię: {$lockerUrl}\n\n"
            . "DoGrywka";

        return $this->send(
            toEmail: $toEmail,
            toName: $nickname,
            subject: 'DoGrywka — Przypomnienie o zrzutce BLIK (' . $costPerPerson . ' PLN): ' . $gameTitle,
            htmlBody: $htmlBody,
            textBody: $textBody,
        );
    }

    public function wrapHtmlTemplate(string $heading, string $contentHtml, string $footerNote = ''): string
    {
        $safeHeading = htmlspecialchars($heading, ENT_QUOTES, 'UTF-8');
        $safeFooter = htmlspecialchars(
            $footerNote !== '' ? $footerNote : 'DoGrywka — organizacja lokalnych ustawek sportowych.',
            ENT_QUOTES,
            'UTF-8',
        );

        return <<<HTML
        <!doctype html>
        <html lang="pl">
        <head><meta charset="UTF-8"></head>
        <body style="margin:0;padding:24px;background:#0f141e;color:#f3f4f6;font-family:Arial,Helvetica,sans-serif;">
            <div style="max-width:560px;margin:0 auto;background:#171e2c;border:1px solid #2b364d;border-radius:12px;overflow:hidden;">
                <div style="padding:18px 24px;background:#111827;border-bottom:2px solid #ff2a5f;">
                    <strong style="font-size:20px;letter-spacing:1.5px;color:#ff2a5f;">DOGRYWKA</strong>
                </div>
                <div style="padding:24px;color:#e5e7eb;">
                    <h1 style="margin:0 0 16px;font-size:20px;color:#ffffff;">{$safeHeading}</h1>
                    {$contentHtml}
                </div>
                <div style="padding:14px 24px;background:#111827;border-top:1px solid #2b364d;font-size:12px;color:#9ca3af;">
                    {$safeFooter}
                </div>
            </div>
        </body>
        </html>
        HTML;
    }

    private function readEnv(string $name, string $default): string
    {
        $value = getenv($name);
        if ($value === false) {
            return $default;
        }

        return trim($value);
    }
}
