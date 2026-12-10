<?php
/** Unit widget using the same hierarchy resolver as project memberships. */
if (!class_exists('Groups')) require_once BASEPATH . '/php/Groups.php';
$widgetUnits = $widgetUnits ?? [];
$unitGroups = new Groups();
$unitRows = $unitGroups->tree ? $unitGroups->readableHierarchy($unitGroups->getPersonHierarchyTree($widgetUnits)) : [];
if ($unitRows): ?>
<section class="mt-20">
    <h2><i class="ph ph-tree-structure text-primary"></i> <?= t('common.organisational_units') ?></h2>
    <table class="table unit-table w-full"><tbody>
        <?php foreach ($unitRows as $unitRow): $explicitUnit = in_array($unitRow['id'], $widgetUnits, true); ?>
            <tr><td class="indent-<?= (int) $unitRow['indent'] ?>">
                <a href="<?= ROOTPATH ?>/groups/view/<?= rawurlencode($unitRow['id']) ?>"><?= e(localized($unitGroups->groups[$unitRow['id']]['name'])) ?></a>
                <?php if (!$explicitUnit): ?><small class="text-muted d-block"><?= t('people.affiliation_implicit') ?></small><?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
    </tbody></table>
</section>
<?php endif; ?>
