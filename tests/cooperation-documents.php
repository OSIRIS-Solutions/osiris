<?php

ob_start(); require __DIR__ . '/cooperation-routes.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
$apiSource = file_get_contents(BASEPATH . '/routes/api/api.php');
$validationStart = strpos($apiSource, '        $nodesToCheck = [$pipeline];');
$validationSource = substr($apiSource, $validationStart, strpos($apiSource, '        $collection = $osiris->selectCollection($collectionName);', $validationStart) - $validationStart);
$validateAggregation = static function (array $pipeline, array $allowedCollections) use ($validationSource) {
    $forbiddenStages = ['$merge', '$out'];
    eval($validationSource);
};
$recordId = new MongoDB\BSON\ObjectId();
$cooperation = ['_id' => $recordId, 'organization' => (string) $organizationId, 'type' => 'cooperation', 'start' => '2024-01-01', 'end' => null];
$osiris->cooperations->insertOne($cooperation);
$documentId = new MongoDB\BSON\ObjectId();
$osiris->uploads->insertOne([
    '_id' => $documentId, 'id' => (string) $recordId, 'type' => 'cooperations', 'confidential' => true,
    'filename' => 'secret-contract.pdf', 'name' => '<script>Confidential title</script>', 'description' => 'Confidential description',
    'extension' => 'pdf', 'uploaded' => '2026-01-01', 'uploaded_by' => 'confidential-uploader', 'size' => 100,
]);
$view = preg_replace('/^require_once .*;\R/m', '', file_get_contents(BASEPATH . '/pages/cooperations/view.php'));
foreach ([[], ['cooperations.view'], ['cooperations.view', 'cooperations.edit'], ['cooperations.view', 'cooperations.documents'], ['cooperations.view', 'cooperations.documents', 'cooperations.edit']] as $permissions) {
    $Settings->permissions = $permissions;
    ob_start(); eval('?>' . $view); $html = ob_get_clean();
    $allowed = in_array('cooperations.documents', $permissions, true);
    check(str_contains($html, 'data-cooperation-tab="documents"') === $allowed
        && str_contains($html, 'secret-contract.pdf') === $allowed
        && str_contains($html, 'confidential-uploader') === $allowed
        && str_contains($html, 'Confidential description') === $allowed, 'Document tabs and metadata depend on document rights independently of editing.');
    if ($allowed) {
        check(str_contains($html, '&lt;script&gt;Confidential title&lt;/script&gt;') && !str_contains($html, '<script>Confidential title</script>'), 'Document titles are escaped.');
        check(str_contains($html, '/documents/upload') && str_contains($html, '?download=1') && str_contains($html, '/documents/delete/' . $documentId), 'Document rights independently enable upload, display, download and deletion.');
    }
}
$Settings->permissions = ['cooperations.view', 'cooperations.documents'];
check(Cooperations::document($osiris, (string) $recordId, (string) $documentId)['filename'] === 'secret-contract.pdf', 'A document can be resolved only through its cooperation.');
aborts(fn() => Cooperations::document($osiris, (string) $organizationId, (string) $documentId), 404);
$other = new MongoDB\BSON\ObjectId(); $osiris->cooperations->insertOne(array_replace($cooperation, ['_id' => $other]));
aborts(fn() => Cooperations::document($osiris, (string) $other, (string) $documentId), 404);
$allowed = ['activities', 'organizations'];
$validateAggregation([['$lookup' => ['from' => 'organizations', 'as' => 'partners']]], $allowed);
check(true, 'Allowed aggregation joins remain available.');
foreach ([
    [['$lookup' => ['from' => 'uploads']]],
    [['$graphLookup' => ['from' => 'uploads']]],
    [['$unionWith' => 'uploads']],
    [['$facet' => ['nested' => [['$lookup' => ['from' => 'uploads']]]]]],
    [['$lookup' => ['from' => 'organizations', 'pipeline' => [['$unionWith' => ['coll' => 'uploads']]]]]],
] as $pipeline) {
    try { $validateAggregation($pipeline, $allowed); check(false, 'Restricted collection reads must fail.'); }
    catch (InvalidArgumentException $error) { check(true, 'Direct and nested API aggregation reads cannot expose upload metadata.'); }
}
ob_end_clean(); echo $baselineOutput; echo 'Cooperation document checks passed (' . ($checks - $baselineChecks) . " checks).\n";
