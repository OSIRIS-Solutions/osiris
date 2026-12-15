<?php
require_once BASEPATH . '/php/ConditionalFields.php';
require_once BASEPATH . '/php/RichText.php';

$details = [];
$heading = '';
$viewerRoles = DB::doc2Arr($USER['roles'] ?? []);
$previousUsecase = $Format->usecase;
$Format->usecase = 'list';
// These list formatters produce HTML with escaped values. All other non-rich-text data is escaped below.
$htmlModules = [
    'organization', 'organizations', 'person-organization', 'funding_organization', 'projects',
    'units', 'departments', 'initiatives', 'objectives', 'initiatives-objectives',
    'persons', 'persons-role', 'authors', 'author-table', 'editor', 'scientist',
    'supervisor', 'supervisor-thesis', 'supervisor-thesis-details',
    'website', 'link', 'software-link', 'doi', 'pubmed',
    'correction', 'lecture-invited', 'openaccess', 'openaccess-status', 'peer-reviewed',
];
foreach ($activityForm as $formRow) {
    $props = $formRow['props'] ?? [];
    if (!empty($props['roles']) && !in_array($props['roles'], $viewerRoles, true)) continue;

    $rowType = $formRow['type'] ?? 'field';
    if ($rowType === 'heading') {
        $heading = trim(lang($props['text'] ?? '', $props['text_de'] ?? null));
        continue;
    }
    if ($rowType === 'paragraph') {
        $text = lang($props['text'] ?? '', $props['text_de'] ?? null);
        if (trim($text) === '') continue;
        $detail = ['type' => 'paragraph', 'value' => $text];
    } elseif (in_array($rowType, ['field', 'custom'], true)) {
        $fieldId = $formRow['id'] ?? '';
        $isModule = $rowType === 'field' && Modules::isModuleAllowed($fieldId, 'activities');
        $customField = $isModule ? null : ($Format->custom_fields[$fieldId] ?? null);
        // These form controls fill other fields and have no value of their own.
        if ($isModule && in_array($fieldId, ['semester-select', 'event-select'], true)) continue;
        if (!$isModule && !$customField) continue;
        if (!empty($customField['conditional']) && ConditionalFields::answer($customField, $doc) !== true) continue;

        $richtext = $isModule
            ? in_array($fieldId, ['title', 'title-loc', 'abstract', 'abstract-loc', 'description', 'description-loc'], true)
            : ($customField['format'] ?? '') === 'text-format';
        $customUrl = ($customField['format'] ?? '') === 'url';
        if ($isModule && $fieldId === 'projects') {
            $value = implode(', ', array_map(static function ($relatedProject) {
                $name = localized($relatedProject['name'] ?? '') ?: ($relatedProject['acronym'] ?? '');
                return '<a href="' . ROOTPATH . '/projects/view/' . e($relatedProject['_id']) . '">' . e($name) . '</a>';
            }, $projects));
        } elseif ($isModule || array_key_exists($fieldId, $doc)) {
            $value = $customUrl ? $Format->customVal($customField) : $Format->get_field($fieldId);
            if ($isModule && $fieldId === 'funding_program_select' && $value !== null && $value !== '' && $value !== '-') {
                $value = $Vocabulary->getValue('funding-program', $value, $value);
            }
        } else {
            $value = null;
        }
        if (!$richtext && !$customUrl && !($isModule && in_array($fieldId, $htmlModules, true))) {
            $value = nl2br(e($value));
        }
        $empty = $value === null || trim((string) $value) === '' || $value === '-';
        $detail = [
            'type' => 'field', 'id' => $fieldId,
            'label' => $Modules->get_name($fieldId),
            'value' => $empty ? '–' : $value,
            'richtext' => $richtext && !$empty,
        ];
    } else {
        continue;
    }

    if ($heading !== '') {
        $details[] = ['type' => 'heading', 'value' => $heading];
        $heading = '';
    }
    $details[] = $detail;
}
$Format->usecase = $previousUsecase;
?>

<section id="recorded-data" style="display:none" class="box tab-box" aria-labelledby="btn-recorded-data">
    <?php if ($details) { ?>
        <table class="table border-0">
            <tbody>
                <?php include BASEPATH . '/components/project-details.php'; ?>
            </tbody>
        </table>
    <?php } else { ?>
        <p class="content text-muted"><?= e(t('activities.no_visible_form_fields')) ?></p>
    <?php } ?>
</section>
