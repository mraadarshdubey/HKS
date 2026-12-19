<?php
/**
 * Leads viewer — every contact-form / newsletter submission stored by contact.php & subscribe.php.
 * Protected by HTTP Basic auth; credentials live in /etc/hks-admin.php (outside the web root):
 *   <?php return ['user' => 'kiran', 'hash' => '<password_hash() output>'];
 */
date_default_timezone_set('Asia/Kolkata');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'");

$auth = is_readable('/etc/hks-admin.php') ? include '/etc/hks-admin.php' : null;
$user = $_SERVER['PHP_AUTH_USER'] ?? null;
$pass = $_SERVER['PHP_AUTH_PW'] ?? null;
if ($user === null && !empty($_SERVER['HTTP_AUTHORIZATION']) && stripos($_SERVER['HTTP_AUTHORIZATION'], 'basic ') === 0) {
    $pair = explode(':', (string)base64_decode(substr($_SERVER['HTTP_AUTHORIZATION'], 6)), 2);
    if (count($pair) === 2) { [$user, $pass] = $pair; }
}
if (!is_array($auth) || $user === null || !hash_equals((string)$auth['user'], (string)$user) || !password_verify((string)$pass, (string)$auth['hash'])) {
    usleep(400000);
    header('WWW-Authenticate: Basic realm="HKS Leads", charset="UTF-8"');
    http_response_code(401);
    exit('Authentication required.');
}

function load_jsonl($file) {
    $rows = [];
    if (is_readable($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
            $r = json_decode($l, true);
            if (is_array($r)) { $rows[] = $r; }
        }
    }
    return array_reverse($rows);
}
$dir = '/var/lib/hks-leads';
$contacts = load_jsonl("$dir/contact.jsonl");
$subs     = load_jsonl("$dir/subscribe.jsonl");

if (($_GET['export'] ?? '') === 'contacts' || ($_GET['export'] ?? '') === 'subscribers') {
    $isC = $_GET['export'] === 'contacts';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="hks-' . $_GET['export'] . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $cols = $isC ? ['ts', 'name', 'email', 'phone', 'institute', 'revenue', 'message'] : ['ts', 'email'];
    fputcsv($out, $cols);
    foreach ($isC ? $contacts : $subs as $r) {
        // Prefix cells that Excel/Sheets would treat as formulas (CSV injection guard)
        fputcsv($out, array_map(function ($c) use ($r) {
            $v = (string)($r[$c] ?? '');
            return ($v !== '' && strpos('=+-@', $v[0]) !== false) ? "'" . $v : $v;
        }, $cols));
    }
    exit;
}
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$d = fn($ts) => $ts ? date('d M Y, h:i A', strtotime($ts)) : '';
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Leads — hellokiransheth.in</title>
<style>
body{margin:0;background:#0a0a0a;color:#d1d5db;font:14px/1.5 -apple-system,Segoe UI,Roboto,Arial,sans-serif}
.wrap{max-width:1200px;margin:0 auto;padding:28px 20px}
h1{color:#fff;font-size:22px;margin:0 0 4px}h2{color:#cf9d45;font-size:16px;margin:32px 0 10px;display:flex;gap:12px;align-items:center}
a.btn{font-size:12px;color:#000;background:#cf9d45;padding:4px 10px;border-radius:6px;text-decoration:none;font-weight:700}
.muted{color:#6b7280}table{width:100%;border-collapse:collapse;background:#111;border:1px solid #222;border-radius:10px;overflow:hidden}
th,td{padding:10px 12px;border-bottom:1px solid #1f1f1f;text-align:left;vertical-align:top}th{color:#9ca3af;font-size:11px;text-transform:uppercase;letter-spacing:.08em;background:#151515}
td.msg{white-space:pre-wrap;max-width:420px}td a{color:#cf9d45}.empty{padding:18px;background:#111;border:1px solid #222;border-radius:10px}
@media(max-width:760px){table,thead,tbody,tr,td{display:block}thead{display:none}td{border:0;padding:4px 12px}tr{border-bottom:1px solid #222;padding:8px 0}}
</style></head><body><div class="wrap">
<h1>Website leads</h1><div class="muted"><?= count($contacts) ?> contact inquiries · <?= count($subs) ?> newsletter subscribers</div>

<h2>Contact inquiries <?php if ($contacts): ?><a class="btn" href="?export=contacts">Download CSV</a><?php endif; ?></h2>
<?php if (!$contacts): ?><div class="empty muted">No inquiries yet.</div><?php else: ?>
<table><thead><tr><th>Date</th><th>Name</th><th>Email / WhatsApp</th><th>Institute · Revenue</th><th>Message</th></tr></thead><tbody>
<?php foreach ($contacts as $r): ?><tr>
<td><?= $e($d($r['ts'] ?? '')) ?></td>
<td><?= $e($r['name'] ?? '') ?></td>
<td><a href="mailto:<?= $e($r['email'] ?? '') ?>"><?= $e($r['email'] ?? '') ?></a><br><a href="https://wa.me/<?= $e(preg_replace('/\D/', '', $r['phone'] ?? '')) ?>"><?= $e($r['phone'] ?? '') ?></a></td>
<td><?= $e($r['institute'] ?? '') ?><br><span class="muted"><?= $e($r['revenue'] ?? '') ?></span></td>
<td class="msg"><?= $e($r['message'] ?? '') ?></td>
</tr><?php endforeach; ?></tbody></table><?php endif; ?>

<h2>Newsletter subscribers <?php if ($subs): ?><a class="btn" href="?export=subscribers">Download CSV</a><?php endif; ?></h2>
<?php if (!$subs): ?><div class="empty muted">No subscribers yet.</div><?php else: ?>
<table><thead><tr><th>Date</th><th>Email</th></tr></thead><tbody>
<?php foreach ($subs as $r): ?><tr><td><?= $e($d($r['ts'] ?? '')) ?></td><td><a href="mailto:<?= $e($r['email'] ?? '') ?>"><?= $e($r['email'] ?? '') ?></a></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>
</div></body></html>
