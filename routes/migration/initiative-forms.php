<?php
/** Give new initiative configurations a small starting form. */
require_once BASEPATH . '/setup/defaults.php';
setupDefaults($osiris, ['initiatives']);
migrationCard(
    t('admin.initiative_forms_prepared'),
    t('admin.initiative_form_configuration_prepared_existing_settings_and_data')
);
