<?php

/** Replace the old organization flag without enabling the optional module. */
require_once BASEPATH . '/php/Organization.php';
require_once BASEPATH . '/php/Initiatives.php';
require_once BASEPATH . '/setup/defaults.php';
setupDefaults($osiris, ['cooperations']);

// Institutional vocabularies override shipped values, so ensure the standard ID exists there too.
$legacyCooperationVocabulary = $osiris->adminVocabularies->findOne(['id' => 'cooperation-type']);
if ($legacyCooperationVocabulary) {
    $legacyCooperationTypes = array_map([DB::class, 'doc2Arr'], DB::doc2Arr($legacyCooperationVocabulary['values'] ?? []));
    if (!in_array('cooperation', array_column($legacyCooperationTypes, 'id'), true)) {
        $legacyCooperationTypes[] = ['id' => 'cooperation', 'en' => 'Cooperation', 'de' => 'Kooperation'];
        $osiris->adminVocabularies->updateOne(['id' => 'cooperation-type'], ['$set' => ['values' => $legacyCooperationTypes]]);
    }
}
$osiris->cooperations->createIndex(['legacy_organization_id' => 1], [
    'name' => 'legacy_organization_id_unique', 'unique' => true,
    'partialFilterExpression' => ['legacy_organization_id' => ['$exists' => true]],
]);
$legacyCooperationFields = array_fill_keys(Organization::LEGACY_COOPERATION_FIELDS, '');
$legacyCooperationFilter = ['$or' => array_map(static fn($field) => [$field => ['$exists' => true]], Organization::LEGACY_COOPERATION_FIELDS)];
$legacyCooperationAnalyzed = $legacyCooperationMigrated = $legacyCooperationCreated = $legacyCooperationUndated = $legacyCooperationEndDates = $legacyCooperationCleared = 0;
$legacyCooperationIssues = [];
$legacyCooperationDate = static function ($value): ?string {
    if ($value instanceof MongoDB\BSON\UTCDateTime) $value = $value->toDateTime()->format('Y-m-d');
    if ($value instanceof Traversable) $value = iterator_to_array($value);
    if (is_array($value)) {
        // Partial dates must not silently become January 1st or the first day of a month.
        foreach (['year', 'month', 'day'] as $part) {
            if (!isset($value[$part]) || (!is_int($value[$part]) && !is_string($value[$part])) || !preg_match('/^\d+$/D', (string) $value[$part])) return null;
        }
        if (!checkdate((int) $value['month'], (int) $value['day'], (int) $value['year']) || (int) $value['year'] > 9999) return null;
        $value = sprintf('%04d-%02d-%02d', $value['year'], $value['month'], $value['day']);
    }
    if (!is_string($value)) return null;
    try { return Initiatives::dateInput(trim($value)); }
    catch (InvalidArgumentException $error) { return null; }
};

foreach ($osiris->organizations->find($legacyCooperationFilter) as $legacyOrganization) {
    $legacyCooperationAnalyzed++;
    $legacyOrganization = DB::doc2Arr($legacyOrganization);
    $legacyOrganizationId = (string) $legacyOrganization['_id'];
    $legacyName = localized($legacyOrganization['name'] ?? $legacyOrganizationId);
    $legacyValues = array_intersect_key($legacyOrganization, $legacyCooperationFields);
    try {
        if (!DB::is_ObjectID($legacyOrganizationId)) throw new InvalidArgumentException('Invalid organization ID; original fields retained.');
        $legacyRawFlag = $legacyValues['is_collaborator'] ?? null;
        $legacyFlag = is_scalar($legacyRawFlag) ? filter_var($legacyRawFlag, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null;
        if (in_array($legacyRawFlag, [null, ''], true) && empty($legacyValues['collaboration_start_date']) && empty($legacyValues['collaboration_end_date'])) $legacyFlag = false;
        if ($legacyFlag !== true) {
            if ($legacyFlag !== false || !empty($legacyValues['collaboration_start_date']) || !empty($legacyValues['collaboration_end_date'])) {
                throw new InvalidArgumentException('Missing/invalid cooperation flag or an inactive flag with date information; original fields retained for manual review.');
            }
            $osiris->organizations->updateOne(['_id' => $legacyOrganization['_id']], ['$unset' => $legacyCooperationFields]);
            $legacyCooperationCleared++;
            continue;
        }
        $legacyStart = $legacyCooperationDate($legacyValues['collaboration_start_date'] ?? null);
        if ($legacyStart === null) {
            $legacyCooperationUndated++;
            throw new InvalidArgumentException('Missing, partial or invalid start date; no cooperation was created. Original fields retained. Correct the legacy date and rerun the migration.');
        }
        $legacyResult = $osiris->cooperations->updateOne(['legacy_organization_id' => $legacyOrganizationId], ['$setOnInsert' => [
            'organization' => $legacyOrganizationId, 'type' => 'cooperation', 'start' => $legacyStart, 'end' => null,
            'created' => date('Y-m-d'), 'created_by' => $_SESSION['username'] ?? 'migration',
            'legacy_cooperation' => $legacyValues,
        ]], ['upsert' => true]);
        $legacyCooperationCreated += $legacyResult->getUpsertedCount();
        // Only remove the old fields after the replacement is stored. The unique marker
        // also resumes cleanup safely if an earlier run stopped between these writes.
        $osiris->organizations->updateOne(['_id' => $legacyOrganization['_id']], ['$unset' => $legacyCooperationFields]);
        $legacyCooperationMigrated++;
        if (!empty($legacyValues['collaboration_end_date'])) $legacyCooperationEndDates++;
    } catch (Throwable $error) {
        $legacyCooperationIssues[] = ['id' => $legacyOrganizationId, 'name' => $legacyName, 'reason' => $error instanceof InvalidArgumentException ? $error->getMessage() : 'Database write failed; original organization fields retained. Retry the migration.'];
    }
}

migrationCard(
    'Legacy organization cooperations migrated',
    'Existing cooperation flags were converted to independent, open-ended cooperations with the standard type. Organization IDs and valid start dates were preserved. Entries with missing, partial or invalid start dates were not migrated; their original organization fields are retained for manual correction and a later migration run. Successfully migrated legacy values are retained as protected migration metadata. No module setting was changed. To view and manage the migrated cooperations, manually enable Cooperations under Admin > Features and assign the cooperation permissions.',
    $legacyCooperationMigrated,
    'Successfully migrated cooperations',
    [
        ['count' => $legacyCooperationAnalyzed, 'label' => 'Organizations with legacy fields analyzed'],
        ['count' => $legacyCooperationCreated, 'label' => 'New cooperation records created'],
        ['count' => $legacyCooperationUndated, 'label' => 'Entries not migrated because their start date needs review'],
        ['count' => $legacyCooperationCleared, 'label' => 'Empty non-cooperation flags removed'],
        ['count' => $legacyCooperationEndDates, 'label' => 'Old end dates retained in migration metadata; new end dates are open'],
        ['count' => count($legacyCooperationIssues), 'label' => 'Entries retained for manual review or retry'],
    ]
);
if ($legacyCooperationIssues) {
    echo '<div class="alert signal" role="alert"><h4>Entries not migrated</h4><ul>';
    foreach ($legacyCooperationIssues as $legacyEntry) {
        echo '<li>' . e($legacyEntry['name']) . ' (' . e($legacyEntry['id']) . '): ' . e($legacyEntry['reason']) . '</li>';
    }
    echo '</ul></div>';
}
