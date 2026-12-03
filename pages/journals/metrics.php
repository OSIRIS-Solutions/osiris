<?php

/**
 * Page to see a journal
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link        /journal/view/<journal_id>
 *
 * @package     OSIRIS
 * @since       1.0.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */
$label = $Settings->journalLabel();
?>

<h1>
    <i class="ph-duotone ph-ranking"></i>
    <?= t('journals.label_metrics', replace: ['label' => $label]) ?>
</h1>

<p>
    <?= t('journals.this_will_check_the_metrics_for_all_label_this_may_take_a_while', replace: ['label' => $label]) ?>
</p>

<?php
// check if the user has permission to edit journals
if (!$Settings->hasPermission('journals.edit')) {
    echo "<p class='alert alert-danger'>" . t('journals.you_do_not_have_permission_to_edit_label', replace: ['label' => $label]) . "</p>";
    die;
}
// check the latest year for which metrics are available in the OSIRIS API
$url = "https://osiris-app.de/api/v1";
$curl = curl_init();
curl_setopt($curl, CURLOPT_HTTPHEADER, [
    'Accept: application/json',
]);
curl_setopt($curl, CURLOPT_URL, $url);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
$result = curl_exec($curl);
$result = json_decode($result, true);
$api_year = $result['latest_year'] ?? 'unknown';

$year = $_GET['year'] ?? $api_year;
?>
<p>
    <?= t('journals.metrics_are_available_until') ?>
    <strong class="highlight"><?= $api_year ?></strong>
</p>

<?php
if ($api_year == 'unknown') {
    echo "<p class='alert alert-danger'>" . lang("Failed to fetch API data.", "Fehler beim Abrufen der API-Daten.") . "</p>";
    die;
}
?>

<form action="#" method="get">
    <div class="form-group">
        <label for="year"><?= t('common.select_year') ?></label>
        <select name="year" id="year" class="form-control">
            <?php
            for ($i = $api_year; $i > 2000; $i--) {
                if ($i == $year) {
                    echo "<option value='$i' selected>$i</option>";
                    continue;
                }
                echo "<option value='$i'>$i</option>";
            }
            ?>
        </select>
    </div>
    <button type="submit" class="btn primary">
        <i class="ph ph-binoculars"></i>
        <?= t('common.check_metrics') ?>
</button>
</form>

<?php

if (isset($_GET['year'])) {

    $count = $osiris->journals->count([
        'metrics.year' => ['$ne' => intval($year)],
        'no_metrics' => ['$ne' => true]
    ]);
    if ($count == 0) {
        echo "<p class='alert signal mt-20'>" . t('journals.all_journals_from_this_year_are_up_to_date') . "</p>";
    } else {
?>


        <div class="box padded">
            <p class="mt-5">
                <?= t('journals.we_found') ?>
                <strong class="highlight" id="total"><?= $count ?></strong>
                <?= t('journals.label_that_do_not_have_metrics_for_this_year', ['label' => $label]) ?>
            </p>

            <button id="startBtn" onclick="startProcess()" class="btn primary">
                <i class="ph ph-cloud-arrow-down"></i>
                Metriken abrufen
            </button>
            <p id="status">Noch nicht gestartet</p>
            <progress id="progressBar" value="0" max="100" class="progessbar"></progress>
        </div>
        <script>
            function startProcess() {
                let year = $("#year").val();
                let total = $("#total").text();
                if (total == 0) {
                    $("#status").text(<?= je(t('journals.no_label_found', replace: ['label' => $label])) ?>);
                    return;
                }
                $("#startBtn").attr("disabled", true);
                $("#startBtn").text("<?= t('journals.processing') ?>...").addClass('loading');
                $.post(ROOTPATH + "/journal/metrics/update/" + year, function() {
                    const interval = setInterval(function() {
                        $.getJSON(ROOTPATH + "/journal/metrics/progress/" + year, function(data) {
                            let value = Math.round(((total - data.value) / total) * 100);
                            $("#status").text(data.message);
                            $("#progressBar").val(value);
                            if (data.done) {
                                clearInterval(interval);
                                // $("#startBtn").attr("disabled", false);
                                $("#startBtn").text("<?= t('common.done') ?>").removeClass('loading');
                                $("#status").text("<?= t('common.done') ?>");
                                $("#progressBar").val(100);
                            }
                        });
                    }, 1000);
                })
                .fail(function(err) {
                    $("#status").html("<b class='text-danger'><?= t('journals.error') ?></b> " + err.statusText);
                    $("#startBtn").attr("disabled", false).removeClass('loading');
                    $("#startBtn").text("<?= t('journals.start') ?>");
                });
            };
        </script>
<?php
    }
}
?>
