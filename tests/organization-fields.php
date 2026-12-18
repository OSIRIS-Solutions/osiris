<?php
// Shared organization fields across their registered entities; in-memory database only.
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
$sample = ['organization' => $first,
    'organizations' => new MongoDB\Model\BSONArray([$first, new MongoDB\Model\BSONDocument(['$oid' => (string) $second]), $first]),
    'funding_organization' => $first, 'university' => $second];
$fields = [
    'organization' => ['field' => 'organization', 'multiple' => false, 'ids' => [(string) $first]],
    'organizations' => ['field' => 'organizations', 'multiple' => true, 'ids' => [(string) $first, (string) $second]],
    'funding_organization' => ['field' => 'funding_organization', 'multiple' => true, 'ids' => [(string) $first]],
    'scholarship' => ['field' => 'funding_organization', 'multiple' => true, 'ids' => [(string) $first]],
    'university' => ['field' => 'university', 'multiple' => false, 'ids' => [(string) $second]],
    'person-organization' => ['field' => 'organization', 'multiple' => false, 'ids' => [(string) $first]],
];
$definitions = (new Modules())->all_modules;
$entities = array_values(array_unique(array_merge(...array_column($definitions, 'entities'))));
$html = '';
$widgetIds = [];
foreach ($entities as $entity) {
    foreach ($fields as $module => $expected) {
        check(isset($definitions[$module]), "$module remains registered in the field catalogue.");
        // Proposals intentionally share the project field catalogue.
        $allowed = in_array($entity === 'proposals' ? 'projects' : $entity, $definitions[$module]['entities'], true);
        foreach ($allowed ? [false, true] : [true] as $required) {
            foreach ($allowed ? [[], $sample] : [$sample] as $form) {
                // Suggestions depend on aggregation, which is outside the renderer under test.
                $renderer = new class($form, entity: $entity) extends Modules {
                    public function getSuggestedOrgs(string $field = 'organization') {
                        return [['id' => '123456789012345678901234', 'name' => 'Research & <Institute>']];
                    }
                };
                $context = "$entity/$module (" . ($required ? 'required' : 'optional') . ', ' . ($form ? 'populated' : 'empty') . ')';
                ob_start(); $renderer->print_module($module, $required); $part = ob_get_clean();
                if (!$allowed) {
                    check(!str_contains($part, 'data-organization-field') && !str_contains($part, 'data-organization-search'), "$context cannot render a field belonging to another entity.");
                    continue;
                }
                $dom = new DOMDocument(); @$dom->loadHTML($part); $xpath = new DOMXPath($dom);
                $widgets = $xpath->query('//*[@data-organization-field]');
                check($widgets->length === 1 && $xpath->query('//*[@data-organization-search]')->length === 1, "$context uses one shared field and search.");
                $widget = $widgets->item(0);
                $inputName = 'values[' . $expected['field'] . ']' . ($expected['multiple'] ? '[]' : '');
                check($widget->getAttribute('data-input-name') === $inputName
                    && $widget->getAttribute('data-multiple') === ($expected['multiple'] ? 'true' : 'false'), "$context retains its storage key and cardinality.");
                check($widget->getAttribute('data-required') === ($required ? 'true' : 'false')
                    && $xpath->query('//*[@data-org-validation]')->length === 1
                    && $xpath->query('//*[@data-org-validation and @required]')->length === (int) $required, "$context retains required/optional validation.");
                $references = [];
                foreach ($xpath->query('//*[@data-org-selected]//input[@type="hidden"]') as $node) {
                    check($node->getAttribute('name') === $inputName, "$context submits organization references under the expected field.");
                    $references[] = $node->getAttribute('value');
                }
                check($references === ($form ? $expected['ids'] : []), "$context preserves BSON references, string IDs and deduplication.");
                check($xpath->query('//*[@data-org-validation]')->item(0)->getAttribute('value') === ($form ? 'selected' : ''), "$context validates whether an organization is selected.");
                check(!str_contains($part, 'selectOrgEvent') && !str_contains($part, 'onclick='), "$context has no global selection callback.");
                $ids = [];
                foreach ($xpath->query('//*[@id]') as $node) $ids[] = $node->getAttribute('id');
                check(count($ids) === count(array_unique($ids)), "$context has unique element IDs.");
                $widgetIds[] = $widget->getAttribute('id');
                check(!str_contains($part, '<Institute>'), "$context escapes organization names.");
                if ($form && in_array((string) $first, $expected['ids'], true)) check(str_contains($part, '&lt;Institute&gt;'), "$context displays the selected name safely.");
                if ($module === 'organizations') check(str_contains($part, 'data-org-suggestion='), "$context retains organization suggestions.");
                if ($entity === 'cooperations') check(!str_contains($part, 'data-org-suggestion='), "$context avoids unrelated activity suggestions.");
                if ($required && $form) $html .= $part;
            }
        }
    }
}
check(count($widgetIds) === count(array_unique($widgetIds)), 'Separate organization widgets never reuse their IDs.');

// The standalone editor reuses the search without offering a recursive create link.
foreach (['', 'prefill'] as $mode) {
    $orgSearch = ['id' => 'search-' . ($mode ?: 'default'), 'mode' => $mode];
    ob_start(); include BASEPATH . '/components/organization-search.php'; $part = ob_get_clean();
    $dom = new DOMDocument(); @$dom->loadHTML($part); $xpath = new DOMXPath($dom);
    check($xpath->query('//*[@data-organization-search and @data-org-mode="' . $mode . '"]')->length === 1, 'Search modes are passed to the shared JavaScript controller.');
    check($xpath->query('//input[@data-org-query and not(@name)]')->length === 1, 'Search queries are never submitted as organization metadata.');
    check($xpath->query('//a[contains(@href,"/organizations/new") or contains(@href,"permission=organizations.edit")]')->length === ($mode === 'prefill' ? 0 : 1), 'Only relation searches offer a separate organization creation/contact link.');
}
if ($outputPath) file_put_contents($outputPath, $html);
echo 'Organization field checks passed (' . ($checks - $baseline) . " checks).\n";
