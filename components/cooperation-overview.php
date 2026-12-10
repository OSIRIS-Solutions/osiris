<?php

/** Shared cooperation overview; an optional organization scope is applied on the server. */
$filterTypes = $filterOrganizations = [];
// Statistics can offer historical partners/types as filters for their timeline too.
foreach ($cooperationFilterRows ?? [] as $filterRow) {
    $filterKey = $filterRow['type'] === null ? 'origin:' . $filterRow['origin'] : 'type:' . $filterRow['type'];
    $filterTypes[$filterKey] = $filterRow['type'] === null ? t('cooperations.origin_' . $filterRow['origin']) : $filterRow['type_label'];
    $filterOrganizations[$filterRow['organization_id']] = $filterRow['organization'];
}
?>
<div class="row row-eq-spacing" data-cooperation-overview <?= isset($cooperationReportDate) ? 'data-report-date="' . e($cooperationReportDate) . '"' : '' ?>>
    <div class="col-lg-9 order-last order-sm-first">
        <table class="table w-full" id="cooperations-table">
            <thead><tr>
                <th><?= t('cooperations.designation') ?></th>
                <th><?= t('cooperations.type') ?></th>
                <th><?= t('cooperations.origin') ?></th>
                <th><?= t('common.start_date') ?></th>
                <th><?= t('common.end') ?></th>
                <th class="d-none"><?= t('common.status') ?></th>
            </tr></thead>
            <tbody>
                <?php foreach ($cooperationOverviewRows ?? Cooperations::overviewRows($osiris, $Settings, $cooperationOrganizationId ?? null) as $row):
                    $originLabel = t('cooperations.origin_' . $row['origin']);
                    $typeFilter = $row['type'] === null ? 'origin:' . $row['origin'] : 'type:' . $row['type'];
                    $filterTypes[$typeFilter] = $row['type'] === null ? $originLabel : $row['type_label'];
                    $filterOrganizations[$row['organization_id']] = $row['organization'];
                    $originIcon = match ($row['origin']) { 'project' => 'tree-structure', 'infrastructure' => 'cube-transparent', default => 'handshake' };
                ?>
                    <tr data-key="<?= e($row['key']) ?>" data-status="<?= e($row['status']) ?>" data-origin="<?= e($row['origin']) ?>" data-type="<?= e($typeFilter) ?>" data-organization="<?= e($row['organization_id']) ?>" data-start="<?= e($row['start'] ?? '') ?>" data-end="<?= e($row['end'] ?? '') ?>" data-dates-known="<?= $row['dates_known'] ? '1' : '0' ?>">
                        <td>
                            <a href="<?= ROOTPATH . e($row['url']) ?>"><?= e($row['title']) ?></a>
                            <br><span class="badge <?= $row['status'] === 'active' ? 'primary' : ($row['status'] === 'future' ? 'signal' : 'muted') ?>"><?= t('cooperations.' . $row['status']) ?></span>
                        </td>
                        <td><?= e($filterTypes[$typeFilter]) ?></td>
                        <td><span class="badge no-wrap <?= $row['origin'] === 'project' ? 'secondary' : ($row['origin'] === 'infrastructure' ? 'signal' : '') ?>"><i class="ph ph-<?= $originIcon ?>" aria-hidden="true"></i> <?= e($originLabel) ?></span></td>
                        <td data-order="<?= e($row['start'] ?? '') ?>"><?= $row['start'] ? e(format_date($row['start'])) : e(t('common.unknown')) ?></td>
                        <td data-order="<?= e($row['end'] ?? ($row['dates_known'] ? '9999-12-31' : '')) ?>"><?= $row['end'] ? e(format_date($row['end'])) : e(t($row['dates_known'] ? 'cooperations.unlimited' : 'common.unknown')) ?></td>
                        <td class="d-none"><?= (int) $row['rank'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <aside class="col-lg-3 filter-wrapper">
        <div class="filters content">
            <div class="title"><?= t('search.filter') ?></div>
            <?php if (!isset($cooperationReportDate)): ?>
            <h6><?= t('common.status') ?></h6>
            <div class="filter">
                <table class="table small simple"><tbody>
                    <?php foreach (['active', 'future', 'expired'] as $statusFilter): ?>
                        <tr><td><a href="#" class="item" data-cooperation-filter="status" data-value="<?= $statusFilter ?>"><span><?= t('cooperations.' . $statusFilter) ?></span></a></td></tr>
                    <?php endforeach; ?>
                </tbody></table>
            </div>
            <?php endif; ?>
            <h6><?= t('cooperations.kind') ?></h6>
            <div class="filter">
                <table class="table small simple"><tbody>
                    <?php asort($filterTypes, SORT_NATURAL | SORT_FLAG_CASE); foreach ($filterTypes as $value => $label): ?>
                        <tr><td><a href="#" class="item" data-cooperation-filter="type" data-value="<?= e($value) ?>"><span><?= e($label) ?></span></a></td></tr>
                    <?php endforeach; ?>
                </tbody></table>
            </div>
            <?php if (empty($cooperationOrganizationId)): ?>
            <h6><label for="cooperation-organization"><?= t('common.organization') ?></label></h6>
            <select id="cooperation-organization" class="form-control">
                <option value=""><?= t('common.all') ?></option>
                <?php asort($filterOrganizations, SORT_NATURAL | SORT_FLAG_CASE); foreach ($filterOrganizations as $organizationId => $organizationName): ?>
                    <option value="<?= e($organizationId) ?>"><?= e($organizationName) ?></option>
                <?php endforeach; ?>
            </select>
            <?php else: ?>
                <input type="hidden" id="cooperation-organization" value="<?= e($cooperationOrganizationId) ?>">
            <?php endif; ?>
            <?php if (!isset($cooperationReportDate)): ?>
            <h6>
                <?= t('activities.time') ?>
                <button class="btn small link float-right" type="button" data-reset-period aria-label="<?= e(t('action.reset') . ': ' . t('activities.time')) ?>"><i class="ph ph-x"></i></button>
            </h6>
            <!-- Same date inputs and presentation as the activities overview; open ends differ semantically. -->
            <div id="filter-time" class="filter border-0 bg-transparent p-0 shadow-none">
                <div class="input-group">
                    <div class="input-group-prepend"><label for="filter-from" class="input-group-text w-50"><?= t('common.from') ?></label></div>
                    <input type="date" name="from" id="filter-from" class="form-control">
                </div>
                <div class="input-group mt-10">
                    <div class="input-group-prepend"><label for="filter-to" class="input-group-text w-50"><?= t('common.to_list') ?></label></div>
                    <input type="date" name="to" id="filter-to" class="form-control">
                </div>
            </div>
            <p class="text-danger" data-period-error role="status" hidden><?= t('initiatives.invalid_date_range') ?></p>
            <p class="text-muted font-size-12"><?= t('cooperations.period_filter_hint') ?></p>
            <?php endif; ?>
            <button type="button" class="btn small mt-10" data-reset-cooperation-filters><?= t('action.reset') ?></button>
        </div>
    </aside>
</div>
<script src="<?= ROOTPATH ?>/js/cooperation-overview.js?v=<?= OSIRIS_BUILD ?>" defer></script>
