<?php
/** Type vocabulary uses the standard select presentation. */
$options = $Vocabulary->getValues('cooperation-type');
$selected = $this->form['type'] ?? '';
if ($selected === '' && count($options) === 1) $selected = reset($options)['id'];
if (count($options) === 1) { ?>
    <input type="hidden" name="values[type]" value="<?= e($selected) ?>">
<?php } else { ?>
<div class="data-module floating-form col-sm-<?= $width ?>" data-module="cooperation-type">
    <select class="form-control" name="values[type]" id="cooperation-type" <?= $labelClass ?> placeholder=" ">
        <option value="" <?= $selected === '' ? 'selected' : '' ?>></option>
        <?php foreach ($Vocabulary->getValues('cooperation-type', true) as $option):
            if (!empty($option['inactive']) && $option['id'] !== $selected) continue;
        ?>
            <option value="<?= e($option['id']) ?>" <?= $selected === $option['id'] ? 'selected' : '' ?>><?= e(lang($option['en'], $option['de'] ?? null)) ?></option>
        <?php endforeach; ?>
    </select>
    <label for="cooperation-type" class="<?= $labelClass ?>"><?= e($label) ?></label>
    <?= $this->render_help($help) ?>
</div>
<?php } ?>
