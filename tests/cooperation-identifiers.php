<?php

// Exercise configured identifier fields through the actual create/update callbacks.
ob_start(); require __DIR__ . '/cooperation-routes.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
$Settings->enabled = true;
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];
$fields = [...setupDefinition('cooperations')['fields'], ['id' => 'internal_number', 'type' => 'field', 'props' => []]];
$osiris->adminGeneral->updateOne(['id' => 'cooperation-fields'], ['$set' => ['fields' => $fields]]);
$osiris->cooperations = new CooperationCollection();
foreach (['12345', '0012345', '0', '1.0', '123456789012345678901234567890', '  ABC-2026/01  '] as $identifier) {
    $_POST = ['values' => $input + ['internal_number' => $identifier]];
    Route::$routes['POST /crud/cooperations/create'][0]();
    $saved = $osiris->cooperations->findOne(['internal_number' => trim($identifier)]);
    check($saved !== null && $saved['internal_number'] === trim($identifier), 'Creating preserves numeric, long and zero-prefixed identifiers as trimmed strings.');
    $_POST = ['values' => $input + ['internal_number' => '  987654321098765432109876543210  ']];
    Route::$routes['POST /crud/cooperations/update/([a-fA-F0-9]{24})'][0]((string) $saved['_id']);
    $updated = $osiris->cooperations->findOne(['_id' => $saved['_id']]);
    check($updated['internal_number'] === '987654321098765432109876543210', 'Updating preserves the exact identifier without float conversion or rounding.');
}
ob_end_clean(); echo $baselineOutput; echo 'Cooperation identifier checks passed (' . ($checks - $baselineChecks) . " checks).\n";
