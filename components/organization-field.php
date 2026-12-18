<?php
/** A single or multiple organization field; storage keys are supplied by the caller. */
$orgField = $orgField ?? [];
$fieldId = uniqid('organization-field-');
$field = $orgField['field'] ?? 'organization';
$fieldName = ($orgField['root'] ?? 'values') . '[' . $field . ']';
$multiple = $orgField['multiple'] ?? false;
$required = $orgField['required'] ?? false;
$fieldLabel = $orgField['label'] ?? t('common.organization');
$value = $orgField['value'] ?? null;
if ($value instanceof Traversable) $value = iterator_to_array($value);
if (is_array($value) && isset($value['$oid'])) $value = $value['$oid'];
$ids = $multiple ? (is_array($value) ? $value : ($value ? [$value] : [])) : ($value ? [$value] : []);
$ids = array_values(array_unique(array_filter(array_map(function ($id) {
    if ($id instanceof Traversable) $id = iterator_to_array($id);
    return is_array($id) ? ($id['$oid'] ?? '') : (string) $id;
}, $ids))));
$database = $orgField['database'] ?? $osiris;
$orgSearch = ['id' => $fieldId . '-search', 'suggestions' => $orgField['suggestions'] ?? []];
?>
<div id="<?= e($fieldId) ?>" data-organization-field data-multiple="<?= $multiple ? 'true' : 'false' ?>" data-input-name="<?= e($fieldName . ($multiple ? '[]' : '')) ?>" data-required="<?= $required ? 'true' : 'false' ?>">
    <label class="floating-title <?= $required ? 'required' : '' ?>" id="<?= e($fieldId) ?>-label"><?= e($fieldLabel) ?></label>
    <div class="module" role="group" aria-labelledby="<?= e($fieldId) ?>-label">
        <input type="hidden" name="<?= e($fieldName) ?>" value="">
        <div data-org-selected>
            <?php foreach ($ids as $organizationId):
                $organization = DB::is_ObjectID($organizationId) ? $database->organizations->findOne(['_id' => DB::to_ObjectID($organizationId)]) : null;
            ?>
                <div class="d-flex align-items-center justify-content-between mb-10" data-org-id="<?= e($organizationId) ?>">
                    <div><strong><?= e(localized($organization['name'] ?? $organizationId)) ?></strong><br><small class="text-muted"><?= e($organization['location'] ?? '') ?></small></div>
                    <input type="hidden" name="<?= e($fieldName . ($multiple ? '[]' : '')) ?>" value="<?= e($organizationId) ?>">
                    <button type="button" class="btn small link text-danger" data-org-remove aria-label="<?= e(t('action.remove')) ?>"><i class="ph ph-trash" aria-hidden="true"></i></button>
                </div>
            <?php endforeach; ?>
        </div>
        <input type="text" class="sr-only" tabindex="-1" data-org-validation aria-label="<?= e($fieldLabel) ?>" <?= $required ? 'required' : '' ?> value="<?= $ids ? 'selected' : '' ?>">
        <a class="btn" href="#<?= e($fieldId) ?>-modal" data-org-open aria-haspopup="dialog"><i class="ph ph-magnifying-glass" aria-hidden="true"></i> <?= t('organizations.select_organization') ?></a>
    </div>
    <div class="modal" id="<?= e($fieldId) ?>-modal" tabindex="-1" role="dialog" aria-labelledby="<?= e($fieldId) ?>-label">
        <div class="modal-dialog"><div class="modal-content">
            <a href="#close-modal" class="close" data-org-close aria-label="<?= e(t('action.close')) ?>">&times;</a>
            <?php include BASEPATH . '/components/organization-search.php'; ?>
        </div></div>
    </div>
</div>
<?php unset($orgField); ?>
