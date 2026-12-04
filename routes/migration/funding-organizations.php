<?php
require_once BASEPATH . '/php/Organization.php';

$fundingUpdated = 0;
$fundingActivityIds = [];
$fundingUnresolved = 0;
foreach (['projects', 'proposals', 'activities', 'initiatives', 'conferences', 'infrastructures', 'deadlines'] as $fundingCollection) {
    foreach ($osiris->$fundingCollection->find(['funding_organization' => ['$exists' => true]]) as $document) {
        if ($fundingCollection === 'activities') $fundingActivityIds[] = $document['_id'];
        $original = $document['funding_organization'];
        $items = $original instanceof Traversable ? iterator_to_array($original) : $original;
        if (is_array($items) && isset($items['$oid'])) $items = [$items];
        if (!is_array($items)) $items = [$items];
        $references = [];
        foreach ($items as $item) {
            if ($item === null || $item === '') continue;
            $ids = Organization::normalizeLinks($item);
            if ($ids) $references[(string) $ids[0]] = $ids[0];
            elseif (is_string($item)) {
                // Preserve old free-text names, resolving them when possible.
                $organization = $osiris->organizations->findOne(['name' => $item]);
                if ($organization) $references[(string) $organization['_id']] = (string) $organization['_id'];
                else { $references[$item] = $item; $fundingUnresolved++; }
            } else {
                // Keep unexpected legacy values for manual review instead of dropping data.
                $references[] = $item;
                $fundingUnresolved++;
            }
        }
        $references = array_values($references);
        if (json_encode($original) === json_encode($references)) continue;
        $osiris->$fundingCollection->updateOne(['_id' => $document['_id']], ['$set' => ['funding_organization' => $references]]);
        $fundingUpdated++;
    }
}
// Other organization links keep their cardinality; only the reference type changes.
$organizationUpdated = 0;
$organizationString = static function ($value) {
    return Organization::normalizeLinks($value)[0] ?? $value;
};
foreach (['projects', 'proposals', 'activities', 'initiatives', 'conferences', 'infrastructures', 'deadlines', 'teaching', 'persons', 'groups', 'journals', 'news'] as $organizationCollection) {
    $referenceFields = ['organization', 'organizations', 'university', 'coordinator_organization', 'collaborators'];
    if ($organizationCollection === 'teaching') $referenceFields[] = 'affiliation';
    $referenceFilter = ['$or' => array_map(fn($field) => [$field => ['$exists' => true]], $referenceFields)];
    foreach ($osiris->$organizationCollection->find($referenceFilter) as $document) {
        $set = [];
        foreach ($referenceFields as $field) {
            if (!isset($document[$field])) continue;
            $original = $document[$field];
            if ($field === 'organizations' || ($field === 'collaborators' && $organizationCollection === 'infrastructures')) {
                $items = $original instanceof Traversable ? iterator_to_array($original) : (is_array($original) ? $original : [$original]);
                if (isset($items['$oid'])) $items = [$items];
                $value = array_values(array_map($organizationString, $items));
            } elseif ($field === 'collaborators') {
                // Project partner rows also carry roles and other metadata.
                $value = is_iterable($original) ? [] : $original;
                foreach (is_iterable($original) ? $original : [] as $row) {
                    $row = DB::doc2Arr($row);
                    if (!is_array($row)) { $value[] = $organizationString($row); continue; }
                    if (isset($row['organization'])) $row['organization'] = $organizationString($row['organization']);
                    $value[] = $row;
                }
            } else $value = $organizationString($original);
            if (json_encode($original) !== json_encode($value)) $set[$field] = $value;
        }
        if (!$set) continue;
        $osiris->$organizationCollection->updateOne(['_id' => $document['_id']], ['$set' => $set]);
        if ($organizationCollection === 'activities') $fundingActivityIds[] = $document['_id'];
        $organizationUpdated++;
    }
}
if ($fundingActivityIds) {
    require_once BASEPATH . '/php/Render.php';
    if (function_exists('renderActivities')) renderActivities(['_id' => ['$in' => $fundingActivityIds]]);
}
migrationCard(
    'Organization links and funding organizations migrated',
    'Funding organization references now use lists of string IDs. Other organization links use string IDs as well; single selections and partner metadata are preserved. Form configuration keys remain unchanged.',
    $fundingUpdated,
    'Funding entries updated',
    [['count' => $organizationUpdated, 'label' => 'Other organization links updated']]
);
if ($fundingUnresolved) {
    echo '<div class="alert signal" role="alert">' . e($fundingUnresolved . ' old funding entries could not be resolved. They were retained. Please review these entries in the project or activity forms.') . '</div>';
}
