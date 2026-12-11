<?php

ob_start(); require __DIR__ . '/cooperation-routes.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
$Settings->enabled = true;
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];
$recordId = new MongoDB\BSON\ObjectId();
$record = [
    '_id' => $recordId, 'organization' => (string) $organizationId, 'type' => 'cooperation',
    'start' => '2024-01-01', 'end' => '2026-12-31',
    'created' => '2024-01-01', 'created_by' => 'someone-else',
    'description' => 'Keep metadata', 'custom-field' => ['a', 'b'],
    'documents' => [['filename' => 'contract.pdf', 'id' => 'document-id']],
    'infrastructures' => ['lab-1'], 'persons' => [['user' => 'reviewer']], 'units' => ['D1'],
];
$osiris->cooperations->insertOne($record);
$activityId = new MongoDB\BSON\ObjectId();
$osiris->activities->insertOne(['_id' => $activityId, 'cooperations' => [(string) $recordId]]);
$extend = Route::$routes['POST /crud/cooperations/extend/([a-fA-F0-9]{24})'][0];
$_POST = ['end' => '2028-02-29', 'organization' => 'injected', 'documents' => [], 'values' => ['description' => 'injected']];
$extend((string) $recordId);
$updated = $osiris->cooperations->findOne(['_id' => $recordId]);
check($updated['end'] === '2028-02-29' && $updated['updated_by'] === $_SESSION['username'] && $_SESSION['msg_type'] === 'success', 'A later valid date updates the existing record and audit metadata.');
$preserved = array_diff_key($updated, array_flip(['end', 'updated', 'updated_by']));
check($preserved === array_diff_key($record, ['end' => true]), 'Documents, custom metadata and all other fields remain unchanged, without duration history.');
check($osiris->activities->findOne(['_id' => $activityId])['cooperations'] === [(string) $recordId], 'Reverse activity associations remain unchanged.');
foreach ([null, '', [], '2028-02-30', 'not-a-date', '2028-02-29', '2027-12-31', '2023-12-31'] as $invalid) {
    $_POST = ['end' => $invalid];
    $before = $osiris->cooperations->findOne(['_id' => $recordId]);
    $extend((string) $recordId);
    check($osiris->cooperations->findOne(['_id' => $recordId]) === $before && $_SESSION['msg_type'] === 'error', 'Invalid, equal or earlier dates leave the record untouched.');
}
$osiris->cooperations->updateOne(['_id' => $recordId], ['$set' => ['end' => null]]);
$_POST = ['end' => '2029-01-01']; $extend((string) $recordId);
check($osiris->cooperations->findOne(['_id' => $recordId])['end'] === null && $_SESSION['msg_type'] === 'error', 'Open-ended cooperations cannot be shortened through the extension action.');
$view = preg_replace('/^require_once .*;\R/m', '', file_get_contents(BASEPATH . '/pages/cooperations/view.php'));
$cooperation = $record;
unset($cooperation['persons'], $cooperation['units']);
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(str_contains($html, 'href="#extendCooperationModal"') && str_contains($html, 'min="2027-01-01"') && str_contains($html, '/crud/cooperations/extend/' . $recordId), 'The finite cooperation detail offers a modal with a later minimum end date.');
$Settings->permissions = ['cooperations.view'];
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(!str_contains($html, 'extendCooperationModal'), 'View-only users do not receive the extension action or form.');
$Settings->permissions[] = 'cooperations.edit'; $cooperation['end'] = null;
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(!str_contains($html, 'extendCooperationModal'), 'Open-ended cooperations do not offer an extension action.');
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];
aborts(fn() => $extend(str_repeat('f', 24)), 404);
ob_end_clean(); echo $baselineOutput; echo 'Cooperation extension checks passed (' . ($checks - $baselineChecks) . " checks).\n";
