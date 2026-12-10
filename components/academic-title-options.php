<?php

require_once BASEPATH . '/php/Vocabulary.php';

$selectedAcademicTitle = is_scalar($academicTitle ?? null) ? (string) $academicTitle : '';
$academicTitleFound = false;
?>
<option value="" <?= $selectedAcademicTitle === '' ? 'selected' : '' ?>><?= e($academicTitleEmptyLabel ?? '') ?></option>
<?php foreach ((new Vocabulary())->getValues('academic-title', true) as $titleEntry) {
    $titleId = $titleEntry['id'] ?? '';
    $titleSelected = $titleId === $selectedAcademicTitle;
    if ($titleId === '' || (!$titleSelected && !empty($titleEntry['inactive']))) continue;
    $academicTitleFound = $academicTitleFound || $titleSelected;
    $titleLabel = lang(($titleEntry['en'] ?? '') ?: $titleId, ($titleEntry['de'] ?? '') ?: $titleId);
?>
    <option value="<?= e($titleId) ?>" <?= $titleSelected ? 'selected' : '' ?>><?= e($titleLabel) ?></option>
<?php } ?>
<?php if ($selectedAcademicTitle !== '' && !$academicTitleFound) { ?>
    <option value="<?= e($selectedAcademicTitle) ?>" selected><?= e($selectedAcademicTitle) ?></option>
<?php } ?>
