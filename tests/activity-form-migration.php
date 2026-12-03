<?php
// Configuration migration and the actual activity renderer; no MongoDB needed.
ob_start();
require __DIR__ . '/initiatives.php';
$baselineOutput = ob_get_clean();
ob_start();
$baselineChecks = $checks;
function runActivityFormMigration(): array
{
    global $osiris;
    $source = file_get_contents(BASEPATH . '/routes/migration/activity-forms.php');
    // Production classes are already loaded by the isolated fixture.
    $source = str_replace("require_once BASEPATH . '/php/Modules.php';", '', $source);
    ob_start();
    eval('?>' . $source);
    $output = ob_get_clean();
    return [$activityFormReport, $output];
}
function migrationCard(...$args): void {}

class ActivityMigrationCollection extends MemoryCollection
{
    public int $writes = 0;
    public function updateOne(array $filter, array $update)
    {
        foreach ($this->documents as &$document) {
            if (($document['_id'] ?? null) !== ($filter['_id'] ?? null)) continue;
            $document = array_replace($document, $update['$set'] ?? []);
            foreach ($update['$unset'] ?? [] as $key => $_) unset($document[$key]);
            $this->writes++;
            break;
        }
    }
}
$catalogue = get_class_vars(Modules::class)['all_modules'];
$osiris->adminFields->insertOne(['id' => 'event-type', 'name' => 'Contribution type', 'format' => 'string']);
foreach (['Type', 'title', 'note'] as $id) $osiris->adminFields->insertOne(['id' => $id, 'name' => $id, 'format' => 'string']);
$modern = [
    ['type' => 'heading', 'props' => ['text' => 'Our heading']],
    ['id' => 'title', 'type' => 'field', 'props' => ['label' => 'Our title', 'width' => 6]],
    ['id' => 'note', 'type' => 'custom', 'props' => ['roles' => 'editor', 'portfolio' => true]],
];
$osiris->adminTypes = new ActivityMigrationCollection();
foreach (
    [
        ['_id' => 'legacy', 'id' => 'legacy', 'modules' => ['title*', 'event-type*', 'date-range-ongoing', 'Type']],
        ['_id' => 'empty', 'id' => 'empty', 'fields' => [], 'modules' => ['authors*', 'note']],
        ['_id' => 'modern', 'id' => 'modern', 'fields' => $modern, 'modules' => ['obsolete']],
    ] as $type
) $osiris->adminTypes->insertOne($type);
$osiris->activities->insertOne(['_id' => 'record', 'type' => 'lecture', 'subtype' => 'legacy', 'event-type' => 'In Person', 'Type' => 'untouched']);
$dataBefore = serialize($osiris->activities->documents);
$customBefore = serialize($osiris->adminFields->documents);
[$report, $migrationOutput] = runActivityFormMigration();
check($report === ['converted' => 2, 'preserved' => 1, 'unresolved' => []], 'Legacy and empty forms are converted while existing layouts remain authoritative.');
$legacy = $osiris->adminTypes->findOne(['id' => 'legacy']);
check(array_column($legacy['fields'], 'id') === ['title', 'event-type', 'date-range-ongoing', 'Type'], 'Order and exact case of field IDs survive.');
check(array_column($legacy['fields'], 'type') === ['field', 'custom', 'field', 'custom'], 'New system modules cannot capture existing custom IDs; established system modules retain their meaning.');
check(array_column(array_column($legacy['fields'], 'props'), 'required') === [true, true, false, false], 'Legacy required flags survive.');
check($osiris->adminTypes->findOne(['id' => 'modern'])['fields'] === $modern, 'Existing headings, layout, roles, labels and portfolio options are unchanged.');
check(array_filter($osiris->adminTypes->documents, fn($type) => isset($type['modules'])) === [], 'Successfully migrated definitions no longer store modules.');
check(serialize($osiris->activities->documents) === $dataBefore && serialize($osiris->adminFields->documents) === $customBefore, 'No activity values or custom definitions are written, including type and Type.');
$writes = $osiris->adminTypes->writes;
runActivityFormMigration();
check($osiris->adminTypes->writes === $writes, 'Repeated migrations do not rewrite already migrated definitions.');

foreach (
    [
        ['_id' => 'unknown', 'id' => 'unknown', 'modules' => ['removed-module']],
        ['_id' => 'missing', 'id' => 'missing'],
        ['_id' => 'malformed', 'id' => 'malformed', 'modules' => 'title*'],
    ] as $type
) $osiris->adminTypes->insertOne($type);
$before = serialize($osiris->adminTypes->documents);
[$report, $migrationOutput] = runActivityFormMigration();
check(count($report['unresolved']) === 3 && serialize($osiris->adminTypes->documents) === $before, 'Unknown, missing and malformed configurations are reported and preserved instead of guessed.');
check(str_contains($migrationOutput, 'Some activity forms could not be migrated. Their configuration was preserved and the upgrade continues. You can repair these forms in the activity type administration.'), 'Unresolved forms produce a visible report and the migration returns normally.');

// Fresh installations use this same migration after inserting the shipped definitions.
$defaults = json_decode(file_get_contents(BASEPATH . '/settings.default.json'), true);
$shipped = [];
foreach ($defaults['activities'] as $category) {
    foreach ($category['subtypes'] as $type) {
        $type['_id'] = 'shipped-' . $type['id'];
        $type['id'] = 'shipped-' . $type['id'];
        $osiris->adminTypes->insertOne($type);
        $shipped[] = $type['id'];
    }
}
runActivityFormMigration();
foreach ($shipped as $id) {
    $type = $osiris->adminTypes->findOne(['id' => $id]);
    check(!empty($type['fields']) && !isset($type['modules']), 'The shipped type ' . $id . ' converts without empty forms.');
}

// A legacy-only definition must no longer silently render through the old path.
$modules = new Modules();
ob_start();
$modules->print_form('legacy');
$html = ob_get_clean();
check(str_contains($html, 'name="values[event-type]"') && !str_contains($html, 'name="values[type]"'), 'The migrated form renders its custom field through the explicit custom renderer.');
ob_start();
$modules->print_form('unknown');
$html = ob_get_clean();
check(str_contains($html, 'This activity form is unavailable. Please contact your OSIRIS administrator to run the activity form migration.') && !str_contains($html, '<input'), 'Unmigrated forms show a warning and cannot fall back to modules.');
ob_start();
$warning = ob_get_clean();
check(str_contains($warning, ROOTPATH . '/migrate/activity-forms') && str_contains($warning, 'This activity form has no usable migrated configuration. Run the activity form migration or configure the form below and save it. Existing activity data is preserved.'), 'The admin warning links to the dedicated migration.');

// Execute the administration route, retaining the real warning component.
$osiris->adminCategories = new MemoryCollection();
$osiris->adminCategories->insertOne(['id' => 'lecture', 'name' => 'Lecture', 'name_de' => 'Vortrag']);
foreach ($osiris->adminTypes->documents as &$type) {
    $type += ['parent' => 'lecture', 'name' => $type['id'], 'name_de' => $type['id']];
}
unset($type);
$source = file_get_contents(BASEPATH . '/routes/admin.php');
$source = str_replace('include_once BASEPATH . "/php/init.php";', 'global $DB, $osiris, $Settings;', $source);
$source = str_replace('include BASEPATH . "/pages/admin/form-builder.php";', "echo 'FORM_BUILDER_REACHED'; \$GLOBALS['activityTestRenderedFields'] = \$fields;", $source);
eval('?>' . $source);
$adminForm = Route::$routes['GET /admin/types/(.*)/fields'][0];
$Settings->permissions[] = 'admin.see';
$_GET = [];
$writes = $osiris->adminTypes->writes;
ob_start();
$adminForm('unknown');
$html = ob_get_clean();
check(str_contains($html, ROOTPATH . '/migrate/activity-forms') && str_contains($html, 'FORM_BUILDER_REACHED') && $osiris->adminTypes->writes === $writes, 'An unmigrated form warns and links to migration while allowing an administrator to repair it manually.');
$_GET = ['copy' => 'unknown'];
ob_start();
$adminForm('modern');
$html = ob_get_clean();
check(str_contains($html, ROOTPATH . '/migrate/activity-forms') && str_contains($html, 'FORM_BUILDER_REACHED') && $GLOBALS['activityTestRenderedFields'] === $modern, 'A broken copy source warns, permits manual editing and retains the valid target layout.');
ob_end_clean();
echo $baselineOutput;
echo 'Activity form migration checks passed (' . ($checks - $baselineChecks) . " checks).\n";
