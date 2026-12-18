<?php
// Render production statistics fragments with stored HTML and attribute payloads.
ob_start(); require __DIR__ . '/initiatives.php'; ob_end_clean();
$baseline = $checks;
loadIsolated('php/Project.php');
$payload = '"><script>alert(1)</script><img src=x onerror="alert(1)">';
$source = file_get_contents(BASEPATH . '/pages/projects/statistics.php');
$collaborations = [['name' => $payload, 'type' => $payload, 'location' => $payload, 'count' => 2,
    'projects' => new MongoDB\Model\BSONArray([new MongoDB\Model\BSONDocument(['en' => 'Project ' . $payload, 'de' => 'Projekt']), 'Legacy name'])]];
$start = strpos($source, '<table class="table" id="collaborative-partners">');
$end = strpos($source, '</table>', $start) + strlen('</table>');
ob_start(); eval('?>' . substr($source, $start, $end - $start)); $html = ob_get_clean();
$dom = new DOMDocument(); @$dom->loadHTML('<!doctype html><html><body>' . $html . '</body></html>');
$xpath = new DOMXPath($dom);
check($xpath->query('//script | //img | //*[@onerror]')->length === 0, 'Statistics escape organization names, types, locations and linked project names.');
check(str_contains($html, 'Project &quot;') && str_contains($html, 'Legacy name'), 'Statistics resolve BSON language maps and retain legacy project names.');
$reportdate = $time_frame = $payload;
preg_match('~<input type="date"[^>]+>~', $source, $match);
ob_start(); eval('?>' . $match[0]); $html = ob_get_clean();
@$dom->loadHTML($html);
check($dom->getElementsByTagName('script')->length === 0 && $dom->getElementsByTagName('input')->item(0)->getAttribute('value') === $payload, 'Reporting date attributes retain literal input safely.');
preg_match_all('~initDownloadTable\([^\r\n]+~', $source, $matches);
foreach ($matches[0] as $snippet) {
    ob_start(); eval('?>' . $snippet); $javascript = ob_get_clean();
    check(!str_contains($javascript, '</script>') && str_contains($javascript, '\u003C'), 'Download titles are encoded for JavaScript, including closing script tags.');
}
$project = new class extends Project {
    public function __construct() { $this->project = []; }
    public function getProjectType($id) {
        return ['name' => '<script>alert(1)</script>', 'icon' => 'hand-coins" onclick="alert(1)', 'color' => "red;' onmouseover='alert(1)"];
    }
};
$html = $project->getType("' onclick='alert(1)");
@$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//script | //*[@onclick or @onmouseover]')->length === 0 && str_contains($html, 'badge no-wrap'), 'Project type badges escape labels and attributes while retaining their markup.');
echo 'Statistics output security checks passed (' . ($checks - $baseline) . " checks).\n";
