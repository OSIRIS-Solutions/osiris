<?php
// Exercise the real front-controller safety net in isolated processes, with no database.
if (isset($argv[1])) {
    define('BASEPATH', dirname(__DIR__));
    define('ROOTPATH', '/osiris');
    function e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
    require BASEPATH . '/php/RequestError.php';
    $_SERVER['REQUEST_METHOD'] = $argv[1] === 'post' ? 'POST' : 'GET';
    $_SERVER['REQUEST_URI'] = in_array($argv[1], ['json', 'dev-json'], true) ? '/osiris/api/test' : '/osiris/proposals/view/test';
    $_GET['lang'] = 'de';
    if ($argv[1] === 'fragment') $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    ini_set('display_errors', str_starts_with($argv[1], 'dev-') ? '1' : '0');
    $source = file_get_contents(BASEPATH . '/index.php');
    $start = strpos($source, '$requestBufferLevel =');
    $end = strpos($source, 'include_once BASEPATH . "/php/Route.php";', $start);
    eval(substr($source, $start, $end - $start));
    register_shutdown_function(fn() => fwrite(STDERR, 'HTTP STATUS ' . http_response_code()));
    if ($argv[1] === 'success') { echo 'Normal response'; exit; }
    if ($argv[1] === 'started') { echo '<nav style="display:flex">Already sent navigation'; ob_flush(); flush(); }
    echo '<div>Incomplete page';
    ob_start(); echo 'Partial nested output';
    throw new RuntimeException('Private technical information <script>alert(1)</script>.');
}
$checks = 0;
function check($condition, $message) {
    global $checks; $checks++;
    if (!$condition) throw new RuntimeException($message);
}
foreach (['html', 'post', 'json', 'fragment', 'success', 'dev-html', 'dev-json', 'started'] as $mode) {
    $process = proc_open([PHP_BINARY, __FILE__, $mode], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $log = stream_get_contents($pipes[2]); fclose($pipes[2]); proc_close($process);
    if ($mode === 'success') {
        check($output === 'Normal response', 'Successful requests retain their original response.'); continue;
    }
    if (str_starts_with($mode, 'dev-')) {
        check(str_contains($output, 'Private technical') && str_contains($log, 'HTTP STATUS 500'), "$mode exposes useful diagnostics without losing the error response.");
        check(!str_contains($output, 'Incomplete page'), "$mode removes the incomplete output.");
        if ($mode === 'dev-json') {
            $response = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
            check($response['debug']['type'] === 'RuntimeException' && isset($response['debug']['file'], $response['debug']['line'], $response['debug']['trace']), 'Development APIs expose structured diagnostics.');
        } else {
            check(str_contains($output, '&lt;script&gt;') && !str_contains($output, '<script>') && str_contains($output, '</html>'), 'Development pages escape technical details and render completely.');
        }
        continue;
    }
    if ($mode === 'started') {
        check(str_contains($output, 'request-error-dialog') && str_contains($output, 'dialog.showModal()') && str_contains($output, 'display:block'), 'Already transmitted layouts receive an independent error dialog with a block layout.');
        check(!str_contains($output, 'Private technical'), 'The recovery dialog also hides production diagnostics.');
        continue;
    }
    check(!str_contains($output, 'Private technical') && !str_contains($output, 'Incomplete page') && !str_contains($output, 'Partial nested'), "$mode discards partial output and hides internal details.");
    check(str_contains($log, 'Private technical') && str_contains($log, 'HTTP STATUS 500'), "$mode logs the cause and returns HTTP 500 in production mode.");
    if ($mode === 'json') {
        $response = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        check($response['status'] === 'error' && !isset($response['debug']) && !empty($response['reference']) && str_contains($response['msg'], 'Administration'), 'APIs receive valid JSON with an actionable message and reference.');
    } else {
        check(str_contains($output, 'role="alert"') && str_contains($output, '/osiris/'), "$mode provides a visible warning and navigation.");
        check($mode === 'fragment' ? !str_contains($output, '<!doctype') : str_contains($output, '</html>'), "$mode uses the appropriate complete-page or fragment format.");
        if ($mode === 'post') check(str_contains($output, 'bereits gespeichert'), 'Failed writes warn users to check before resubmitting.');
    }
}
echo "Request error checks passed ($checks checks).\n";
