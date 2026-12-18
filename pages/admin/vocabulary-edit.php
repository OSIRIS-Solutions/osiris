<?php

/**
 * Admin page for managing project vocabularies
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 *
 * @package     OSIRIS
 * @since       1.4.1
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */
?>
<style>
    table.simple tr td {
        background-color: white;
    }
</style>


<div class="container w-800 mw-full">

    <span class="badge primary">
        <?= $vocab['category'] ?>
    </span>

    <code class="code float-right">
        <?= $vocab['id'] ?>
    </code>
    <h1>
        <i class="ph ph-book-bookmark text-primary"></i>
        <?= lang($vocab['name'], $vocab['name_de'] ?? null) ?>
    </h1>

    <p>
        <i class="ph ph-warning text-signal"></i>
        <?= t('admin.please_be_careful_when_editing_vocabularies_as_deleting_values_can_have_uni') ?>
    </p>

    <form action="<?= ROOTPATH ?>/crud/admin/vocabularies/<?= $vocab['id'] ?>" method="POST" id="vocabulary-<?= $vocab['id'] ?>">

        <p class="text-secondary">
            <?= lang($vocab['description'], $vocab['description_de'] ?? null) ?>
        </p>
        <table class="table">
            <thead>
                <tr>
                    <th></th>
                    <th>
                        <?= t('common.id') ?>
                    </th>
                    <th>
                        <?= t('common.value') ?> (EN)
                    </th>
                    <th>
                        <?= t('common.value') ?> (DE)
                    </th>
                    <th>
                        <?= t('common.inactive') ?>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php

                foreach ($vocab['values'] as $i => $v) {
                    $inactive = ($v['inactive'] ?? false) ? 'checked' : '';
                ?>
                    <tr>
                        <td class="w-50">
                            <i class="ph ph-dots-six-vertical text-muted handle"></i>
                        </td>
                        <td class="w-50">
                            <input type="hidden" name="values[<?= $i ?>][id]" value="<?= e($v['id']) ?>">
                            <code class="code"><?= e($v['id']) ?></code>
                        </td>
                        <td>
                            <input type="text" name="values[<?= $i ?>][en]" value="<?= e($v['en'] ?? '') ?>" class="form-control">
                        </td>
                        <td>
                            <input type="text" name="values[<?= $i ?>][de]" value="<?= e($v['de'] ?? '') ?>" class="form-control">
                        </td>
                        <td>
                            <!-- checkbox to inactivate, because deleting is dangerous -->
                            <div class="custom-checkbox">
                                <input type="checkbox" name="values[<?= $i ?>][inactive]" value="1" id="inactive-<?= $vocab['id'] ?>-<?= $i ?>" <?= $inactive ?>>
                                <label for="inactive-<?= $vocab['id'] ?>-<?= $i ?>">
                                </label>
                            </div>

                        </td>
                    </tr>
                <?php } ?>
            </tbody>

            <tfoot>
                <tr>
                    <td class="w-50"></td>
                    <td colspan="4">
                        <button type="button" class="btn small" onclick="addRow(this)">
                            <i class="ph ph-plus"></i>
                            <?= t('admin.add_value') ?>
                        </button>
                    </td>
                </tr>
            </tfoot>
        </table>

        <button type="submit" class="btn success mt-20">
            <i class="ph ph-floppy-disk"></i>
            <?= t('action.save') ?>
        </button>
    </form>
</div>

<?php include_once BASEPATH . '/header-editor.php'; ?>

<script>
    function addRow(btn) {
        let table = btn.closest('table');
        let tbody = table.querySelector('tbody');
        let tr = document.createElement('tr');

        // Rows can be reordered, so the last row may not have the highest index.
        let i = 0;
        for (const input of tbody.querySelectorAll('input[name$="[id]"]')) {
            const index = Number(input.name.match(/\[(\d+)\]/)[1]);
            i = Math.max(i, index + 1);
        }

        tr.innerHTML = `
        <td class="w-50">
            <i class="ph ph-dots-six-vertical text-muted handle"></i>
        </td>
        <td>
            <input type="text" name="values[${i}][id]" value="" class="form-control">
        </td>
        <td>
            <input type="text" name="values[${i}][en]" value="" class="form-control">
        </td>
        <td>
            <input type="text" name="values[${i}][de]" value="" class="form-control">
        </td>
        <td>
            <button type="button" class="btn small outline" onclick="this.closest('tr').remove()">
                <i class="ph ph-trash" title="<?= t('action.remove') ?>"></i>
            </button>
        </td>
    `;
        tbody.appendChild(tr);
    }

    $(document).ready(function() {
        $('tbody').sortable({
            handle: ".handle",
        });
    });
</script>
