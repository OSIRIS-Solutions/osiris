<?php

// Exercise the real route callbacks and empty pages without a database or web server.
class Route
{
    public static array $routes = [];

    public static function get($path, $callback, $middleware): void
    {
        self::$routes[] = ['get', $path, $callback, $middleware];
    }

    public static function post($path, $callback, $middleware): void
    {
        self::$routes[] = ['post', $path, $callback, $middleware];
    }
}

class CooperationRouteSettings
{
    public bool $enabled = false;
    public array $permissions = [];

    public function featureEnabled($feature): bool
    {
        if ($feature !== 'cooperations') throw new RuntimeException('Unexpected feature');
        return $this->enabled;
    }

    public function hasPermission($permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }
}

function t($key): string
{
    return $key;
}

function abortwith($code, $message = '', $link = ''): void
{
    throw new RuntimeException($message, $code);
}

$fixture = sys_get_temp_dir() . '/osiris-cooperation-routes-' . bin2hex(random_bytes(6));
mkdir($fixture . '/php', 0700, true);
file_put_contents($fixture . '/php/init.php', '<?php');
file_put_contents($fixture . '/header.php', '<?php');
file_put_contents($fixture . '/footer.php', '<?php');
symlink(dirname(__DIR__) . '/pages', $fixture . '/pages');
define('BASEPATH', $fixture);
$Settings = new CooperationRouteSettings();

try {
    require dirname(__DIR__) . '/routes/cooperations.php';
    if (count(Route::$routes) !== 14) throw new RuntimeException('Missing routes');
    $keys = [];
    $checks = 0;
    foreach (Route::$routes as [$method, $path, $callback, $middleware]) {
        if ($middleware !== 'login') throw new RuntimeException('Missing login guard: ' . $path);
        $keys[] = $method . ' ' . $path;
        $documentRoute = str_contains($path, '/documents/');
        $editRoute = !$documentRoute && ($method === 'post' || preg_match('#/cooperations/(new|edit|follow-up)(/|$)#', $path));
        foreach ([false, true] as $enabled) {
            for ($mask = 0; $mask < 8; $mask++) {
                $Settings->enabled = $enabled;
                $Settings->permissions = [];
                foreach (['cooperations.view', 'cooperations.edit', 'cooperations.documents'] as $bit => $permission) {
                    if ($mask & (1 << $bit)) $Settings->permissions[] = $permission;
                }
                $allowed = ($mask & 1) && (!$editRoute || ($mask & 2)) && (!$documentRoute || ($mask & 4));
                $pageRoute = $method === 'get' && !$documentRoute;
                $expected = !$enabled ? 404 : ($allowed ? ($pageRoute ? 200 : 501) : 403);
                http_response_code(200);
                ob_start();
                try {
                    $callback(...array_fill(0, substr_count($path, '([a-fA-F0-9]{24})'), str_repeat('a', 24)));
                    if ($expected !== 200 || http_response_code() !== 200) {
                        throw new LogicException('Expected the route to stop with an error');
                    }
                } catch (RuntimeException $error) {
                    if ($error->getCode() !== $expected || http_response_code() !== $expected) {
                        throw new LogicException("Unexpected access for $method $path, enabled=$enabled, mask=$mask", 0, $error);
                    }
                } finally {
                    $output = ob_get_clean();
                }
                if ($output !== '') throw new LogicException('Unexpected data output');
                $checks++;
            }
        }
    }
    if (count($keys) !== count(array_unique($keys))) throw new RuntimeException('Duplicate routes');
    echo "$checks route access checks passed.\n";
} finally {
    unlink($fixture . '/php/init.php');
    unlink($fixture . '/header.php');
    unlink($fixture . '/footer.php');
    unlink($fixture . '/pages');
    rmdir($fixture . '/php');
    rmdir($fixture);
}
