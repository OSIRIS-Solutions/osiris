<?php

/** Cards for explicitly linked initiatives on unit and organization pages. */
if (!$linkedInitiatives) return;
$currentInitiatives = [];
$otherInitiatives = [];
$today = date('Y-m-d');
foreach ($linkedInitiatives as $linkedInitiative) {
    $start = valueFromDateArray($linkedInitiative['start_date'] ?? $linkedInitiative['start'] ?? null);
    $current = empty($linkedInitiative['inactive']) && !Initiatives::isExpired($linkedInitiative) && (!$start || $start <= $today);
    if ($current) $currentInitiatives[] = $linkedInitiative;
    else $otherInitiatives[] = $linkedInitiative;
}
?>
<section class="mt-20" id="linked-initiatives">
    <h3>
        <i class="ph-duotone ph-compass"></i> <?= t('common.initiatives') ?>
    </h3>
    <?php if (!$currentInitiatives): ?><p class="text-muted" data-no-current><?= t('initiatives.no_current_initiatives') ?></p><?php endif; ?>
    <?php foreach (['current' => $currentInitiatives, 'other' => $otherInitiatives] as $set => $entries): if (!$entries) continue; ?>
        <div id="linked-initiatives-<?= $set ?>" <?= $set === 'other' ? 'hidden' : '' ?>>
            <div class="row row-eq-spacing my-0">
                <?php foreach ($entries as $linkedInitiative): ?>
                    <div class="col-md-6">
                        <a class="module initiative-card" href="<?= ROOTPATH ?>/initiatives/view/<?= rawurlencode((string) $linkedInitiative['_id']) ?>">
                            <h5 class="m-0"><?= e(Initiatives::text($linkedInitiative['name'] ?? '')) ?></h5>
                            <?php if (array_intersect(['title', 'title-loc'], $initiativeFields) && !empty($linkedInitiative['title'])): ?>
                                <small class="d-block text-muted mb-5"><?= e(Initiatives::text($linkedInitiative['title'])) ?></small>
                            <?php endif; ?>
                            <?php $relationships = $initiativeRelationships[(string) $linkedInitiative['_id']] ?? []; ?>
                            <?php if ($relationships): ?>
                                <div class="my-5">
                                    <?php foreach (array_unique($relationships) as $relationship): ?>
                                        <span class="badge small"><?= e($relationship) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <span class="text-muted"><?= e(Initiatives::period($linkedInitiative)) ?></span>
                            <?php if (!empty($linkedInitiative['inactive'])): ?><span class="badge muted"><?= t('initiatives.archived') ?></span>
                            <?php elseif (Initiatives::isExpired($linkedInitiative)): ?><span class="badge warning"><?= t('initiatives.expired') ?></span>
                            <?php elseif ($set === 'other'): ?><span class="badge"><?= t('common.planned') ?></span><?php endif; ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if ($otherInitiatives): ?>
        <button type="button" class="btn mt-10 small" id="linked-initiatives-toggle" aria-expanded="false" aria-controls="linked-initiatives-other"
            data-show-all="<?= e(t('initiatives.show_all')) ?>" data-show-less="<?= e(t('common.show_less')) ?>"><?= t('initiatives.show_all') ?></button>
        <script>
            (() => {
                const button = document.getElementById('linked-initiatives-toggle');
                const extra = document.getElementById('linked-initiatives-other');
                const empty = document.querySelector('#linked-initiatives [data-no-current]');
                button.addEventListener('click', () => {
                    extra.hidden = !extra.hidden;
                    if (empty) empty.hidden = !extra.hidden;
                    button.setAttribute('aria-expanded', String(!extra.hidden));
                    button.textContent = extra.hidden ? button.dataset.showAll : button.dataset.showLess;
                });
            })();
        </script>
    <?php endif; ?>
</section>
