<?php

ob_start(); require __DIR__ . '/cooperation-overview.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
// Project cards are covered separately; this fixture keeps their feature disabled.
class Project {}
$Settings = new class {
    public array $features = ['cooperations'];
    public array $permissions = ['cooperations.view'];
    public function featureEnabled($feature, ...$args): bool { return in_array($feature, $this->features, true); }
    public function hasPermission($permission): bool { return in_array($permission, $this->permissions, true); }
    public function getActivityFilter($filter) { return ['$and' => [$filter, ['visible' => true]]]; }
};
$osiris = $overviewDatabase;
$osiris->activities = new CooperationCollection();
$osiris->activities->insertOne(['organization' => (string) $partnerA, 'visible' => true]);
$osiris->activities->insertOne(['organization' => (string) $partnerA, 'visible' => false]);
$organization = ['_id' => $partnerA, 'name' => 'Institute A', 'type' => 'education'];
$view = preg_replace('/^\s*(?:include_once|require_once) BASEPATH .*;\R/m', '', file_get_contents(BASEPATH . '/pages/organizations/view.php'));
$render = function () use (&$view, &$organization, &$Settings, &$osiris, &$DB) {
    ob_start(); eval('?>' . $view); return ob_get_clean();
};
$html = $render();
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//*[@data-organization-tab][1]')->item(0)->getAttribute('data-organization-tab') === 'general'
    && $xpath->query('//*[@data-organization-tab][2]')->item(0)->getAttribute('data-organization-tab') === 'cooperations', 'The cooperation tab immediately follows general information.');
check($xpath->query('//*[@data-organization-section="general"]//table')->length === 1
    && $xpath->query('//*[@data-organization-section="activities"]//*[@data-organization-activities]')->length === 1, 'Metadata and activities render in separate tab panels.');
check($xpath->query('//*[@data-organization-tab="activities"]//span')->item(0)->textContent === '1', 'Tab activity counts respect activity visibility.');
check(str_contains($html, '#section-cooperations') && !str_contains($html, 'Partner B'), 'Tabs have direct links and cooperation rows are restricted to the current organization.');
check($xpath->query('//*[@data-organization-tab="cooperations"]//span')->item(0)->textContent
    === (string) $xpath->query('//table[@id="cooperations-table"]/tbody/tr')->length, 'The cooperation tab index counts the rows of the aggregated organization overview.');
check(!str_contains($html, '/cooperations/new?organization='), 'View-only users do not receive the creation link.');
$Settings->permissions[] = 'cooperations.edit';
$html = $render();
check(str_contains($html, '/cooperations/new?organization=' . $partnerA), 'Editors can create a cooperation with this organization preselected.');
$routeSource = file_get_contents(BASEPATH . '/routes/cooperations.php');
$start = strpos($routeSource, '$cooperation = $_SESSION[\'cooperation_form\'][\'new\']');
$prefillSource = substr($routeSource, $start, strpos($routeSource, '$breadcrumb =', $start) - $start);
$_GET = ['organization' => (string) $partnerA];
eval($prefillSource);
check($cooperation['organization'] === (string) $partnerA, 'The new form receives the selected organization.');
$_SESSION['cooperation_form']['new'] = ['organization' => (string) $partnerB];
eval($prefillSource);
check($cooperation['organization'] === (string) $partnerB, 'Redisplayed input takes precedence over the organization in the URL.');
$_GET = ['organization' => ['invalid']];
try { eval($prefillSource); check(false, 'Invalid organization input is rejected.'); }
catch (Aborted $error) { check($error->getCode() === 400, 'Invalid organization input is rejected.'); }
$_GET = [];
$Settings->permissions = [];
$html = $render();
check(!str_contains($html, 'data-organization-tab="cooperations"') && !str_contains($html, 'data-cooperation-overview'), 'Without cooperation view rights, neither tab nor cooperation data is rendered.');
$Settings->permissions = ['cooperations.view']; $Settings->features = [];
$html = $render();
check(!str_contains($html, 'data-organization-tab="cooperations"') && !str_contains($html, 'data-cooperation-overview'), 'Disabling the module removes the tab and its overview.');
ob_end_clean(); echo $baselineOutput; echo 'Organization detail checks passed (' . ($checks - $baselineChecks) . " checks).\n";
