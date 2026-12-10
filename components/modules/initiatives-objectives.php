<?php
/** One shared box: initiative chips above the selected initiative's objective chips. */
if (!class_exists('Initiatives')) require_once BASEPATH . '/php/Initiatives.php';
if (!$Settings->featureEnabled('initiatives')) return;
$selectedInitiatives = Initiatives::normalizeLinks($this->val('initiatives', []));
$selectedObjectives = Initiatives::normalizeLinks($this->val('objectives', []));
$combinedRequired = $req || !empty($props['required']);
$combinedAmbiguous = count($selectedInitiatives) > 1;
$selectedParent = count($selectedInitiatives) === 1 ? $selectedInitiatives[0] : null;
$initiatives = Initiatives::sortCurrentFirst($this->DB->db->initiatives->find()->toArray());
$objectiveGroups = [];
foreach ($this->DB->db->objectives->find() as $objective) {
    $objectiveGroups[(string) ($objective['initiative'] ?? '')][] = $objective;
}
$labelId = uniqid('initiative-objectives-');
?>
<link rel="stylesheet" href="<?= ROOTPATH ?>/css/initiative-selector.css?v=<?= OSIRIS_BUILD ?>">
<div class="data-module col-sm-<?= $width ?> initiative-objective-module" data-module="initiatives-objectives"
    data-initiative-selector data-combined-selector data-required="<?= je($combinedRequired || $combinedAmbiguous) ?>"
    data-configured-required="<?= je($combinedRequired) ?>" data-ambiguous="<?= je($combinedAmbiguous) ?>">
    <label id="<?= $labelId ?>" class="<?= $labelClass ?> floating-title"><?= e($label) ?></label>
    <div class="module" role="group" aria-labelledby="<?= $labelId ?>">
        <p class="alert signal" data-combined-warning <?= $combinedAmbiguous ? '' : 'hidden' ?> role="status"><?= t('initiatives.combined_multiple') ?></p>
        <input type="hidden" name="values[initiatives]" value="">
        <input type="hidden" name="values[objectives]" value="">
        <div class="initiative-options" role="radiogroup" aria-labelledby="<?= $labelId ?>">
            <?php foreach ($initiatives as $initiative):
                $parentId = (string) $initiative['_id'];
                $parentName = Initiatives::text($initiative['name'] ?? '');
                $title = Initiatives::text($initiative['title'] ?? '');
                $inactive = !empty($initiative['inactive']) || Initiatives::isExpired($initiative);
            ?>
                <label class="initiative-option<?= $inactive ? ' inactive' : '' ?>" data-selection-option
                    data-period="<?= e(je(Initiatives::selectionBounds($initiative))) ?>" data-search-text="<?= e($parentName . ' ' . $title) ?>"
                    <?= $title !== '' ? 'data-toggle="tooltip" data-title="' . e($title) . '"' : '' ?>>
                    <input type="radio" name="values[initiatives][]" value="<?= e($parentId) ?>" <?= $parentId === $selectedParent ? 'checked' : '' ?>>
                    <span class="initiative-option-name"><i class="ph ph-compass" aria-hidden="true"></i> <?= e($parentName) ?>
                        <small class="text-danger" data-period-warning hidden><?= t('initiatives.outside_period') ?></small>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <p class="text-muted mb-0" data-combined-empty role="status" hidden></p>
        <div data-combined-objectives role="group" aria-labelledby="<?= $labelId ?>-objectives">
            <div class="initiative-objectives-divider"><span id="<?= $labelId ?>-objectives"><?= t('initiatives.objectives') ?></span></div>
            <p class="text-muted mb-0" data-combined-prompt role="status" <?= $selectedParent ? 'hidden' : '' ?>><?= t('initiatives.choose_initiative_first') ?></p>
            <p class="text-muted mb-0" data-combined-no-objectives role="status" hidden><?= t('initiatives.combined_no_objectives') ?></p>
            <p class="text-muted mb-0" data-combined-no-matches role="status" hidden><?= t('initiatives.no_matching_entries') ?></p>
            <?php foreach ($initiatives as $initiative):
                $parentId = (string) $initiative['_id'];
                if (empty($objectiveGroups[$parentId])) continue;
            ?>
                <div class="initiative-options" data-objective-group data-initiative-id="<?= e($parentId) ?>" <?= $parentId === $selectedParent ? '' : 'hidden' ?>>
                    <?php foreach (Initiatives::sortCurrentFirst($objectiveGroups[$parentId]) as $objective):
                        $id = (string) $objective['_id'];
                        $name = (empty($objective['code']) ? '' : $objective['code'] . ': ') . Initiatives::text($objective['name'] ?? '');
                        $inactive = !empty($objective['inactive']) || !empty($initiative['inactive']) || Initiatives::isExpired($objective) || Initiatives::isExpired($initiative);
                    ?>
                        <label class="initiative-option<?= $inactive ? ' inactive' : '' ?>" data-selection-option
                            data-period="<?= e(je(Initiatives::selectionBounds($objective, $initiative))) ?>"
                            data-search-text="<?= e($name . ' ' . html_entity_decode(strip_tags(localized($objective['description'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?>">
                            <input type="checkbox" name="values[objectives][]" value="<?= e($id) ?>"
                                <?= in_array($id, $selectedObjectives, true) ? 'checked' : '' ?> <?= $parentId === $selectedParent ? '' : 'disabled' ?>>
                            <span class="initiative-option-name"><i class="ph ph-target" aria-hidden="true"></i> <?= e($name) ?>
                                <small class="text-danger" data-period-warning hidden><?= t('initiatives.outside_period') ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div data-selection-controls class="initiative-objectives-controls"
            data-choose-date="<?= e(t('initiatives.choose_activity_date')) ?>"
            data-no-entries="<?= e(t('initiatives.no_entries')) ?>"
            data-no-matches="<?= e(t('initiatives.no_matching_entries')) ?>"
            data-invalid="<?= e(t('initiatives.selection_outside_period')) ?>">
            <div class="initiative-objectives-actions">
                <?php if (!$combinedRequired): ?>
                    <button type="button" class="btn small" data-combined-clear hidden><i class="ph ph-x" aria-hidden="true"></i> <?= t('initiatives.clear_selection') ?></button>
                <?php endif; ?>
                <?php if ($Settings->hasPermission('initiatives.select-outside-period')): ?>
                    <button type="button" class="btn small" data-show-all aria-expanded="false"
                        data-show-label="<?= e(t('initiatives.show_all')) ?>" data-hide-label="<?= e(t('initiatives.show_matching')) ?>"><?= t('initiatives.show_all') ?></button>
                <?php endif; ?>
            </div>
            <?php if ($Settings->hasPermission('initiatives.select-outside-period')): ?>
                <input type="search" class="form-control mt-10" data-selection-search hidden placeholder="<?= e(t('initiatives.search_selection')) ?>" aria-label="<?= e(t('initiatives.search_selection')) ?>">
            <?php endif; ?>
            <p class="text-muted font-size-12 mb-0" data-selection-status role="status"><?= t('initiatives.selection_hint') ?></p>
            <select class="form-control" data-selection-empty required hidden disabled aria-label="<?= e($label) ?>"><option value=""><?= t('initiatives.no_matching_entries') ?></option></select>
        </div>
    </div>
    <?= $this->render_help($help) ?>
</div>
<script src="<?= ROOTPATH ?>/js/initiative-selector.js?v=<?= OSIRIS_BUILD ?>" defer></script>
