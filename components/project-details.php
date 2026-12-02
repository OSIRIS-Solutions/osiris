<?php
require_once BASEPATH . '/php/RichText.php';

/** Rows for the configured project/proposal phase inside the surrounding table. */
foreach ($details as $detail):
    if ($detail['type'] === 'hr') continue;
    $cls = $detail['type'] === 'heading' ? 'project-detail-section' : '';
?>
    <tr class="<?= $cls ?>">
        <td>
            <?php if ($detail['type'] === 'warning'): ?>
                <div class="alert signal" role="alert">
                    <?= e($detail['value']) ?>
                    <?php if (!empty($detail['url'])): ?>
                        <a href="<?= e($detail['url']) ?>"><?= t('projects.check_type_configuration') ?></a>
                    <?php else: ?>
                        <?= t('projects.ask_admin_to_check_type') ?>
                    <?php endif; ?>
                </div>
            <?php elseif ($detail['type'] === 'heading'): ?>
                <strong><?= e($detail['value']) ?></strong>
            <?php elseif ($detail['type'] === 'paragraph'): ?>
                <?= nl2br(e($detail['value'])) ?>
            <?php else: ?>
                <span class="key"><?= e($detail['label']) ?></span>
                <?= $detail['value'] === '' || $detail['value'] === null ? '-'
                    : (!empty($detail['richtext']) ? (RichText::render((string) $detail['value'], shorten: true) ?: '-') : $detail['value']) ?>
                <?php if ($detail['id'] === 'image' && !$Project->isProposal && $edit_perm): ?>
                    <br><a href="#edit-image" data-toggle="modal"><i class="ph ph-image"></i> <?= t('action.edit') ?></a>
                <?php endif; ?>
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>