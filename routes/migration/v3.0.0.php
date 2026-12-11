<?php

/** Shared 3.0 upgrade steps, also callable again for installations of the beta.
 * Existing data and configurations are upgraded by the individual migrations.
 * The regular runner manages the database version; this file does not change it.
 */
require BASEPATH . "/routes/migration/languages.php";
require BASEPATH . "/routes/migration/localization.php";
require BASEPATH . "/routes/migration/activity-forms.php";
require BASEPATH . "/routes/migration/project-forms.php";
require BASEPATH . "/routes/migration/event-forms.php";
require BASEPATH . "/routes/migration/deadline-forms.php";
require BASEPATH . "/routes/migration/initiative-forms.php";
require BASEPATH . "/routes/migration/cooperation-forms.php";
require BASEPATH . "/routes/migration/cooperations.php";
require BASEPATH . "/routes/migration/infrastructure-forms.php";
require BASEPATH . "/routes/migration/funding-organizations.php";
