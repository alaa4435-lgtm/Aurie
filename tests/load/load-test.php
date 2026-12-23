<?php

/**
 * Load test (Phase 9): N learners at the same time log in, then open the dashboard, a guide page and the
 * workspace, and save code, for a number of rounds. Every step is sent by all learners at once (curl_multi),
 * so the server gets N requests at the same moment.
 *
 * No AI request and no email: the runner never calls a mentor or mail route, and the accounts are already verified.
 *
 *   php artisan aurie:load-users --count=100
 *   php tests/load/load-test.php --base=http://127.0.0.1:8000 --rounds=3
 *   php artisan aurie:load-users --delete
 *
 * See tests/load/README.md.
 */
$options = getopt('', ['base::', 'rounds::', 'users::', 'file::', 'timeout::']);
$base = rtrim($options['base'] ?? 'http://127.0.0.1:8000', '/');
$rounds = max(1, (int) ($options['rounds'] ?? 3));
$timeout = max(5, (int) ($options['timeout'] ?? 120));
$file = $options['file'] ?? __DIR__.'/users.json';

if (! extension_loaded('curl')) {
    fwrite(STDERR, "The PHP curl extension is needed.\n");
    exit(1);
}

if (! is_file($file)) {
    fwrite(STDERR, "No accounts file ({$file}). Run: php artisan aurie:load-users --count=100\n");
    exit(1);
}

$accounts = json_decode(file_get_contents($file), true);
$users = array_slice($accounts['users'], 0, (int) ($options['users'] ?? count($accounts['users'])));
$password = $accounts['password'];

/** @var array<string, list<array{ms: float, status: int}>> $results step => samples */
$results = [];

/**
 * One easy handle per learner, kept for the whole run so its cookies (session) stay with it.
 */
$handles = [];
foreach ($users as $i => $user) {
    $handle = curl_init();
    curl_setopt_array($handle, [
        CURLOPT_COOKIEFILE => '',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => $timeout,
        CURLOPT_USERAGENT => 'aurie-load-test',
    ]);
    $handles[$i] = $handle;
}

$tokens = [];

/**
 * Sends one request per learner, all at once, and records how long each took.
 *
 * @param  callable(int, array<string, string>): array{0: string, 1: string, 2: ?string, 3: list<string>}  $build  method, path, body, headers
 * @param  callable(int, string, int): bool  $ok  checks one answer
 * @return array<int, string> the body of each answer
 */
function wave(string $step, array $users, array $handles, string $base, callable $build, callable $ok, array &$results): array
{
    $multi = curl_multi_init();
    $started = [];

    foreach ($users as $i => $user) {
        [$method, $path, $body, $headers] = $build($i, $user);
        curl_setopt_array($handles[$i], [CURLOPT_URL => $base.$path, CURLOPT_HTTPHEADER => $headers]);
        if ($method === 'GET') {
            curl_setopt($handles[$i], CURLOPT_HTTPGET, true);
            curl_setopt($handles[$i], CURLOPT_CUSTOMREQUEST, null);
        } else {
            curl_setopt($handles[$i], CURLOPT_CUSTOMREQUEST, $method);
            curl_setopt($handles[$i], CURLOPT_POSTFIELDS, (string) $body);
        }
        curl_multi_add_handle($multi, $handles[$i]);
        $started[$i] = microtime(true);
    }

    $bodies = [];
    $running = 0;
    $begin = microtime(true);

    do {
        curl_multi_exec($multi, $running);
        curl_multi_select($multi, 0.05);

        while ($done = curl_multi_info_read($multi)) {
            $i = array_search($done['handle'], $handles, true);
            $status = (int) curl_getinfo($done['handle'], CURLINFO_RESPONSE_CODE);
            $body = (string) curl_multi_getcontent($done['handle']);
            $ms = curl_getinfo($done['handle'], CURLINFO_TOTAL_TIME) * 1000;
            $results[$step][] = ['ms' => $ms, 'status' => $ok($i, $body, $status) ? $status : -abs($status ?: 1)];
            $bodies[$i] = $body;
            curl_multi_remove_handle($multi, $done['handle']);
        }
    } while ($running > 0);

    curl_multi_close($multi);
    $results[$step.' (wall)'][] = ['ms' => (microtime(true) - $begin) * 1000, 'status' => 200];

    return $bodies;
}

function csrfToken(string $html): ?string
{
    return preg_match('/<meta name="csrf-token" content="([^"]+)"/', $html, $m) || preg_match('/name="_token" value="([^"]+)"/', $html, $m) ? $m[1] : null;
}

$runStart = microtime(true);
$get = fn (string $key) => fn (int $i, array $user) => ['GET', $user[$key], null, ['Accept: text/html']];
$isPage = fn (int $i, string $body, int $status) => $status === 200 && str_contains($body, '</html>');

printf("Load test: %d learners at the same time, %d rounds, against %s\n", count($users), $rounds, $base);

// Log in (once): the login page gives the CSRF token, then the form is sent
$pages = wave('Login page', $users, $handles, $base, fn () => ['GET', '/login', null, ['Accept: text/html']], $isPage, $results);
foreach ($pages as $i => $html) {
    $tokens[$i] = csrfToken($html);
}
wave('Log in', $users, $handles, $base, fn (int $i, array $user) => ['POST', '/login', http_build_query(['_token' => $tokens[$i], 'email' => $user['email'], 'password' => $password]), ['Accept: text/html', 'Content-Type: application/x-www-form-urlencoded']],
    fn (int $i, string $body, int $status) => $status === 302 && ! str_contains((string) curl_getinfo($GLOBALS['handles'][$i], CURLINFO_REDIRECT_URL), '/login'), $results);

foreach (range(1, $rounds) as $round) {
    wave('Dashboard', $users, $handles, $base, $get('dashboard'), $isPage, $results);
    wave('Guide page', $users, $handles, $base, $get('guide'), $isPage, $results);
    $pages = wave('Workspace', $users, $handles, $base, $get('workspace'), $isPage, $results);
    foreach ($pages as $i => $html) {
        $tokens[$i] = csrfToken($html) ?? $tokens[$i];
    }
    wave('Save code', $users, $handles, $base, fn (int $i) => ['PUT', $users[$i]['save'], json_encode([
        'html' => "<h1>Load test round {$round}</h1>\n<p>Learner {$i}</p>",
        'css' => 'h1 { color: purple; }',
        'js' => '',
    ]), ['Accept: application/json', 'Content-Type: application/json', 'X-CSRF-TOKEN: '.$tokens[$i], 'X-Requested-With: XMLHttpRequest']],
        fn (int $i, string $body, int $status) => $status === 200, $results);
}

$wall = microtime(true) - $runStart;

// Report
$percentile = function (array $values, float $p): float {
    sort($values);

    return $values[(int) min(count($values) - 1, max(0, ceil($p * count($values)) - 1))];
};

printf("\n%-12s %9s %8s %9s %9s %9s %9s\n", 'Step', 'Requests', 'Errors', 'p50 ms', 'p95 ms', 'Max ms', 'Wave ms');
$total = 0;
$errors = 0;
foreach ($results as $step => $samples) {
    if (str_ends_with($step, '(wall)')) {
        continue;
    }
    $times = array_column($samples, 'ms');
    $failed = count(array_filter($samples, fn (array $sample) => $sample['status'] < 0 || $sample['status'] === 0));
    $waves = array_column($results[$step.' (wall)'], 'ms');
    $total += count($samples);
    $errors += $failed;
    printf("%-12s %9d %8d %9.0f %9.0f %9.0f %9.0f\n", $step, count($samples), $failed, $percentile($times, .5), $percentile($times, .95), max($times), array_sum($waves) / count($waves));
}
printf("\n%d requests in %.1f s (%.1f requests/s), %d errors (%.1f%%).\n", $total, $wall, $total / $wall, $errors, 100 * $errors / max(1, $total));
echo "AI requests sent by this test: 0. Emails sent by this test: 0.\n";

exit($errors > 0 ? 1 : 0);
