<?php
declare(strict_types=1);

// Minimális SMTP-kliens: csak akkor küld, ha SMTP_HOST be van állítva.
// env: SMTP_HOST, SMTP_PORT (587), SMTP_USER, SMTP_PASS, SMTP_FROM,
//      SMTP_SECURE (tls|none), NOTIFY_EMAIL (címzett)

function notify_mail(string $subject, string $body): void
{
    $host = getenv('SMTP_HOST');
    if (!$host) {
        return;
    }
    try {
        smtp_send(
            $host,
            (int) (getenv('SMTP_PORT') ?: 587),
            getenv('SMTP_USER') ?: '',
            getenv('SMTP_PASS') ?: '',
            getenv('SMTP_FROM') ?: (getenv('SMTP_USER') ?: 'noreply@localhost'),
            getenv('NOTIFY_EMAIL') ?: 'fordautobonto@gmail.com',
            getenv('SMTP_SECURE') ?: 'tls',
            $subject,
            $body
        );
    } catch (Throwable $e) {
        error_log('SMTP hiba: ' . $e->getMessage());
    }
}

function smtp_send(string $host, int $port, string $user, string $pass, string $from, string $to, string $secure, string $subject, string $body): void
{
    $fp = @fsockopen(($secure === 'ssl' ? 'ssl://' : '') . $host, $port, $errno, $errstr, 10);
    if (!$fp) {
        throw new RuntimeException("kapcsolódás sikertelen: $errstr");
    }
    stream_set_timeout($fp, 10);
    $rd = function () use ($fp): string {
        $buf = '';
        while (($line = fgets($fp, 512)) !== false) {
            $buf .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $buf;
    };
    $cmd = function (string $c, string $expect) use ($fp, $rd): void {
        fwrite($fp, $c . "\r\n");
        $r = $rd();
        if (!str_starts_with($r, $expect)) {
            throw new RuntimeException("SMTP: '$c' → $r");
        }
    };

    $rd();
    $me = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) ($_SERVER['SERVER_NAME'] ?? 'fordbonto')) ?: 'fordbonto';
    $cmd("EHLO $me", '250');
    if ($secure === 'tls') {
        $cmd('STARTTLS', '220');
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new RuntimeException('STARTTLS sikertelen');
        }
        $cmd("EHLO $me", '250');
    }
    if ($user !== '') {
        $cmd('AUTH LOGIN', '334');
        $cmd(base64_encode($user), '334');
        $cmd(base64_encode($pass), '235');
    }
    $cmd("MAIL FROM:<$from>", '250');
    $cmd("RCPT TO:<$to>", '250');
    $cmd('DATA', '354');
    $data = implode("\r\n", [
        'From: ' . $from,
        'To: ' . $to,
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'Date: ' . date(DATE_RFC2822),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        chunk_split(base64_encode($body), 76, "\r\n"),
    ]);
    // pont-escape + lezáró pont
    $data = preg_replace('/^\./m', '..', $data);
    $cmd($data . '.', '250');
    $cmd('QUIT', '221');
    fclose($fp);
}
