<?php

ob_start(); require __DIR__ . '/cooperation-routes.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
loadIsolated('routes/organizations.php');
class LegacyInputCollection extends CooperationCollection
{
    public function insertOne(array $document) {
        $document['_id'] ??= new MongoDB\BSON\ObjectId();
        parent::insertOne($document);
        return new class($document['_id']) {
            public function __construct(private $id) {}
            public function getInsertedId() { return $this->id; }
            public function getInsertedCount() { return 1; }
        };
    }
    public function updateOne(array $filter, array $update, array $options = []) {
        parent::updateOne($filter, $update, $options);
        return new class { public function getModifiedCount() { return 1; } };
    }
}
$Settings->permissions = ['organizations.edit'];
$osiris->organizations = new LegacyInputCollection();
$_POST = ['values' => ['name' => 'Legacy input test', 'is_collaborator' => true, 'collaboration_start_date' => '2026-01-01', 'collaboration_end_date' => '2027-01-01']];
ob_start(); Route::$routes['POST /crud/organizations/create'][0](); $response = json_decode(ob_get_clean(), true);
$saved = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($response['id'])]);
check(!array_intersect_key($saved, array_flip(Organization::LEGACY_COOPERATION_FIELDS)), 'Creating an organization ignores obsolete cooperation inputs.');
$_POST['values']['name'] = 'Updated organization';
ob_start(); Route::$routes['POST /crud/organizations/update/([A-Za-z0-9]*)'][0]($response['id']); ob_end_clean();
$saved = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($response['id'])]);
check($saved['name'] === 'Updated organization' && !array_intersect_key($saved, array_flip(Organization::LEGACY_COOPERATION_FIELDS)), 'Organization updates keep normal fields editable but cannot reintroduce the old cooperation structure.');
$osiris->organizations->updateOne(['_id' => $saved['_id']], ['$set' => ['is_collaborator' => true, 'collaboration_start_date' => null]]);
ob_start(); Route::$routes['POST /crud/organizations/update/([A-Za-z0-9]*)'][0]($response['id']); ob_end_clean();
$retained = $osiris->organizations->findOne(['_id' => $saved['_id']]);
check($retained['is_collaborator'] === true && $retained['collaboration_start_date'] === null && !isset($retained['collaboration_end_date']), 'Normal organization editing preserves legacy data retained for migration review and ignores forged replacements.');
foreach (['pages/organizations/edit.php', 'pages/organizations/view.php'] as $file) {
    $source = file_get_contents(BASEPATH . '/' . $file);
    check(!array_filter(Organization::LEGACY_COOPERATION_FIELDS, fn($field) => str_contains($source, $field)), 'Organization pages no longer render obsolete fields: ' . $file);
}
ob_end_clean(); echo $baselineOutput; echo 'Legacy cooperation interface checks passed (' . ($checks - $baselineChecks) . " checks).\n";
