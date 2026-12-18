<?php
if (!isset($raw_data) || $Settings->hasPermission('raw-data') === false) {
    return;
}
?>
<section id="raw" style="<?= ($show_raw ?? false) ? '' : 'display:none' ?>" class="box padded tab-box">

    <h2 class="title">
        <?= t('common.raw_data') ?>
    </h2>

    <?= t('common.raw_data_as_they_are_stored_in_the_database') ?>

    <div class="overflow-x-scroll">
        <pre><?= e(json_encode($raw_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
    </div>

</section>