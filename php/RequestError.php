<?php

require_once __DIR__ . '/Language.php';

/** Last resort for uncaught request errors; no database or application layout dependencies. */
function renderRequestError(Throwable $error): void
{
    $reference = uniqid('request-');
    error_log($reference . ': ' . $error);
    $showDetails = filter_var(ini_get('display_errors'), FILTER_VALIDATE_BOOLEAN);
    // Resolve from files: the failing request may itself concern settings or translations.
    $language = $_GET['lang'] ?? $_COOKIE['osiris-language'] ?? ($GLOBALS['USER']['lang'] ?? substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'en', 0, 2));
    if (!is_string($language) || !in_array($language, ['en', 'de'], true)) $language = 'en';
    $translations = new Language(BASEPATH . '/lang');
    $text = fn(string $key) => $translations->resolve($key, $language, 'en');
    $message = $text('error.request_failed');
    $help = $text('error.request_failed_help');
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $api = str_starts_with($path, ROOTPATH . '/api/')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    foreach (headers_list() as $header) {
        if (stripos($header, 'Content-Type:') === 0 && stripos($header, 'json') !== false) $api = true;
    }
    if (!headers_sent()) {
        header_remove('Location');
        header_remove('Content-Disposition');
        header_remove('Content-Length');
        http_response_code(500);
        header('Cache-Control: no-store');
        header('Content-Type: ' . ($api ? 'application/json' : 'text/html') . '; charset=utf-8');
    }
    if ($api) {
        $response = ['status' => 'error', 'error' => $message, 'msg' => $message . ' ' . $help, 'reference' => $reference];
        if ($showDetails) {
            $response['debug'] = [
                'type' => get_class($error), 'message' => $error->getMessage(),
                'file' => $error->getFile(), 'line' => $error->getLine(), 'trace' => $error->getTraceAsString(),
            ];
        }
        echo json_encode($response);
        return;
    }
    // A response that has already started can only receive an inline notice.
    $fragment = headers_sent() || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    if (!$fragment): ?>
        <!doctype html>
        <html lang="<?= e($language) ?>">

        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?= e($message) ?> · OSIRIS</title>
            <link rel="stylesheet" href="<?= ROOTPATH ?>/css/main.css">
        </head>

        <body>
            <main class="container w-800 h-full align-content-center">
            <?php endif; ?>
            <div class="alert danger without-icon" role="alert">
                <h1><?= e($message) ?></h1>
                <p><?= e($help) ?></p>
                <?php if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET'): ?>
                    <p><?= e($text('error.check_before_retrying')) ?></p>
                <?php endif; ?>
                <p><?= e($text('error.request_reference')) ?>: <code><?= e($reference) ?></code></p>
                <?php if ($showDetails): ?>
                    <details open style="min-width: 0; max-width: 100%;">
                        <summary>Technical details</summary>
                        <pre style="max-width: 100%; max-height: 60vh; overflow: auto; white-space: pre-wrap; overflow-wrap: anywhere;"><?= e((string) $error) ?></pre>
                    </details>
                <?php endif; ?>
                <hr />
                <button type="button" class="btn" onclick="window.history.back()"><?= e($text('navigation.go_back')) ?></button>
                <a class="btn danger" href="<?= ROOTPATH ?>/"><?= e($text('navigation.go_home')) ?></a>
            </div>
            <?php if (!$fragment): ?>
            </main>
        </body>

        </html>
<?php endif;
        }
