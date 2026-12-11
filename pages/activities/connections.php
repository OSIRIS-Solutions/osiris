<?php require_once BASEPATH . '/php/RichText.php'; ?>
<style>
    .bottom-buttons {
        z-index: 90;
    }
    .collapse-panel {
        margin-bottom: 2rem;
    }

    .collapse-content {
        background-color: white;
    }

    .collapse-header {
        cursor: pointer;
        font-size: 1.8rem;
        font-weight: bold;
    }

    .collapse-header,
    .collapse-panel[open] .collapse-header {
        color: var(--primary-color);
        border-color: var(--primary-color);
        background-color: var(--primary-color-20);
    }

    .collapse-header:hover,
    .collapse-panel[open] .collapse-header:hover {
        background-color: var(--primary-color-30);
    }

    .collapse-panel.project-panel {
        --primary-color: #1c7d72;
        --primary-color-dark: #157065;
        --primary-color-20: #1c7d7233;
        --primary-color-30: #1c7d723d;
    }

    .collapse-panel.infrastructure-panel {
        --primary-color: #d48646;
        --primary-color-dark: #b36a36;
        --primary-color-20: #d4864633;
        --primary-color-30: #d486463d;
    }

    .collapse-panel.activity-panel {
        --primary-color: #9f4371;
        --primary-color-dark: #7a345a;
        --primary-color-20: #9f437133;
        --primary-color-30: #9f43713d;
    }


    .suggestions {
        color: #464646;
        /* position: absolute; */
        margin: 10px auto;
        top: 100%;
        left: 0;
        height: 19.2rem;
        overflow: auto;
        bottom: -3px;
        width: 100%;
        box-sizing: border-box;
        min-width: 12rem;
        background-color: white;
        border: var(--border-width) solid #afafaf;
        /* visibility: hidden; */
        /* opacity: 0; */
        z-index: 100;
        -webkit-transition: opacity 0.4s linear;
        transition: opacity 0.4s linear;
        border-radius: var(--border-radius);
    }

    .suggestions a {
        display: block;
        padding: 0.5rem;
        border-bottom: var(--border-width) solid #afafaf;
        color: #464646;
        text-decoration: none;
        width: 100%;
    }

    .suggestions a:hover {
        background-color: #f0f0f0;
    }
</style>


<div class="container" style="margin-bottom: 6rem;max-width: 80rem;">
    <a href="<?= ROOTPATH ?>/activities/view/<?= e($id) ?>" class="">
        <i class="ph ph-arrow-left"></i>
        <?= t('activities.back_to_activity') ?>
    </a>

    <h1>
        <i class="ph-duotone ph-link" aria-hidden="true"></i>
        <?= t('activities.edit_connections') ?>
    </h1>

    <form action="<?= ROOTPATH ?>/crud/activities/connections/<?= e($id) ?>" method="post">
        <input type="hidden" name="redirect" value="<?= e(ROOTPATH . "/activities/edit-connections/" . $id) ?>">

        <?php if ($Settings->featureEnabled('projects')) { ?>
            <details class="collapse-panel project-panel" open>
                <summary class="collapse-header">
                    <?= t('common.projects') ?>
                </summary>
                <div class="collapse-content">
                    <?php
                    $full_permission = $Settings->hasPermission('projects.edit') || $Settings->hasPermission('projects.connect');
                    $filter = [];
                    if (!$full_permission) {
                        // make sure to include currently selected projects
                        $filter = ['$or' => [['persons.user' => $_SESSION['username']], ['_id' => ['$in' => $activity['projects'] ?? []]]]];
                    }
                    $project_list = $osiris->projects->find($filter, [
                        'projection' => ['_id' => 1, 'name' => 1, 'acronym' => 1, 'title' => 1, 'title_de' => 1, 'internal_number' => 1],
                        'sort' => ['name.en' => 1]
                    ])->toArray();
                    ?>
                    <div class="d-flex gap-10 mb-20">
                        <select id="project-select" class="form-control" placeholder="<?= e(t('forms.project_select')) ?>">
                            <option value=""><?= t('forms.project_select') ?></option>
                            <?php
                            foreach ($project_list as $s) { ?>
                                <option value="<?= e($s['_id']) ?>"><?= isset($s['acronym']) ? e($s['acronym']) . ' – ' : '' ?><?= e(localized($s['name'])) ?> <?= e(strip_tags(localized($s['title'] ?? ''))) ?> <?= isset($s['internal_number']) ? ('(ID ' . e($s['internal_number']) . ')') : '' ?></option>
                            <?php } ?>
                        </select>
                        <button class="btn primary" type="button" onclick="addProjectRow()"><i class="ph ph-plus-circle"></i> <?= t('action.add') ?></button>
                    </div>
                    <!-- make sure that empty projects are also submitted -->
                    <input type="hidden" name="projects[]" value="">
                    <table class="table">
                        <thead>
                            <tr>
                                <th><?= t('common.connected_projects') ?>:</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="project-list"><?php
                                                    foreach ($projects as $p) { ?>
                                <tr id="project-<?= e($p['_id']) ?>">
                                    <td class="w-full">
                                        <input type="hidden" name="projects[]" value="<?= e($p['_id']) ?>">
                                        <b><?= isset($p['acronym']) ? e($p['acronym']) . ' – ' : '' ?><?= e(localized($p['name'] ?? '')) ?></b>
                                        <br>
                                        <span class="text-muted">
                                            <?= RichText::sanitize(localized($p['title'] ?? '')) ?>
                                        </span>
                                    </td>
                                    <td class="w-50">
                                        <button class="btn link text-danger" type="button" onclick="$(this).closest('tr').remove()"><i class="ph ph-trash"></i></button>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>



                    <?php if ($full_permission) { ?>
                        <p class="text-muted font-size-12 mb-0">
                            <i class="ph ph-info"></i>
                            <?= t('common.note_only_projects_are_shown_here_you_cannot_connect_proposals') ?>
                        </p>
                    <?php } else { ?>
                        <p class="text-muted font-size-12 mb-0">
                            <i class="ph ph-info"></i>
                            <?= t('common.note_only_your_own_projects_are_shown_here_you_cannot_connect_proposals') ?>
                        </p>
                    <?php } ?>

                    <script>
                        let projectSelect = $("#project-select").selectize();

                        function addProjectRow() {
                            const row = $('<tr>')
                            const projectId = $('#project-select').val();
                            const projectName = $('#project-select option:selected').text();
                            if (!projectId) {
                                alert(<?= je(t('forms.project_select')) ?>);
                                return;
                            }
                            // check if project already exists
                            if (document.getElementById(`project-${projectId}`)) {
                                toastError(<?= je(t('common.this_project_is_already_connected')) ?>);
                                return;
                            }
                            const cell = $('<td>', {class: 'w-full'});
                            cell.append($('<input>', {type: 'hidden', name: 'projects[]', value: projectId}));
                            cell.append($('<b>').text(projectName));
                            row.append(cell);
                            row.append(`<td class="w-50">
                                <button class="btn link text-danger" type="button" onclick="$(this).closest('tr').remove()"><i class="ph ph-trash"></i></button>
                                </td>`);
                            row.attr('id', `project-${projectId}`);
                            $('#project-list').append(row)
                            // reset select
                            projectSelect[0].selectize.clear();
                        }
                    </script>
                </div>
            </details>
        <?php } ?>



        <?php if ($Settings->featureEnabled('infrastructures')) { ?>
            <details class="collapse-panel infrastructure-panel" open>
                <summary class="collapse-header">
                    <?= e($Settings->infrastructureLabel()) ?>
                </summary>
                <div class="collapse-content">
                    <?php
                    require_once BASEPATH . '/php/Infrastructure.php';
                    $all_infrastructures = Infrastructure::connectionOptions($osiris, $Settings);
                    ?>
                    <div class="d-flex gap-10 mb-20">
                        <select id="infrastructure-select" class="form-control" placeholder="<?= e(t('forms.select_infrastructure')) ?>">
                            <option value=""><?= t('forms.select_infrastructure') ?></option>
                            <?php
                            foreach ($all_infrastructures as $s) { ?>
                                <option value="<?= e($s['id']) ?>"><?= e(localized($s['name'])) ?></option>
                            <?php } ?>
                        </select>
                        <button class="btn primary" type="button" onclick="addInfrastructureRow()"><i class="ph ph-plus-circle"></i> <?= t('action.add') ?></button>
                    </div>

                    <!-- make sure that empty infrastructures are also submitted -->
                    <input type="hidden" name="infrastructures[]" value="">

                    <table class="table">
                        <thead>
                            <tr>
                                <th><?= t('common.connected') ?> <?= e($Settings->infrastructureLabel()) ?>:</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="infrastructure-list"><?php
                                                        foreach ($infrastructures as $infra) { if (!isset($all_infrastructures[$infra['id']])) continue; ?>
                                <tr>
                                    <td class="w-full">
                                        <input type="hidden" name="infrastructures[]" value="<?= e($infra['id']) ?>">
                                        <b><?= e(localized($infra['name'])) ?></b>
                                        <br>
                                        <span class="text-muted">
                                            <?= e(localized($infra['subtitle'] ?? '')) ?>
                                        </span>
                                    </td>

                                    <td class="w-50">
                                        <button class="btn link text-danger" type="button" onclick="$(this).closest('tr').remove()"><i class="ph ph-trash"></i></button>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <script>
                    let infraSelect = $("#infrastructure-select").selectize();

                    function addInfrastructureRow() {
                        const row = $('<tr>')
                        const infraId = $('#infrastructure-select').val();
                        const infraName = $('#infrastructure-select option:selected').text();
                        if (!infraId) {
                            alert(<?= je(t('forms.select_infrastructure')) ?>);
                            return;
                        }
                        // check if infrastructure already exists
                        if ($('#infrastructure-list input').filter(function() { return this.value === infraId; }).length > 0) {
                            toastError(<?= je(t('common.this_infrastructure_is_already_connected')) ?>);
                            return;
                        }
                        const cell = $('<td>', {class: 'w-full'});
                        cell.append($('<input>', {type: 'hidden', name: 'infrastructures[]', value: infraId}));
                        cell.append($('<b>').text(infraName));
                        row.append(cell);
                        row.append(`<td class="w-50">
                            <button class="btn link text-danger" type="button" onclick="$(this).closest('tr').remove()"><i class="ph ph-trash"></i></button>
                        </td>`);
                        $('#infrastructure-list').append(row)
                        // reset select
                        infraSelect[0].selectize.clear();
                    }
                </script>

            </details>
        <?php } ?>



        <?php if ($Settings->featureEnabled('cooperations') && $Settings->hasPermission('cooperations.view')):
            require_once BASEPATH . '/php/Cooperations.php';
            $cooperationLabels = [];
            foreach ($osiris->cooperations->find([], ['projection' => ['organization' => 1, 'type' => 1, 'start' => 1, 'end' => 1]]) as $choice) {
                $cooperationLabels[(string) $choice['_id']] = Cooperations::title(DB::doc2Arr($choice), $osiris)
                    . ' (' . format_date(valueFromDateArray($choice['start'])) . ' – '
                    . (empty($choice['end']) ? t('cooperations.unlimited') : format_date(valueFromDateArray($choice['end']))) . ')';
            }
        ?>
            <details class="collapse-panel cooperation-panel" open>
                <summary class="collapse-header"><?= t('admin.cooperations') ?></summary>
                <div class="collapse-content">
                    <div class="d-flex gap-10 mb-20">
                        <select id="cooperation-select" class="form-control" aria-label="<?= e(t('cooperations.select')) ?>">
                            <option value=""><?= t('cooperations.select') ?></option>
                            <?php foreach ($cooperationLabels as $choiceId => $choiceLabel): ?>
                                <option value="<?= e($choiceId) ?>"><?= e($choiceLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn primary" type="button" id="add-cooperation"><i class="ph ph-plus-circle"></i> <?= t('action.add') ?></button>
                    </div>
                    <input type="hidden" name="cooperations[]" value="">
                    <table class="table"><thead><tr><th><?= t('admin.cooperations') ?></th><th></th></tr></thead>
                        <tbody id="cooperation-list">
                            <?php foreach ($cooperations ?? [] as $linkedCooperation): $choiceId = (string) $linkedCooperation['_id']; ?>
                                <tr><td class="w-full">
                                    <input type="hidden" name="cooperations[]" value="<?= e($choiceId) ?>">
                                    <a href="<?= ROOTPATH ?>/cooperations/view/<?= e($choiceId) ?>"><?= e($cooperationLabels[$choiceId]) ?></a>
                                </td><td class="w-50"><button class="btn link text-danger" type="button" data-remove-cooperation aria-label="<?= e(t('action.remove')) ?>"><i class="ph ph-trash"></i></button></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
            <script>
                $(function () {
                    const selector = $('#cooperation-select').selectize()[0].selectize;
                    $('#add-cooperation').on('click', function () {
                        const id = selector.getValue();
                        if (!id || $('#cooperation-list input').filter(function () { return this.value === id; }).length) return;
                        const row = $('<tr>');
                        const cell = $('<td>', {class: 'w-full'});
                        cell.append($('<input>', {type: 'hidden', name: 'cooperations[]', value: id}));
                        cell.append($('<a>', {href: ROOTPATH + '/cooperations/view/' + encodeURIComponent(id)}).text(selector.options[id].text));
                        row.append(cell);
                        const button = $('<button>', {type: 'button', class: 'btn link text-danger', 'data-remove-cooperation': '', 'aria-label': <?= je(t('action.remove')) ?>}).append($('<i>', {class: 'ph ph-trash'}));
                        row.append($('<td>', {class: 'w-50'}).append(button));
                        $('#cooperation-list').append(row);
                        selector.clear();
                    });
                    $('#cooperation-list').on('click', '[data-remove-cooperation]', function () { $(this).closest('tr').remove(); });
                });
            </script>
        <?php endif; ?>

        <details class="collapse-panel activity-panel" open>
            <summary class="collapse-header">
                <?= t('common.activities') ?>
            </summary>
            <div class="collapse-content">

                <a class="btn primary mb-20" href="#connect-activities">
                    <i class="ph ph-plus-circle"></i>
                    <?= t('activities.connect_activity') ?>
                </a>

                <table class="table">
                    <thead>
                        <tr>
                            <th><?= t('common.connected_activities') ?>:</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="activity-list">
                        <?php foreach ($connected_activities as $con) { ?>
                            <?php
                            // check if activity is target or source
                            $reverse = ($con['target_id'] == $id);
                            $activity = $osiris->activities->findOne(['_id' => $reverse ? $con['source_id'] : $con['target_id']], ['projection' => [
                                'rendered' => 1,
                            ]]);
                            if (!$activity) continue;
                            $conLabel = $Format->getRelationshipLabel($con['relationship'], $reverse);
                            ?>
                            <tr id="activity-<?= e($con['_id']) ?>">
                                <td>
                                    <h5 class="m-0">
                                        <?= e(lang($conLabel['en'], $conLabel['de'])) ?>
                                    </h5>
                                    <div><?= RichText::sanitize($activity['rendered']['web'] ?? '') ?></div>
                                </td>
                                <td class="w-50">
                                    <button type="button" class="btn link text-danger" data-toggle="tooltip" data-title="<?= e(t('common.disconnect_activity')) ?>" onclick="removeActivity(<?= e(je((string) $con['_id'])) ?>)">
                                        <i class="ph ph-trash"></i>
                                    </button>
                                </td>

                            </tr>
                        <?php } ?>
                    </tbody>
                </table>

            </div>
        </details>

        <!-- News cannot be added here, the activity has to be connected through the news section -->
        <?php if ($Settings->featureEnabled('news', true)) { ?>
            <p class="text-muted font-size-12">
                <i class="ph ph-info"></i>
                <?= t('activities.note_news_cannot_be_connected_here_to_connect_news_please_go_to_the_news_se') ?>
            </p>
        <?php } ?>
        

        <div class="bottom-buttons">
            <button id="save-button" type="submit" class="btn large success">
                <i class="ph ph-floppy-disk"></i>
                <?= t('action.save') ?>
            </button>
            <a id="cancel-button" type="button" class="btn large light ml-5" href="<?= ROOTPATH ?>/activities/view/<?= e($id) ?>#edit-activities">
                <i class="ph ph-x"></i>
                <?= t('action.cancel') ?>
            </a>
        </div>

    </form>



    <div class="modal" id="connect-activities" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <a data-dismiss="modal" class="btn float-right" role="button" aria-label="Close" href="#close-modal">
                    <span aria-hidden="true">&times;</span>
                </a>
                <h5 class="title">
                    <?= t('common.connect_activities') ?>
                </h5>
                <input type="hidden" name="source_id" value="<?= e($id) ?>">
                <!-- relationship type -->
                <div class="form-group">
                    <label for="relationship-type"><?= t('common.relationship_type') ?></label>
                    <div class="form-group">
                        <div class="input-group">
                            <select name="relationship" id="relationship-type" class="form-control">
                                <?php
                                $relationships = $Format->getRelationships();
                                foreach ($relationships as $rel) {
                                    $key = $rel['id'];
                                    $label = lang($rel['label']['en'], $rel['label']['de'] ?? null);
                                    $rev = lang($rel['reverse_label']['en'], $rel['reverse_label']['de'] ?? null);
                                ?>
                                    <option data-label="<?= e($label) ?>" data-reverse-label="<?= e($rev) ?>" value="<?= e($key) ?>"><?= e($label) ?></option>
                                <?php } ?>
                            </select>
                            <div class="input-group-append">
                                <div class="input-group-text">
                                    <div class="custom-switch">
                                        <input type="checkbox" id="swap-relationship-dir" name="reverse" value="1" onchange="swapRelationshipDirection()">
                                        <label for="swap-relationship-dir">
                                            <?= t('common.swap_direction') ?>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
                <!-- input field with suggesting activities -->
                <div class="form-group" id="activity-suggest">
                    <label for="activity-suggested"><?= t('common.select_an_activity_to_connect') ?></label>
                    <input type="text" name="activity-suggested" id="activity-suggested" class="form-control" placeholder="<?= e(t('common.start_typing_to_search_for_activities')) ?>">

                    <div class="form-group font-size-12">
                        <div class="custom-radio d-inline-block mr-20">
                            <input type="radio" name="activity-search-limit" id="activity-suggest-author" value="user" checked="checked">
                            <label for="activity-suggest-author"><?= t('common.only_show_my_activities') ?></label>
                        </div>
                        <div class="custom-radio d-inline-block mr-20">
                            <input type="radio" name="activity-search-limit" id="activity-suggest-unit" value="unit">
                            <label for="activity-suggest-unit"><?= t('common.show_activities_from_my_unit_s') ?></label>
                        </div>
                        <div class="custom-radio d-inline-block mr-20">
                            <input type="radio" name="activity-search-limit" id="activity-suggest-all" value="all">
                            <label for="activity-suggest-all"><?= t('common.show_all_activities') ?></label>
                        </div>
                    </div>
                    <div class="suggestions on-focus"></div>
                </div>
                <input type="hidden" name="target_id" id="activity-selected" value="">

                <button type="button" class="btn primary" onclick="connectActivity()">
                    <?= t('common.connect') ?>
                </button>

            </div>
        </div>
    </div>

    <script>
        $('#activity-suggested, #activity-suggest-author, #activity-suggest-unit, #activity-suggest-all').on('input', function() {

            const val = $('#activity-suggested').val();
            if (val.length < 3) return;
            let filter = ''
            let limit = $('input[name="activity-search-limit"]:checked').val();
            if (limit == 'user') {
                filter = '?' + new URLSearchParams({user: <?= je($_SESSION['username']) ?>});
            } else if (limit == 'unit') {
                filter = '?' + new URLSearchParams({unit: <?= je(implode(',', $user_units)) ?>});
            } else {
                filter = '';
            }
            $.get(<?= je(ROOTPATH . '/api/activities-suggest/') ?> + encodeURIComponent(val) + filter, function(data) {
                $('#activity-suggest .suggestions').empty();
                console.log(data);
                data.data.forEach(function(d) {
                    if (d.id.toString() == <?= je((string) $id) ?>) return; // prevent selecting itself
                    $('#activity-suggest .suggestions').append(
                        $('<a>', {href: '#', 'data-id': String(d.id)}).text(d.details.plain || '')
                    );
                })

                // $('#activity-suggest .suggest').html(data);
            })
        })
        $('#activity-suggest .suggestions').on('click', 'a', function(event) {
            event.preventDefault();
            const activity_id = $(this).data('id');
            const activity_text = $(this).text();
            $('#activity-selected').val(activity_id);
            $('#activity-suggested').val(activity_text);
            $('#activity-suggest .suggestions').empty();
        })

        function swapRelationshipDirection() {
            // swap all the labels
            const select = $('#relationship-type');
            const isReverse = $('#swap-relationship-dir').is(':checked');
            select.find('option').each(function() {
                const label = $(this).data(isReverse ? 'reverse-label' : 'label');
                $(this).text(label);
            });
        }

        function connectActivity() {
            const target_id = $('#activity-selected').val();
            const relationship = $('#relationship-type').val();
            const reverse = $('#swap-relationship-dir').is(':checked');
            if (!target_id) {
                alert(<?= je(t('activities.please_select_an_activity_to_connect')) ?>);
                return;
            }
            console.log({
                target_id: target_id,
                source_id: <?= je((string) $id) ?>,
                relationship: relationship,
                reverse: reverse
            });
            // submit the form via ajax
            $.ajax({
                type: 'POST',
                url: '<?= ROOTPATH ?>/crud/activities/connect',
                data: {
                    target_id: target_id,
                    source_id: <?= je((string) $id) ?>,
                    relationship: relationship,
                    reverse: reverse ? 1 : 0
                },
                dataType: 'json',
                success: function(data) {
                    if (data.inserted > 0) {
                        toastSuccess(<?= je(t('activities.activity_connected_successfully')) ?>);
                        // add the new connection to the list of connected activities
                        // add connection to the list of connected activities
                        const label = $('#relationship-type option:selected').text();
                        const row = $('<tr>', {id: 'activity-' + data.id});
                        const cell = $('<td>');
                        cell.append($('<h5>', {class: 'm-0'}).text(label));
                        cell.append($('<div>').text($('#activity-suggested').val()));
                        const remove = $('<button>', {type: 'button', class: 'btn link text-danger', title: <?= je(t('common.disconnect_activity')) ?>});
                        remove.append($('<i>', {class: 'ph ph-trash', 'aria-hidden': 'true'}));
                        remove.on('click', () => removeActivity(data.id));
                        row.append(cell, $('<td>', {class: 'w-50'}).append(remove));
                        $('#activity-list').append(row);
                        // clear the input field and hidden field
                        $('#activity-selected').val('');
                        $('#activity-suggested').val('');

                        // hide modal
                        location.hash = '#close';
                    } else {
                        console.log(data);
                        if (data.message) {
                            toastError(data.message);
                            return;
                        }
                        toastError(<?= je(t('activities.an_error_occurred_while_connecting_the_activity')) ?>);
                    }
                },
                error: function(xhr, status, error) {
                    console.log(xhr, status, error);
                    toastError(<?= je(t('activities.an_error_occurred_while_connecting_the_activity')) ?>);
                }
            });


        }

        function removeActivity(connection_id) {
            if (!confirm(<?= je(t('activities.are_you_sure_you_want_to_disconnect_this_activity')) ?>)) {
                return;
            }
            // submit the form via ajax
            $.ajax({
                type: 'POST',
                url: '<?= ROOTPATH ?>/crud/activities/disconnect',
                data: {
                    connection_id: connection_id
                },
                dataType: 'json',
                success: function(data) {
                    if (data.deleted > 0) {
                        toastSuccess(<?= je(t('activities.activity_disconnected_successfully')) ?>);
                        // remove the connection from the list of connected activities
                        document.getElementById(`activity-${connection_id}`)?.remove();
                    } else {
                        console.log(data);
                        toastError(<?= je(t('activities.an_error_occurred_while_disconnecting_the_activity')) ?>);
                    }
                },
                error: function(xhr, status, error) {
                    console.log(xhr, status, error);
                    toastError(<?= je(t('activities.an_error_occurred_while_disconnecting_the_activity')) ?>);
                }
            });
        }
    </script>
</div>