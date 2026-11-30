<?php
namespace PersonListThumbnailTest;

// Run with: php tests/person-list-thumbnails.php. No database or web server required.
if (!extension_loaded('gd')) {
    echo "Thumbnail checks skipped: GD is unavailable.\n";
    exit;
}
require __DIR__ . '/../php/_config.php';
$fixture = sys_get_temp_dir() . '/osiris-person-images-' . bin2hex(random_bytes(6));
mkdir($fixture . '/php', 0700, true);
mkdir($fixture . '/img/users', 0700, true);
file_put_contents($fixture . '/php/init.php', '<?php global $osiris, $Settings;');
define('BASEPATH', $fixture);
define('ROOTPATH', '/osiris');
$source = imagecreatetruecolor(1200, 1800);
imagefill($source, 0, 0, imagecolorallocate($source, 10, 100, 180));
imagejpeg($source, $fixture . '/img/users/portrait.jpg', 95);
imagepng($source, $fixture . '/img/no-photo.png');
imagedestroy($source);
$headers = []; $status = 200; $closedSession = false; $binaryReads = 0;
class UploadRedirect extends \RuntimeException {}
function header($value) {
    if (str_starts_with($value, 'Location:')) throw new UploadRedirect();
    [$name, $content] = explode(':', $value, 2);
    $GLOBALS['headers'][$name] = trim($content);
}
function header_remove($name) { unset($GLOBALS['headers'][$name]); }
function http_response_code($value = null) {
    if ($value !== null) $GLOBALS['status'] = $value;
    return $GLOBALS['status'];
}
function session_status() { return PHP_SESSION_ACTIVE; }
function session_write_close() { $GLOBALS['closedSession'] = true; }
class Route {
    public static array $routes = [];
    public static array $visibility = [];
    public static function post($path, $callback, $visibility = null) { self::$routes[$path] = $callback; }
    public static function get($path, $callback, $visibility = null) {
        self::$routes[$path] = $callback;
        self::$visibility[$path] = $visibility;
    }
}
$Settings = new class {
    public bool $databaseImages = true;
    public function hasPermission($right) { return true; }
    public function featureEnabled($key) { return $this->databaseImages; }
};
class OriginalImage {
    public function getData() {
        $GLOBALS['binaryReads']++;
        return base64_encode(file_get_contents(BASEPATH . '/img/users/portrait.jpg'));
    }
}
$osiris = (object) ['userImages' => new class {
    public array $document = ['_id' => 'revision1', 'user' => 'portrait', 'ext' => 'jpg'];
    public int $writes = 0;
    public array $lastUpdateFilter = [];
    public function findOne($filter, $options = []) {
        foreach ($filter as $key => $value) if (($this->document[$key] ?? null) !== $value) return null;
        $document = $this->document;
        $document['img'] ??= new OriginalImage();
        return isset($options['projection']) ? array_intersect_key($document, $options['projection']) : $document;
    }
    public function updateOne($filter, $update) {
        $this->lastUpdateFilter = $filter;
        if (($filter['_id'] ?? null) === ($this->document['_id'] ?? null)) {
            $this->document = array_replace($this->document, $update['$set']);
            $this->writes++;
        }
    }
    public function deleteOne($filter) {
        if (($filter['user'] ?? null) === ($this->document['user'] ?? null)) $this->document = [];
    }
    public function insertOne($image) {
        $image['_id'] = (string) new \MongoDB\BSON\ObjectId();
        $this->document = $image;
    }
}];
function t($key) { return $key; }
function check($condition, $message) { if (!$condition) throw new \RuntimeException($message); }
function request($user, $version, $etag = null) {
    $GLOBALS['headers'] = ['Pragma' => 'no-cache', 'Expires' => '0'];
    $GLOBALS['status'] = 200;
    $_GET = ['v' => $version];
    $_SERVER['HTTP_IF_NONE_MATCH'] = $etag ?? '';
    ob_start();
    Route::$routes['/image/person-list/(.*)']($user);
    return [ob_get_clean(), $GLOBALS['headers'], $GLOBALS['status']];
}
try {
    // Capture HTTP headers while executing the actual production callbacks.
    eval('namespace PersonListThumbnailTest; use MongoDB; ?>' . file_get_contents(__DIR__ . '/../routes/static.php'));
    check(Route::$visibility['/image/person-list/(.*)'] === 'login', 'List images require a logged-in session.');
    [$body, $headers, $status] = request('portrait', 'revision1');
    $size = getimagesizefromstring($body);
    check($status === 200 && $size[0] === 160 && $size[1] === 240, 'Database images must be resized to list dimensions.');
    check(in_array($headers['Content-Type'], ['image/webp', 'image/png'], true), 'Thumbnail bytes and MIME type must agree.');
    check($headers['Cache-Control'] === 'private, max-age=86400', 'Versioned images must be reusable in the private browser cache.');
    check(!isset($headers['Pragma'], $headers['Expires']) && $closedSession, 'Clear session cache headers and release the session lock.');
    check($osiris->userImages->writes === 1 && $osiris->userImages->lastUpdateFilter === ['_id' => 'revision1'], 'Existing images must receive a thumbnail on their original document ID.');
    check($osiris->userImages->document['thumbnail']['img']->getData() === $body, 'Persist the exact preview bytes in the original collection.');
    $reads = $binaryReads;
    [$warmBody] = request('portrait', 'revision1');
    check($warmBody === $body && $binaryReads === $reads && $osiris->userImages->writes === 1, 'Repeated requests must reuse the stored preview without reading the original or rewriting it.');
    $initialEtag = $headers['ETag'];
    [$cachedBody, , $cachedStatus] = request('portrait', 'revision1', $initialEtag);
    check($cachedStatus === 304 && $cachedBody === '' && $binaryReads === $reads, 'Revalidation must return no bytes and avoid decoding the original.');
    $osiris->userImages->document = ['_id' => 'revision2', 'user' => 'portrait', 'ext' => 'jpg'];
    [, $updatedHeaders, $updatedStatus] = request('portrait', 'revision2', $initialEtag);
    check($updatedStatus === 200 && $updatedHeaders['ETag'] !== $initialEtag, 'Replacing an upload must invalidate the thumbnail version.');
    $Settings->databaseImages = false;
    $file = $fixture . '/img/users/portrait.jpg';
    [$fileBody, $fileHeaders] = request('portrait', filemtime($file) . '-' . filesize($file));
    check(getimagesizefromstring($fileBody)[0] === 160 && $fileHeaders['Cache-Control'] === 'private, max-age=86400', 'File-backed images must also be resized and cached.');
    [, $missingHeaders] = request('missing', 'old-version');
    check($missingHeaders['Cache-Control'] === 'private, no-cache', 'Deleted or missing images must not acquire a long-lived fallback cache.');
    [, , $invalidStatus] = request('../secret', 'revision1');
    check($invalidStatus === 404, 'Image usernames must not allow path traversal.');
    check(createPersonThumbnail('invalid image') === null, 'Unsupported images must keep the original-image fallback.');

    // Execute real upload/deletion callbacks; only replace their application bootstrap.
    $routeSource = file_get_contents(__DIR__ . '/../routes/users.php');
    $routeSource = str_replace('include_once BASEPATH . "/php/init.php";', 'global $osiris, $Settings;', $routeSource);
    eval('namespace PersonListThumbnailTest; use MongoDB; ?>' . $routeSource);
    $Settings->databaseImages = true;
    $_SESSION = ['username' => 'portrait'];
    $_FILES = ['file' => ['error' => UPLOAD_ERR_OK, 'size' => filesize($file), 'tmp_name' => $file, 'name' => 'portrait.jpg']];
    $oldId = $osiris->userImages->document['_id'];
    $previousPreview = null;
    foreach ([1, 2] as $upload) {
        if ($upload === 2) {
            $replacement = imagecreatetruecolor(600, 400);
            imagefill($replacement, 0, 0, imagecolorallocate($replacement, 200, 10, 20));
            imagejpeg($replacement, $file, 90);
            imagedestroy($replacement);
        }
        try { Route::$routes['/crud/users/profile-picture/(.*)']('portrait'); }
        catch (UploadRedirect $expected) {}
        $image = $osiris->userImages->document;
        check($image['_id'] !== $oldId, 'Each upload must produce a new image URL version.');
        check(isset($image['thumbnail']['img'], $image['thumbnail']['mime']), 'New uploads must include the thumbnail immediately.');
        check(base64_decode($image['img']->getData()) === file_get_contents($file), 'The full-size original must remain unchanged.');
        $previewBytes = $image['thumbnail']['img']->getData();
        check(getimagesizefromstring($previewBytes)[0] <= 160, 'Uploaded thumbnails must respect the size limit.');
        if ($previousPreview !== null) check($previewBytes !== $previousPreview, 'A replacement must get a newly generated preview.');
        $oldId = $image['_id'];
        $previousPreview = $previewBytes;
    }
    $_FILES = [];
    $_POST = ['delete' => true];
    try { Route::$routes['/crud/users/profile-picture/(.*)']('portrait'); }
    catch (UploadRedirect $expected) {}
    check($osiris->userImages->document === [], 'Deleting an original must remove its embedded thumbnail as well.');
    echo "Person-list thumbnail checks passed (stored previews, backfill, uploads, deletion, cache and file fallback).\n";
} finally {
    unlink($fixture . '/php/init.php');
    unlink($fixture . '/img/users/portrait.jpg');
    unlink($fixture . '/img/no-photo.png');
    rmdir($fixture . '/php'); rmdir($fixture . '/img/users'); rmdir($fixture . '/img'); rmdir($fixture);
}
