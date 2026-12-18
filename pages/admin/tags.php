<?php

/**
 * Page for admins to define keywords for activities and projects
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026  Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link /admin/general
 *
 * @package OSIRIS
 * @since 1.6.0
 * 
 * @copyright	Copyright (c) 2026  Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

?>
<div class="container w-800 mw-full">
    <h1>
        <i class="ph-duotone ph-tag" aria-hidden="true"></i>
        <?= t('common.tags') ?>
    </h1>

    <p>
        <?= t('admin.define_tags_that_can_be_attached_to_activities_and_projects') ?>
    </p>

    <form action="<?= ROOTPATH ?>/crud/admin/general" method="post">
        <input type="hidden" name="redirect" value="<?= ROOTPATH ?>/admin/tags">

        <div class="form-group">
            <a href="<?= ROOTPATH ?>/admin/languages"><?= t('admin.language_override') ?></a>
        </div>

        <?php
        $keywords = DB::doc2Arr($Settings->get('tags', []));
        ?>
        <div class="form-group">
            <label for="tags" class="font-weight-bold">
                <?= t('admin.defined_list_of_tags') ?>:
            </label>
            <small class="d-block text-muted">
                <?= t('admin.define_a_list_of_tags_each_tag_should_be_seperated_by_a_new_line') ?>
            </small>
            <textarea name="general[tags]" id="tags" class="form-control" rows="10"><?= implode(PHP_EOL, $keywords) ?></textarea>
        </div>

        <button class="btn success" type="submit">
            <i class="ph ph-floppy-disk"></i>
            <?= t('common.save_changes') ?>
        </button>
    </form>
</div>
