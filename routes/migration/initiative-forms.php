<?php
/** Give new initiative configurations a small starting form. */
require_once BASEPATH . '/setup/defaults.php';
setupDefaults($osiris, ['initiatives']);

// Migration only for beta testers
$count = 0;
foreach ($osiris->objectives->find(['description' => ['$type' => 'string']]) as $objective) {
    $description = (string) $objective['description'];
    $osiris->objectives->updateOne(['_id' => $objective['_id']], ['$set' => [
        'description' => ['en' => $description === '' ? '' : nl2br(htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))],
    ]]);
    $count++;
}

migrationCard(
    'Initiative form prepared',
    'Initiative form configuration prepared. Existing settings and data are preserved.'
);
