<?php

/**
 * Page to visualize department network
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link /visualize/departments
 *
 * @package OSIRIS
 * @since 1.0 
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

$year = $_GET['year'] ?? CURRENTYEAR - 4;
$entity = $_GET['entity'] ?? 'units';
$level = $_GET['level'] ?? 1;
$type = $_GET['type'] ?? 'publication';
$hideSoloActivities = $_GET['hideSoloActivities'] ?? 0;

?>
<style>
    .popover h6 {
        margin-top: 0;
        margin-bottom: 5px;
    }
</style>
<h1>
    <i class="ph-duotone ph-graph" aria-hidden="true"></i>
    <?= t('common.activity_network') ?>
</h1>
<div class="row">
    <div class="col-md-3">

        <div class="pills">
            <button id="btn-units" class="btn <?= ($entity == 'units') ? 'active' : '' ?>" onclick="showForm('units')">
                <?= t('common.units') ?>
            </button>
            <?php if ($Settings->featureEnabled('topics')) { ?>
                <button id="btn-topics" class="btn <?= ($entity == 'topics') ? 'active' : '' ?>" onclick="showForm('topics')">
                    <?= $Settings->topicLabel() ?>
                </button>
            <?php } ?>
        </div>

        <form action="#" method="get" class="box padded" id="form-units" <?= $entity == 'units' ? '' : 'style="display:none;"' ?>>
            <input type="hidden" name="entity" value="units">
            <div class="form-group">
                <label for="level"><?= t('search.organizational_level') ?></label>
                <select id="level" name="level" class="form-control">
                    <option value="1" <?= ($level == 1) ? 'selected' : '' ?>><?= t('search.level_1') ?></option>
                    <option value="2" <?= ($level == 2) ? 'selected' : '' ?>><?= t('search.level_2') ?></option>
                </select>
            </div>
            <div class="form-group">
                <label for="type"><?= t('search.activity_type') ?></label>
                <select id="type" name="type" class="form-control">
                    <option value="all" <?= ($type == 'all') ? 'selected' : '' ?>><?= t('search.all_activity_types') ?></option>
                    <?php
                    foreach ($Categories->categories as $key) { ?>
                        <option value="<?= $key['id'] ?>" <?= ($type == $key['id']) ? 'selected' : '' ?>><?= lang($key['name'], $key['name_de'] ?? null) ?></option>
                    <?php }
                    ?>
                </select>
            </div>
            <div class="form-group">
                <label for="year"><?= t('search.starting_year') ?></label>
                <select id="year" name="year" class="form-control">
                    <?php
                    $currentYear = (int)date('Y');
                    for ($i = $currentYear; $i >= $currentYear - 10; $i--) { ?>
                        <option value="<?= $i ?>" <?= ($year == $i) ? 'selected' : '' ?>><?= $i ?></option>
                    <?php }
                    ?>
                </select>
            </div>
            <div class="form-group">
                <input type="checkbox" id="hideSoloActivities" name="hideSoloActivities" <?= ($hideSoloActivities) ? 'checked' : '' ?>>
                <label for="hideSoloActivities"> <?= lang("Hide solo activities ", "Solo-Aktivitäten ausblenden") ?> </label>
            </div>
            <button type="submit" class="btn primary">
                <?= t('action.update') ?>
            </button>
        </form>


        <form action="#" method="get" id="form-topics" class="box padded" <?= $entity == 'topics' ? '' : 'style="display:none;"' ?>>
            <input type="hidden" name="entity" value="topics">
            <div class="form-group">
                <label for="type"><?= t('search.activity_type') ?></label>
                <select id="type" name="type" class="form-control">
                    <option value="all" <?= ($type == 'all') ? 'selected' : '' ?>><?= t('search.all_activity_types') ?></option>
                    <?php
                    foreach ($Categories->categories as $key) { ?>
                        <option value="<?= $key['id'] ?>" <?= ($type == $key['id']) ? 'selected' : '' ?>><?= lang($key['name'], $key['name_de'] ?? null) ?></option>
                    <?php }
                    ?>
                </select>
            </div>
            <div class="form-group">
                <label for="year"><?= t('search.starting_year') ?></label>
                <select id="year" name="year" class="form-control">
                    <?php
                    $currentYear = (int)date('Y');
                    for ($i = $currentYear; $i >= $currentYear - 10; $i--) { ?>
                        <option value="<?= $i ?>" <?= ($year == $i) ? 'selected' : '' ?>><?= $i ?></option>
                    <?php }
                    ?>
                </select>
            </div>
            <div class="form-group">
                <input type="checkbox" id="hideSoloActivitiesTopics" name="hideSoloActivities" <?= ($hideSoloActivities) ? 'checked' : '' ?>>
                <label for="hideSoloActivitiesTopics"> <?= lang("Hide solo activities", "Solo-Aktivitäten ausblenden") ?> </label>
            </div>
            <button type="submit" class="btn primary">
                <?= t('action.update') ?>
            </button>
        </form>

    </div>
    <div class="col-md-9">
        <div id="chart" class="d-flex " style="max-width: 100%"></div>
    </div>
</div>


<script src="<?= ROOTPATH ?>/js/popover.js"></script>
<script src="<?= ROOTPATH ?>/js/d3.v4.min.js"></script>
<script src="<?= ROOTPATH ?>/js/d3-chords.js?v=<?= OSIRIS_BUILD ?>"></script>

<script>
    function showForm(entity) {

        if (entity === 'units') {
            $('#form-units').show();
            $('#form-topics').hide();
            $('#btn-units').addClass('active');
            $('#btn-topics').removeClass('active');
        } else {
            $('#form-units').hide();
            $('#form-topics').show();
            $('#btn-units').removeClass('active');
            $('#btn-topics').addClass('active');
        }
    }
    $.ajax({
        type: "GET",
        url: ROOTPATH + "/api/dashboard/department-network",
        data: {

            level: <?= $level ?>,
            type: '<?= $type ?>',
            entity: '<?= $entity ?>',
            year: <?= $year ?>,
            hideSoloActivities: $('#hideSoloActivities').is(':checked') ? 1 : 0
        },
        dataType: "json",
        success: function(response) {
            var matrix = response.data.matrix;
            var data = response.data.labels;

            if (matrix.length == 0) {
                $('#chart').html('<div class="alert signal"><?= t('search.no_data_available_for_the_selected_parameters') ?></div>');
                return;
            }

            var labels = [];
            var colors = [];
            data = Object.values(data)
            data.forEach(element => {
                labels.push(element.name);
                colors.push(element.color)
            });

            Chords('#chart', matrix, labels, colors, data, links = false, useGradient = true, highlightFirst = false, type = '<?= $type ?>');

            // register download button
            var svgNode = d3.select('#chart').select('svg').node();
            registerDownloadHandlers(svgNode, '#chart');
        },
        error: function(response) {
            console.log(response);
        }
    });
</script>
