<?php

/**
 * Page to analyse patents
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link /patents
 *
 * @package OSIRIS
 * @since 2.x.x
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

$user = $user ?? $_SESSION['username'];

$filter = $Settings->getActivityFilter([
    'subtype' => 'patents',
], $user);

$patents = $osiris->activities->find($filter)->toArray();

$all = count($patents);

$statuses = [
    'preparation' => t('common.in_preparation'),
    'filed' => t('activities.patent_status_filed'),
    'granted' => t('common.granted'),
    'expired' => t('activities.patent_status_expired'),
];

$patent_count_table = [];
$expiering_next = [];
$years = [];

if ($all > 0) {
    foreach ($patents as $patent) {
        $status = $patent['patent-status'] ?? 'unknown';
        $year = $patent['year'] ?? null;
        if ($year) {
            if (!isset($patent_count_table[$year])) {
                $patent_count_table[$year] = [];
            }
            if (!isset($patent_count_table[$year][$status])) {
                $patent_count_table[$year][$status] = 0;
            }
            $patent_count_table[$year][$status]++;
            $years[$year] = $year;
        }
    }
    ksort($years);

    $today = strtotime('today');
    foreach ($patents as $patent) {
        $expiry = $patent['end_date'] ?? null;
        $expiryTimestamp = $expiry ? strtotime($expiry) : false;
        if ($expiryTimestamp !== false && $expiryTimestamp >= $today) {
            $expiering_next[$expiry][] = $patent;
        }
    }
    ksort($expiering_next);
}
?>

<h1>
    <i class="ph-duotone ph-table"></i>
    <?= t('reports.pivot_tables_and_charts') ?>
    <small class="badge danger float-right"><i class="ph ph-warning"></i> BETA</small>
</h1>

<div class="container">
    <h1>
        <i class="ph-duotone ph-airplane"></i>
        <?= e(t('activities.patents')) ?>
    </h1>

    <div class="btn-toolbar">
        <a class="btn" href="<?= ROOTPATH ?>/add-activity?type=patents">
            <i class="ph ph-plus-circle"></i>
            <?= e(t('activities.add_patent')) ?>
        </a>
    </div>

    <div id="statistics">
        <h2><?= e(t('common.overview')) ?></h2>

        <?php
        $numbers = [];
        if (empty($years)) {
            echo '<p>' . e(t('activities.no_patents_available')) . '</p>';
        } else {
        ?>
        <table class="table">
            <thead>
                <th><?= e(t('common.year')) ?></th>
                <?php foreach ($statuses as $status => $label): ?>
                    <th><a href='<?= ROOTPATH ?>/activities/search?expert#{"$and":[{"subtype":"patents"},{"patent-status":"<?= $status ?>"}]}'><?= e($label) ?></a></th>
                <?php endforeach; ?>
                <th><?= e(t('common.total')) ?></th>
            </thead>
            <tbody>
                <?php foreach ($years as $year): ?>
                    <tr>
                        <td><?= $year ?></td>
                        <?php foreach ($statuses as $status => $label): ?>
                            <td><a href='<?= ROOTPATH ?>/activities/search?expert#{"$and":[{"subtype":"patents"},{"patent-status":"<?= $status ?>"},{"year":<?= $year ?>}]}'><?= $patent_count_table[$year][$status] ?? 0 ?></a></td>
                        <?php endforeach; ?>
                        <td><a href='<?= ROOTPATH ?>/activities/search?expert#{"$and":[{"subtype":"patents"},{"year":<?= $year ?>}]}'><?= array_sum($patent_count_table[$year] ?? []) ?></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td><?= e(t('common.total')) ?></td>
                    <?php foreach ($statuses as $status => $label): ?>
                        <td><a href='<?= ROOTPATH ?>/activities/search?expert#{"$and":[{"subtype":"patents"},{"patent-status":"<?= $status ?>"}]}'><?= array_sum(array_column($patent_count_table, $status)) ?></a></td>
                    <?php endforeach; ?>
                    <td><a href='<?= ROOTPATH ?>/activities/search?expert#{"$and":[{"subtype":"patents"}]}'><?= $all ?></a></td>
                </tr>
            </tfoot>
        </table>
        <?php } ?>
    </div>
    <div id="patents-deadlines">
        <h2><?= e(t('dashboard.deadlines')) ?></h2>
        <?php if (empty($expiering_next)): ?>
            <p><?= e(t('activities.no_patent_deadlines_available')) ?></p>
        <?php else: ?>
            <ul>
                <?php foreach ($expiering_next as $expiry => $expiering_patents): ?>
                    <?php foreach ($expiering_patents as $patent): $title = localized($patent['title'] ?? ''); ?>
                        <li><?= e($expiry) ?>: <a href="<?= ROOTPATH ?>/activities/view/<?= rawurlencode((string) $patent['_id']) ?>"><?= e($title !== '' ? $title : t('activities.untitled_patent')) ?></a></li>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
