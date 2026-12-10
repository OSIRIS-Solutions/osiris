<?php

/** Transitional migration: add phase fields while preserving legacy modules. */
require_once BASEPATH . '/php/Project.php';

require_once BASEPATH . '/php/FormBuilder.php';
require_once BASEPATH . '/php/Language.php';
require_once BASEPATH . '/php/ProjectFormMigration.php';

$Project = new Project();
$migrationLanguage = new Language(BASEPATH . '/lang');
$migrationLanguage->useDatabase($osiris);
$projectForms = new ProjectFormMigration($Project->FIELDS, $migrationLanguage);
$created = 0;
$existing = 0;

foreach ($osiris->adminProjects->find() as $projectType) {
    foreach ($projectType['phases'] ?? [] as $index => $phase) {
        $phase = DB::doc2Arr($phase);
        $hasFields = array_key_exists('fields', $phase);
        $fields = $hasFields
            ? $projectForms->upgradeFields(DB::doc2Arr($phase['fields']), $phase['id'])
            : $projectForms->fields($phase['id'], $phase['modules'] ?? []);
        // Apply the new default during migration, including earlier migrated forms.
        $comments = array_filter($fields, fn($field) => ($field['type'] ?? 'field') === 'field' && ($field['id'] ?? '') === 'comment');
        $fields = array_values(array_filter($fields, fn($field) => ($field['type'] ?? 'field') !== 'field' || ($field['id'] ?? '') !== 'comment'));
        $fields = array_merge($fields, array_values($comments));
        if ($hasFields && json_encode($fields) === json_encode($phase['fields'])) {
            $existing++;
            continue;
        }
        $path = 'phases.' . $index . '.fields';
        $result = $osiris->adminProjects->updateOne(
            ['_id' => $projectType['_id']],
            ['$set' => [$path => $fields]]
        );
        $created += $result->getModifiedCount();
    }
}

migrationCard(
    'Project phase forms prepared',
    'The new fields configuration preserves sections, field order and required fields. German companion fields use localized modules; German translations become optional. Project forms always include persons-project; institute-role and project-date replace their legacy inputs. Legacy project modules remain unchanged.',
    $created,
    'phase forms created',
    [['count' => $existing, 'label' => 'Existing phase forms preserved']]
);

$activitiesUpdated = 0;
foreach ($osiris->adminTypes->find() as $activityType) {
    if (in_array($activityType['id'], $activityFormUnresolvedIds ?? [], true)) continue;
    $modules = DB::doc2Arr($activityType['modules'] ?? []);
    $fields = DB::doc2Arr($activityType['fields'] ?? []);
    // The form migration reports damaged activity configurations without blocking the upgrade.
    if (!is_array($modules) || !is_array($fields)) continue;
    if (array_filter($modules, fn($module) => !is_string($module))) continue;
    $hasUniversity = in_array('university', $modules, true) || in_array('university*', $modules, true);
    foreach ($fields as $field) {
        if (($field['type'] ?? 'field') === 'field' && ($field['id'] ?? '') === 'university') $hasUniversity = true;
    }
    if (!$hasUniversity) continue;
    $fields = $projectForms->activityFields($modules, $fields);
    $osiris->adminTypes->updateOne(['_id' => $activityType['_id']], ['$set' => ['fields' => $fields], '$unset' => ['modules' => '']]);
    $activitiesUpdated++;
}
migrationCard(
    'Activity university fields migrated',
    'University fields in activity form configurations now use the publisher field. Field settings are preserved.',
    $activitiesUpdated,
    'Activity types updated'
);

// Migrate document content alongside the form configuration.
$contentUpdated = 0;
foreach (['projects', 'proposals'] as $collection) {
    foreach ($osiris->$collection->find() as $document) {
        $original = DB::doc2Arr($document);
        $set = [];
        $unset = [];
        foreach (['name', 'title', 'abstract'] as $field) {
            if (!array_key_exists($field, $original) && !array_key_exists($field . '_de', $original)) continue;
            $value = $original[$field] ?? '';
            if ($value instanceof Traversable) $value = iterator_to_array($value);
            $translations = is_array($value) ? $value : ['en' => (string) $value];
            if (empty($translations['de']) && !empty($original[$field . '_de'])) $translations['de'] = $original[$field . '_de'];
            if ($value !== $translations) $set[$field] = $translations;
            if (array_key_exists($field . '_de', $original)) $unset[$field . '_de'] = '';
        }
        if (empty($set) && empty($unset)) continue;
        $update = [];
        if ($set) $update['$set'] = $set;
        if ($unset) $update['$unset'] = $unset;
        $osiris->$collection->updateOne(['_id' => $original['_id']], $update);
        $contentUpdated++;
    }
}
migrationCard(
    'Project content localized',
    'Names, titles and abstracts now store English and German translations together. Existing translations are preserved.',
    $contentUpdated,
    'project and proposal records updated'
);
