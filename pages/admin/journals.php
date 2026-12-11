<style>
    .description {
        font-size: small;
        color: var(--muted-color);
    }
</style>

<div class="container w-800 mw-full">

    <h1>
        <i class="ph-duotone ph-stack"></i>
        <?= t('admin.journal_settings') ?>
    </h1>

    <form action="<?= ROOTPATH ?>/crud/admin/general" method="post">

        <div class="box padded">
            <h2 class="title">
                <?= t('admin.label_for_journals') ?>
            </h2>
            <a href="<?= ROOTPATH ?>/admin/languages"><?= t('admin.language_override') ?></a>
        </div>

        <div class="box padded">

            <h2 class="title">
                <?= t('admin.journal_metrics') ?>
            </h2>
            <h3 class="font-size-14">
                <?= t('admin.disable_automatic_retrieval_of_journal_metrics') ?>
            </h3>
            <?php
            $enabled = $Settings->featureEnabled('no-journal-metrics', false);
            ?>
            <div class="custom-radio d-inline-block mr-20">
                <input type="radio" id="no-journal-metrics-true" value="1" name="features[no-journal-metrics]" <?= $enabled ? 'checked' : '' ?>>
                <label for="no-journal-metrics-true">
                    <?= t('common.yes') ?>
                </label>
            </div>
            <div class="custom-radio d-inline-block">
                <input type="radio" id="no-journal-metrics-false" value="0" name="features[no-journal-metrics]" <?= $enabled ? '' : 'checked' ?>>
                <label for="no-journal-metrics-false">
                    <?= t('common.no') ?>
                </label>
            </div>
            <p class="description">
                <?= t('admin.please_note_the_metrics_are_obtained_from_scimago_and_are_based_on_scopus_i') ?>
            </p>

            <h3 class="font-size-14">
                <?=t('admin.name_of_the_main_metrics_field') ?>
            </h3>

            <a href="<?= ROOTPATH ?>/admin/languages"><?= t('admin.language_override') ?></a>


        </div>


        <?php
        $custom_fields = $osiris->adminFields->find();

        $data = $Settings->get('journal-data');
        $data = DB::doc2Arr($data);
        ?>



        <div class="box padded">
            <h2 class="title" id="datafields">
                <i class="ph-duotone ph-database" aria-hidden="true"></i>
                <?= t('common.data_fields') ?>
            </h2>

            <p class="text-muted">
                <?= t('admin.you_can_add_custom_fields_to_journals') ?>
            </p>

            <table class="table simple small mb-10">
                <thead>
                    <tr>
                        <th></th>
                        <th><?= t('common.active') ?></th>
                        <th><?= t('common.field_name') ?></th>
                    </tr>
                </thead>
                <tbody id="data-fields">
                    <?php if (!empty($custom_fields)) {
                        // sort the custom fields by order in $data
                        $custom_fields = DB::doc2Arr($custom_fields);
                        usort($custom_fields, function ($a, $b) use ($data) {
                            $a_index = array_search($a['id'], $data);
                            $b_index = array_search($b['id'], $data);
                            if ($a_index === false) $a_index = PHP_INT_MAX;
                            if ($b_index === false) $b_index = PHP_INT_MAX;
                            return $a_index - $b_index;
                        });
                    ?>
                        <?php foreach ($custom_fields as $field) { ?>
                            <tr>
                                <td class="w-50">
                                    <i class="ph ph-dots-six-vertical text-muted handle cursor-pointer"></i>
                                </td>
                                <td class="w-50">
                                    <!-- checkbox -->
                                    <div class="custom-checkbox">
                                        <input type="checkbox" name="general[journal-data][]" id="field-<?= $field['id'] ?>" value="<?= $field['id'] ?>" <?= in_array($field['id'], $data) ? 'checked' : '' ?>>
                                        <label for="field-<?= $field['id'] ?>"></label>
                                    </div>
                                </td>
                                <td>
                                    <b><?= e(lang($field['name'], $field['name_de'] ?? null)) ?></b>
                                    <code class="code mx-10"><?= e($field['format']) ?></code>
                                    <a href="<?= ROOTPATH ?>/admin/fields/<?= $field['id'] ?>">
                                        <i class="ph ph-pencil" title="<?= t('action.edit') ?>"></i>
                                    </a>
                                </td>

                            </tr>
                        <?php } ?>

                    <?php } else { ?>
                        <tr>
                            <td colspan="2">
                                <p class="description">
                                    <?= t('admin.no_custom_fields_found') ?>
                                </p>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>

        </div>


        <button class="btn primary">
            <i class="ph ph-floppy-disk"></i>
            <?= t('action.save') ?>
        </button>

    </form>
</div>

<?php include_once BASEPATH . '/header-editor.php'; ?>
<script>
    $(document).ready(function() {
        $('#data-fields').sortable({
            handle: ".handle",
            // change: function( event, ui ) {}
        });
    })
</script>
