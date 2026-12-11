<?php

/** Cooperation details, using the same metadata rows and sidebar widgets as initiatives. */
require_once BASEPATH . '/php/Modules.php';
require_once BASEPATH . '/php/Infrastructure.php';
require_once BASEPATH . '/php/Document.php';
require_once BASEPATH . '/php/RichText.php';

$id = (string) $cooperation['_id'];
$canEdit = $Settings->hasPermission('cooperations.edit');
$canManageDocuments = $Settings->hasPermission('cooperations.documents');
$documents = $canManageDocuments ? $osiris->uploads->find(['type' => 'cooperations', 'id' => $id], ['sort' => ['uploaded' => -1]])->toArray() : [];
$fields = Cooperations::visibleFields($osiris);
$fieldIds = array_column($fields, 'id');
$modules = new Modules($cooperation, entity: 'cooperations');
$modules->setFields($fields);
$format = new Document(false, 'list');
$format->doc = $cooperation;
$vocabulary = new Vocabulary();
$organization = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($cooperation['organization'])]);
$status = Cooperations::status($cooperation);
$showPersons = (bool) array_intersect(['persons', 'persons-role'], $fieldIds) && !empty($cooperation['persons']);
$showUnits = (bool) array_intersect(['units', 'departments'], $fieldIds) && !empty($cooperation['units']);
$hasSidebar = $showPersons || $showUnits;
$availableInfrastructures = Cooperations::readableInfrastructures($osiris, $Settings);
$linkedInfrastructures = array_intersect_key($availableInfrastructures, array_flip(DB::doc2Arr($cooperation['infrastructures'] ?? [])));
$connectableInfrastructures = Infrastructure::connectionOptions($osiris, $Settings);
$canConnectInfrastructures = $canEdit && $connectableInfrastructures;
$activityCount = $osiris->activities->countDocuments($Settings->getActivityFilter(['cooperations' => $id]));
$details = [];
$heading = null;
foreach ($fields as $field) {
    $fieldType = $field['type'] ?? 'field';
    $props = $field['props'] ?? [];
    if ($fieldType === 'heading') {
        $heading = ['type' => 'heading', 'value' => lang($props['text'] ?? '', $props['text_de'] ?? null)];
        continue;
    }
    if (in_array($fieldType, ['paragraph', 'hr'], true)) {
        $value = $fieldType === 'hr' ? '' : lang($props['text'] ?? '', $props['text_de'] ?? null);
        if ($fieldType === 'paragraph' && trim($value) !== '') {
            if ($heading && trim($heading['value']) !== '') $details[] = $heading;
            $heading = null;
            $details[] = ['type' => $fieldType, 'value' => $value];
        } elseif ($fieldType === 'hr' && $details && $heading === null) {
            $details[] = ['type' => 'hr', 'value' => ''];
        }
        continue;
    }
    if (!in_array($fieldType, ['field', 'custom'], true)) continue;
    $fieldId = $field['id'];
    if ($fieldType === 'field' && in_array($fieldId, ['persons', 'persons-role', 'units', 'departments'], true)) continue;
    $richtext = in_array($fieldId, ['description', 'description-loc'], true) || ($format->custom_fields[$fieldId]['format'] ?? '') === 'text-format';
    if ($fieldType === 'field' && $fieldId === 'organization') {
        $name = e(localized($organization['name'] ?? t('common.unknown')));
        $value = $organization ? '<a href="' . ROOTPATH . '/organizations/view/' . e($organization['_id']) . '">' . $name . '</a>' : $name;
    } elseif ($fieldType === 'field' && $fieldId === 'date-range-ongoing') {
        $value = e(format_date(valueFromDateArray($cooperation['start']))) . ' – '
            . (empty($cooperation['end']) ? e(t('cooperations.unlimited')) : e(format_date(valueFromDateArray($cooperation['end']))));
    } elseif ($fieldType === 'field' && $fieldId === 'cooperation-type') {
        $value = e($vocabulary->getValue('cooperation-type', $cooperation['type'], $cooperation['type']));
    } else {
        $value = $format->get_field($fieldId, '', 'cooperations');
        if ($value === null || $value === '' || $value === '-') continue;
        if (!$richtext) {
            $value = ($format->custom_fields[$fieldId]['format'] ?? '') === 'url'
                ? RichText::sanitize((string) $value) : nl2br(e($value));
        }
    }
    if ($heading && trim($heading['value']) !== '') $details[] = $heading;
    $heading = null;
    $details[] = ['type' => 'field', 'id' => $fieldId, 'label' => $modules->get_name($fieldId), 'value' => $value, 'richtext' => $richtext];
}
$previousCooperation = !empty($cooperation['predecessor']) && DB::is_ObjectID($cooperation['predecessor'])
    ? $osiris->cooperations->findOne(['_id' => DB::to_ObjectID($cooperation['predecessor'])]) : null;
$followUpCooperations = $osiris->cooperations->find(['predecessor' => $id], [
    'projection' => ['organization' => 1, 'type' => 1, 'start' => 1, 'end' => 1],
    'sort' => ['start' => 1, '_id' => 1],
])->toArray();
foreach (['predecessor' => $previousCooperation ? [$previousCooperation] : [], 'follow_ups' => $followUpCooperations] as $relationship => $relatedCooperations) {
    if (!$relatedCooperations) continue;
    $links = [];
    foreach ($relatedCooperations as $relatedCooperation) {
        $links[] = '<a href="' . ROOTPATH . '/cooperations/view/' . e($relatedCooperation['_id']) . '">'
            . e(Cooperations::title(DB::doc2Arr($relatedCooperation), $osiris)) . '</a> <span class="text-muted">('
            . e(format_date(valueFromDateArray($relatedCooperation['start']))) . ' – '
            . (empty($relatedCooperation['end']) ? e(t('cooperations.unlimited')) : e(format_date(valueFromDateArray($relatedCooperation['end'])))) . ')</span>';
    }
    $details[] = ['type' => 'field', 'id' => $relationship, 'label' => t('cooperations.' . $relationship), 'value' => implode('<br>', $links)];
}
?>

<div data-cooperation-page>
    <h1>
        <i class="ph-duotone ph-handshake"></i> <?= e(Cooperations::title($cooperation, $osiris)) ?>
    </h1>
    <h2 class="subtitle">
        <span class="badge <?= $status === 'active' ? 'primary' : ($status === 'future' ? 'signal' : 'muted') ?>"><?= t('cooperations.' . $status) ?></span>
        <span class="ml-10" title="<?= e($modules->get_name('date-range-ongoing')) ?>"><?= e(fromToDate($cooperation['start'], $cooperation['end'] ?? null, true)) ?></span>
    </h2>
    <?php if ($canEdit): ?>
        <div class="btn-toolbar my-20">
            <a class="btn primary" href="<?= ROOTPATH ?>/cooperations/edit/<?= e($id) ?>"><i class="ph ph-edit"></i> <?= t('action.edit') ?></a>
            <a class="btn" href="<?= ROOTPATH ?>/cooperations/follow-up/<?= e($id) ?>"><i class="ph ph-copy"></i> <?= t('cooperations.follow_up') ?></a>
            <?php if (!empty($cooperation['end'])): ?>
                <a class="btn" href="#extendCooperationModal"><i class="ph ph-calendar-plus"></i> <?= t('cooperations.extend') ?></a>
            <?php endif; ?>
            <a class="btn text-danger" href="#deleteCooperationModal"><i class="ph ph-trash"></i> <?= t('action.delete') ?></a>
        </div>
    <?php endif; ?>
    <nav class="pills my-20" aria-label="<?= e(t('admin.cooperations')) ?>">
        <a href="#section-details" class="btn active" data-cooperation-tab="details" aria-current="page"><i class="ph ph-info" aria-hidden="true"></i> <?= t('common.details') ?></a>
        <a href="#section-activities" class="btn" data-cooperation-tab="activities"><i class="ph ph-book-bookmark" aria-hidden="true"></i> <?= t('common.activities') ?> <span class="index"><?= $activityCount ?></span></a>
        <?php if ($linkedInfrastructures || $canConnectInfrastructures): ?>
            <a href="#section-infrastructures" class="btn" data-cooperation-tab="infrastructures"><i class="ph ph-cube-transparent" aria-hidden="true"></i> <?= t('common.infrastructures') ?> <span class="index"><?= count($linkedInfrastructures) ?></span></a>
        <?php endif; ?>
        <?php if ($canManageDocuments): ?>
            <a href="#section-documents" class="btn" data-cooperation-tab="documents"><i class="ph ph-file-text" aria-hidden="true"></i> <?= t('common.documents') ?> <span class="index"><?= count($documents) ?></span></a>
        <?php endif; ?>
    </nav>
    <section id="section-details" data-cooperation-section="details">
        <div class="row row-eq-spacing mt-0">
            <div class="<?= $hasSidebar ? 'col-lg-7' : 'col-12' ?>">
                <h2 class="mt-0"><i class="ph-duotone ph-info text-primary" aria-hidden="true"></i> <?= t('common.details') ?></h2>
                <table class="table">
                    <tbody>
                        <?php include BASEPATH . '/components/project-details.php'; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($hasSidebar): ?>
                <aside class="col-lg-5">
                    <?php if ($showPersons): ?>
                        <h2 class="mt-0"><i class="ph ph-users text-primary"></i> <?= e($modules->get_name(in_array('persons-role', $fieldIds, true) ? 'persons-role' : 'persons')) ?></h2>
                        <?php
                        $cardPersons = DB::doc2Arr($cooperation['persons']);
                        $cardRole = in_array('persons-role', $fieldIds, true) ? fn($person) => $vocabulary->getValue('persons-role', $person['role'] ?? 'member', $person['role'] ?? 'member') : null;
                        $cardDates = [];
                        include BASEPATH . '/components/person-cards.php';
                        ?>
                    <?php endif; ?>
                    <?php if ($showUnits): ?>
                        <?php $widgetUnits = DB::doc2Arr($cooperation['units']);
                        include BASEPATH . '/components/unit-hierarchy.php'; ?>
                    <?php endif; ?>
                </aside>
            <?php endif; ?>
        </div>

    </section>
    <section id="section-activities" data-cooperation-section="activities" hidden>
        <h2 class="mt-0"><i class="ph-duotone ph-book-bookmark"></i> <?= t('common.connected_activities') ?></h2>
        <p class="text-muted"><?= t('cooperations.activity_hint') ?></p>
        <table class="table dataTable responsive w-full" id="cooperation-activities-table" data-activity-filter="<?= e(je(['cooperations' => $id])) ?>">
            <thead>
                <tr>
                    <th><?= t('common.type') ?></th>
                    <th><?= t('common.activity') ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </section>

    <?php if ($linkedInfrastructures || $canConnectInfrastructures): ?>
        <section id="section-infrastructures" data-cooperation-section="infrastructures" hidden>
            <?php if ($canConnectInfrastructures): ?>
                <a class="btn primary float-right" href="#connectInfrastructuresModal"><i class="ph ph-link"></i> <?= t('cooperations.connect_infrastructures') ?></a>
            <?php endif; ?>
            <h2 class="mt-0"><i class="ph-duotone ph-cube-transparent"></i> <?= t('common.infrastructures') ?></h2>
            <?php if ($linkedInfrastructures): ?>
                <div class="row row-eq-spacing my-0">
                    <?php foreach ($linkedInfrastructures as $linkedInfrastructure): ?>
                        <div class="col-md-6">
                            <a class="module d-block h-full" href="<?= ROOTPATH ?>/infrastructures/view/<?= e($linkedInfrastructure['_id']) ?>">
                                <!-- <span class="badge signal mb-5"><i class="ph ph-cube-transparent" aria-hidden="true"></i> <?= t('common.infrastructure') ?></span> -->
                                <h5 class="my-0"><?= e(localized($linkedInfrastructure['name'])) ?></h5>
                                <?php if (!empty(localized($linkedInfrastructure['subtitle'] ?? ''))): ?>
                                    <p class="text-muted mt-5 mb-0"><?= e(localized($linkedInfrastructure['subtitle'])) ?></p>
                                <?php endif; ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted"><?= t('cooperations.no_infrastructures') ?></p>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if ($canManageDocuments): ?>
        <section id="section-documents" data-cooperation-section="documents" hidden class="w-800 mw-full">
            <h2 class="mt-0"><i class="ph-duotone ph-file-text"></i> <?= t('common.documents') ?></h2>
            <table class="table">
                <tbody>
                    <?php if (!$documents): ?>
                        <tr>
                            <td><?= t('common.no_documents_available') ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($documents as $document):
                        $fileUrl = ROOTPATH . '/cooperations/documents/' . $id . '/download/' . $document['_id']; ?>
                        <tr>
                            <td>
                                <div class="dropdown float-right">
                                    <button class="btn link" data-toggle="dropdown" type="button" id="delete-doc-<?= e($document['_id']) ?>" aria-haspopup="true" aria-expanded="false" aria-label="<?= e(t('action.delete')) ?>"><i class="ph ph-trash text-danger"></i></button>
                                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="delete-doc-<?= e($document['_id']) ?>">
                                        <div class="content">
                                            <form action="<?= ROOTPATH ?>/crud/cooperations/<?= e($id) ?>/documents/delete/<?= e($document['_id']) ?>" method="post">
                                                <span class="text-danger"><?= t('common.do_you_want_to_delete_this_document') ?></span>
                                                <button class="btn btn-block danger" type="submit"><?= t('action.delete') ?></button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <h6 class="m-0"><a href="<?= e($fileUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e($document['name'] ?: $document['filename']) ?></a></h6>
                                <p class="mb-0"><?= e($document['description'] ?? '') ?></p>
                                <div class="font-size-12 text-muted">
                                    <?= e($document['filename']) ?> (<?= (int) $document['size'] ?> Bytes)<br>
                                    <?= t('common.uploaded_by') ?> <?= e($document['uploaded_by'] ?? '') ?> <?= t('common.on') ?> <?= e(format_date($document['uploaded'])) ?>
                                </div>
                                <a class="btn small mt-5" href="<?= e($fileUrl) ?>?download=1"><i class="ph ph-download"></i> <?= t('common.download') ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <form action="<?= ROOTPATH ?>/crud/cooperations/<?= e($id) ?>/documents/upload" method="post" enctype="multipart/form-data" class="box padded mt-20">
                <h5 class="title font-size-16"><?= t('common.upload_document') ?></h5>
                <p class="text-muted"><?= t('cooperations.confidential_documents') ?></p>
                <div class="form-group">
                    <div class="custom-file">
                        <input type="file" id="cooperation-upload-file" name="file" class="custom-file-input" required>
                        <label for="cooperation-upload-file" class="custom-file-label"><?= t('common.choose_a_file') ?></label>
                    </div>
                </div>
                <div class="form-group"><label for="cooperation-document-name"><?= t('common.name') ?></label><input type="text" class="form-control" id="cooperation-document-name" name="name" maxlength="200"></div>
                <div class="form-group"><label for="cooperation-document-description"><?= t('common.description') ?></label><input type="text" class="form-control" id="cooperation-document-description" name="description" maxlength="500"></div>
                <button class="btn primary" type="submit"><i class="ph ph-upload"></i> <?= t('action.upload') ?></button>
            </form>
        </section>
    <?php endif; ?>
    <?php if ($canConnectInfrastructures): ?>
        <div class="modal modal-lg" id="connectInfrastructuresModal" tabindex="-1" role="dialog" aria-labelledby="connect-infrastructures-title">
            <div class="modal-dialog">
                <div class="modal-content">
                    <a href="#close-modal" class="close" aria-label="<?= e(t('action.close')) ?>">&times;</a>
                    <h2 class="title" id="connect-infrastructures-title"><?= t('cooperations.connect_infrastructures') ?></h2>
                    <?php
                    $doc = ['infrastructures' => array_values(array_intersect(DB::doc2Arr($cooperation['infrastructures'] ?? []), array_keys($connectableInfrastructures)))];
                    $user = $_SESSION['username'];
                    $infrastructureConnectionAction = ROOTPATH . '/crud/cooperations/update-resources/' . $id;
                    include BASEPATH . '/components/connect-infrastructures.php';
                    ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($canEdit): ?>
        <?php if (!empty($cooperation['end'])): ?>
            <div class="modal" id="extendCooperationModal" tabindex="-1" role="dialog" aria-labelledby="extend-cooperation-title">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <a href="#close-modal" class="close" aria-label="<?= e(t('action.close')) ?>">&times;</a>
                        <h2 class="title" id="extend-cooperation-title"><?= t('cooperations.extend') ?></h2>
                        <p><?= t('cooperations.extend_hint', ['end' => format_date(valueFromDateArray($cooperation['end']))]) ?></p>
                        <form action="<?= ROOTPATH ?>/crud/cooperations/extend/<?= e($id) ?>" method="post">
                            <div class="form-group">
                                <label for="cooperation-new-end" class="required"><?= t('cooperations.new_end') ?></label>
                                <input type="date" class="form-control" id="cooperation-new-end" name="end" required min="<?= e((new DateTimeImmutable(valueFromDateArray($cooperation['end'])))->modify('+1 day')->format('Y-m-d')) ?>">
                            </div>
                            <button class="btn success" type="submit"><i class="ph ph-calendar-plus"></i> <?= t('cooperations.extend') ?></button>
                            <a class="btn" href="#close-modal"><?= t('action.cancel') ?></a>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <div class="modal" id="deleteCooperationModal" tabindex="-1" role="dialog" aria-labelledby="delete-cooperation-title">
            <div class="modal-dialog">
                <div class="modal-content">
                    <a href="#close-modal" class="close" aria-label="<?= e(t('action.close')) ?>">&times;</a>
                    <h2 class="title" id="delete-cooperation-title"><?= t('action.delete') ?></h2>
                    <p><?= e(t('cooperations.delete_confirm')) ?></p>
                    <form action="<?= ROOTPATH ?>/crud/cooperations/delete/<?= e($id) ?>" method="post">
                        <button class="btn danger" type="submit"><i class="ph ph-trash"></i> <?= t('action.delete') ?></button>
                        <a class="btn" href="#close-modal"><?= t('action.cancel') ?></a>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<script src="<?= ROOTPATH ?>/js/organization.js?v=<?= OSIRIS_BUILD ?>" defer></script>