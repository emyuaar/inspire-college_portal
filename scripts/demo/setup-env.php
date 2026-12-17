<?php
/*
 * Demo partner portal (17 Dec 2026): writes the two settings files the demo needs, from the live ones.
 *   ~/demo-portal/.env                      the demo portal (DEMO_MODE=true, demo databases, no mail, no keys)
 *   <live CRM folder>/.env.demo             read only by the CRM demo:* commands run with --env=demo
 * Before writing anything it checks that the demo database user can open the 3 demo databases, can READ the 3
 * live databases, and can NOT change them (only SELECT may be granted on live).
 *
 * Run from the demo portal folder:  php scripts/demo/setup-env.php
 */

$home = getenv('HOME') ?: posix_getpwuid(posix_getuid())['dir'];
$demoDir = realpath(__DIR__ . '/../..');
$livePortal = getenv('LIVE_PORTAL') ?: "$home/public_html/portal.inspirecollegeoflearning.com";
$liveCrm = getenv('LIVE_CRM') ?: "$home/public_html/crm.inspirecollegeoflearning.com";

function stop(string $m): void { fwrite(STDERR, "\nSTOPPED: $m\nNothing was written.\n"); exit(1); }
function ask(string $q, ?string $default = null, bool $secret = false): string {
    echo $q . ($default !== null ? " [$default]" : '') . ': ';
    if ($secret) { shell_exec('stty -echo'); }
    $a = trim((string) fgets(STDIN));
    if ($secret) { shell_exec('stty echo'); echo "\n"; }
    return $a === '' && $default !== null ? $default : $a;
}
/** KEY=value lines: replaces every existing KEY line, or adds one. */
function setEnv(string $env, string $key, string $value): string {
    $line = $key . '=' . (preg_match('/[\s#"\'$\\\\]/', $value) ? '"' . str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value) . '"' : $value);
    $count = 0;
    $env = preg_replace_callback('/^' . preg_quote($key, '/') . '=.*$/m', function () use ($line) { return $line; }, $env, -1, $count);
    return $count ? $env : rtrim($env) . "\n" . $line . "\n";
}
function liveDb(string $dir, string $connection): string {
    $cmd = [PHP_BINARY, 'artisan', 'tinker', '--execute=echo "DB=".config("database.connections.' . $connection . '.database");'];
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $dir);
    if (!is_resource($proc)) return '';
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    fclose($pipes[1]); fclose($pipes[2]); proc_close($proc);
    return preg_match('/DB=([^\s"]+)/', (string) $out, $m) ? $m[1] : '';
}

foreach ([$livePortal, $liveCrm] as $dir) {
    if (!is_file("$dir/.env")) stop("$dir/.env not found.");
}
if ($demoDir === realpath($livePortal)) stop('Run this from the demo portal folder, not the live portal.');

$src = ['crm' => liveDb($liveCrm, 'mysql'), 'portal' => liveDb($liveCrm, 'mysql_portal'), 'website' => liveDb($liveCrm, 'mysql_website')];
foreach ($src as $k => $v) if ($v === '') stop("Couldn't read the live $k database name from the CRM.");
echo "Live databases (read only for the demo): {$src['crm']}, {$src['portal']}, {$src['website']}\n\n";

$prefix = explode('_', $src['crm'])[0];
$db = [
    'crm' => ask('Demo CRM database', "{$prefix}_demo_crm"),
    'portal' => ask('Demo portal database', "{$prefix}_demo_portal"),
    'website' => ask('Demo website database', "{$prefix}_demo_website"),
];
$user = ask('Demo database user', "{$prefix}_demo");
$pass = ask('Demo database user password', null, true);
$partnerEmail = ask('Demo partner login email', 'demo.partner@inspirecollegeoflearning.com');
$partnerPass = ask('Choose the demo partner password (min 10 characters)', null, true);
$url = rtrim(ask('Demo portal address', 'https://demo-portal.inspirecollegeoflearning.com'), '/');

foreach ($db as $k => $name) {
    if (!str_contains(strtolower($name), 'demo')) stop("The demo $k database name must contain \"demo\".");
    if (in_array($name, $src, true)) stop("The demo $k database is a live database.");
}
if (strlen($partnerPass) < 10) stop('The demo partner password must be at least 10 characters.');

// Permission checks with the demo user itself.
try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname={$db['portal']};charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (Throwable $e) { stop("The demo user can't open {$db['portal']}: " . $e->getMessage()); }
foreach ($db as $name) {
    try { $pdo->query("CREATE TABLE `$name`.`demo_setup_check` (id int)"); $pdo->query("DROP TABLE `$name`.`demo_setup_check`"); }
    catch (Throwable $e) { stop("The demo user needs ALL PRIVILEGES on $name: " . $e->getMessage()); }
}
foreach ($src as $name) {
    try { $n = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = " . $pdo->quote($name))->fetchColumn(); }
    catch (Throwable $e) { $n = 0; }
    if (!$n) stop("The demo user can't read the live database $name. In cPanel add the user to it with SELECT only.");
}
$grants = implode("\n", $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN));
foreach (preg_split('/\n/', $grants) as $g) {
    if (preg_match('/ON \*\.\*/', $g) && preg_match('/\b(ALL PRIVILEGES|INSERT|UPDATE|DELETE|DROP|ALTER|CREATE)\b/', $g)) {
        stop("The demo user has write access to every database. Use a cPanel database user instead.\n  $g");
    }
}
foreach ($src as $name) {
    foreach (preg_split('/\n/', $grants) as $g) {
        $onLive = preg_match('/ON [`\'"]?' . preg_quote(str_replace('_', '\\_', $name), '/') . '[`\'"]?\./', $g) || preg_match('/ON [`\'"]?' . preg_quote($name, '/') . '[`\'"]?\./', $g);
        if ($onLive && preg_match('/\b(ALL PRIVILEGES|INSERT|UPDATE|DELETE|DROP|ALTER|CREATE)\b/', $g)) {
            stop("The demo user can change the live database $name. In cPanel give it SELECT only on live databases.\n  $g");
        }
    }
}
echo "Permission checks passed: demo databases writable, live databases read-only.\n";

$secretKeys = '/^(MS_[A-Z_]*|STRIPE_[A-Z_]*|SP_[A-Z_]*|MAILCHIMP_[A-Z_]*|CLARITY_API_TOKEN|ANTHROPIC_[A-Z_]*|OPENAI_[A-Z_]*|GOOGLE_[A-Z_]*|META_[A-Z_]*|AWS_[A-Z_]*|MAILGUN_[A-Z_]*|POSTMARK_[A-Z_]*)=/m';
$blank = function (string $env) use ($secretKeys): string {
    return preg_replace_callback($secretKeys, fn ($m) => $m[1] . '=', $env);
};
$common = [
    'MAIL_MAILER' => 'log', 'QUEUE_CONNECTION' => 'sync',
    'DEMO_MODE' => 'true', 'DEMO_SOURCE_CRM_DATABASE' => $src['crm'], 'DEMO_SOURCE_PORTAL_DATABASE' => $src['portal'],
    'DEMO_SOURCE_WEBSITE_DATABASE' => $src['website'], 'DEMO_PARTNER_EMAIL' => $partnerEmail,
];

// Demo portal .env
$p = $blank(file_get_contents("$livePortal/.env"));
foreach ($common + [
    'APP_URL' => $url, 'APP_DEBUG' => 'false', 'APP_KEY' => 'base64:' . base64_encode(random_bytes(32)),
    'DB_DATABASE' => $db['portal'], 'DB_USERNAME' => $user, 'DB_PASSWORD' => $pass,
    'DB_CRM_DATABASE' => $db['crm'], 'DB_CRM_USERNAME' => $user, 'DB_CRM_PASSWORD' => $pass,
    'DB_WEBSITE_DATABASE' => $db['website'], 'DB_WEBSITE_USERNAME' => $user, 'DB_WEBSITE_PASSWORD' => $pass,
    'SESSION_COOKIE' => 'icol_demo_portal_session', 'SESSION_DOMAIN' => 'null', 'CACHE_STORE' => 'file',
    'DEMO_PARTNER_PASSWORD' => $partnerPass,
] as $k => $v) { $p = setEnv($p, $k, $v); }

// CRM .env.demo
$c = $blank(file_get_contents("$liveCrm/.env"));
foreach ($common + [
    'DB_DATABASE' => $db['crm'], 'DB_USERNAME' => $user, 'DB_PASSWORD' => $pass,
    'DB_PORTAL_DATABASE' => $db['portal'], 'DB_PORTAL_USERNAME' => $user, 'DB_PORTAL_PASSWORD' => $pass,
    'DB_WEBSITE_DATABASE' => $db['website'], 'DB_WEBSITE_USERNAME' => $user, 'DB_WEBSITE_PASSWORD' => $pass,
    'CACHE_DRIVER' => 'array', 'CACHE_STORE' => 'array', 'LEARNER_PORTAL_URL' => $url, 'APP_DEBUG' => 'false',
] as $k => $v) { $c = setEnv($c, $k, $v); }
foreach (['DB_CRM_DATABASE' => $db['crm'], 'DB_CRM_USERNAME' => $user, 'DB_CRM_PASSWORD' => $pass] as $k => $v) {
    if (preg_match('/^' . $k . '=/m', $c)) $c = setEnv($c, $k, $v);
}

file_put_contents("$demoDir/.env", $p);
chmod("$demoDir/.env", 0600);
file_put_contents("$liveCrm/.env.demo", $c);
chmod("$liveCrm/.env.demo", 0600);
echo "Written: $demoDir/.env and $liveCrm/.env.demo\n";
