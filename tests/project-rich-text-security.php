<?php
// Stored HTML must stay formatted in rich fields and inert in plain-text contexts.
ob_start(); require __DIR__ . '/project-details.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
$payload = '<i>E. coli</i> CO<sub>2</sub> <strong>Research</strong>' .
    '<script>window.osiris_xss_probe=1</script><img src="/uploads/test.png" onerror="osiris_xss_probe()">' .
    '<a href="javascript:osiris_xss_probe()">Link</a>';
function safeRichFragment(string $html, string $where): void {
    $dom = new DOMDocument(); @$dom->loadHTML('<!doctype html><html><body>' . $html . '</body></html>');
    $xpath = new DOMXPath($dom);
    check($xpath->query('//script[contains(., "osiris_xss_probe")] | //*[@onerror or @onclick or @onload] | //a[starts-with(@href, "javascript:")]')->length === 0, "$where removes executable markup.");
    check($xpath->query('//i[text()="E. coli"]')->length > 0 && $xpath->query('//sub[text()="2"]')->length > 0, "$where preserves scientific formatting.");
}
$normalized = validateValues(['title' => $payload, 'description' => $payload, 'abstract' => $payload], $DB, entity:'projects');
foreach ($normalized as $key => $value) safeRichFragment($value, "Saving $key");
$normalized = validateValues(['title' => ['en' => $payload, 'de' => '<i>Deutscher Titel</i>']], $DB, entity:'projects');
safeRichFragment($normalized['title']['en'], 'Saving localized titles');
check($normalized['title']['de'] === '<i>Deutscher Titel</i>', 'Saving translations retains their formatting.');

// Deliberately bypass saving to exercise legacy stored payloads.
$projectObject = $project;
$projectObject->project['title'] = ['en' => $payload];
$format = new Document(false, 'list');
safeRichFragment($format->getProjectField($projectObject, 'title-loc'), 'Configured project title rows');
foreach (['pages/projects/view.php', 'pages/proposals/view.php'] as $file) {
    $source = file_get_contents(BASEPATH . '/' . $file);
    preg_match('~<h2 class="subtitle">.*?</h2>~s', $source, $match);
    $project = ['title' => ['en' => $payload]];
    ob_start(); eval('?>' . $match[0]); $html = ob_get_clean();
    safeRichFragment($html, $file);
}
$project = $projectObject;
class SafeTitleProject extends Project {
    public function __construct($document) { $this->project = $document; }
    public function getDateRange() { return '2026'; }
    public function getProjectStatus() { return 'Project'; }
    public function getRole() { return 'Partner'; }
}
$widget = new SafeTitleProject(['_id' => new MongoDB\BSON\ObjectId(), 'name' => '<script>osiris_xss_probe()</script>', 'title' => ['en' => $payload], 'persons' => [], 'status' => 'project']);
foreach (['widgetSmall', 'widgetSubproject', 'widgetLarge'] as $method) safeRichFragment($widget->$method(), $method);

$renderer = new Modules(['title' => $payload, 'description' => $payload, 'security-rich' => $payload]);
foreach (['title', 'description', 'event-description', 'deadline-description'] as $module) {
    ob_start(); $renderer->print_module($module); $html = ob_get_clean();
    safeRichFragment($html, "$module editor prefill");
}
ob_start(); renderLocalizedFieldInput(['title'], 'values', 'localized-title', 'en', $payload, 'richtext', 'form-control', false); $html = ob_get_clean();
safeRichFragment($html, 'Localized Quill prefill');
$osiris->adminFields->insertOne(['id' => 'security-rich', 'name' => 'Rich field', 'format' => 'text-format', 'values' => []]);
ob_start(); $renderer->custom_field('security-rich'); $html = ob_get_clean();
safeRichFragment($html, 'Custom Quill prefill');
$normalized = validateValues(['security-rich' => $payload], $DB, entity:'projects');
safeRichFragment($normalized['security-rich'], 'Saving formatted custom fields');

foreach (['header.php', 'header-portal.php'] as $header) {
    $source = file_get_contents(BASEPATH . '/' . $header);
    preg_match_all('~<title>.*?</title>~s', $source, $matches);
    $pagetitle = '</title><script>window.osiris_xss_probe=1</script>';
    foreach ($matches[0] as $snippet) {
        ob_start(); eval('?>' . $snippet); $html = ob_get_clean();
        $dom = new DOMDocument(); @$dom->loadHTML($html);
        check($dom->getElementsByTagName('script')->length === 0, "$header page titles cannot break out into script markup.");
    }
    $start = strpos($source, '<?php', strpos($source, '<ul class="breadcrumb">'));
    $end = strpos($source, '?>', $start) + 2;
    $breadcrumb = [['name' => '<i>E. coli</i> "<script>osiris_xss_probe()</script>', 'path' => '/projects/" onclick="osiris_xss_probe()']];
    ob_start(); eval('?>' . substr($source, $start, $end - $start)); $html = ob_get_clean();
    $dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
    check($xpath->query('//script | //*[@onclick]')->length === 0 && str_contains($html, 'E. coli'), "$header breadcrumb labels and link attributes are escaped as plain text.");
}
$format->doc = ['title' => $payload];
foreach (['print', 'word'] as $usecase) {
    $format->usecase = $usecase;
    safeRichFragment($format->get_field('title'), "$usecase title formatting");
}
ob_end_clean(); echo $baselineOutput; echo 'Project rich-text security checks passed (' . ($checks - $baselineChecks) . " checks).\n";
