<?php

ob_start(); require __DIR__ . '/cooperation-routes.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
$overviewSettings = new class {
    public array $features = ['projects', 'infrastructures'];
    public array $permissions = ['cooperations.view', 'cooperations.edit', 'infrastructures.view', 'projects.view'];
    public function featureEnabled($feature): bool { return in_array($feature, $this->features, true); }
    public function hasPermission($permission): bool { return in_array($permission, $this->permissions, true); }
};
$overviewDatabase = (object) [];
foreach (['cooperations', 'projects', 'infrastructures', 'organizations'] as $collection) $overviewDatabase->$collection = new CooperationCollection();
$partnerA = new MongoDB\BSON\ObjectId(); $partnerB = new MongoDB\BSON\ObjectId();
$overviewDatabase->organizations->insertOne(['_id' => $partnerA, 'name' => 'Institute A']);
$overviewDatabase->organizations->insertOne(['_id' => $partnerB, 'name' => '<script>Partner B</script>']);
foreach ([1, 2] as $i) $overviewDatabase->cooperations->insertOne(['organization' => (string) $partnerA, 'type' => 'cooperation', 'start' => '2024-01-01', 'end' => null]);
$projectId = new MongoDB\BSON\ObjectId();
$overviewDatabase->projects->insertOne([
    '_id' => $projectId, 'name' => ['en' => 'Project <Example>'], 'start_date' => '2024-07-01', 'end_date' => '2027-12-31',
    'collaborators' => new MongoDB\Model\BSONArray([
        new MongoDB\Model\BSONDocument(['organization' => $partnerA, 'role' => 'partner']),
        new MongoDB\Model\BSONDocument(['organization' => (string) $partnerB, 'role' => 'coordinator']),
        new MongoDB\Model\BSONDocument(['organization' => (string) $partnerA, 'role' => 'partner']),
    ]),
]);
$subprojectId = new MongoDB\BSON\ObjectId();
$overviewDatabase->projects->insertOne(['_id' => $subprojectId, 'parent' => $projectId, 'name' => 'Subproject', 'start_date' => '2024-07-01', 'end_date' => '2027-12-31']);
$infrastructureId = new MongoDB\BSON\ObjectId();
$overviewDatabase->infrastructures->insertOne([
    '_id' => $infrastructureId, 'name' => ['en' => 'Shared lab'], 'start_date' => '2023-01-01', 'end_date' => null,
    'collaborative' => true, 'collaborators' => new MongoDB\Model\BSONArray([$partnerA, (string) $partnerB]),
    'coordinator_organization' => $partnerA, 'persons' => [['user' => 'reviewer']],
]);
$before = serialize($overviewDatabase);
$rows = iterator_to_array(Cooperations::overviewRows($overviewDatabase, $overviewSettings), false);
check(count($rows) === 6 && count(array_unique(array_column($rows, 'key'))) === 6, 'Two independent contracts plus two project and two infrastructure partners remain distinct.');
check(serialize($overviewDatabase) === $before, 'The adapter never persists or modifies partnerships.');
$projects = array_values(array_filter($rows, fn($row) => $row['origin'] === 'project'));
check(count($projects) === 2 && !in_array((string) $subprojectId, array_column($rows, 'source_id'), true), 'Only explicit project partner lists are used and repeated organisations are deduplicated per source.');
check($projects[0]['type'] === null && $projects[0]['start'] === '2024-07-01' && $projects[0]['end'] === '2027-12-31', 'Derived partnerships have no vocabulary type and use the source period.');
check($projects[0]['url'] === '/projects/view/' . $projectId . '#section-collabs' && str_contains($projects[0]['title'], 'Institute A'), 'Project partners link to the read-only partner tab and retain the partner in their title.');
$infrastructures = array_values(array_filter($rows, fn($row) => $row['origin'] === 'infrastructure'));
check($infrastructures[0]['role'] === 'coordinator' && $infrastructures[0]['end'] === null && $infrastructures[0]['url'] === '/infrastructures/view/' . $infrastructureId . '#collaborative', 'Infrastructure coordinators occur once and links target the existing partnership section.');
$overviewDatabase->infrastructures->updateOne(['_id' => $infrastructureId], ['$set' => ['collaborators' => [(string) $partnerB]]]);
check(count(iterator_to_array(Cooperations::overviewRows($overviewDatabase, $overviewSettings), false)) === 6, 'An external coordinator missing from collaborators is still included once.');
$overviewSettings->permissions = ['cooperations.view', 'projects.view'];
$rows = iterator_to_array(Cooperations::overviewRows($overviewDatabase, $overviewSettings), false);
check(count($rows) === 6, 'Infrastructure members can see their own infrastructure partnerships without the global view right.');
$overviewDatabase->infrastructures->updateOne(['_id' => $infrastructureId], ['$set' => ['persons' => [['user' => 'someone-else']]]]);
$rows = iterator_to_array(Cooperations::overviewRows($overviewDatabase, $overviewSettings), false);
check(count($rows) === 4 && !in_array('infrastructure', array_column($rows, 'origin'), true), 'Other infrastructures do not leak through the common overview.');
$overviewSettings->features = [];
check(count(iterator_to_array(Cooperations::overviewRows($overviewDatabase, $overviewSettings), false)) === 2, 'Disabled source modules do not supply derived partnerships.');
$overviewSettings->features = ['projects', 'infrastructures'];
$overviewSettings->permissions[] = 'infrastructures.view';
$overviewDatabase->infrastructures->updateOne(['_id' => $infrastructureId], ['$set' => ['collaborative' => false]]);
check(count(iterator_to_array(Cooperations::overviewRows($overviewDatabase, $overviewSettings), false)) === 4, 'Stale partner data on a non-collaborative infrastructure is ignored.');
$overviewDatabase->infrastructures->updateOne(['_id' => $infrastructureId], ['$set' => ['collaborative' => true, 'start_date' => null]]);
$rows = iterator_to_array(Cooperations::overviewRows($overviewDatabase, $overviewSettings), false);
$unknown = array_values(array_filter($rows, fn($row) => $row['origin'] === 'infrastructure'));
check($unknown[0]['status'] === 'unknown' && !$unknown[0]['dates_known'] && $unknown[0]['start'] === null, 'Unknown starts are not replaced with invented dates.');
$overviewDatabase->infrastructures->updateOne(['_id' => $infrastructureId], ['$set' => ['start_date' => '2026-02-30']]);
$unknown = array_values(array_filter(iterator_to_array(Cooperations::overviewRows($overviewDatabase, $overviewSettings), false), fn($row) => $row['origin'] === 'infrastructure'));
check(!$unknown[0]['dates_known'], 'Invalid source dates remain explicitly unknown.');

// Real combined HTML: links, hidden filter keys and escaped labels.
$osiris = $overviewDatabase; $Settings = $overviewSettings;
$overviewSettings->permissions[] = 'cooperations.edit';
$list = file_get_contents(BASEPATH . '/pages/cooperations/list.php');
ob_start(); eval('?>' . $list); $html = ob_get_clean();
check(str_contains($html, '#section-collabs') && str_contains($html, '#collaborative'), 'The mixed overview links to both source areas.');
check(str_contains($html, 'data-value="origin:project"') && str_contains($html, 'data-value="origin:infrastructure"') && str_contains($html, 'data-value="type:cooperation"') && str_contains($html, 'cooperation-organization'), 'The single kind filter combines explicit vocabulary types with the two source entities.');
check(str_contains($html, 'id="filter-from"') && str_contains($html, 'id="filter-to"'), 'The period control follows the activity overview inputs.');
check(str_contains($html, '&lt;script&gt;Partner B&lt;/script&gt;') && !str_contains($html, '<script>Partner B</script>'), 'Partner and context labels are escaped.');
check(!str_contains($html, '/projects/collaborators/') && !str_contains($html, '/cooperations/edit/'), 'Derived rows link to display areas without inline editing actions.');
$scopedRows = iterator_to_array(Cooperations::overviewRows($overviewDatabase, $overviewSettings, (string) $partnerA), false);
check(count($scopedRows) === 4 && count(array_unique(array_column($scopedRows, 'organization_id'))) === 1
    && $scopedRows[0]['organization_id'] === (string) $partnerA, 'An organization scope includes all three cooperation sources and excludes other partners.');
$cooperationOrganizationId = (string) $partnerA;
ob_start(); include BASEPATH . '/components/cooperation-overview.php'; $scopedHtml = ob_get_clean();
check(!str_contains($scopedHtml, 'Partner B') && str_contains($scopedHtml, 'type="hidden" id="cooperation-organization"'), 'The shared organization overview cannot expose or select another organization.');
unset($cooperationOrganizationId);
// Project visibility must match the project overview in every consumer of this adapter.
$permissionsBefore = $overviewSettings->permissions;
$projectDocumentsBefore = $overviewDatabase->projects->documents;
$overviewSettings->permissions = ['cooperations.view'];
$projectRows = static fn(...$args) => array_values(array_filter(iterator_to_array(Cooperations::overviewRows($overviewDatabase, $overviewSettings, ...$args), false), fn($row) => $row['origin'] === 'project'));
check($projectRows() === [], 'Project partnerships are hidden without the project view right or a personal relation.');
check($projectRows((string) $partnerA, '2026-01-01') === [], 'Organization and snapshot scopes cannot bypass project visibility.');
foreach (['persons', 'created_by', 'contact', 'supervisor'] as $relation) {
    $value = $relation === 'persons' ? new MongoDB\Model\BSONArray([new MongoDB\Model\BSONDocument(['user' => 'reviewer'])]) : 'reviewer';
    $overviewDatabase->projects->updateOne(['_id' => $projectId], ['$set' => [$relation => $value]]);
    check(count($projectRows()) === 2, 'The same personal relation as on the project overview allows access: ' . $relation);
    $value = $relation === 'persons' ? [['user' => 'someone-else']] : 'someone-else';
    $overviewDatabase->projects->updateOne(['_id' => $projectId], ['$set' => [$relation => $value]]);
    check($projectRows() === [], 'An unrelated person does not grant access: ' . $relation);
}
$overviewSettings->permissions[] = 'projects.view';
check(count($projectRows()) === 2, 'The global project view right allows all project partnerships.');
$overviewSettings->permissions = ['cooperations.view'];
check(count($projectRows(checkSourcePermissions: false)) === 2, 'Trusted Portfolio aggregation remains independent of session rights.');
$overviewDatabase->projects->documents = $projectDocumentsBefore;
$usernameBefore = $_SESSION['username'];
unset($_SESSION['username']);
check($projectRows() === [], 'Missing session identity never matches missing project responsibility fields.');
$_SESSION['username'] = $usernameBefore;
$overviewSettings->permissions = $permissionsBefore;
ob_end_clean(); echo $baselineOutput; echo 'Mixed overview checks passed (' . ($checks - $baselineChecks) . " checks).\n";
