<?php
/** Initialize the previous deadline form without replacing existing definitions. */
require_once BASEPATH . '/setup/defaults.php';
setupDefaults($osiris, ['deadlines']);
migrationCard(
    'Deadline form prepared',
    'Deadline form configuration prepared. Existing settings and data are preserved.'
);
