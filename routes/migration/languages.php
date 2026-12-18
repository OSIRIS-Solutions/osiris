<?php

/**
 * Test migration for legacy adminGeneral *_label settings.
 *
 * The legacy settings remain untouched so the migration can be inspected and
 * repeated safely while their consumers are moved to translation keys.
 */

require_once BASEPATH . '/php/LanguageOverrides.php';

$labelKeyMap = [
    'infrastructures_label' => 'common.infrastructures',
    'topics_label' => 'common.research_topics',
    'tags_label' => 'common.tags',
    'journals_label' => 'common.journals',
    'impact_label' => 'common.cite_factor',
];

$repository = new LanguageOverrides($osiris, BASEPATH . '/lang');
$catalogues = [
    'en' => $repository->catalogue('en'),
    'de' => $repository->catalogue('de'),
];
$existingOverrides = [
    'en' => $repository->all('en'),
    'de' => $repository->all('de'),
];

$storedLabels = $osiris->adminGeneral->find([
    'key' => new MongoDB\BSON\Regex('_label$'),
], [
    'sort' => ['key' => 1],
])->toArray();

$rows = [];
$created = 0;
$unchanged = 0;
$existing = 0;
$skipped = 0;

foreach ($storedLabels as $document) {
    $document = DB::doc2Arr($document);
    $legacyKey = (string) ($document['key'] ?? '');
    $translationKey = $labelKeyMap[$legacyKey] ?? null;

    if ($translationKey === null) {
        $rows[] = [
            'legacy_key' => $legacyKey,
            'translation_key' => '—',
            'language' => '—',
            'value' => '',
            'status' => 'skipped',
            'message' => 'No matching translation key is configured.',
        ];
        $skipped++;
        continue;
    }

    $values = DB::doc2Arr($document['value'] ?? []);
    if (!is_array($values)) {
        $values = [];
    }

    foreach (['en', 'de'] as $language) {
        $value = trim((string) ($values[$language] ?? ''));
        $row = [
            'legacy_key' => $legacyKey,
            'translation_key' => $translationKey,
            'language' => $language,
            'value' => $value,
            'status' => '',
            'message' => '',
        ];

        if ($value === '') {
            $row['status'] = 'skipped';
            $row['message'] = 'No stored value exists for this language.';
            $skipped++;
        } elseif (!isset($catalogues[$language][$translationKey])) {
            $row['status'] = 'skipped';
            $row['message'] = 'The target translation key does not exist.';
            $skipped++;
        } elseif (isset($existingOverrides[$language][$translationKey])) {
            $row['status'] = 'existing';
            $row['message'] = 'An override already exists and was not changed.';
            $existing++;
        } elseif ($value === $catalogues[$language][$translationKey]['default']) {
            $row['status'] = 'unchanged';
            $row['message'] = 'The value matches the standard translation; no override is needed.';
            $unchanged++;
        } else {
            try {
                $repository->save(
                    $language,
                    $translationKey,
                    $value,
                    (string) ($_SESSION['username'] ?? 'migration')
                );
                $existingOverrides[$language][$translationKey] = ['value' => $value];
                $row['status'] = 'created';
                $row['message'] = 'Override created.';
                $created++;
            } catch (Throwable $exception) {
                $row['status'] = 'skipped';
                $row['message'] = $exception->getMessage();
                $skipped++;
            }
        }

        $rows[] = $row;
    }
}

?>
<div class="migration-report">
    <h1>Migrate language labels</h1>

    <div class="migration-card">
        <h3 class="migration-ok">✓ Language label migration completed</h3>
        <p>
            Stored English and German label settings were converted to language overrides. Existing overrides and legacy settings were left unchanged.
        </p>
        <div class="migration-summary">
            <div class="migration-stat"><strong><?= $created ?></strong><span>Created</span></div>
            <div class="migration-stat"><strong><?= $existing ?></strong><span>already present</span></div>
            <div class="migration-stat"><strong><?= $unchanged ?></strong><span>standard values</span></div>
            <div class="migration-stat"><strong><?= $skipped ?></strong><span>skipped</span></div>
        </div>
    </div>

    <?php if (empty($storedLabels)) { ?>
        <div class="alert signal">
            No stored label settings were found.
        </div>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="table simple small">
                <thead>
                    <tr>
                        <th>Legacy setting</th>
                        <th>Translation key</th>
                        <th>Language</th>
                        <th>Value</th>
                        <th>Result</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row) { ?>
                        <tr>
                            <td><code><?= e($row['legacy_key']) ?></code></td>
                            <td><code><?= e($row['translation_key']) ?></code></td>
                            <td><?= e(strtoupper($row['language'])) ?></td>
                            <td><?= e($row['value']) ?></td>
                            <td>
                                <?php if ($row['status'] === 'created') { ?>
                                    <span class="text-success">✓</span>
                                <?php } elseif ($row['status'] === 'skipped') { ?>
                                    <span class="text-danger">–</span>
                                <?php } else { ?>
                                    <span class="text-muted">•</span>
                                <?php } ?>
                                <?= e($row['message']) ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>
