<?php

ob_start(); require __DIR__ . '/command-palette-initiatives.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
loadIsolated('php/SidebarNav.php');
class CooperationNavigationSettings extends InitiativePaletteSettings
{
    public array $sidebarFavorites = [];
    public function featureEnabled($feature) { return $this->enabled && $feature === 'cooperations'; }
    public function resourceHubLabel() { return 'Resources'; }
    public function resourceHubIcon() { return 'squares-four'; }
    public function getQueueCount() { return 0; }
}
$Settings = new CooperationNavigationSettings();
$Settings->osiris = $osiris;
$osiris->organizations = new MemoryCollection();
$_SERVER['REQUEST_URI'] = '/cooperations';
$list = preg_replace('/^include_once .*;\R/m', '', file_get_contents(BASEPATH . '/pages/organizations/list.php'));
foreach ([false, true] as $enabled) {
    foreach ([[], ['cooperations.edit'], ['cooperations.view'], ['cooperations.view', 'cooperations.edit']] as $permissions) {
        $Settings->enabled = $enabled;
        $Settings->permissions = $permissions;
        $allowed = $enabled && in_array('cooperations.view', $permissions, true);
        $items = array_column((new CommandPalette($Settings))->get()['groups'][0]['items'], null, 'url');
        check(isset($items['/cooperations']) === $allowed, 'Palette navigation requires the active feature and view right.');
        $sidebar = (new SidebarNav($Settings))->render();
        check(str_contains($sidebar, 'href="' . ROOTPATH . '/cooperations"') === $allowed, 'Sidebar navigation requires the active feature and view right.');
        if ($allowed) {
            check(strpos($sidebar, 'href="' . ROOTPATH . '/organizations"') < strpos($sidebar, 'href="' . ROOTPATH . '/cooperations"'), 'Cooperations follow organisations in the sidebar.');
            check($items['/cooperations']['icon'] === 'handshake', 'The palette uses the cooperation icon.');
        }
        ob_start(); eval('?>' . $list); $html = ob_get_clean();
        check(str_contains($html, 'href="' . ROOTPATH . '/cooperations"') === $allowed, 'The organisation overview link uses the identical guard.');
    }
}
ob_end_clean(); echo $baselineOutput; echo 'Cooperation navigation checks passed (' . ($checks - $baselineChecks) . " checks).\n";
