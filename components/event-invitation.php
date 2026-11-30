<?php
require_once BASEPATH . '/php/csrf.php';
$invitees = $osiris->persons->find([
    'is_functional' => ['$ne' => true],
    'is_active' => ['$ne' => false],
    'username' => ['$exists' => true, '$nin' => ['', null, $_SESSION['username']]],
], ['sort' => ['last' => 1, 'first' => 1], 'projection' => ['username' => 1, 'displayname' => 1, 'first' => 1, 'last' => 1]]);
?>

<div class="btn-toolbar">
    <a href="#event-invitation-modal" class="btn" role="button">
        <i class="ph ph-envelope-simple"></i> <?= t('events.invite_people') ?>
    </a>
</div>

<div id="event-invitation-modal" class="modal" tabindex="-1" role="dialog" aria-labelledby="event-invitation-title">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <a href="#close-modal" class="btn float-right" role="button" data-dismiss="modal" aria-label="<?= e(t('action.close')) ?>">
                <span aria-hidden="true">&times;</span>
            </a>
            <h2 id="event-invitation-title"><?= t('events.invite_people') ?></h2>
            <p class="text-muted"><?= t('events.invitation_help') ?></p>
            <form action="<?= ROOTPATH ?>/crud/conferences/invite/<?= e($conference['_id']) ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token('event-invitations')) ?>">
                <div class="form-group">
                    <label for="event-invitation-recipients"><?= t('events.invitation_recipients') ?></label>
                    <select id="event-invitation-recipients" name="recipients[]" class="form-control" multiple required>
                        <?php foreach ($invitees as $invitee): ?>
                            <option value="<?= e($invitee['username']) ?>"><?= e(trim(($invitee['last'] ?? '') . ', ' . ($invitee['first'] ?? ''), ', ') ?: ($invitee['displayname'] ?? $invitee['username'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="event-invitation-message"><?= t('events.invitation_message') ?></label>
                    <textarea id="event-invitation-message" name="message" class="form-control" rows="3" maxlength="2000"></textarea>
                </div>
                <div class="text-right">
                    <a href="#close-modal" class="btn" role="button" data-dismiss="modal"><?= t('action.cancel') ?></a>
                    <button type="submit" class="btn primary"><i class="ph ph-paper-plane-tilt"></i> <?= t('events.send_invitations') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    $('#event-invitation-recipients').selectize({maxItems: 100, plugins: ['remove_button']});
</script>
