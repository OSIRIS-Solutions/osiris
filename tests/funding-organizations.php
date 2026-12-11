<?php
// Funders retain their key; references become unique string-ID arrays.
ob_start(); require __DIR__ . '/initiatives.php'; ob_end_clean();
$baseline = $checks;
loadIsolated('php/Project.php');
require_once BASEPATH . '/php/DatabaseMigration.php';
$first = new MongoDB\BSON\ObjectId('123456789012345678901234');
$second = new MongoDB\BSON\ObjectId('123456789012345678901235');
$osiris->organizations->documents = [];
$osiris->organizations->insertOne(['_id' => $first, 'name' => 'Funder & One']);
$osiris->organizations->insertOne(['_id' => $second, 'name' => 'Funder <Two>']);
$input = new MongoDB\Model\BSONArray([$first, (string) $second, ['$oid' => (string) $first], 'bad', '']);
check(array_map('strval', Organization::normalizeLinks($input)) === [(string) $first, (string) $second], 'Single, BSON and Extended JSON references normalize and deduplicate.');
foreach (['activities', 'projects', 'proposals', 'initiatives'] as $entity) {
    $values = validateValues(['funding_organization' => [(string) $first, (string) $second]], $DB, entity:$entity);
    check($values['funding_organization'] === [(string) $first, (string) $second], "$entity saves both funders as string IDs.");
    check(validateValues(['funding_organization' => ''], $DB, entity:$entity)['funding_organization'] === [], "$entity can clear all funders.");
}
$links = validateValues(['organization' => $first, 'university' => $second, 'organizations' => new MongoDB\Model\BSONArray([$first, $second])], $DB, entity:'activities');
check($links['organization'] === (string) $first && $links['university'] === (string) $second && $links['organizations'] === [(string) $first, (string) $second], 'All shared organization fields normalize references to strings while retaining cardinality.');
$html = Organization::formatLinks($osiris, [$first, $second]);
check(substr_count($html, '<a ') === 2 && str_contains($html, 'Funder &lt;Two&gt;'), 'All organization links are rendered and escaped.');
check(Organization::formatLinks($osiris, [$first, $second], false) === 'Funder & One, Funder <Two>', 'API and export display values remain plain strings.');
$format = new Document(false, 'web');
$format->doc = ['funding_organization' => [$first, $second]];
check($format->get_field('funding_organization') === $html, 'Activities use the same funder formatter.');
$format->usecase = 'word';
check($format->get_field('funding_organization') === 'Funder &amp; One, Funder &lt;Two&gt;', 'Word rendering has no internal organization links.');
$project = new class extends Project { public function __construct() { $this->project = []; } };
$project->project['funding_organization'] = [$first, $second];
check($project->printField('funding_organization', [$first, $second]) === $html, 'Project detail rows use the shared formatter.');
check($project->printField('scholarship', null, true) === 'Funder & One, Funder <Two>', 'Scholarship reads the same stored funder list and preserves the portfolio text contract.');
// Idempotent migration, including an unresolved old name which must survive.
foreach (['projects', 'proposals', 'activities', 'initiatives', 'conferences', 'infrastructures', 'deadlines', 'teaching', 'journals', 'news'] as $collection) $osiris->$collection = new MemoryCollection();
$osiris->projects->insertOne(['_id' => $first, 'funding_organization' => $first, 'university' => $second, 'collaborators' => [['organization' => $second, 'role' => 'partner']]]);
$osiris->activities->insertOne(['_id' => $first, 'funding_organization' => (string) $second]);
$osiris->initiatives->insertOne(['_id' => $first, 'funding_organization' => null]);
$osiris->proposals->insertOne(['_id' => $first, 'funding_organization' => 'Unresolved old funder']);
$osiris->infrastructures->insertOne(['_id' => $first, 'collaborators' => [$second], 'coordinator_organization' => $second]);
$osiris->teaching->insertOne(['_id' => $first, 'organization' => $second]);
ob_start(); loadIsolated('routes/migration/funding-organizations.php'); $report = ob_get_clean();
check(array_map('strval', $osiris->projects->findOne(['_id' => $first])['funding_organization']) === [(string) $first], 'Migration wraps old single references.');
check($osiris->activities->findOne(['_id' => $first])['funding_organization'][0] === (string) $second, 'Migration retains string IDs directly usable in JSON filters.');
check($osiris->initiatives->findOne(['_id' => $first])['funding_organization'] === [], 'Migration converts empty values into empty arrays.');
check($osiris->proposals->findOne(['_id' => $first])['funding_organization'] === ['Unresolved old funder'] && str_contains($report, 'role="alert"'), 'Unresolved names survive and produce a visible migration warning.');
$migrated = $osiris->projects->findOne(['_id' => $first]);
check($migrated['_id'] instanceof MongoDB\BSON\ObjectId && $migrated['funding_organization'] === [(string) $first], 'Primary keys remain ObjectIds; funding references are strings.');
check($migrated['university'] === (string) $second && $migrated['collaborators'] === [['organization' => (string) $second, 'role' => 'partner']], 'Single university links and partner metadata survive global conversion.');
$migratedInfrastructure = $osiris->infrastructures->findOne(['_id' => $first]);
check($migratedInfrastructure['collaborators'] === [(string) $second] && $migratedInfrastructure['coordinator_organization'] === (string) $second, 'Infrastructure partners and coordinator use strings.');
check($osiris->teaching->findOne(['_id' => $first])['organization'] === (string) $second, 'Teaching organization links use strings.');
$before = json_encode($osiris->projects->documents);
ob_start(); loadIsolated('routes/migration/funding-organizations.php'); ob_end_clean();
check(json_encode($osiris->projects->documents) === $before, 'Migration is safe to repeat.');
// Production report rendering must understand the new list metadata and ObjectIds.
loadIsolated('php/fields.php');
loadIsolated('php/project_fields.php');
loadIsolated('php/Report.php');
$plainFilter = ['$or' => [['funding_organization' => ['$in' => [(string) $first]]], ['funding_organization' => ['$size' => 0]]]];
check(ProjectFields::filterPaths($plainFilter) === $plainFilter, 'Organization filters need no conversion, including nested operators.');
$osiris->projects = new class extends MemoryCollection {
    public array $pipeline = [];
    public array $rows = [];
    public function aggregate($pipeline) {
        $this->pipeline = $pipeline;
        return new class($this->rows) extends ArrayIterator { public function toArray() { return $this->getArrayCopy(); } };
    }
};
$report = (new ReflectionClass(Report::class))->newInstanceWithoutConstructor();
$property = new ReflectionProperty(Report::class, 'DB'); $property->setValue($report, $DB);
$report->fields['projects'] = [
    'funding_organization' => ['id' => 'funding_organization', 'type' => 'list', 'label' => 'Funders', 'values' => [(string) $first => 'Funder & One', (string) $second => 'Funder <Two>']],
    'role' => ['id' => 'role', 'type' => 'string', 'label' => 'Role'],
];
$osiris->projects->rows = [['activity' => (string) $first, 'count' => 2], ['activity' => (string) $second, 'count' => 1]];
$step = ['collection' => 'projects', 'filter' => '{}', 'aggregate' => 'funding_organization'];
$table = $report->getTable($step);
check($table[1] === ['Funder & One', 2] && $table[2] === ['Funder <Two>', 1], 'Report tables resolve organization IDs to names without losing counts.');
check(in_array(['$unwind' => '$funding_organization'], $osiris->projects->pipeline, true), 'Reports count each funding organization separately.');
$method = new ReflectionMethod(Report::class, 'formatTable');
check(str_contains($method->invoke($report, $step), 'Funder &lt;Two&gt;'), 'HTML reports escape names while downloadable table data stays plain.');
$osiris->projects->rows = [['activity' => [$first, 'partner'], 'count' => 2]];
$twoDimensions = $report->getTable($step + ['aggregate2' => 'role']);
check($twoDimensions[1] === ['Funder & One', 2], 'Two-dimensional reports accept ObjectId group keys.');
echo 'Funding organization checks passed (' . ($checks - $baseline) . " checks).\n";
