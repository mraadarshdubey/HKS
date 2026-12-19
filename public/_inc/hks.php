<?php
/**
 * Shared helpers for contact.php / subscribe.php
 *  - every submission is stored server-side first (so no lead is ever lost),
 *  - per-IP rate limiting,
 *  - email delivery over authenticated SMTP when /etc/hks-smtp.php exists
 *    (falls back to PHP mail() only if a local sendmail binary is present).
 *
 * This directory is blocked from the web by the Caddy config.
 */

const HKS_DATA_DIR   = '/var/lib/hks-leads';
const HKS_SMTP_FILE  = '/etc/hks-smtp.php';   // returns ['host','port','secure','user','pass','from','from_name']
const HKS_RATE_MAX   = 5;                      // submissions ...
const HKS_RATE_WIN   = 600;                    // ... per 10 minutes per IP

function hks_json($code, array $payload) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit();
}

function hks_bootstrap() {
    header('Content-Type: application/json');
    header('X-Content-Type-Options: nosniff');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit(); }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        hks_json(405, ['success' => false, 'message' => 'Method not allowed.']);
    }
    $raw = file_get_contents('php://input', false, null, 0, 20000);
    $data = json_decode($raw ?: '', true);
    if (!is_array($data)) {
        hks_json(400, ['success' => false, 'message' => 'Invalid request.']);
    }
    // Honeypot (bots fill every field)
    if (!empty($data['website']) || !empty($data['company_url'])) {
        hks_json(200, ['success' => true, 'message' => 'Thank you!']);
    }
    return $data;
}

/** Trimmed, length-capped, single-line text (for names, subjects, headers). */
function hks_line($v, $max = 200) {
    $v = is_string($v) ? $v : '';
    $v = str_replace(["\r", "\n", "\0"], ' ', $v);
    return mb_substr(trim($v), 0, $max);
}

/** Trimmed, length-capped multi-line text. */
function hks_text($v, $max = 5000) {
    $v = is_string($v) ? str_replace("\0", '', $v) : '';
    return mb_substr(trim($v), 0, $max);
}

function hks_e($v) { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

function hks_client_ip() {
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function hks_rate_limit($bucket) {
    $dir = HKS_DATA_DIR . '/ratelimit';
    if (!is_dir($dir)) { @mkdir($dir, 0750, true); }
    $file = $dir . '/' . $bucket . '-' . sha1(hks_client_ip());
    $now = time();
    $hits = [];
    $fp = @fopen($file, 'c+');
    if (!$fp) { return; } // fail open — never block a real lead because of disk issues
    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    foreach (array_filter(explode("\n", (string)$raw)) as $t) {
        if ($now - (int)$t < HKS_RATE_WIN) { $hits[] = (int)$t; }
    }
    if (count($hits) >= HKS_RATE_MAX) {
        flock($fp, LOCK_UN); fclose($fp);
        hks_json(429, ['success' => false, 'message' => 'Too many submissions. Please try again in a few minutes.']);
    }
    $hits[] = $now;
    ftruncate($fp, 0); rewind($fp); fwrite($fp, implode("\n", $hits));
    flock($fp, LOCK_UN); fclose($fp);
}

/** Append one record to /var/lib/hks-leads/<type>.jsonl. Returns true on success. */
function hks_store($type, array $record) {
    if (!is_dir(HKS_DATA_DIR)) { @mkdir(HKS_DATA_DIR, 0750, true); }
    $record = ['ts' => date('c'), 'ip' => hks_client_ip(), 'ua' => hks_line($_SERVER['HTTP_USER_AGENT'] ?? '', 300)] + $record;
    $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    return @file_put_contents(HKS_DATA_DIR . '/' . $type . '.jsonl', $line, FILE_APPEND | LOCK_EX) !== false;
}

function hks_smtp_config() {
    static $cfg = null;
    if ($cfg === null) {
        $cfg = false;
        if (is_readable(HKS_SMTP_FILE)) {
            $c = include HKS_SMTP_FILE;
            if (is_array($c) && !empty($c['host']) && !empty($c['user']) && !empty($c['pass'])) { $cfg = $c; }
        }
    }
    return $cfg;
}

function hks_mime_header($s) { return '=?UTF-8?B?' . base64_encode($s) . '?='; }

/**
 * Send one HTML email. Returns true if accepted by the mail server.
 */
function hks_send_mail($to, $subject, $html, $replyTo = null, $fromName = 'Kiran Hajare') {
    $to = filter_var($to, FILTER_VALIDATE_EMAIL);
    if (!$to) { return false; }
    $subject = hks_line($subject, 250);
    $cfg = hks_smtp_config();

    if ($cfg) {
        try {
            return hks_smtp_send($cfg, $to, $subject, $html, $replyTo, $fromName);
        } catch (Throwable $e) {
            error_log('[hks-mail] SMTP failed: ' . $e->getMessage());
            return false;
        }
    }

    // No SMTP configured: only try mail() if a sendmail binary actually exists.
    $sendmail = ini_get('sendmail_path');
    $bin = $sendmail ? strtok($sendmail, ' ') : '';
    if (!$bin || !is_executable($bin)) { return false; }
    $headers  = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
    $headers .= 'From: ' . hks_mime_header($fromName) . " <noreply@hellokiransheth.in>\r\n";
    if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) { $headers .= "Reply-To: $replyTo\r\n"; }
    return @mail($to, hks_mime_header($subject), $html, $headers);
}

function hks_smtp_send(array $cfg, $to, $subject, $html, $replyTo, $fromName) {
    $host   = $cfg['host'];
    $port   = (int)($cfg['port'] ?? 465);
    $secure = $cfg['secure'] ?? ($port === 465 ? 'ssl' : 'tls');
    $from   = $cfg['from'] ?? $cfg['user'];
    $fromName = $fromName ?: ($cfg['from_name'] ?? 'Kiran Hajare');

    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . "$host:$port", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) { throw new RuntimeException("connect $host:$port: $errstr ($errno)"); }
    stream_set_timeout($fp, 20);

    $read = function () use ($fp) {
        $data = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') { break; }
        }
        return $data;
    };
    $cmd = function ($c, array $ok) use ($fp, $read) {
        if ($c !== null) { fwrite($fp, $c . "\r\n"); }
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) {
            $shown = ($c === null) ? 'greeting' : (stripos($c, 'AUTH') === 0 || strlen($c) > 60 ? 'AUTH' : $c);
            throw new RuntimeException("$shown -> " . trim($r));
        }
        return $r;
    };

    try {
        $cmd(null, [220]);
        $cmd('EHLO hellokiransheth.in', [250]);
        if ($secure === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('STARTTLS negotiation failed');
            }
            $cmd('EHLO hellokiransheth.in', [250]);
        }
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($cfg['user']), [334]);
        $cmd(base64_encode($cfg['pass']), [235]);
        $cmd("MAIL FROM:<$from>", [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);

        $domain = substr(strrchr($from, '@'), 1) ?: 'hellokiransheth.in';
        $h  = 'Date: ' . date('r') . "\r\n";
        $h .= 'From: ' . hks_mime_header($fromName) . " <$from>\r\n";
        $h .= "To: <$to>\r\n";
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) { $h .= "Reply-To: <$replyTo>\r\n"; }
        $h .= 'Subject: ' . hks_mime_header($subject) . "\r\n";
        $h .= 'Message-ID: <' . bin2hex(random_bytes(12)) . "@$domain>\r\n";
        $h .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
        fwrite($fp, $h . "\r\n" . chunk_split(base64_encode($html)) . "\r\n.\r\n");
        $cmd(null, [250]);
        @fwrite($fp, "QUIT\r\n");
        return true;
    } finally {
        fclose($fp);
    }
}
