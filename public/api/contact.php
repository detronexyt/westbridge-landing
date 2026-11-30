<?php
// Enquiry form handler. Receives the form from the homepage and e-mails it to the deal inbox.
// Settings (recipient, sender) live in config.php in the private folder outside the web root,
// see deploy/westbridge-private/config.example.php.
// Spam protection: honeypot field, minimum fill time, per-IP rate limit, header-injection safe.

date_default_timezone_set('Europe/Warsaw');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function out(int $code, array $body): void {
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(405, ['ok' => false, 'error' => 'method']);

// Private folder: same rule as the LinkedIn integration
// Outside the web root if possible, otherwise inside it (blocked by .htaccess)
$priv = getenv('WBF_PRIVATE_DIR') ? rtrim(getenv('WBF_PRIVATE_DIR'), '/') : dirname(__DIR__, 2) . '/westbridge-private';
if (!getenv('WBF_PRIVATE_DIR') && !is_dir($priv)) $priv = dirname(__DIR__) . '/westbridge-private';
$cfgFile = $priv . '/config.php';
if (!is_file($cfgFile)) { error_log('[contact] missing ' . $cfgFile); out(500, ['ok' => false, 'error' => 'config']); }
$cfg = require $cfgFile;
// contact_to: one address or several separated by commas
$toList = array_values(array_filter(array_map('trim', explode(',', (string) ($cfg['contact_to'] ?? '')))));
$to   = implode(', ', $toList);
$from = (string) ($cfg['contact_from'] ?? '');
$toOk = $toList && count(array_filter($toList, fn($a) => filter_var($a, FILTER_VALIDATE_EMAIL))) === count($toList);
if (!$toOk || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
    error_log('[contact] contact_to / contact_from not set'); out(500, ['ok' => false, 'error' => 'config']);
}

$f = function (string $k, int $max): string {
    $v = trim((string) ($_POST[$k] ?? ''));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max);
};
$oneLine = fn(string $s): string => trim(preg_replace('/[\r\n]+/', ' ', $s) ?? '');

// 1. Honeypot: real people never see or fill this field. Pretend success to bots.
if ($f('website', 200) !== '') out(200, ['ok' => true]);

// 2. Time trap: the page writes the load time into "t". Under 3 s or older than 1 day = bot or stale form.
$t = (int) ($_POST['t'] ?? 0);
$age = time() - intdiv($t, 1000);
if ($t <= 0 || $age < 3 || $age > 86400) out(200, ['ok' => true]);

// 3. Validation
$name    = $oneLine($f('name', 120));
$company = $oneLine($f('company', 160));
$email   = $oneLine($f('email', 200));
$phone   = $oneLine($f('phone', 40));
$message = $f('message', 5000);
$lang    = $f('lang', 2) === 'en' ? 'en' : 'pl';
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) out(422, ['ok' => false, 'error' => 'invalid']);
// too many links in a message is almost always spam
if (preg_match_all('~https?://~i', $message) > 3) out(200, ['ok' => true]);

// 4. Rate limit: at most 5 enquiries per IP per hour
$ip = $_SERVER['REMOTE_ADDR'] ?? '0';
$rlFile = $priv . '/contact-rate.json';
$rl = is_file($rlFile) ? (json_decode((string) file_get_contents($rlFile), true) ?: []) : [];
$now = time();
foreach ($rl as $k => $hits) { $rl[$k] = array_values(array_filter($hits, fn($h) => $h > $now - 3600)); if (!$rl[$k]) unset($rl[$k]); }
$key = hash('sha256', $ip . '|wbf');   // no raw IPs stored
if (count($rl[$key] ?? []) >= 5) out(429, ['ok' => false, 'error' => 'rate']);
$rl[$key][] = $now;
@file_put_contents($rlFile, json_encode($rl), LOCK_EX);

// 5. Send
$enc = fn(string $s): string => '=?UTF-8?B?' . base64_encode($s) . '?=';
$subject = 'Zapytanie ze strony: ' . $name . ($company !== '' ? ' (' . $company . ')' : '');
$body = "Nowe zapytanie z formularza na stronie Westbridge Finance\n\n"
      . "Imię i nazwisko: $name\n"
      . "Firma: " . ($company ?: '-') . "\n"
      . "E-mail: $email\n"
      . "Telefon: " . ($phone ?: '-') . "\n"
      . "Język strony: $lang\n\n"
      . "O projekcie:\n" . ($message ?: '-') . "\n\n"
      . "--\nWysłano " . date('Y-m-d H:i') . ". Odpowiedz na tę wiadomość, aby napisać bezpośrednio do nadawcy.\n";
$headers = [
    'From: ' . $enc((string) ($cfg['contact_from_name'] ?? 'Westbridge Finance')) . " <$from>",
    'Reply-To: ' . $enc($name) . " <$email>",
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
];
if (!empty($cfg['contact_bcc']) && filter_var($cfg['contact_bcc'], FILTER_VALIDATE_EMAIL)) $headers[] = 'Bcc: ' . $cfg['contact_bcc'];

$sent = mail($to, $enc($subject), $body, implode("\r\n", $headers), '-f' . $from);
if (!$sent) { error_log('[contact] mail() failed'); out(502, ['ok' => false, 'error' => 'send']); }
out(200, ['ok' => true]);
