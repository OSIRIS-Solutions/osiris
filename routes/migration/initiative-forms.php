<?php
/** Give new initiative configurations a small starting form. */
require_once BASEPATH . '/setup/defaults.php';
setupDefaults($osiris, ['initiatives']);
migrationCard(
    'Initiative form prepared',
    'Initiative form configuration prepared. Existing settings and data are preserved.'
);
