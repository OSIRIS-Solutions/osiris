<?php
/** Shared search. The containing field/editor handles organization:selected. */
$orgSearch = $orgSearch ?? [];
$searchId = $orgSearch['id'] ?? uniqid('organization-search-');
$searchLabels = [
    'select' => t('organizations.select_organization'), 'remove' => t('action.remove'),
    'searching' => t('organizations.searching'), 'empty' => t('organizations.no_results_found'),
    'query' => t('forms.search_for_organization'), 'ror' => t('organizations.search_in_ror'),
    'error' => t('projects.unable_to_load_organization_search'),
    'partner' => t('common.partner'), 'coordinator' => t('common.coordinator'), 'associated' => t('projects.associated'),
    'required' => t('error.organization_select_missing'), 'duplicate' => t('organizations.already_selected'),
];
?>
<link rel="stylesheet" href="<?= ROOTPATH ?>/css/organization-search.css?v=<?= OSIRIS_BUILD ?>">
<div id="<?= e($searchId) ?>" data-organization-search data-org-table="<?= e($orgSearch['table'] ?? '') ?>" data-org-mode="<?= e($orgSearch['mode'] ?? '') ?>" data-can-create="<?= $Settings->hasPermission('organizations.edit') ? 'true' : 'false' ?>" data-labels="<?= e(je($searchLabels)) ?>">
    <div class="organization-search-heading">
    <label for="<?= e($searchId) ?>-input"><?= e($orgSearch['label'] ?? t('teaching.search_organization')) ?></label>
    <small class="text-muted">Powered by <a href="https://ror.org/" target="_blank" rel="noopener noreferrer">ROR</a></small>
    </div>
    <div class="input-group">
        <input type="search" id="<?= e($searchId) ?>-input" class="form-control" data-org-query placeholder="<?= e(t('forms.search_for_organization')) ?>" autocomplete="off">
        <div class="input-group-append"><button type="button" class="btn" data-org-search aria-label="<?= e(t('common.search')) ?>"><i class="ph ph-magnifying-glass" aria-hidden="true"></i></button></div>
    </div>
    <p data-org-status role="status" aria-live="polite"></p>
    <?php if (!empty($orgSearch['suggestions'])): ?>
        <div class="my-10" data-org-suggestions>
            <span class="text-muted"><?= t('teaching.suggestions') ?></span>
            <?php foreach ($orgSearch['suggestions'] as $suggestion): ?>
                <button type="button" class="btn small primary outline" data-org-suggestion="<?= e(je($suggestion)) ?>"><?= e(localized($suggestion['name'] ?? '')) ?></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="d-flex flex-column" data-org-results></div>
    <?php if (($orgSearch['mode'] ?? '') !== 'prefill'): ?>
    <p>
        <?php if ($Settings->hasPermission('organizations.edit')): ?>
            <?= t('forms.organization_not_found_add_new', replace: ['link' => new Html('<a href="' . ROOTPATH . '/organizations/new" target="_blank" rel="noopener noreferrer">' . e(t('forms.organization_not_found_add_new_link')) . '</a>')]) ?>
        <?php else: ?>
            <?= t('forms.organization_not_found_contact', replace: ['link' => new Html('<a href="' . ROOTPATH . '/user/browse?permission=organizations.edit">' . e(t('forms.organization_not_found_contact_link')) . '</a>')]) ?>
        <?php endif; ?>
    </p>
    <?php endif; ?>
</div>
<script src="<?= ROOTPATH ?>/js/organizations.js?v=<?= OSIRIS_BUILD ?>" defer></script>
<?php unset($orgSearch); ?>
