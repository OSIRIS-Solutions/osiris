<?php

ob_start(); require __DIR__ . '/cooperation-routes.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
class LegacyCooperationCollection extends CooperationCollection
{
    public array $indexes = [];
    public bool $failWrite = false;
    public ?string $failCleanupFor = null;
    public function createIndex(array $keys, array $options) { $this->indexes[$options['name']] = [$keys, $options]; }
    public function updateOne(array $filter, array $update, array $options = []) {
        if ($this->failWrite && isset($update['$setOnInsert'])) { $this->failWrite = false; throw new RuntimeException('Simulated database error'); }
        if (isset($update['$unset']) && $this->failCleanupFor === (string) ($filter['_id'] ?? '')) { $this->failCleanupFor = null; throw new RuntimeException('Simulated cleanup interruption'); }
        $document = $this->findOne($filter);
        $inserted = 0;
        if ($document === null && !empty($options['upsert'])) {
            $this->insertOne(array_replace($filter, $update['$setOnInsert'] ?? [], $update['$set'] ?? []));
            $inserted = 1;
        } elseif ($document !== null) {
            foreach ($update['$unset'] ?? [] as $field => $unused) unset($document[$field]);
            $document = array_replace($document, $update['$set'] ?? []);
            $this->documents[(string) $document['_id']] = $document;
        }
        return new class($inserted) {
            public function __construct(private int $inserted) {}
            public function getUpsertedCount() { return $this->inserted; }
        };
    }
}
$osiris = (object) [];
foreach (['organizations', 'cooperations', 'adminGeneral', 'adminVocabularies'] as $collection) $osiris->$collection = new LegacyCooperationCollection();
$Settings->enabled = false;
$osiris->adminGeneral->insertOne(['id' => 'features', 'cooperations' => false]);
$osiris->adminVocabularies->insertOne(['id' => 'cooperation-type', 'values' => new MongoDB\Model\BSONArray([new MongoDB\Model\BSONDocument(['id' => 'custom', 'en' => 'Custom', 'de' => 'Eigener Typ'])])]);
$cases = [
    'Valid' => ['is_collaborator' => true, 'collaboration_start_date' => '2026-08-01', 'collaboration_end_date' => null],
    'Previous end' => ['is_collaborator' => true, 'collaboration_start_date' => '2020-01-01', 'collaboration_end_date' => '2022-01-01'],
    'String flag' => ['is_collaborator' => 'true', 'collaboration_start_date' => '2024-02-29'],
    'Missing start' => ['is_collaborator' => true],
    'Partial date' => ['is_collaborator' => true, 'collaboration_start_date' => ['year' => 2020]],
    '<script>Invalid date</script>' => ['is_collaborator' => true, 'collaboration_start_date' => '2026-02-30'],
    'BSON date' => ['is_collaborator' => true, 'collaboration_start_date' => new MongoDB\Model\BSONDocument(['year' => 2020, 'month' => 2, 'day' => 29])],
    'False' => ['is_collaborator' => false, 'collaboration_start_date' => null, 'collaboration_end_date' => null],
    'Empty fields' => ['collaboration_start_date' => '', 'collaboration_end_date' => ''],
    'Inactive dates' => ['is_collaborator' => false, 'collaboration_start_date' => '2020-01-01'],
    'No flag' => ['collaboration_start_date' => '2020-01-01'],
    'Invalid flag' => ['is_collaborator' => 'maybe', 'collaboration_start_date' => '2020-01-01'],
];
$ids = [];
foreach ($cases as $name => $values) {
    $ids[$name] = new MongoDB\BSON\ObjectId();
    $osiris->organizations->insertOne(['_id' => $ids[$name], 'name' => $name, 'url' => 'https://example.test'] + $values);
}
$osiris->organizations->insertOne(['_id' => 'custom-id', 'name' => 'Invalid organization ID'] + $cases['Valid']);
$independent = new MongoDB\BSON\ObjectId();
$osiris->cooperations->insertOne(['_id' => $independent, 'organization' => (string) $ids['Valid'], 'type' => 'cooperation', 'start' => '2010-01-01', 'end' => '2011-01-01']);
$source = preg_replace('/^require_once .*;\R/m', '', file_get_contents(BASEPATH . '/routes/migration/cooperations.php'));
$run = static function () use ($source, $osiris) {
    ob_start(); eval('?>' . $source); $report = ob_get_clean();
    return ['migrated' => $legacyCooperationMigrated, 'created' => $legacyCooperationCreated, 'undated' => $legacyCooperationUndated,
        'issues' => $legacyCooperationIssues, 'analyzed' => $legacyCooperationAnalyzed, 'report' => $report, 'date' => $legacyCooperationDate];
};
$result = $run();
$normalizeDate = $result['date'];
check($normalizeDate(['year' => '2020', 'month' => '02', 'day' => '29']) === '2020-02-29'
    && $normalizeDate(['year' => 2020, 'month' => 2]) === null
    && $normalizeDate(['year' => [], 'month' => 2, 'day' => 1]) === null
    && $normalizeDate(['year' => 2020, 'month' => 2, 'day' => 30]) === null, 'Date conversion never fills missing parts or normalizes an invalid calendar day.');
check($result['migrated'] === 4 && $result['created'] === 4 && $result['analyzed'] === 13, 'Four explicit valid cooperations are migrated while all legacy field combinations are analyzed.');
check(count($osiris->cooperations->documents) === 5 && isset($osiris->cooperations->documents[(string) $independent]), 'An independent cooperation for the same organization is preserved instead of being mistaken for the legacy relationship.');
foreach (['Valid', 'Previous end', 'String flag', 'BSON date'] as $name) {
    $cooperation = $osiris->cooperations->findOne(['legacy_organization_id' => (string) $ids[$name]]);
    check($cooperation['organization'] === (string) $ids[$name] && $cooperation['type'] === 'cooperation' && $cooperation['end'] === null, 'Migrated records have the organization reference, standard type and open end.');
    check(serialize($cooperation['legacy_cooperation']) === serialize($cases[$name]), 'Original cooperation values, including old end dates, remain intact in protected migration metadata.');
    $organization = $osiris->organizations->findOne(['_id' => $ids[$name]]);
    check(!array_intersect_key($organization, array_flip(Organization::LEGACY_COOPERATION_FIELDS)) && $organization['url'] === 'https://example.test', 'Only legacy cooperation fields are removed after the replacement exists.');
}
check($osiris->cooperations->findOne(['legacy_organization_id' => (string) $ids['Valid']])['start'] === '2026-08-01'
    && $osiris->cooperations->findOne(['legacy_organization_id' => (string) $ids['BSON date']])['start'] === '2020-02-29', 'ISO and complete BSON date arrays preserve the actual start date.');
check($result['undated'] === 3 && count($result['issues']) === 7, 'Missing dates and ambiguous or invalid source records are reported separately.');
foreach (['Missing start', 'Partial date', '<script>Invalid date</script>', 'Inactive dates', 'No flag', 'Invalid flag'] as $name) {
    check($osiris->organizations->findOne(['_id' => $ids[$name]]) === (['_id' => $ids[$name], 'name' => $name, 'url' => 'https://example.test'] + $cases[$name]), 'Unmigrated original values are preserved without inventing dates or interpreting ambiguous flags.');
}
check(!str_contains($result['report'], '<script>Invalid date</script>') && str_contains($result['report'], '&lt;script&gt;Invalid date&lt;/script&gt;'), 'Report entries are escaped.');
$card = end($GLOBALS['migrationCards']);
check($card[2] === 4 && str_contains($card[1], 'manually enable Cooperations') && !$Settings->enabled
    && $osiris->adminGeneral->findOne(['id' => 'features'])['cooperations'] === false, 'The report counts successful migrations and explains manual activation without enabling the module.');
check(array_column($osiris->adminVocabularies->findOne(['id' => 'cooperation-type'])['values'], 'id') === ['custom', 'cooperation'], 'The default type is appended to custom vocabularies without removing existing values.');
$before = serialize([$osiris->organizations->documents, $osiris->cooperations->documents]);
$repeat = $run();
check($repeat['created'] === 0 && $repeat['migrated'] === 0 && serialize([$osiris->organizations->documents, $osiris->cooperations->documents]) === $before, 'Repeating migration produces no duplicates or modifications to already migrated records.');
check($osiris->cooperations->indexes['legacy_organization_id_unique'][1]['unique'] === true, 'A partial unique index also prevents concurrent duplicate migrations.');
// Correcting one retained date permits a later retry.
$osiris->organizations->updateOne(['_id' => $ids['Missing start']], ['$set' => ['collaboration_start_date' => '2025-01-01']]);
$retry = $run();
check($retry['created'] === 1 && $retry['migrated'] === 1 && $osiris->cooperations->findOne(['legacy_organization_id' => (string) $ids['Missing start']])['start'] === '2025-01-01', 'A corrected legacy date can be migrated later without touching earlier records.');
// A failed replacement write must never remove source fields.
$failureId = new MongoDB\BSON\ObjectId();
$osiris->organizations->insertOne(['_id' => $failureId, 'name' => 'Write failure'] + $cases['Valid']);
$osiris->cooperations->failWrite = true;
$failed = $run();
check($osiris->cooperations->findOne(['legacy_organization_id' => (string) $failureId]) === null
    && isset($osiris->organizations->findOne(['_id' => $failureId])['is_collaborator']), 'A failed insert preserves every legacy field for retry.');
$run();
$cleanupId = new MongoDB\BSON\ObjectId();
$osiris->organizations->insertOne(['_id' => $cleanupId, 'name' => 'Cleanup failure'] + $cases['Valid']);
$osiris->organizations->failCleanupFor = (string) $cleanupId;
$interrupted = $run();
$existingId = $osiris->cooperations->findOne(['legacy_organization_id' => (string) $cleanupId])['_id'];
check($interrupted['created'] === 1 && $interrupted['migrated'] === 0 && isset($osiris->organizations->findOne(['_id' => $cleanupId])['is_collaborator']), 'An interruption after insertion leaves source data available.');
$recovered = $run();
check($recovered['created'] === 0 && $recovered['migrated'] === 1
    && $osiris->cooperations->findOne(['legacy_organization_id' => (string) $cleanupId])['_id'] === $existingId
    && !isset($osiris->organizations->findOne(['_id' => $cleanupId])['is_collaborator']), 'A resumed migration reuses the existing record and completes cleanup without a duplicate.');
check(str_contains(file_get_contents(BASEPATH . '/routes/migration/v3.0.0.php'), '/routes/migration/cooperations.php'), 'The migration runs as part of the shared 3.0 upgrade.');
ob_end_clean(); echo $baselineOutput; echo 'Legacy cooperation migration checks passed (' . ($checks - $baselineChecks) . " checks).\n";
