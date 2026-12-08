<?php

require_once BASEPATH . '/setup/defaults.php';
setupDefaults($osiris, ['cooperations']);

migrationCard(
    'Cooperation form prepared',
    'The cooperation form is available. Existing settings are preserved; the module remains disabled unless explicitly enabled.'
);
