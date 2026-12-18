<?php
// Configured project details with production formatters and in-memory data.
ob_start(); require __DIR__ . '/initiatives.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
loadIsolated('php/ProjectFormMigration.php');
loadIsolated('php/ProjectForms.php');
loadIsolated('php/Project.php');
class DetailProject extends Project {
    public function __construct($document, private array $definition) {
        $this->project = $document;
        $this->FIELDS = array_column(json_decode(file_get_contents(BASEPATH . '/data/project-fields.json'), true), null, 'id');
    }
    public function getProjectType($id) { return $this->definition; }
}
$field = fn($id, $props = [], $type = 'field') => ['type' => $type, 'id' => $id, 'props' => $props];
$initiativeId = new MongoDB\BSON\ObjectId();
$osiris->initiatives->insertOne(['_id' => $initiativeId, 'name' => ['en' => 'Climate'], 'title' => ['en' => 'Climate research']]);
$osiris->adminFields->insertOne(['id' => 'local-reference', 'name' => 'Local reference', 'format' => 'string', 'values' => []]);
$programs = (new Vocabulary())->getValues('funding-program');
$schema = [
    ['type' => 'heading', 'props' => ['text' => 'Our details']],
    $field('website', ['label' => 'More information']),
    $field('initiatives'), $field('acronym'), $field('grant_sum'),
    $field('funding_program_select'), $field('abstract-loc'), $field('local-reference', [], 'custom'),
    $field('comment', ['roles' => 'admin']),
    ['type' => 'paragraph', 'props' => ['text' => '<b>Note</b>']],
    $field('name'), $field('title'), $field('project-date'), $field('funder'), $field('persons-project'),
];
$project = new DetailProject([
    'type' => 'grant', 'name' => ['en' => 'Project'], 'title' => ['en' => 'Full title'],
    'website' => 'https://example.org', 'initiatives' => [$initiativeId],
    'acronym' => '<script>bad</script>', 'grant_sum' => 1234.5,
    'local-reference' => 'Ref <42>', 'funding_program_select' => $programs[0]['id'], 'abstract' => ['en' => '<p>Rich summary</p>'],
    'comment' => 'Restricted',
], ['id' => 'grant', 'process' => 'proposal', 'phases' => [
    ['id' => 'project', 'modules' => [['module' => 'comment']], 'fields' => $schema],
    ['id' => 'approved', 'fields' => [$field('approval_date')]],
    ['id' => 'rejected', 'fields' => [$field('rejection_date')]],
]]);
$details = ProjectForms::details($project, 'project', ['scientist']);
$rows = array_column(array_filter($details, fn($row) => $row['type'] === 'field'), null, 'id');
check($details[0]['type'] === 'heading' && array_keys($rows)[0] === 'website', 'Configured headings and field order are preserved.');
check($rows['website']['label'] === 'More information' && str_contains($rows['website']['value'], 'href="https://example.org"'), 'Configured labels and shared website formatting are used.');
check(str_contains($rows['initiatives']['value'], 'Climate') && str_contains($rows['initiatives']['value'], 'Climate research'), 'New initiative modules render linked names and title tooltips.');
check($rows['acronym']['value'] === '&lt;script&gt;bad&lt;/script&gt;', 'Plain project text remains escaped.');
check($rows['grant_sum']['value'] === '1.234,50 €', 'Existing currency formatting is retained.');
check($rows['funding_program_select']['value'] === $programs[0]['en'], 'Project vocabulary modules read their own storage field and resolve labels.');
check($rows['local-reference']['label'] === 'Local reference' && $rows['local-reference']['value'] === 'Ref &lt;42&gt;', 'Configured custom fields use their labels and value formatter.');
check($rows['abstract-loc']['value'] === '<p>Rich summary</p>', 'Localized rich text retains its formatting.');
check(!isset($rows['comment']), 'Role-restricted fields and stale legacy modules are not displayed.');
$adminDetails = ProjectForms::details($project, 'project', ['admin']);
check(in_array('comment', array_column($adminDetails, 'id'), true), 'Authorized users see role-restricted fields.');
$project->isProposal = true;
$project->project['persons'] = [['name' => 'Applicant', 'role' => 'applicant']];
check(!in_array('persons-project', array_column(ProjectForms::details($project, 'project'), 'id'), true), 'Proposal persons are reserved for the shared sidebar cards instead of being repeated in the detail table.');
$project->isProposal = false;
$project->project['rejection_date'] = '2026-01-02';
$rejected = ProjectForms::details($project, 'rejected');
check(array_column($rejected, 'id') === ['rejection_date'], 'Rejected details use their own configuration without project persons.');
$Project = $project; $edit_perm = false;
ob_start(); include BASEPATH . '/components/project-details.php'; $html = ob_get_clean();
check(str_contains($html, 'Our details') && str_contains($html, '&lt;b&gt;Note&lt;/b&gt;') && !str_contains($html, 'Restricted'), 'The shared table component renders layout text safely.');
check(str_contains($html, 'data-rich-text-preview') && str_contains($html, '<p>Rich summary</p>'), 'Project abstracts use the shared preview in the web component.');
$unsafe = '<p onclick="attack()"><strong>Project details</strong><script>attack()</script></p>';
$project->project['abstract'] = ['en' => $unsafe];
$details = ProjectForms::details($project, 'project', ['scientist']);
$rows = array_column(array_filter($details, fn($row) => $row['type'] === 'field'), null, 'id');
check($rows['abstract-loc']['value'] === $unsafe && $rows['abstract-loc']['richtext'], 'Shared project data remains unchanged and only marks rich text for the web view.');
ob_start(); include BASEPATH . '/components/project-details.php'; $html = ob_get_clean();
check(str_contains($html, '<strong>Project details</strong>') && !str_contains($html, 'attack()'), 'Project detail rendering removes executable content while preserving formatting.');

// A historical proposal must remain readable after its type switches to direct projects.
$historical = new DetailProject(['type' => 'grant', 'name' => ['en' => 'Historical proposal'], 'title' => ['en' => 'Saved title']],
    ['id' => 'grant', 'process' => 'project', 'phases' => [['id' => 'proposed', 'fields' => [$field('title-loc')]]]]);
$details = ProjectForms::details($historical, 'proposed');
check($details[0]['type'] === 'warning' && str_contains(implode('', array_column($details, 'value')), 'Saved title'), 'Unavailable historical phases show a warning and preserve their saved detail fields.');
$Settings->permissions[] = 'admin.see';
$details = ProjectForms::details($historical, 'proposed');
check($details[0]['url'] === ROOTPATH . '/admin/projects/1/grant', 'Administrators can directly repair the project type configuration.');
ob_start(); include BASEPATH . '/components/project-details.php'; echo '<footer>Still rendered</footer>'; $warningHtml = ob_get_clean();
check(str_contains($warningHtml, 'role="alert"') && str_contains($warningHtml, '/admin/projects/1/grant') && str_contains($warningHtml, 'Still rendered'), 'The warning renders safely and subsequent page content remains reachable.');
array_pop($Settings->permissions);
ob_end_clean(); echo $baselineOutput; echo 'Project detail checks passed (' . ($checks - $baselineChecks) . " checks).\n";
