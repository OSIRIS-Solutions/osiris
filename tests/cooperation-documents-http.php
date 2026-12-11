<?php

// Real multipart uploads and protected responses through PHP's HTTP server.
if (PHP_SAPI === 'cli-server') {
    define('BASEPATH', getenv('OSIRIS_DOCUMENT_FIXTURE'));
    define('ROOTPATH', '');
    require dirname(__DIR__) . '/vendor/autoload.php';
    class DB {
        public static function is_ObjectID($id) { return is_string($id) && preg_match('/^[a-f0-9]{24}$/iD', $id); }
        public static function to_ObjectID($id) { return new MongoDB\BSON\ObjectId($id); }
        public static function doc2Arr($value) { return $value instanceof Traversable ? iterator_to_array($value) : $value; }
    }
    class Settings {
        public static function getMaxFileSize($size) { return ['bytes' => 1048576, 'human' => '1 MB']; }
        public static function convertToBytes($size) { return (int) $size * (str_ends_with(strtolower($size), 'm') ? 1048576 : (str_ends_with(strtolower($size), 'k') ? 1024 : 1)); }
        public function featureEnabled($feature) { return ($_GET['enabled'] ?? '1') === '1'; }
        public function hasPermission($permission) { return in_array($permission, explode(',', $_GET['rights'] ?? ''), true); }
    }
    function t($key, ...$args) { return $key; }
    function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
    function abortwith($code, ...$args) { http_response_code($code); exit; }
    class DocumentHttpCollection {
        public function __construct(private string $name) {}
        public function find($filter = [], $options = []) {
            $items = array_filter($GLOBALS['state'][$this->name] ?? [], function ($row) use ($filter) {
                foreach ($filter as $key => $value) if ((string) ($row[$key] ?? '') !== (string) $value) return false;
                return true;
            });
            return new class(array_values($items)) extends ArrayIterator { public function toArray() { return $this->getArrayCopy(); } };
        }
        public function findOne($filter) { return $this->find($filter)->toArray()[0] ?? null; }
        public function insertOne($row) { $GLOBALS['state'][$this->name][(string) $row['_id']] = $row; }
        public function deleteOne($filter) { $row = $this->findOne($filter); unset($GLOBALS['state'][$this->name][(string) $row['_id']]); }
    }
    class Route {
        public static array $routes = [];
        public static function get($path, $callback, $visibility = null) { self::$routes[] = ['GET', $path, $callback, $visibility]; }
        public static function post($path, $callback, $visibility = null) { self::$routes[] = ['POST', $path, $callback, $visibility]; }
    }
    $state = unserialize(file_get_contents(BASEPATH . '/state'), ['allowed_classes' => [MongoDB\BSON\ObjectId::class]]);
    register_shutdown_function(function () { file_put_contents(BASEPATH . '/state', serialize($GLOBALS['state'])); });
    $osiris = (object) ['cooperations' => new DocumentHttpCollection('cooperations'), 'uploads' => new DocumentHttpCollection('uploads'), 'guests' => new DocumentHttpCollection('guests')];
    $Settings = new Settings(); $_SESSION = ['username' => 'document-user'];
    require dirname(__DIR__) . '/php/UploadedDocuments.php';
    $cooperationSource = file_get_contents(dirname(__DIR__) . '/php/Cooperations.php');
    $cooperationSource = preg_replace('/^require_once .*;\R/m', '', $cooperationSource);
    eval('?>' . $cooperationSource);
    foreach (['cooperations', 'database'] as $name) {
        $source = file_get_contents(dirname(__DIR__) . '/routes/' . $name . '.php');
        $source = preg_replace('/^\s*include_once BASEPATH .*php\/init\.php.*;\R/m', '    global $osiris, $Settings;' . "\n", $source);
        $source = preg_replace('/^\s*(?:include|require)(?:_once)? .*;\R/m', '', $source);
        eval('?>' . $source);
    }
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    foreach (Route::$routes as [$method, $pattern, $callback, $visibility]) {
        if ($_SERVER['REQUEST_METHOD'] === $method && preg_match('#^' . $pattern . '$#D', $path, $matches)) {
            if ($visibility === 'login' && ($_GET['login'] ?? '1') !== '1') abortwith(403);
            array_shift($matches); $callback(...$matches); exit;
        }
    }
    abortwith(404);
}

require dirname(__DIR__) . '/vendor/autoload.php';
$fixture = sys_get_temp_dir() . '/osiris-document-http-' . bin2hex(random_bytes(6));
mkdir($fixture, 0700); mkdir($fixture . '/uploads', 0700);
mkdir($fixture . '/uploads/resource-hub', 0700);
$id = str_repeat('a', 24); $other = str_repeat('b', 24);
file_put_contents($fixture . '/state', serialize(['cooperations' => [$id => ['_id' => new MongoDB\BSON\ObjectId($id)], $other => ['_id' => new MongoDB\BSON\ObjectId($other)]], 'uploads' => []]));
$socket = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($socket, false); fclose($socket);
$server = proc_open([PHP_BINARY, '-S', $address, __FILE__], [0 => ['pipe', 'r'], 1 => ['file', $fixture . '/server.log', 'a'], 2 => ['file', $fixture . '/server.log', 'a']], $pipes, null, array_merge(getenv(), ['OSIRIS_DOCUMENT_FIXTURE' => $fixture]));
$check = function ($condition, $message) { if (!$condition) throw new RuntimeException($message); };
$request = function ($path, $method = 'GET', $body = '', $headers = '') use ($address) {
    $context = stream_context_create(['http' => ['method' => $method, 'content' => $body, 'header' => $headers, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5]]);
    $result = file_get_contents('http://' . $address . $path, false, $context);
    preg_match('/\s(\d{3})\s/', $http_response_header[0], $match);
    return [(int) $match[1], $result, implode("\n", $http_response_header)];
};
$rights = '?rights=cooperations.view,cooperations.documents';
try {
    for ($i = 0; $i < 40; $i++) {
        $ready = @stream_socket_client('tcp://' . $address, $errno, $error, 0.1);
        if ($ready) { fclose($ready); break; }
        usleep(25000);
    }
    $boundary = 'OSIRISDocumentBoundary';
    $payload = "%PDF-1.4\nConfidential contract\n%%EOF";
    $body = "--$boundary\r\nContent-Disposition: form-data; name=\"file\"; filename=\"secret.pdf\"\r\nContent-Type: application/pdf\r\n\r\n$payload\r\n--$boundary--\r\n";
    [$code] = $request('/crud/cooperations/' . $id . '/documents/upload' . $rights, 'POST', $body, 'Content-Type: multipart/form-data; boundary=' . $boundary);
    $check($code === 302, 'A user with document rights can upload without edit rights.');
    $state = unserialize(file_get_contents($fixture . '/state'));
    $check(count($state['uploads']) === 1, 'A real multipart upload creates metadata.');
    $document = array_values($state['uploads'])[0]; $documentId = (string) $document['_id'];
    $check($document['confidential'] === true && $document['id'] === $id && $document['filename'] === 'secret.pdf', 'The document is confidential and belongs to the cooperation.');
    [$code] = $request('/crud/cooperations/' . $id . '/documents/upload' . $rights, 'POST', str_replace('secret.pdf', 'secret.php', $body), 'Content-Type: multipart/form-data; boundary=' . $boundary);
    $state = unserialize(file_get_contents($fixture . '/state'));
    $check($code === 302 && count($state['uploads']) === 1, 'Executable file extensions are rejected without storing metadata.');
    $path = '/cooperations/documents/' . $id . '/download/' . $documentId;
    [$code, $bytes, $headers] = $request($path . $rights);
    $check($code === 200 && $bytes === $payload && str_contains($headers, 'Content-Disposition: inline;') && str_contains($headers, 'no-store'), 'PDF display returns protected, non-cacheable bytes.');
    [$code, $bytes, $headers] = $request($path . $rights . '&download=1');
    $check($code === 200 && $bytes === $payload && str_contains($headers, 'Content-Disposition: attachment;'), 'Explicit downloads use attachment disposition.');
    foreach (['?rights=cooperations.view,cooperations.edit', $rights . '&enabled=0', $rights . '&login=0'] as $query) {
        [$code, $bytes] = $request($path . $query);
        $check(in_array($code, [403, 404], true) && $bytes === '', 'Missing rights, disabled modules and logged-out users cannot read file content.');
    }
    [$code, $bytes] = $request('/cooperations/documents/' . $other . '/download/' . $documentId . $rights);
    $check($code === 404 && $bytes === '', 'Changing the cooperation ID cannot expose another cooperation document.');
    [$code, $bytes] = $request('/uploads/' . $documentId . '.pdf?rights=cooperations.view,cooperations.edit');
    $check($code === 403 && $bytes === '', 'Direct upload URLs enforce the document right.');
    [$code, $bytes] = $request('/uploads/./' . $documentId . '.pdf?rights=cooperations.view,cooperations.edit');
    $check($code === 403 && $bytes === '', 'Path normalization cannot bypass direct-file permissions.');
    [$code, $bytes] = $request('/uploads/' . $documentId . '.pdf' . $rights);
    $check($code === 200 && $bytes === $payload, 'Authorized users can access existing upload URLs.');
    $imageName = 'ba978041a82e315a6afee7b8.png';
    $imageBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
    file_put_contents($fixture . '/uploads/resource-hub/' . $imageName, $imageBytes);
    [$code, $bytes] = $request('/uploads/resource-hub/' . $imageName . '?v=1791550461&rights=');
    $check($code === 200 && $bytes === $imageBytes, 'Resource-hub images with document-like names need no uploads collection entry or document rights.');
    [$code, $bytes] = $request('/uploads/resource-hub/' . $imageName . '?login=0');
    $check($code === 403 && $bytes === '', 'Subfolder images still require login.');
    [$code, $bytes] = $request('/uploads/resource-hub/../' . $documentId . '.pdf?rights=cooperations.view,cooperations.edit');
    $check($code === 403 && $bytes === '', 'A path through an image subfolder cannot bypass document permissions.');
    foreach (['/data/delete', '/data/document/update'] as $generic) {
        [$code] = $request($generic . '?rights=documents.manage,cooperations.edit', 'POST', 'id=' . $documentId . '&name=Forged', 'Content-Type: application/x-www-form-urlencoded');
        $check($code === 403, 'Generic metadata and delete routes cannot bypass cooperation document rights.');
    }
    [$code] = $request('/data/upload' . $rights, 'POST', 'values[type]=cooperations&values[id]=' . $id, 'Content-Type: application/x-www-form-urlencoded');
    $check($code === 403, 'Generic uploads cannot bypass the cooperation upload validation.');
    [$code] = $request('/crud/cooperations/' . $other . '/documents/delete/' . $documentId . $rights, 'POST');
    $check($code === 404 && is_file($fixture . '/uploads/' . $documentId . '.pdf'), 'Deleting through another cooperation cannot remove the document.');
    [$code] = $request('/crud/cooperations/' . $id . '/documents/delete/' . $documentId . $rights, 'POST');
    $state = unserialize(file_get_contents($fixture . '/state'));
    clearstatcache();
    $check($code === 302 && !$state['uploads'] && !is_file($fixture . '/uploads/' . $documentId . '.pdf'), 'Document-only users can delete the file and its metadata.');
    echo "Cooperation document HTTP checks passed.\n";
} finally {
    proc_terminate($server); proc_close($server);
    foreach (glob($fixture . '/uploads/resource-hub/*') as $file) unlink($file);
    rmdir($fixture . '/uploads/resource-hub');
    foreach (glob($fixture . '/uploads/*') as $file) unlink($file);
    foreach (glob($fixture . '/*') as $file) if (is_file($file)) unlink($file);
    rmdir($fixture . '/uploads'); rmdir($fixture);
}
