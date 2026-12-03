<?php

/** One-time conversion of form configuration; activity values and custom field IDs stay untouched. */
require_once BASEPATH . '/php/Modules.php';
$activityModuleDefinitions = get_class_vars(Modules::class)['all_modules'];
$activityCustomIds = array_column($osiris->adminFields->find()->toArray(), 'id');
// A legacy custom field must not become a system module introduced in 3.0.
$activityNewModules = [
    'abstract-loc', 'contact-email', 'deadline-date', 'deadline-description',
    'deadline-title', 'deadline-type', 'description', 'description-loc',
    'event-description', 'event-public', 'event-title', 'event-type',
    'infrastructure-access', 'infrastructure-category', 'infrastructure-collaborative',
    'infrastructure-date', 'infrastructure-id', 'infrastructure-link', 'infrastructure-type',
    'initiatives', 'initiatives-objectives', 'institute-role', 'name', 'name-loc',
    'objectives', 'persons', 'persons-project', 'persons-role', 'project-date',
    'project-date-proposed', 'subtitle-loc', 'title-loc', 'title_full', 'url', 'website',
];
$activityFieldsFromModules = static function (array $legacy) use ($activityModuleDefinitions, $activityCustomIds, $activityNewModules): array {
    $fields = [];
    foreach ($legacy as $module) {
        if (!is_string($module) || !preg_match('/^([A-Za-z0-9_-]+)(\*)?$/D', $module, $match)) {
            throw new InvalidArgumentException('Invalid legacy module identifier.');
        }
        $id = $match[1];
        $system = isset($activityModuleDefinitions[$id]);
        $custom = in_array($id, $activityCustomIds, true);
        if (!$system && !$custom) throw new InvalidArgumentException('Unknown legacy module: ' . $id);
        // Existing 2.x system modules take precedence, as in the old renderer.
        $kind = $custom && (!$system || in_array($id, $activityNewModules, true)) ? 'custom' : 'field';
        $fields[] = ['id' => $id, 'type' => $kind, 'props' => ['required' => isset($match[2])]];
    }
    return $fields;
};

$activityFormReport = ['converted' => 0, 'preserved' => 0, 'unresolved' => []];
$activityFormUnresolvedIds = [];
foreach ($osiris->adminTypes->find() as $type) {
    $type = DB::doc2Arr($type);
    $fields = $type['fields'] ?? [];
    if ($fields instanceof Traversable) $fields = DB::doc2Arr($fields);
    if (!is_array($fields)) {
        $activityFormUnresolvedIds[] = $type['id'];
        $activityFormReport['unresolved'][] = $type['id'];
        continue;
    }
    $converted = false;
    if (!$fields) {
        try {
            $legacy = DB::doc2Arr($type['modules'] ?? []);
            if (!is_array($legacy)) throw new InvalidArgumentException('Invalid legacy module list.');
            $fields = $activityFieldsFromModules($legacy);
        } catch (InvalidArgumentException $error) {
            $activityFormUnresolvedIds[] = $type['id'];
            $activityFormReport['unresolved'][] = $type['id'] . ': ' . $error->getMessage();
            continue;
        }
        if (!$fields) {
            $activityFormUnresolvedIds[] = $type['id'];
            $activityFormReport['unresolved'][] = $type['id'];
            continue;
        }
        $converted = true;
    }
    // One atomic update per type; repeat runs preserve modern layouts.
    if ($converted || array_key_exists('modules', $type)) {
        $osiris->adminTypes->updateOne(
            ['_id' => $type['_id']],
            ['$set' => ['fields' => $fields], '$unset' => ['modules' => '']]
        );
    }
    $activityFormReport[$converted ? 'converted' : 'preserved']++;
}
migrationCard(
    'Activity forms migrated',
    'Legacy module lists have been converted to fields. Existing form layouts and activity data are preserved.',
    $activityFormReport['converted'],
    'Activity types updated',
    [['count' => $activityFormReport['preserved'], 'label' => 'Existing forms preserved']]
);
if ($activityFormReport['unresolved']) {
    echo '<div class="alert signal"><p>' . e('Some activity forms could not be migrated. Their configuration was preserved and the upgrade continues. You can repair these forms in the activity type administration.') . '</p><ul>';
    foreach ($activityFormReport['unresolved'] as $problem) echo '<li>' . e($problem) . '</li>';
    echo '</ul></div>';
}
