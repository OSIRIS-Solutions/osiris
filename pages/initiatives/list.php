<?php

/** Shared initiative/objective overview, following the event/deadline navigation. */
$overviewIsObjective = ($overviewEntity ?? '') === 'objectives'
    || ($_GET['view'] ?? '') === 'objectives' || ($_GET['status'] ?? '') === 'objectives';
$overviewInitialState = match ($_GET['status'] ?? '') {
    'all' => '',
    'past' => 'past',
    default => 'active',
};
$initiatives = $osiris->initiatives->find()->toArray();
$objectives = $osiris->objectives->find()->toArray();
$overviewInitiatives = [];
$overviewObjectiveCounts = [];
foreach ($initiatives as $entry) $overviewInitiatives[(string) $entry['_id']] = Initiatives::text($entry['name'] ?? '');
foreach ($objectives as $entry) {
    $parent = (string) $entry['initiative'];
    $overviewObjectiveCounts[$parent] = ($overviewObjectiveCounts[$parent] ?? 0) + 1;
}
$overviewData = $overviewIsObjective ? $objectives : $initiatives;
$overviewShowParent = $overviewIsObjective;
$overviewId = 'initiative-overview';
$user = $osiris->persons->findOne(['username' => $_SESSION['username']]);
$visibleFields = Initiatives::visibleFields(Initiatives::fields($osiris), DB::doc2Arr($user['roles'] ?? []));
$visibleIds = array_column($visibleFields, 'id');
$overviewShowTitle = (bool) array_intersect(['title', 'title-loc'], $visibleIds);
?>
<h1>
    <i class="ph-duotone ph-compass"></i> <?= e(t('common.initiatives')) ?>
</h1>

<nav class="pills d-inline-block font-size-16" aria-label="<?= e(t('common.initiatives')) ?>">
    <a class="btn <?= !$overviewIsObjective ? 'active font-weight-bold' : '' ?>" href="<?= ROOTPATH ?>/initiatives" <?= !$overviewIsObjective ? 'aria-current="page"' : '' ?>><i class="ph-duotone ph-compass"></i> <?= t('common.initiatives') ?></a>
    <a class="btn <?= $overviewIsObjective ? 'active font-weight-bold' : '' ?>" href="<?= ROOTPATH ?>/initiatives/objectives" <?= $overviewIsObjective ? 'aria-current="page"' : '' ?>><i class="ph-duotone ph-target"></i> <?= t('initiatives.objectives') ?></a>
</nav>

<?php if (!$overviewIsObjective): ?>
<div class="btn-toolbar my-20">
    <a class="btn" href="<?= ROOTPATH ?>/initiatives/statistics<?= $overviewIsObjective ? '?view=objectives' : '' ?>"><i class="ph ph-chart-line-up"></i> <?= t('common.statistics') ?></a>
    <?php if ($Settings->hasPermission('initiatives.edit')): ?>
        <a class="" href="<?= ROOTPATH ?>/initiatives/new"><i class="ph ph-plus"></i> <?= e(t('initiatives.new')) ?></a>
    <?php endif; ?>
</div>
<?php elseif ($Settings->hasPermission('initiatives.edit')): ?>
    <p class="text-muted"><?= t('initiatives.add_objective_hint') ?></p>
<?php endif; ?>

<?php include BASEPATH . '/components/initiative-overview.php'; ?>