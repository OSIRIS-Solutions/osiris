<?php

/** Snapshot view using the common cooperation adapter, table and filters. */
$allCooperationRows = iterator_to_array(Cooperations::overviewRows($osiris, $Settings, referenceDate: $reportdate), false);
$cooperationOverviewRows = array_values(array_filter($allCooperationRows, static fn($row) => $row['status'] === 'active'));
$cooperationReportDate = $reportdate;
$cooperationFilterRows = $allCooperationRows;

// Geography belongs to the partner organization, not to the project or infrastructure.
$organizationIds = array_values(array_unique(array_column($allCooperationRows, 'organization_id')));
$organizationCountries = [];
foreach ($osiris->organizations->find(['_id' => ['$in' => array_map([DB::class, 'to_ObjectID'], $organizationIds)]], ['projection' => ['country' => 1]]) as $partner) {
    $organizationCountries[(string) $partner['_id']] = is_string($partner['country'] ?? null) ? strtoupper($partner['country']) : '';
}
$countryCodes = array_values(array_unique(array_filter($organizationCountries)));
$countries = [];
foreach ($osiris->countries->find(['iso' => ['$in' => $countryCodes]], ['projection' => ['iso' => 1, 'iso3' => 1, 'name' => 1, 'name_de' => 1]]) as $country) {
    $countries[$country['iso']] = ['name' => lang($country['name'], $country['name_de'] ?? null), 'iso3' => $country['iso3'] ?? ''];
}
$statisticsRows = [];
foreach ($allCooperationRows as $row) {
    $country = $organizationCountries[$row['organization_id']] ?? '';
    $statisticsRows[] = [
        'key' => $row['key'],
        'type' => $row['type'] === null ? 'origin:' . $row['origin'] : 'type:' . $row['type'],
        'typeLabel' => $row['type'] === null ? t('cooperations.origin_' . $row['origin']) : $row['type_label'],
        'organization' => $row['organization_id'], 'country' => $country,
        'countryName' => $countries[$country]['name'] ?? ($country ?: t('common.unknown')),
        'iso3' => $countries[$country]['iso3'] ?? '',
        'start' => $row['start'], 'end' => $row['end'], 'datesKnown' => $row['dates_known'] ? '1' : '0',
    ];
}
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
<nav class="pills my-20" aria-label="<?= e(t('common.statistics')) ?>">
    <?php foreach (['evidence' => 'statistics_evidence', 'summary' => 'statistics_summary', 'countries' => 'statistics_countries', 'types' => 'statistics_types', 'timeline' => 'statistics_timeline'] as $anchor => $label): ?>
        <a class="btn" href="#cooperation-<?= $anchor ?>"><?= t('cooperations.' . $label) ?></a>
    <?php endforeach; ?>
</nav>
<section id="cooperation-evidence">
    <h2><?= t('cooperations.statistics_evidence') ?></h2>
    <?php include BASEPATH . '/components/cooperation-overview.php'; ?>
</section>

<div data-cooperation-statistics>
    <section id="cooperation-summary" class="mt-20">
        <h2><?= t('cooperations.statistics_summary') ?></h2>
        <p class="text-muted"><?= t('cooperations.statistics_filters_hint') ?></p>
        <div class="row row-eq-spacing">
            <div class="col-md-6"><div class="box padded"><h3 class="mt-0"><?= t('cooperations.statistics_partners') ?></h3><span class="font-size-24 font-weight-bold" data-statistic-partners>0</span></div></div>
            <div class="col-md-6"><div class="box padded"><h3 class="mt-0"><?= t('cooperations.statistics_cooperations') ?></h3><span class="font-size-24 font-weight-bold" data-statistic-cooperations>0</span></div></div>
        </div>
        <p class="text-muted"><?= t('cooperations.statistics_counting_hint') ?></p>
        <p class="alert signal" data-statistics-empty hidden><?= t('cooperations.statistics_empty') ?></p>
    </section>

    <section id="cooperation-countries" class="mt-20">
        <h2><?= t('cooperations.statistics_countries') ?></h2>
        <div class="row row-eq-spacing">
            <div class="col-lg-6"><table class="table w-full" id="cooperation-country-statistics"><thead><tr><th><?= t('common.country') ?></th><th><?= t('cooperations.statistics_cooperations') ?></th><th><?= t('cooperations.statistics_partners') ?></th></tr></thead><tbody></tbody></table></div>
            <div class="col-lg-6"><div id="cooperation-country-map"></div><p class="text-muted" data-map-empty hidden><?= t('cooperations.statistics_map_empty') ?></p></div>
        </div>
        <p class="text-muted"><?= t('cooperations.statistics_map_hint') ?></p>
    </section>

    <section id="cooperation-types" class="mt-20">
        <h2><?= t('cooperations.statistics_types') ?></h2>
        <p class="text-muted"><?= t('cooperations.statistics_types_hint') ?></p>
        <div class="row row-eq-spacing">
            <div class="col-lg-6"><table class="table w-full" id="cooperation-type-statistics"><thead><tr><th><?= t('cooperations.kind') ?></th><th><?= t('cooperations.statistics_cooperations') ?></th><th><?= t('cooperations.statistics_partners') ?></th></tr></thead><tbody></tbody></table></div>
            <div class="col-lg-6"><div id="cooperation-type-chart"></div></div>
        </div>
    </section>

    <section id="cooperation-timeline" class="mt-20">
        <h2><?= t('cooperations.statistics_timeline') ?></h2>
        <p class="text-muted"><?= t('cooperations.statistics_timeline_hint') ?></p>
        <div id="cooperation-timeline-chart"></div>
        <details class="mt-10"><summary><?= t('common.details') ?></summary>
            <table class="table w-full" id="cooperation-timeline-statistics"><thead><tr><th><?= t('projects.reporting_date') ?></th><th><?= t('cooperations.statistics_cooperations') ?></th><th><?= t('cooperations.statistics_partners') ?></th></tr></thead><tbody></tbody></table>
        </details>
    </section>
</div>
<script type="application/json" id="cooperation-statistics-data"><?= json_encode([
    'rows' => $statisticsRows, 'reportdate' => $reportdate,
    'labels' => ['cooperations' => t('cooperations.statistics_cooperations'), 'partners' => t('cooperations.statistics_partners'), 'empty' => t('cooperations.statistics_empty')],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= ROOTPATH ?>/js/plotly-3.0.1.min.js" charset="utf-8" defer></script>
<script src="<?= ROOTPATH ?>/js/cooperation-statistics.js?v=<?= OSIRIS_BUILD ?>" defer></script>
