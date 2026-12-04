<?php
// Exercise the real group-page lookup and cards without a live database.
ob_start(); require __DIR__ . '/initiatives.php'; $baseline = ob_get_clean();
ob_start(); $baselineChecks = $checks;
$osiris->initiatives = new class extends MemoryCollection {
    public function find(array $filter = [], array $options = []) {
        if (!isset($filter['units'])) return parent::find($filter, $options);
        $items = array_values(array_filter($this->documents, fn($row) => in_array($filter['units'], $row['units'] ?? [], true)));
        return new class($items) extends ArrayIterator { public function toArray() { return $this->getArrayCopy(); } };
    }
};
foreach ([['Live & test', null, null, false, 'D1'], ['Past', null, '2000-01-01', false, 'D1'], ['Future', '2999-01-01', null, false, 'D1'], ['Archived', null, null, true, 'D1'], ['Other unit', null, null, false, 'D2']] as [$name, $start, $end, $archived, $unit]) {
    $osiris->initiatives->insertOne(['name' => $name, 'units' => [$unit], 'start_date' => $start, 'end_date' => $end, 'inactive' => $archived]);
}
$group = ['id' => 'D1'];
$schema = [['id' => 'name', 'type' => 'field'], ['id' => 'units', 'type' => 'field']];
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
$osiris->persons->updateOne(['username' => 'reviewer'], ['$set' => ['roles' => []]]);
$Settings->permissions = ['initiatives.view'];
$source = file_get_contents(BASEPATH . '/pages/groups/group.php');
$start = strpos($source, '$unitInitiatives = [];');
$source = substr($source, $start, strpos($source, '$edit_perm =', $start) - $start);
$lookup = function () use ($source, &$group, &$Settings, &$osiris) { eval($source); return [$unitInitiatives, $unitInitiativeFields, $show_general]; };
[$unitInitiatives, $unitInitiativeFields, $showGeneral] = $lookup();
check(count($unitInitiatives) === 4 && $showGeneral, 'Only directly linked initiatives are loaded and keep the General tab accessible.');
ob_start(); include BASEPATH . '/pages/groups/initiatives.php'; $html = ob_get_clean();
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//*[@id="unit-initiatives-current"]//a[contains(@class,"module")]')->length === 1, 'Only running, non-archived initiatives appear initially.');
check($xpath->query('//*[@id="unit-initiatives-other" and @hidden]//a[contains(@class,"module")]')->length === 3 && str_contains($html, 'aria-expanded="false"'), 'Expired, future and archived initiatives are available behind Show all.');
check(str_contains($html, 'Live &amp; test') && !str_contains($html, 'Live & test'), 'Initiative names are escaped in linked cards.');
$schema[1]['props']['roles'] = 'admin';
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
check($lookup()[0] === [], 'A role-restricted units field does not reveal its reverse links.');
$schema = array_slice($schema, 0, 1);
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
check($lookup()[0] === [], 'A removed units field does not leave reverse links visible.');
$Settings->permissions = [];
check($lookup()[0] === [], 'Initiative access rights are required.');
$Settings->enabled = false;
check($lookup()[0] === [], 'Disabling initiatives removes the entire section.');
ob_end_clean(); echo $baseline; echo 'Unit initiative link checks passed (' . ($checks - $baselineChecks) . " checks).\n";
