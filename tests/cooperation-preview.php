<?php

ob_start(); require __DIR__ . '/cooperation-overview.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
[$preview, $middleware] = Route::$routes['GET /api/cooperations/organization/([a-fA-F0-9]{24})'];
check($middleware === 'login', 'The organization preview requires login.');
$Settings->features[] = 'cooperations';
$Settings->permissions = ['cooperations.view', 'cooperations.edit', 'infrastructures.view', 'projects.view'];
ob_start(); $preview((string) $partnerA); $json = ob_get_clean();
$data = json_decode($json, true, flags: JSON_THROW_ON_ERROR)['data'];
check(count($data) === 4 && !str_contains($json, 'Partner B'), 'The preview returns all three sources for this organization only.');
check(count(array_unique(array_column($data, 'origin'))) === 3 && isset($data[0]['period'], $data[0]['status']), 'The compact preview contains origin, duration and status.');
check(!str_contains($json, 'documents') && str_starts_with($data[0]['url'], ROOTPATH . '/'), 'Only display metadata and local detail links are exposed.');
$Settings->permissions = ['cooperations.view', 'cooperations.edit', 'infrastructures.view'];
ob_start(); $preview((string) $partnerA); $restrictedJson = ob_get_clean();
check(count(json_decode($restrictedJson, true)['data']) === 3 && !str_contains($restrictedJson, '/projects/view/'), 'The organization preview excludes inaccessible project partnerships.');
foreach ([['cooperations.edit'], ['cooperations.view'], []] as $permissions) {
    $Settings->permissions = $permissions;
    try { $preview((string) $partnerA); check(false, 'Preview rights are required.'); }
    catch (Aborted $error) { check($error->getCode() === 403, 'Preview rights are required.'); }
}
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];
$Settings->features = [];
try { $preview((string) $partnerA); check(false, 'Disabled cooperations are inaccessible.'); }
catch (Aborted $error) { check($error->getCode() === 404, 'Disabled cooperations are inaccessible.'); }
$Settings->features = ['cooperations'];
try { $preview(str_repeat('f', 24)); check(false, 'Unknown organizations are rejected.'); }
catch (Aborted $error) { check($error->getCode() === 404, 'Unknown organizations are rejected.'); }
ob_end_clean(); echo $baselineOutput; echo 'Cooperation preview checks passed (' . ($checks - $baselineChecks) . " checks).\n";
