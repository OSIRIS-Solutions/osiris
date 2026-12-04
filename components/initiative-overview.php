<?php
/** Searchable rows and the standard right-hand filters, also used within an initiative. */
if (!class_exists('Vocabulary')) require_once BASEPATH . '/php/Vocabulary.php';
$overviewVocabulary = new Vocabulary();
$overviewShowParent = $overviewShowParent ?? true;
$overviewFilters = [
    'state' => ['label' => t('initiatives.lifetime_status'), 'values' => [
        'active' => t('initiatives.active_entries'), 'current' => t('initiatives.ongoing'),
        'planned' => t('common.planned'), 'expired' => t('initiatives.expired'), 'past' => t('initiatives.past'),
    ]],
    'archive' => ['label' => t('initiatives.archiving'), 'values' => ['0' => t('initiatives.not_archived'), '1' => t('initiatives.archived')]],
];
$overviewTypes = [];
if ($overviewIsObjective) {
    foreach ($overviewData as $entry) {
        $type = $entry['type'] ?? 'objective';
        $overviewTypes[$type] = $overviewVocabulary->getValue('objective-type', $type, $type);
    }
    asort($overviewTypes, SORT_NATURAL | SORT_FLAG_CASE);
    $overviewFilters['type'] = ['label' => t('initiatives.type'), 'values' => $overviewTypes];
    if ($overviewShowParent) {
        $parentNames = array_intersect_key($overviewInitiatives, array_flip(array_map(fn($entry) => (string) $entry['initiative'], $overviewData)));
        asort($parentNames, SORT_NATURAL | SORT_FLAG_CASE);
        $overviewFilters['initiative'] = ['label' => t('common.initiative'), 'values' => $parentNames];
    }
}
?>
<div class="row row-eq-spacing" data-initiative-overview data-initial-state="<?= e($overviewInitialState ?? 'active') ?>">
    <div class="col-lg-9 order-last order-sm-first">
        <table class="table w-full" id="<?= e($overviewId) ?>" data-overview-table>
            <thead><tr>
                <th data-column="name" data-natural><?= $overviewIsObjective ? t('initiatives.objective') : t('common.initiative') ?></th>
                <?php if ($overviewIsObjective): ?><th data-column="type"><?= t('initiatives.type') ?></th><?php endif; ?>
                <?php if ($overviewIsObjective && $overviewShowParent): ?><th data-column="initiative"><?= t('common.initiative') ?></th><?php endif; ?>
                <th data-column="period"><?= t('projects.time_frame') ?></th>
                <th data-column="status"><?= t('common.status') ?></th>
                <th data-column="rank" data-hidden><?= t('common.status') ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($overviewData as $entry):
                $entry = DB::doc2Arr($entry);
                $entryId = (string) $entry['_id'];
                $name = Initiatives::text($entry['name'] ?? '');
                $code = $overviewIsObjective ? ($entry['code'] ?? '') : '';
                $archived = !empty($entry['inactive']);
                $state = Initiatives::isExpired($entry) ? 'expired'
                    : ((valueFromDateArray($entry['start_date'] ?? $entry['start'] ?? null) ?? '') > date('Y-m-d') ? 'planned' : 'current');
                $active = !$archived && $state !== 'expired';
                $parentId = $overviewIsObjective ? (string) $entry['initiative'] : '';
                $type = $overviewIsObjective ? ($entry['type'] ?? 'objective') : '';
                $url = ROOTPATH . '/initiatives/' . ($overviewIsObjective ? 'objectives/' : '') . 'view/' . rawurlencode($entryId);
            ?>
                <tr data-state="<?= $state ?>" data-archive="<?= $archived ? '1' : '0' ?>" data-active="<?= $active ? '1' : '0' ?>" data-type="<?= e($type) ?>" data-initiative="<?= e($parentId) ?>">
                    <td data-order="<?= e($code !== '' ? $code : $name) ?>" data-search="<?= e(trim($code . ' ' . $name . ' ' . (!$overviewIsObjective && !empty($overviewShowTitle) ? Initiatives::text($entry['title'] ?? '') : '') . ' ' . $description)) ?>">
                        <?php if ($code !== ''): ?><small class="badge"><?= e($code) ?></small><?php endif; ?>
                        <h6 class="m-0"><a href="<?= e($url) ?>"><?= e($name) ?></a></h6>
                        <?php if (!$overviewIsObjective && !empty($overviewShowTitle) && !empty($entry['title'])): ?><div><?= e(Initiatives::text($entry['title'])) ?></div><?php endif; ?>
                        <?php if (!$overviewIsObjective && !empty($overviewObjectiveCounts[$entryId])): ?><a href="<?= e($url) ?>#objectives" class="badge mt-5"><i class="ph ph-target"></i> <?= (int) $overviewObjectiveCounts[$entryId] ?> <?= t('initiatives.objectives') ?></a><?php endif; ?>
                    </td>
                    <?php if ($overviewIsObjective): ?><td><span class="badge"><?= e($overviewTypes[$type]) ?></span></td><?php endif; ?>
                    <?php if ($overviewIsObjective && $overviewShowParent): ?><td><a href="<?= ROOTPATH ?>/initiatives/view/<?= rawurlencode($parentId) ?>#objectives"><?= e($overviewInitiatives[$parentId] ?? $parentId) ?></a></td><?php endif; ?>
                    <td data-order="<?= e(valueFromDateArray($entry['start_date'] ?? $entry['start'] ?? null) ?? '') ?>"><?= e(Initiatives::period($entry)) ?></td>
                    <td>
                        <span class="badge <?= $state === 'expired' ? 'warning' : 'primary' ?>"><?= t($state === 'planned' ? 'common.planned' : ($state === 'expired' ? 'initiatives.expired' : 'initiatives.ongoing')) ?></span>
                        <?php if ($archived): ?><span class="badge muted"><?= t('initiatives.archived') ?></span><?php endif; ?>
                    </td>
                    <td><?= $active ? '0' : '1' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <aside class="col-lg-3 filter-wrapper">
        <div class="filters content">
            <div class="title"><?= t('search.filter') ?></div>
            <div data-active-filters></div>
            <?php foreach ($overviewFilters as $group => $definition): if (!$definition['values']) continue; ?>
                <h6><?= e($definition['label']) ?> <a href="#" class="float-right" data-clear-filter="<?= $group ?>" aria-label="<?= e(t('action.remove') . ': ' . $definition['label']) ?>"><i class="ph ph-x"></i></a></h6>
                <div class="filter">
                    <table class="table small simple" data-filter-group="<?= $group ?>" data-label="<?= e($definition['label']) ?>"><tbody>
                    <?php foreach ($definition['values'] as $value => $label): ?>
                        <tr><td><a href="#" class="item" data-list-filter="<?= $group ?>" data-filter-value="<?= e($value) ?>"><span><?= e($label) ?></span></a></td></tr>
                    <?php endforeach; ?>
                    </tbody></table>
                </div>
            <?php endforeach; ?>
        </div>
    </aside>
</div>
<?php if (empty($initiativeOverviewScriptLoaded)): $initiativeOverviewScriptLoaded = true; ?>
<script src="<?= ROOTPATH ?>/js/initiative-overview.js?v=<?= OSIRIS_BUILD ?>" defer></script>
<?php endif; ?>
