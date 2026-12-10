<?php
// Exercise the real group-page lookup and cards without a live database.
ob_start(); require __DIR__ . '/initiatives.php'; $baseline = ob_get_clean();
ob_start(); $baselineChecks = $checks;
$osiris->initiatives = new class extends MemoryCollection {
    public function find(array $filter = [], array $options = []) {
        $clauses = $filter['$or'] ?? [$filter];
        $items = array_values(array_filter($this->documents, function ($row) use ($clauses) {
            foreach ($clauses as $clause) {
                foreach ($clause as $key => $value) {
                    $values = is_array($value) && isset($value['$in']) ? $value['$in'] : [$value];
                    if (array_intersect($values, (array) ($row[$key] ?? []))) return true;
                }
            }
            return false;
        }));
        return new class($items) extends ArrayIterator { public function toArray() { return $this->getArrayCopy(); } };
    }
};
foreach ([['Live & test', null, null, false, 'D1'], ['Past', null, '2000-01-01', false, 'D1'], ['Future', '2999-01-01', null, false, 'D1'], ['Archived', null, null, true, 'D1'], ['Other unit', null, null, false, 'D2']] as [$name, $start, $end, $archived, $unit]) {
    $osiris->initiatives->insertOne(['name' => $name, 'units' => [$unit], 'start_date' => $start, 'end_date' => $end, 'inactive' => $archived]);
}
$group = ['id' => 'D1'];
$level = 1;
$children = ['D1'];
$Groups = new class { public function getName($id) { return ['D1-child' => 'Team & One', 'D1-deep' => 'Subteam']['' . $id] ?? $id; } };
$schema = [['id' => 'name', 'type' => 'field'], ['id' => 'units', 'type' => 'field']];
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
$osiris->persons->updateOne(['username' => 'reviewer'], ['$set' => ['roles' => []]]);
$Settings->permissions = ['initiatives.view'];
$source = file_get_contents(BASEPATH . '/pages/groups/group.php');
$start = strpos($source, '$unitInitiatives = [];');
$source = substr($source, $start, strpos($source, '$edit_perm =', $start) - $start);
$lookup = function () use ($source, &$group, &$Settings, &$osiris, &$level, &$children, &$Groups) { eval($source); return [$unitInitiatives, $unitInitiativeFields, $show_general, $unitInitiativeRelationships]; };
[$unitInitiatives, $unitInitiativeFields, $showGeneral] = $lookup();
check(count($unitInitiatives) === 4 && $showGeneral, 'Only directly linked initiatives are loaded and keep the General tab accessible.');
$linkedInitiatives = $unitInitiatives;
$initiativeFields = $unitInitiativeFields;
$initiativeRelationships = $lookup()[3];
ob_start(); include BASEPATH . '/components/initiative-cards.php'; $html = ob_get_clean();
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//*[@id="linked-initiatives-current"]//a[contains(@class,"module")]')->length === 1, 'Only running, non-archived initiatives appear initially.');
check($xpath->query('//*[@id="linked-initiatives-other" and @hidden]//a[contains(@class,"module")]')->length === 3 && str_contains($html, 'aria-expanded="false"'), 'Expired, future and archived initiatives are available behind Show all.');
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
// The external organization page uses its own explicit organizations links.
$Settings->enabled = true;
$Settings->permissions = ['initiatives.view'];
foreach ($osiris->initiatives->documents as &$row) $row['organizations'] = $row['units'];
unset($row);
$str_id = 'D1';
$schema = [['id' => 'name', 'type' => 'field'], ['id' => 'organizations', 'type' => 'field']];
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
$source = file_get_contents(BASEPATH . '/pages/organizations/view.php');
$start = strpos($source, '$linkedInitiatives = [];');
$source = substr($source, $start, strpos($source, '$activities =', $start) - $start);
$lookupOrganization = function () use ($source, &$str_id, &$Settings, &$osiris) { eval($source); return [$linkedInitiatives, $initiativeFields, $initiativeRelationships]; };
[$linkedInitiatives, $initiativeFields] = $lookupOrganization();
check(count($linkedInitiatives) === 4, 'External organizations load their directly linked initiatives.');
ob_start(); include BASEPATH . '/components/initiative-cards.php'; $html = ob_get_clean();
check(str_contains($html, 'linked-initiatives-current') && str_contains($html, 'linked-initiatives-other') && str_contains($html, 'Live &amp; test'), 'Organizations reuse the current/past cards with escaped names.');
$schema[1]['props']['roles'] = 'admin';
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
check($lookupOrganization()[0] === [], 'Role-restricted organization links remain hidden.');
$schema = array_slice($schema, 0, 1);
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
check($lookupOrganization()[0] === [], 'Organizations show no reverse links when the field is not configured.');
$osiris->initiatives->insertOne(['name' => 'Single organization', 'organization' => $str_id]);
$osiris->initiatives->insertOne(['name' => 'Funder only', 'funding_organization' => [$str_id]]);
$osiris->initiatives->insertOne(['name' => 'Multiple roles', 'organization' => $str_id, 'organizations' => [$str_id], 'funding_organization' => [$str_id]]);
foreach (['organization' => 2, 'organizations' => 5, 'funding_organization' => 2] as $field => $expected) {
    $schema = [['id' => 'name', 'type' => 'field'], ['id' => $field, 'type' => 'field']];
    $osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
    check(count($lookupOrganization()[0]) === $expected, "$field creates reverse links independently when configured.");
    $schema[1]['props']['roles'] = 'admin';
    $osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
    check($lookupOrganization()[0] === [], "$field does not reveal role-restricted links.");
}
$schema = array_map(fn($id) => ['id' => $id, 'type' => 'field'], ['name', 'organization', 'organizations', 'funding_organization']);
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
check(count($lookupOrganization()[0]) === 7, 'An initiative linked through several organization fields appears only once.');
$schema[1]['props'] = ['label' => 'Main organization'];
$schema[2]['props'] = ['label' => 'Strategic partners <test>'];
$schema[3]['props'] = ['label' => 'Potential funders'];
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
[$linkedInitiatives, $initiativeFields, $initiativeRelationships] = $lookupOrganization();
$multi = array_values(array_filter($linkedInitiatives, fn($row) => $row['name'] === 'Multiple roles'))[0];
check($initiativeRelationships[(string) $multi['_id']] === ['Main organization', 'Strategic partners <test>', 'Potential funders'], 'A card receives all matching configured relationship labels.');
$funder = array_values(array_filter($linkedInitiatives, fn($row) => $row['name'] === 'Funder only'))[0];
check($initiativeRelationships[(string) $funder['_id']] === ['Potential funders'], 'Cards label only the relationships actually matching this organization.');
ob_start(); include BASEPATH . '/components/initiative-cards.php'; $html = ob_get_clean();
check(str_contains($html, 'Strategic partners &lt;test&gt;') && !str_contains($html, 'Strategic partners <test>'), 'Relationship badges escape configured labels.');
$schema[3]['props']['roles'] = 'admin';
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
$relationships = $lookupOrganization()[2];
check(!in_array('Potential funders', $relationships[(string) $multi['_id']], true), 'Hidden relationship labels remain hidden even when the initiative has another visible link.');
// Descendant links are derived for display, while institute level zero stays empty.
$schema = [['id' => 'name', 'type' => 'field'], ['id' => 'units', 'type' => 'field']];
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
$children = ['D1', 'D1-child', 'D1-deep'];
$osiris->initiatives->insertOne(['name' => 'Child initiative', 'units' => ['D1-child', 'D1-deep']]);
$osiris->initiatives->insertOne(['name' => 'Direct and child', 'units' => ['D1', 'D1-child']]);
$before = serialize($osiris->initiatives->documents);
[$linkedInitiatives, $initiativeFields, , $initiativeRelationships] = $lookup();
$child = array_values(array_filter($linkedInitiatives, fn($row) => $row['name'] === 'Child initiative'))[0];
check(count($linkedInitiatives) === 6 && $initiativeRelationships[(string) $child['_id']] === ['Via Team & One', 'Via Subteam'], 'Parent units show descendant initiatives once and name the assigned subunits.');
$both = array_values(array_filter($linkedInitiatives, fn($row) => $row['name'] === 'Direct and child'))[0];
check($initiativeRelationships[(string) $both['_id']] === ['Directly assigned', 'Via Team & One'], 'Direct and descendant relationships remain understandable on the same card.');
ob_start(); include BASEPATH . '/components/initiative-cards.php'; $html = ob_get_clean();
check(str_contains($html, 'Via Team &amp; One'), 'Subunit names in relationship badges are escaped.');
$level = 0;
check($lookup()[0] === [], 'Level zero never displays initiatives, including direct assignments.');
check(serialize($osiris->initiatives->documents) === $before, 'Hierarchical display never stores derived assignments.');
ob_end_clean(); echo $baseline; echo 'Unit and organization initiative link checks passed (' . ($checks - $baselineChecks) . " checks).\n";
