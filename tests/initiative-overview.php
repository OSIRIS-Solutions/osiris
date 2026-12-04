<?php
// Overview rows, discoverable filters and explicit type labels; no live database.
ob_start(); require __DIR__ . '/initiatives.php'; $baseline = ob_get_clean();
ob_start(); $baselineChecks = $checks;
Vocabulary::$objectiveTypes = [['id' => 'objective', 'en' => 'Objective'], ['id' => 'research', 'en' => 'Research goal']];
$parent = array_values($osiris->initiatives->documents)[0];
$parentId = (string) $parent['_id'];
foreach ([['26-2', 'Future goal', null, false], ['26-10', 'Expired goal', '2001-01-01', false], ['26-1', 'Archived goal', null, true]] as [$code, $name, $end, $archived]) {
    $osiris->objectives->insertOne(['name' => $name, 'code' => $code, 'type' => 'research', 'initiative' => $parentId, 'end_date' => $end, 'inactive' => $archived]);
}
$_GET = ['view' => 'objectives'];
ob_start(); loadIsolated('pages/initiatives/list.php'); $html = ob_get_clean();
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//nav/a[@href="' . ROOTPATH . '/initiatives/objectives" and @aria-current="page"]')->length === 1, 'The objective overview has the same two-page navigation pattern as events and deadlines.');
check($xpath->query('//*[@data-initiative-overview and @data-initial-state="active"]')->length === 1, 'An explicit removable active-only filter is initialized.');
check($xpath->query('//tr[@data-archive="1"]')->length > 0 && $xpath->query('//tr[@data-state="expired"]')->length > 0, 'Archived and expired records remain available for the client-side filters.');
check(str_contains($html, 'Research goal') && $xpath->query('//*[@data-filter-group="type"]')->length === 1 && $xpath->query('//*[@data-filter-group="initiative"]')->length === 1, 'Types and parent initiatives are visible and filterable without grouping.');
$_GET = [];
ob_start(); loadIsolated('pages/initiatives/list.php'); $initiativesHtml = ob_get_clean();
check(str_contains($initiativesHtml, 'data-filter-group="archive"') && !str_contains($initiativesHtml, 'data-filter-group="type"'), 'Initiative overviews provide relevant status/archive filters without objective-only filters.');
check(!str_contains($initiativesHtml, '?status=current') && !str_contains($initiativesHtml, '?status=past'), 'Old status navigation tabs are replaced by filters.');
ob_end_clean(); echo $baseline; echo 'Initiative overview checks passed (' . ($checks - $baselineChecks) . " checks).\n";
