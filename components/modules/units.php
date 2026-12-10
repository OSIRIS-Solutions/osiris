<?php

/** Explicit unit selection, sharing the hierarchy/selectize pattern of the person editor. */
if (!class_exists('Groups')) require_once BASEPATH . '/php/Groups.php';
$groups = new Groups();
$departmentsOnly = $module === 'departments';
$selected = DB::doc2Arr($this->form['units'] ?? []);
$selected = is_array($selected) ? array_values(array_filter($selected, 'is_string')) : [];
$labels = $departmentsOnly
    ? array_map(fn($group) => localized($group['name']), $groups->groups)
    : $groups->getHierarchyTree();
// Keep assigned orphaned/inactive units visible when editing.
foreach ($selected as $id) if (!isset($labels[$id])) $labels[$id] = isset($groups->groups[$id]) ? localized($groups->groups[$id]['name']) : $id;
$options = [];
foreach ($labels as $id => $text) {
    $id = (string) $id;
    $group = $groups->groups[$id] ?? null;
    $assigned = in_array($id, $selected, true);
    if (!$assigned && (!$group || !empty($group['inactive']) || ($departmentsOnly && (int) ($group['level'] ?? -1) !== 1))) continue;
    $options[] = [
        'value' => $id,
        'text' => $text,
        'name' => $group ? localized($group['name']) : $id,
        'color' => $groups->selectionColor($id)
    ];
}
$inputId = 'unit-selection-' . bin2hex(random_bytes(4));
$required = $req || !empty($props['required']);
?>
<div class="data-module col-sm-<?= $width ?> unit-module" data-module="<?= e($module) ?>">
    <label class="floating-title <?= $required ? 'required' : '' ?>" for="<?= e($inputId) ?>"><?= e($label) ?></label>
    <input type="hidden" name="values[units][]" value="">
    <select id="<?= e($inputId) ?>" name="values[units][]" multiple <?= $required ? 'required' : '' ?>
        class="form-control" placeholder="<?= e(t('people.select_unit')) ?>">
        <?php foreach ($options as $option): ?>
            <option data-data="<?= e(je($option)) ?>" value="<?= e($option['value']) ?>" <?= in_array($option['value'], $selected, true) ? 'selected' : '' ?>><?= e($option['text']) ?></option>
        <?php endforeach; ?>
    </select>
    <?= $this->render_help($help) ?>
</div>
<script>
    (() => {
        const options = <?= je($options) ?>;
        $('#<?= $inputId ?>').selectize({
            plugins: ['remove_button'],
            options: options,
            items: <?= je($selected) ?>,
            create: false,
            searchField: <?= je($departmentsOnly ? [] : ['text']) ?>,
            render: {
                option: function(item, escape) {
                    return '<div style="--highlight-color:' + escape(item.color) + '">' + escape(item.text) + '</div>';
                },
                item: function(item, escape) {
                    return '<div style="--highlight-color:' + escape(item.color) + '">' + escape(item.name) + '</div>';
                }
            }
        });
    })();
</script>

<style>
    .unit-module .selectize-control.multi .selectize-input>div, 
    .unit-module .selectize-dropdown [data-selectable] {
        border-left: .3rem solid var(--highlight-color);
        padding: .5rem 1rem;
        white-space: pre-wrap;
        color: var(--highlight-color);
    }
</style>