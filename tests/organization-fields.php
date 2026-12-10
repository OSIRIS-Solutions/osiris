<?php
// Shared organization fields: real renderers, in-memory database only.
$outputPath = $argv[1] ?? null;
unset($argv[1]);
class Html { public function __construct(public readonly string $value) {} }
ob_start();
require __DIR__ . '/initiatives.php';
ob_end_clean();
$baseline = $checks;
$first = new MongoDB\BSON\ObjectId('123456789012345678901234');
$second = new MongoDB\BSON\ObjectId('123456789012345678901235');
$osiris->organizations->insertOne(['_id' => $first, 'name' => 'Research & <Institute>', 'location' => 'Bonn']);
$osiris->organizations->insertOne(['_id' => $second, 'name' => 'Another institute']);
// Suggestion aggregation is independent of the field rendering under review.
$renderer = new class(['organization' => $first, 'organizations' => new MongoDB\Model\BSONArray([$first, new MongoDB\Model\BSONDocument(['$oid' => (string) $second]), $first]), 'funding_organization' => $first, 'university' => $second]) extends Modules {
    public function getSuggestedOrgs(string $field = 'organization') { return [['id' => '123456789012345678901234', 'name' => 'Research & <Institute>']]; }
};
$html = '';
foreach (['organization', 'organizations', 'funding_organization', 'scholarship', 'university', 'person-organization'] as $module) {
    ob_start(); $renderer->print_module($module, true); $part = ob_get_clean();
    check(str_contains($part, 'data-organization-field') && str_contains($part, 'data-organization-search'), "$module uses the shared field and search.");
    check(str_contains($part, 'data-org-validation') && str_contains($part, 'required'), "$module retains required validation.");
    check(!str_contains($part, 'selectOrgEvent') && !str_contains($part, 'onclick='), "$module has no global selection callback.");
    if ($module === 'organizations') check(str_contains($part, 'data-org-suggestion='), 'Multiple organization selection includes clickable suggestions.');
    $html .= $part;
}
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//input[@name="values[organizations][]"]')->length === 2, 'Multiple organizations preserve BSON references and remove duplicates.');
check($xpath->query('//input[@name="values[funding_organization][]" and @value="' . $first . '"]')->length === 2, 'Funder and scholarship retain their storage key and submit multiple references.');
check($xpath->query('//input[@name="values[university]" and @value="' . $second . '"]')->length === 1, 'University keeps its separate storage key.');
$ids = [];
foreach ($xpath->query('//*[@id]') as $node) $ids[] = $node->getAttribute('id');
check(count($ids) === count(array_unique($ids)), 'Multiple independent organization widgets have unique IDs.');
check(!str_contains($html, '<Institute>') && str_contains($html, '&lt;Institute&gt;'), 'Organization names are escaped in selection and suggestions.');
if ($outputPath) file_put_contents($outputPath, $html);
echo 'Organization field checks passed (' . ($checks - $baseline) . " checks).\n";
