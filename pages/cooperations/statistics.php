<?php

/** Snapshot view using the common cooperation adapter, table and filters. */
$cooperationOverviewRows = [];
foreach (Cooperations::overviewRows($osiris, $Settings, referenceDate: $reportdate) as $row) {
    if ($row['status'] === 'active') $cooperationOverviewRows[] = $row;
}
$cooperationReportDate = $reportdate;
?>
<h1><i class="ph-duotone ph-chart-line-up" aria-hidden="true"></i> <?= t('common.statistics') ?></h1>
<h2 class="subtitle"><?= t('admin.cooperations') ?></h2>
<div class="btn-toolbar">
    <a href="<?= ROOTPATH ?>/cooperations"><i class="ph ph-arrow-left"></i> <?= t('cooperations.back_to_cooperations') ?></a>
</div>

<div class="alert signal">
    <p class="mb-0"><?= t('cooperations.statistics_basis') ?></p>
    <form action="<?= ROOTPATH ?>/cooperations/statistics" method="get" class="d-flex align-items-baseline gap-10 mt-10 flex-wrap">
        <label for="cooperation-reportdate" class="mb-0"><?= t('common.change_reporting_date') ?>:</label>
        <input type="date" id="cooperation-reportdate" name="reportdate" value="<?= e($reportdate) ?>" class="form-control w-auto d-inline-block" required>
        <button class="btn signal filled" type="submit"><?= t('action.update') ?></button>
    </form>
</div>
<h2 class="text-decoration-underline"><?= t('projects.reporting_date') ?>: <?= e(format_date($reportdate)) ?></h2>
<?php include BASEPATH . '/components/cooperation-overview.php'; ?>
