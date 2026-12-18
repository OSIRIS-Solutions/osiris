<?php
// Run with: php tests/google-scholar.php (no database or network required).
require_once __DIR__ . '/../php/GoogleScholar.php';

class FixtureGoogleScholar extends GoogleScholar
{
    public array $response = [];

    protected function fetchPage($url)
    {
        return $this->response + ['status' => 200, 'content_type' => 'text/html', 'transport_error' => null];
    }
}

function checkScholar($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}

// Treat parser/application warnings as failures, including the original null access.
set_error_handler(function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }
    return false;
});

$scholar = new FixtureGoogleScholar('2G1YzvwAAAAJ');
$scholar->response = ['body' => '<html><title>Artikel ansehen</title>
    <div id="gsc_oci_title">A valid publication</div>
    <div id="gsc_oci_title_gg"><a href="https://doi.org/10.1234/example">Full text</a></div>
    <div id="gsc_oci_table">
        <div class="gs_scl"><div class="gsc_oci_field">Autoren</div><div class="gsc_oci_value">Jane Doe, John Smith</div></div>
        <div class="gs_scl"><div class="gsc_oci_field">Publikationsdatum</div><div class="gsc_oci_value">2026/7/18</div></div>
    </div></html>'];
$publication = $scholar->getDocumentDetails('aqlVkmm33-oC');
checkScholar($publication['title'] === 'A valid publication', 'Keep successful title parsing.');
checkScholar($publication['Autoren'] === ['Jane Doe', 'John Smith'], 'Keep author parsing.');
checkScholar($publication['Publikationsdatum'] === '2026/7/18', 'Keep date parsing.');
checkScholar($publication['doi'] === '10.1234/example', 'Keep DOI parsing.');

$cases = [
    ['response' => ['body' => '<title>Not Found</title><p>Not found</p>', 'status' => 404], 'error' => 'HTTP status 404', 'title' => 'Not Found'],
    ['response' => ['body' => '<title>Blocked</title><p>Unusual traffic</p>', 'status' => 429], 'error' => 'HTTP status 429', 'title' => 'Blocked'],
    ['response' => ['body' => '<title>Before you continue</title><p>Please enable JavaScript</p><script>SECRET_SCRIPT</script><style>SECRET_STYLE</style>'], 'error' => 'Expected content is missing', 'title' => 'Before you continue'],
    ['response' => ['body' => ''], 'error' => 'Empty response', 'title' => ''],
    ['response' => ['body' => false, 'status' => null, 'transport_error' => 'DNS lookup failed'], 'error' => 'Request failed', 'title' => ''],
];
foreach ($cases as $case) {
    $scholar->response = $case['response'];
    try {
        $scholar->getDocumentDetails('aqlVkmm33-oC');
        throw new RuntimeException('An invalid response must not return publication data.');
    } catch (GoogleScholarException $e) {
        $payload = $e->toArray();
        checkScholar(strpos($payload['error'], $case['error']) !== false, 'Identify the failure reason.');
        checkScholar($payload['diagnostics']['page_title'] === $case['title'], 'Report the current response title, not a previous document.');
        checkScholar($payload['diagnostics']['http_status'] === ($case['response']['status'] ?? ($case['response']['body'] === false ? null : 200)), 'Report the HTTP status.');
        checkScholar($payload['diagnostics']['url'] === $scholar->googleDocLink('aqlVkmm33-oC'), 'Report the exact requested URL.');
        checkScholar($payload['diagnostics']['expected_selector'] === '#gsc_oci_title', 'Report the missing selector.');
        checkScholar(strpos($payload['diagnostics']['response_excerpt'], 'SECRET') === false, 'Exclude scripts and styles from diagnostics.');
        checkScholar(json_decode(json_encode($payload), true) !== null, 'Return a serializable API error.');
    }
}

$scholar->response = ['body' => '<table id="gsc_a_t"></table>'];
$profile = $scholar->getAllUserEntries();
checkScholar($profile['publications'] === [], 'An empty publication table is a valid empty profile.');
checkScholar($profile['total_citations'] === 0, 'Citation statistics can be absent.');

$scholar->response = ['body' => '<title>Consent</title><p>Please accept cookies</p>'];
try {
    $scholar->getAllUserEntries();
    throw new RuntimeException('Do not mistake a consent page for an empty profile.');
} catch (GoogleScholarException $e) {
    checkScholar($e->toArray()['diagnostics']['expected_selector'] === '#gsc_a_t', 'Validate the profile selector too.');
}

restore_error_handler();
echo "Google Scholar diagnostics checks passed.\n";
