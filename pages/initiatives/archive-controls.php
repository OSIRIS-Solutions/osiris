<div class="modal" id="archiveModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <a href="#/" class="close" role="button" aria-label="Close">
        <span aria-hidden="true">&times;</span>
      </a>
      <h2 class="title">
        <i class="ph ph-archive"></i> <?= t($archiveInactive ? 'initiatives.restore' : 'initiatives.archive') ?>
      </h2>
      <div class="body">
        <p class="text-muted"><?= t('initiatives.archive_hint') ?></p>
        <form class="" action="<?= e($archiveAction) ?>" method="post">
            <p><?= e(t($archiveInactive ? 'initiatives.confirm_restore' : 'initiatives.confirm_archive', ['name' => $archiveName])) ?></p>
            <input type="hidden" name="inactive" value="<?= $archiveInactive ? '0' : '1' ?>">
            <button class="btn <?= $archiveInactive ? 'secondary' : 'danger' ?>" type="submit"><?= t($archiveInactive ? 'initiatives.restore' : 'initiatives.archive') ?></button>
        </form>
      </div>
    </div>
  </div>
</div>