<?php
// Run with: php tests/event-invitations.php (no database required).
define('BASEPATH', dirname(__DIR__));
define('ROOTPATH', '/osiris');
require BASEPATH . '/php/csrf.php';
class Route
{
    public static array $posts = [];
    public static function get(...$args) {}
    public static function post($path, $handler, $guard = null) { self::$posts[$path] = [$handler, $guard]; }
}
class InvitationCollection
{
    public function __construct(public array $documents) {}
    public function findOne(array $filter) {
        foreach ($this->documents as $document) {
            if (isset($filter['_id']) && $document['_id'] === $filter['_id']) return $document;
            if (isset($filter['username']) && $document['username'] === $filter['username'] && ($document['is_active'] ?? true)) return $document;
        }
        return null;
    }
}
class DB
{
    public array $messages = [];
    public static function to_ObjectID($id) { return $id; }
    public function getNameFromId($user) { return '<Sascha>'; }
    public function addMessage(...$args) { $this->messages[] = $args; }
}
class InvitationSettings
{
    public bool $enabled = true;
    public bool $allowed = true;
    public function featureEnabled(...$args) { return $this->enabled; }
    public function hasPermission($right) { return $right === 'conferences.invite' && $this->allowed; }
}
function e($value) { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function t($key, array $replace = []) { return $key; }
function abortwith($status, ...$args) { throw new RuntimeException('', $status); }
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); }

$source = file_get_contents(BASEPATH . '/routes/events.php');
$source = str_replace('include_once BASEPATH . "/php/init.php";', 'global $DB, $osiris, $Settings;', $source);
eval('?>' . $source);
[$invite, $guard] = Route::$posts['/crud/conferences/invite/([a-f0-9]{24})'];
check($guard === 'login', 'Invitations require login.');
$DB = new DB();
$Settings = new InvitationSettings();
$id = str_repeat('a', 24);
$event = ['_id' => $id, 'title' => '<Hackathon>', 'participants' => ['existing'], 'interests' => ['interested']];
$osiris = (object) [
    'conferences' => new InvitationCollection([$event]),
    'persons' => new InvitationCollection([
        ['username' => 'recipient'], ['username' => 'second'], ['username' => 'inactive', 'is_active' => false],
    ]),
];
$_SESSION = ['username' => 'sender', 'event-invitations_csrf' => 'token'];
$post = ['csrf_token' => 'token', 'recipients' => ['recipient', 'recipient', 'second'], 'message' => "<script>alert(1)</script>\nSounds good?"];
$_POST = $post;
// Buffer output so the production redirect remains valid in this CLI test.
ob_start();
$invite($id);
check(count($DB->messages) === 2, 'Duplicate recipients receive a single invitation per submission.');
foreach ($DB->messages as $message) {
    check($message[3] === 'event-invitation' && $message[4] === '/conferences/view/' . $id, 'Each notification links to the event.');
    foreach ([$message[1], $message[2]] as $text) {
        check(str_contains($text, '&lt;Sascha&gt;') && str_contains($text, '&lt;Hackathon&gt;'), 'Escape sender and event title in both languages.');
        check(!str_contains($text, '<script>') && str_contains($text, '<blockquote>'), 'Display the optional message as an escaped quote.');
    }
}
check($osiris->conferences->documents === [$event], 'Sending invitations preserves participants and interests.');
$_POST = array_replace($post, ['message' => '']);
$invite($id);
check(!str_contains($DB->messages[2][1], '<blockquote>'), 'The personal message is optional.');

$invalidInputs = [
    ['csrf_token' => 'forged'], ['recipients' => []], ['recipients' => 'recipient'],
    ['recipients' => [['$ne' => null]]], ['recipients' => ['sender']],
    ['recipients' => ['recipient', 'missing']], ['recipients' => ['inactive']],
    ['recipients' => array_fill(0, 101, 'recipient')], ['message' => []], ['message' => str_repeat('ü', 2001)],
];
foreach ($invalidInputs as $input) {
    $_POST = array_replace($post, $input);
    $before = count($DB->messages);
    try { $invite($id); throw new LogicException('Invalid input accepted.'); }
    catch (RuntimeException $error) { check(in_array($error->getCode(), [400, 403], true), 'Invalid input returns an error.'); }
    check(count($DB->messages) === $before, 'Validate all recipients before delivering anything.');
}
$_POST = $post;
foreach (['allowed', 'enabled'] as $property) {
    $Settings->$property = false;
    $before = count($DB->messages);
    try { $invite($id); throw new LogicException('Unauthorized invitation accepted.'); }
    catch (RuntimeException $error) { check($error->getCode() === 403, 'Require both the feature and invitation permission.'); }
    check(count($DB->messages) === $before, 'Denied requests send no messages.');
    $Settings->$property = true;
}
try { $invite(str_repeat('b', 24)); throw new LogicException('Missing event accepted.'); }
catch (RuntimeException $error) { check($error->getCode() === 404, 'Missing events return 404.'); }
ob_end_clean();
echo "Event invitation checks passed.\n";
