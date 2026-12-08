<?php

/** Independent cooperations; project/infrastructure partnerships are added in a later step. */
$cooperations = $osiris->cooperations->find([], ['projection' => [
    'organization' => 1, 'type' => 1, 'start' => 1, 'end' => 1,
]])->toArray();
$organizationIds = array_values(array_unique(array_map(fn($entry) => (string) $entry['organization'], $cooperations)));
$organizations = [];
if ($organizationIds) {
    foreach ($osiris->organizations->find(['_id' => ['$in' => array_map([DB::class, 'to_ObjectID'], $organizationIds)]]) as $organization) {
        $organizations[(string) $organization['_id']] = $organization;
    }
}
$vocabulary = new Vocabulary();
?>
<h1><i class="ph-duotone ph-handshake"></i> <?= t('admin.cooperations') ?></h1>

<?php if ($Settings->hasPermission('cooperations.edit')): ?>
    <div class="btn-toolbar my-20">
        <a class="btn primary" href="<?= ROOTPATH ?>/cooperations/new"><i class="ph ph-plus"></i> <?= t('cooperations.new') ?></a>
    </div>
<?php endif; ?>

<table class="table w-full" id="cooperations-table">
    <thead><tr>
        <th><?= t('cooperations.designation') ?></th>
        <th><?= t('cooperations.type') ?></th>
        <th><?= t('cooperations.origin') ?></th>
        <th><?= t('common.start_date') ?></th>
        <th><?= t('common.end') ?></th>
        <th class="d-none"><?= t('common.status') ?></th>
    </tr></thead>
    <tbody>
        <?php foreach ($cooperations as $cooperation):
            $organization = $organizations[(string) $cooperation['organization']] ?? null;
            $organizationName = localized($organization['name'] ?? t('common.unknown'));
            $type = $vocabulary->getValue('cooperation-type', $cooperation['type'], $cooperation['type']);
            $status = Cooperations::status(DB::doc2Arr($cooperation));
            $row = [
                'id' => (string) $cooperation['_id'],
                'title' => t('cooperations.title', ['type' => $type, 'organization' => $organizationName]),
                'type' => $type,
                'status' => $status,
                'rank' => match ($status) { 'active' => 0, 'future' => 1, default => 2 },
                'start' => valueFromDateArray($cooperation['start']),
                'end' => valueFromDateArray($cooperation['end'] ?? null),
            ];
        ?>
            <tr data-status="<?= e($row['status']) ?>">
                <td>
                    <a href="<?= ROOTPATH ?>/cooperations/view/<?= e($row['id']) ?>"><?= e($row['title']) ?></a>
                    <br><span class="badge <?= $row['status'] === 'active' ? 'primary' : ($row['status'] === 'future' ? 'signal' : 'muted') ?>"><?= t('cooperations.' . $row['status']) ?></span>
                </td>
                <td><?= e($row['type']) ?></td>
                <td><span class="badge"><?= t('cooperations.independent') ?></span></td>
                <td data-order="<?= e($row['start']) ?>"><?= e(format_date($row['start'])) ?></td>
                <td data-order="<?= e($row['end'] ?: '9999-12-31') ?>"><?= $row['end'] ? e(format_date($row['end'])) : e(t('cooperations.unlimited')) ?></td>
                <td class="d-none"><?= (int) $row['rank'] ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<script>
    $(function () {
        $('#cooperations-table').DataTable({
            responsive: true,
            pageLength: 25,
            order: [[5, 'asc'], [3, 'desc'], [0, 'asc']],
            columnDefs: [
                {targets: 1, visible: false},
                {targets: 5, visible: false, searchable: false}
            ]
        });
    });
</script>
