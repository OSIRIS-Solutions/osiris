<?php
require_once BASEPATH . '/php/RichText.php';
require_once BASEPATH . '/php/Vocabulary.php';
$initiative = DB::doc2Arr($initiative);
$id = (string) $initiative['_id'];
$canEdit = $Settings->hasPermission('initiatives.edit');
$fields = Initiatives::fields($osiris);
$user = $osiris->persons->findOne(['username' => $_SESSION['username']]);
$fields = Initiatives::visibleFields($fields, DB::doc2Arr($user['roles'] ?? []));
$titleVisible = array_intersect(['title', 'title-loc'], array_column($fields, 'id'));
$detailFields = array_values(array_filter($fields, fn($field) => !in_array($field['id'] ?? '', ['title', 'title-loc', 'date-range-ongoing'], true)));
$details = Initiatives::details($initiative, $detailFields);
$objectives = Initiatives::sortCurrentFirst($osiris->objectives->find(['initiative' => (string) $initiative['_id']])->toArray());
$association = ['initiatives' => (string) $initiative['_id']];
$fieldIds = array_column($fields, 'id');
$showPersons = (bool) array_intersect(['persons', 'persons-role'], $fieldIds);
$showUnits = (bool) array_intersect(['units', 'departments'], $fieldIds);
$hasSidebar = ($showPersons && !empty($initiative['persons'])) || ($showUnits && !empty($initiative['units']));
$spectrum = [];
if ($Settings->featureEnabled('spectrum')) {
    require_once BASEPATH . '/php/Spectrum.php';
    $spectrum = Spectrum::retrieve($osiris, 'initiatives', $id, $Settings->getActivityFilter(['initiatives' => $id]));
}
include BASEPATH . '/pages/initiatives/content-data.php';
?>
<div data-initiative-page>
    <a class="" href="<?= ROOTPATH ?>/initiatives"><i class="ph ph-arrow-left"></i> <?= t('common.initiatives') ?></a>
    <!-- <div class="text-muted"><i class="ph ph-compass"></i> <?= t('common.initiative') ?></div> -->
    <h1><i class="ph-duotone ph-compass"></i> <?= e(Initiatives::text($initiative['name'] ?? '')) ?></h1>
    <?php if ($titleVisible && !empty($initiative['title'])): ?><h2 class="subtitle"><?= e(Initiatives::text($initiative['title'])) ?></h2><?php endif; ?>
    <p>
        <span class="badge <?= !empty($initiative['inactive']) ? 'muted' : 'primary' ?>"><?= t(!empty($initiative['inactive']) ? 'initiatives.archived' : (Initiatives::isExpired($initiative) ? 'initiatives.expired' : 'initiatives.current')) ?></span>
        <span class="text-muted ml-10"><?= e(Initiatives::period($initiative)) ?></span>
    </p>
    <?php if ($canEdit): ?>
        <div class="btn-toolbar my-20">
            <a class="btn secondary" href="<?= ROOTPATH ?>/initiatives/edit/<?= e($id) ?>"><i class="ph ph-edit"></i> <?= t('action.edit') ?></a>
        </div>
    <?php endif; ?>

    <nav class="pills mb-20" aria-label="<?= e(t('common.initiative')) ?>">
        <a class="btn active" href="#details" data-initiative-tab="details"><i class="ph ph-info"></i> <?= t('common.details') ?></a>
        <a class="btn" href="#objectives" data-initiative-tab="objectives"><i class="ph ph-target"></i> <?= t('initiatives.objectives') ?> <span class="index"><?= count($objectives) ?></span></a>
        <?php if ($spectrum): ?><a class="btn" href="#research-spectrum" data-initiative-tab="research-spectrum"><i class="ph ph-lightbulb"></i> <?= t('common.research_spectrum') ?></a><?php endif; ?>
        <?php foreach ($contentSections as $key => [$label, $icon, $route]): if (!$linkedContents[$key]) continue; ?>
            <a class="btn" href="#contents-<?= $key ?>" data-initiative-tab="<?= $key ?>"><i class="ph <?= $icon ?>"></i> <?= t($label) ?> <span class="index"><?= count($linkedContents[$key]) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <section id="details" data-initiative-section="details">
        <div class="row row-eq-spacing">
            <?php if ($details): ?><div class="<?= $hasSidebar ? 'col-lg-7' : 'col-12' ?>">
                <table class="table"><tbody>
                    <?php include BASEPATH . '/components/project-details.php'; ?>
                </tbody></table>
            </div>
            <?php endif; ?>
            <?php if (!$details && !$hasSidebar): ?><p class="text-muted"><?= t('initiatives.no_details') ?></p><?php endif; ?>
            <?php if ($hasSidebar): ?>
            <aside class="<?= $details ? 'col-lg-5' : 'col-12' ?>">
                <?php if ($showPersons && !empty($initiative['persons'])): ?>
                    <h2 class="mt-0"><i class="ph ph-users text-primary"></i> <?= t('common.persons') ?></h2>
                    <?php
                    $cardPersons = DB::doc2Arr($initiative['persons']);
                    $personVocabulary = new Vocabulary();
                    $cardRole = in_array('persons-role', $fieldIds, true) ? fn($person) => $personVocabulary->getValue('persons-role', $person['role'] ?? 'member', $person['role'] ?? 'member') : null;
                    $cardDates = [];
                    include BASEPATH . '/components/person-cards.php';
                    ?>
                <?php endif; ?>
                <?php if ($showUnits && !empty($initiative['units'])): ?>
                    <?php $widgetUnits = DB::doc2Arr($initiative['units']); include BASEPATH . '/components/unit-hierarchy.php'; ?>
                <?php endif; ?>
            </aside>
            <?php endif; ?>
        </div>
    </section>

    <section id="objectives" class="py-5" data-initiative-section="objectives" hidden>
        <?php if ($canEdit): ?><a class="btn primary float-right mt-20" href="<?= ROOTPATH ?>/initiatives/<?= e($id) ?>/objectives/new"><i class="ph ph-plus"></i> <?= t('initiatives.add_objective') ?></a><?php endif; ?>
        <h2><i class="ph-duotone ph-target"></i> <?= t('initiatives.objectives') ?> <small class="badge primary"><?= count($objectives) ?></small></h2>
        <?php foreach ($objectives as $objective): ?>
            <div class="box padded" id="objective-<?= e($objective['_id']) ?>">
                <?php if (!empty($objective['code'])): ?><span class="badge"><?= e($objective['code']) ?></span><?php endif; ?>
                <h4 class="title"><i class="ph ph-target"></i> <a class="colorless" href="<?= ROOTPATH ?>/initiatives/objectives/view/<?= e($objective['_id']) ?>"><?= e(Initiatives::text($objective['name'])) ?></a></h4>
                <?php if (!empty($objective['inactive'])): ?><span class="badge muted"><?= t('initiatives.archived') ?></span><?php endif; ?>
                <?php if (Initiatives::isExpired($objective)): ?><span class="badge warning"><?= t('initiatives.expired') ?></span><?php endif; ?>
                <div class="text-muted"><?= e(Initiatives::period($objective)) ?></div>
            </div>
        <?php endforeach; ?>
        <?php if (!$objectives): ?><p class="text-muted"><?= t('initiatives.no_objectives') ?></p><?php endif; ?>
    </section>

    <?php if ($spectrum): ?>
    <section id="research-spectrum" data-initiative-section="research-spectrum" hidden>
        <h2><?= t('common.research_spectrum') ?></h2>
        <?php Spectrum::render($spectrum, $spectrum[0]['total'], '', je($association)); ?>
    </section>
    <?php endif; ?>
    <?php include BASEPATH . '/pages/initiatives/linked-content.php'; ?>
</div>
