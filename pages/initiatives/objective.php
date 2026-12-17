<?php
require_once BASEPATH . '/php/Vocabulary.php';
require_once BASEPATH . '/php/RichText.php';
$Vocabulary = new Vocabulary();
$association = ['objectives' => (string) $objective['_id']];
include BASEPATH . '/pages/initiatives/content-data.php';
$spectrum = [];
if ($Settings->featureEnabled('spectrum')) {
    require_once BASEPATH . '/php/Spectrum.php';
    $spectrum = Spectrum::retrieve($osiris, 'objectives', (string) $objective['_id'], $Settings->getActivityFilter($association));
}
$showTimeline = !empty($linkedContents['activities']);
$showWordcloud = $Settings->featureEnabled('wordcloud') && (!empty($linkedContents['publications']) || !empty($linkedContents['activities']));
?>
<?php if ($showWordcloud || $showTimeline): ?>
    <script src="<?= ROOTPATH ?>/js/d3.v4.min.js"></script>
<?php endif; ?>
<?php if ($showTimeline): ?>
    <script src="<?= ROOTPATH ?>/js/popover.js"></script>
    <script src="<?= ROOTPATH ?>/js/my-year.js?v=<?= OSIRIS_BUILD ?>"></script>
<?php endif; ?>
<?php if ($showWordcloud): ?>
    <script src="<?= ROOTPATH ?>/js/d3.layout.cloud.js"></script>
<?php endif; ?>
<div data-initiative-page>
    <div class="text-muted">
        <?= t('common.initiative') ?>:
        <a href="<?= ROOTPATH ?>/initiatives/view/<?= e($initiative['_id']) ?>#objectives"><i class="ph ph-compass"></i> <?= e(Initiatives::text($initiative['name'])) ?></a>
        <i class="ph ph-caret-right" aria-hidden="true"></i> <?= t('initiatives.objective') ?> <?= e($objective['code'] ?? '') ?>
    </div>
    <h1><i class="ph-duotone ph-target"></i> <?= e(Initiatives::text($objective['name'])) ?></h1>
    <p>
        <span class="badge <?= !empty($objective['inactive']) ? 'muted' : 'primary' ?>"><?= t(!empty($objective['inactive']) ? 'initiatives.archived' : (Initiatives::isExpired($objective) ? 'initiatives.expired' : 'initiatives.current')) ?></span>
        <span class="text-muted ml-10"><?= e(Initiatives::period($objective)) ?></span>
    </p>
    <div class="btn-toolbar my-20">
        <a class="btn" href="<?= ROOTPATH ?>/initiatives/view/<?= e($initiative['_id']) ?>#objectives"><i class="ph ph-arrow-left"></i> <?= t('initiatives.back_to_initiative') ?></a>
        <?php if ($Settings->hasPermission('initiatives.edit')): ?><a class="btn primary" href="<?= ROOTPATH ?>/initiatives/objectives/edit/<?= e($objective['_id']) ?>"><i class="ph ph-edit"></i> <?= t('action.edit') ?></a><?php endif; ?>
    </div>
    <nav class="pills mb-20" aria-label="<?= e(t('initiatives.objective')) ?>">
        <a class="btn active" href="#details" data-initiative-tab="details"><i class="ph ph-info"></i> <?= t('common.details') ?></a>
        <?php if ($spectrum): ?><a class="btn" href="#research-spectrum" data-initiative-tab="research-spectrum"><i class="ph ph-lightbulb"></i> <?= t('common.research_spectrum') ?></a><?php endif; ?>
        <?php foreach ($contentSections as $key => [$label, $icon, $route]): if (!$linkedContents[$key]) continue; ?>
            <a class="btn" href="#contents-<?= $key ?>" data-initiative-tab="<?= $key ?>"><i class="ph <?= $icon ?>"></i> <?= t($label) ?> <span class="index"><?= count($linkedContents[$key]) ?></span></a>
        <?php endforeach; ?>
        <?php if ($showWordcloud): ?><a class="btn" href="#wordcloud" data-initiative-tab="wordcloud"><i class="ph ph-cloud"></i> <?= t('common.word_cloud') ?></a><?php endif; ?>
    </nav>
    <section id="details" data-initiative-section="details">
        <div class="row row-eq-spacing">
            <?php if (!empty($objective['description'])): ?>
            <div class="col-lg-8">
                <?php if (!empty($objective['description'])): ?><div class="mb-20"><?= RichText::render(localized($objective['description'])) ?></div><?php endif; ?>
            </div>
            <?php endif; ?>
            <div class="<?= !empty($objective['description']) ? 'col-lg-4' : 'col' ?>">
                <table class="table"><tbody>
                    <?php if (!empty($objective['code'])): ?><tr><td><span class="key"><?= t('initiatives.identifier') ?></span><?= e($objective['code']) ?></td></tr><?php endif; ?>
                    <?php if (!empty($objective['type'])): ?><tr><td><span class="key"><?= t('initiatives.type') ?></span><?= e($Vocabulary->getValue('objective-type', $objective['type'])) ?></td></tr><?php endif; ?>
                </tbody></table>
            </div>
        </div>
        <?php if (!array_filter($linkedContents)): ?><p class="text-muted"><?= t('initiatives.no_linked_content') ?></p><?php endif; ?>
    </section>
    <?php if ($spectrum): ?>
        <section id="research-spectrum" data-initiative-section="research-spectrum" hidden>
            <h2><?= t('common.research_spectrum') ?></h2>
            <p><?= t('common.research_spectrum_connected_description') ?></p>
            <?php Spectrum::render($spectrum, $spectrum[0]['total'], '', je($association)); ?>
        </section>
    <?php endif; ?>
    <?php if ($showWordcloud): ?>
        <section id="wordcloud" data-initiative-section="wordcloud" hidden>
            <h2><?= t('common.word_cloud') ?></h2>
            <p class="text-muted"><?= t('common.based_on_the_title_and_abstract_if_available_of_activities_in_osiris') ?></p>
            <div id="wordcloud-chart" data-initiative-wordcloud="<?= e($objective['_id']) ?>" data-wordcloud-entity="objective" style="max-width: 80rem"></div>
        </section>
    <?php endif; ?>
    <?php include BASEPATH . '/pages/initiatives/linked-content.php'; ?>
</div>
