<?php

require_once __DIR__ . '/FormBuilder.php';
require_once __DIR__ . '/Initiatives.php';
require_once __DIR__ . '/Vocabulary.php';
require_once __DIR__ . '/../setup/defaults.php';

/** Form configuration and derived metadata for independent cooperations. */
final class Cooperations
{
    private const PROTECTED_FIELDS = ['_id', 'id', 'name', 'title', 'status', 'created', 'created_by', 'updated', 'updated_by', 'documents', 'projects', 'infrastructures', 'activities', 'predecessor', 'legacy_organization_id', 'legacy_cooperation'];
    public const SYSTEM_FIELDS = [
        'organization' => ['required' => true],
        'cooperation-type' => ['required' => true],
        'date-range-ongoing' => ['required' => true],
    ];

    public static function builder(): FormBuilder
    {
        return new FormBuilder(
            entityLabel: t('admin.cooperations'),
            redirectUrl: ROOTPATH . '/crud/admin/cooperationsFields',
            entity: 'cooperations',
            backUrl: ROOTPATH . '/admin/data-model#cooperations',
            systemFields: self::SYSTEM_FIELDS
        );
    }

    public static function fields($database): array
    {
        $definition = $database->adminGeneral->findOne(['id' => 'cooperation-fields']);
        // DB::doc2Arr converts only one level; MongoDB also wraps each field and its props.
        $fields = array_map(static function ($field) {
            $field = DB::doc2Arr($field);
            $field['props'] = DB::doc2Arr($field['props'] ?? []);
            return $field;
        }, DB::doc2Arr($definition['fields'] ?? setupDefinition('cooperations')['fields']));
        return FormBuilder::prepareFields(
            $fields,
            self::SYSTEM_FIELDS
        );
    }

    public static function find($database, string $id): array
    {
        $document = DB::is_ObjectID($id) ? $database->cooperations->findOne(['_id' => DB::to_ObjectID($id)]) : null;
        if ($document === null) {
            http_response_code(404);
            abortwith(404, t('admin.cooperations'), '/cooperations');
        }
        return DB::doc2Arr($document);
    }

    public static function document($database, string $id, string $documentId): array
    {
        $cooperation = self::find($database, $id);
        $document = $database->uploads->findOne([
            '_id' => DB::to_ObjectID($documentId), 'type' => 'cooperations', 'id' => (string) $cooperation['_id'],
        ]);
        if ($document === null) {
            http_response_code(404);
            abortwith(404, t('common.document_not_found'));
        }
        return DB::doc2Arr($document);
    }

    /** Only independent cooperation records can be linked from an activity. */
    public static function activityConnections(array $activity, $database, $settings): array
    {
        if (!$settings->featureEnabled('cooperations') || !$settings->hasPermission('cooperations.view')) return [];
        $ids = Initiatives::normalizeLinks($activity['cooperations'] ?? []);
        if (!$ids) return [];
        return $database->cooperations->find(['_id' => ['$in' => array_map([DB::class, 'to_ObjectID'], $ids)]], [
            'projection' => ['organization' => 1, 'type' => 1, 'start' => 1, 'end' => 1],
        ])->toArray();
    }

    public static function activityConnectionValues($input, $database): array
    {
        if (!is_array($input)) throw new InvalidArgumentException(t('cooperations.invalid_connection'));
        $ids = [];
        foreach ($input as $id) {
            if ($id === '') continue;
            if (!is_string($id) || !DB::is_ObjectID($id)
                || !$database->cooperations->findOne(['_id' => DB::to_ObjectID($id)])) {
                throw new InvalidArgumentException(t('cooperations.invalid_connection'));
            }
            $ids[strtolower($id)] = strtolower($id);
        }
        return array_values($ids);
    }

    public static function visibleFields($database): array
    {
        $user = $database->persons->findOne(['username' => $_SESSION['username']]);
        return Initiatives::visibleFields(self::fields($database), DB::doc2Arr($user['roles'] ?? []));
    }

    public static function editableValues(array $input, array $fields, array $modules): array
    {
        return array_diff_key(Initiatives::editableValues($input, $fields, $modules), array_flip(self::PROTECTED_FIELDS));
    }

    public static function followUpForm(array $source, $database): array
    {
        $values = self::editableValues($source, self::visibleFields($database), self::builder()->modules);
        unset($values['start'], $values['end']);
        return $values;
    }

    /** Only configured, visible metadata can be written; other stored metadata stays untouched. */
    public static function values(array $input, $database): array
    {
        $config = self::builder();
        $fields = self::visibleFields($database);
        $errors = $config->validateSchema($fields);
        if ($errors) throw new InvalidArgumentException(implode(' ', $errors));
        $raw = self::editableValues($input, $fields, $config->modules);
        $core = self::coreValues($raw, $database);
        foreach ($fields as $field) {
            if (empty($field['props']['required'])) continue;
            $module = $config->modules[$field['id']] ?? [];
            foreach ($module['fields'] ?? [] as $key) {
                if ($key === 'end') continue;
                $value = $raw[$key] ?? null;
                if (!empty($module['localized']) && is_array($value)) $value = $value[OSIRIS_BASE_LANGUAGE] ?? '';
                if ($value === null || $value === [] || (is_string($value) && trim(strip_tags($value)) === '')) {
                    throw new InvalidArgumentException(t('initiatives.required_field') . ': ' . ($module['label'] ?? $key));
                }
            }
        }
        if (array_key_exists('units', $raw)) {
            require_once __DIR__ . '/Groups.php';
            $raw['units'] = Groups::normalizeLinks($raw['units'], $database, in_array('departments', array_column($fields, 'id'), true));
        }
        // Keep ISO dates and vocabulary IDs out of activity-specific date/numeric normalization.
        $unitValues = array_intersect_key($raw, ['units' => true]);
        $values = validateValues(array_diff_key($raw, $core, $unitValues), new DB(), entity:'cooperations');
        $values = array_replace($values, $unitValues);
        return array_replace($values, $core);
    }

    /** Preserve safe editable input after validation errors, never identity or audit fields. */
    public static function redisplay(array $input, $database): array
    {
        $values = self::editableValues($input, self::visibleFields($database), self::builder()->modules);
        foreach (['organization', 'type', 'start', 'end'] as $key) {
            if (isset($values[$key]) && !is_string($values[$key])) $values[$key] = null;
        }
        return $values;
    }

    /** Core validation for the future editor; no persistence or derived fields. */
    public static function coreValues(array $input, $database): array
    {
        $organization = $input['organization'] ?? null;
        if (!is_string($organization) || !DB::is_ObjectID($organization)
            || !$database->organizations->findOne(['_id' => DB::to_ObjectID($organization)])) {
            throw new InvalidArgumentException(t('cooperations.invalid_organization'));
        }
        $type = $input['type'] ?? null;
        if (!is_string($type) || !in_array($type, array_column((new Vocabulary())->getValues('cooperation-type'), 'id'), true)) {
            throw new InvalidArgumentException(t('cooperations.invalid_type'));
        }
        [$start, $end] = self::period([
            'start' => Initiatives::dateInput($input['start'] ?? null),
            'end' => Initiatives::dateInput($input['end'] ?? null),
        ]);
        return ['organization' => strtolower($organization), 'type' => $type, 'start' => $start, 'end' => $end];
    }

    private static function period(array $cooperation): array
    {
        $start = Initiatives::dateInput(valueFromDateArray($cooperation['start'] ?? null));
        $end = Initiatives::dateInput(valueFromDateArray($cooperation['end'] ?? null));
        if ($start === null || ($end !== null && $end < $start)) {
            throw new InvalidArgumentException(t('initiatives.invalid_date_range'));
        }
        return [$start, $end];
    }

    /** Date boundaries are inclusive; no persisted status or history. */
    public static function status(array $cooperation, ?string $referenceDate = null): string
    {
        $referenceDate = Initiatives::dateInput($referenceDate ?? date('Y-m-d'));
        [$start, $end] = self::period($cooperation);
        if ($start > $referenceDate) return 'future';
        if ($end !== null && $end < $referenceDate) return 'expired';
        return 'active';
    }

    /** Use the infrastructure module's view rule, including membership-based access. */
    public static function readableInfrastructures($database, $settings): array
    {
        if (!$settings->featureEnabled('infrastructures')) return [];
        $infrastructures = [];
        foreach ($database->infrastructures->find([], ['projection' => ['id' => 1, 'name' => 1, 'subtitle' => 1, 'persons' => 1]]) as $infrastructure) {
            $readable = $settings->hasPermission('infrastructures.view');
            foreach ($infrastructure['persons'] ?? [] as $person) {
                if (($person['user'] ?? null) === ($_SESSION['username'] ?? null)) $readable = true;
            }
            if ($readable && is_string($infrastructure['id'] ?? null) && $infrastructure['id'] !== '') {
                $infrastructures[$infrastructure['id']] = $infrastructure;
            }
        }
        return $infrastructures;
    }

    /** Public infrastructure IDs match the existing activity connection workflow. */
    public static function infrastructureLinks($input, array $cooperation, $database, $settings): array
    {
        require_once __DIR__ . '/Infrastructure.php';
        return Infrastructure::connectionValues($input, $cooperation['infrastructures'] ?? [], $database, $settings);
    }

    /** Read-only adapter. Only trusted aggregate exports may bypass source session permissions. */
    public static function overviewRows($database, $settings, ?string $organizationFilter = null, ?string $referenceDate = null, bool $checkSourcePermissions = true): iterable
    {
        require_once __DIR__ . '/Organization.php';
        $organizations = [];
        foreach ($database->organizations->find([], ['projection' => ['name' => 1]]) as $organization) {
            $organizations[(string) $organization['_id']] = localized($organization['name'] ?? '');
        }
        $vocabulary = new Vocabulary();
        $sources = ['cooperation' => 'cooperations'];
        if ($settings->featureEnabled('projects')) $sources['project'] = 'projects';
        if ($settings->featureEnabled('infrastructures')) $sources['infrastructure'] = 'infrastructures';
        foreach ($sources as $origin => $collection) {
            $projection = $origin === 'cooperation'
                ? ['organization' => 1, 'type' => 1, 'start' => 1, 'end' => 1]
                : ['name' => 1, 'title' => 1, 'acronym' => 1, 'collaborators' => 1, 'start_date' => 1, 'end_date' => 1, 'public' => 1];
            if ($origin === 'infrastructure') $projection += ['collaborative' => 1, 'coordinator_organization' => 1, 'persons' => 1];
            if ($origin === 'project') $projection += ['persons' => 1, 'created_by' => 1, 'contact' => 1, 'supervisor' => 1];
            foreach ($database->$collection->find([], ['projection' => $projection]) as $source) {
                $source = DB::doc2Arr($source);
                $sourceId = (string) $source['_id'];
                $partners = [];
                if ($origin === 'cooperation') {
                    foreach (Organization::normalizeLinks($source['organization'] ?? null) as $partner) $partners[$partner] = null;
                } elseif ($origin === 'project') {
                    if ($checkSourcePermissions && !$settings->hasPermission('projects.view')) {
                        // Same visibility as the project overview: membership, creator, contact or supervisor.
                        $username = $_SESSION['username'] ?? '';
                        $readable = $username !== '' && in_array($username, [$source['created_by'] ?? null, $source['contact'] ?? null, $source['supervisor'] ?? null], true);
                        foreach ($source['persons'] ?? [] as $person) {
                            if ($username !== '' && ($person['user'] ?? null) === $username) $readable = true;
                        }
                        if (!$readable) continue;
                    }
                    // No inherited partners: subprojects without their own list produce no rows.
                    foreach ($source['collaborators'] ?? [] as $collaborator) {
                        $collaborator = DB::doc2Arr($collaborator);
                        foreach (Organization::normalizeLinks($collaborator['organization'] ?? null) as $partner) {
                            $partners[$partner] = $collaborator['role'] ?? 'partner';
                        }
                    }
                } else {
                    if (isset($source['collaborative']) && !in_array($source['collaborative'], [true, 1, 'true', '1', 'yes'], true)) continue;
                    if ($checkSourcePermissions && !$settings->hasPermission('infrastructures.view')) {
                        $member = false;
                        foreach ($source['persons'] ?? [] as $person) {
                            if (($person['user'] ?? null) === ($_SESSION['username'] ?? null)) $member = true;
                        }
                        if (!$member) continue;
                    }
                    foreach (Organization::normalizeLinks($source['collaborators'] ?? []) as $partner) $partners[$partner] = 'partner';
                    // Normally selected from collaborators; include a missing external coordinator once.
                    foreach (Organization::normalizeLinks($source['coordinator_organization'] ?? null) as $partner) $partners[$partner] = 'coordinator';
                }
                if (!$partners) continue;
                $start = $end = null;
                $datesKnown = true;
                try {
                    $start = Initiatives::dateInput(valueFromDateArray($source[$origin === 'cooperation' ? 'start' : 'start_date'] ?? null));
                    $end = Initiatives::dateInput(valueFromDateArray($source[$origin === 'cooperation' ? 'end' : 'end_date'] ?? null));
                    $datesKnown = $start !== null && ($end === null || $end >= $start);
                } catch (InvalidArgumentException $error) {
                    $datesKnown = false;
                }
                $status = $datesKnown ? self::status(['start' => $start, 'end' => $end], $referenceDate) : 'unknown';
                $type = $origin === 'cooperation' ? ($source['type'] ?? '') : null;
                $typeLabel = $type === null ? '' : $vocabulary->getValue('cooperation-type', $type, $type);
                $context = trim((string) ($source['acronym'] ?? '')) ?: localized($source['name'] ?? $source['title'] ?? '');
                $url = match ($origin) {
                    'project' => '/projects/view/' . $sourceId . '#section-collabs',
                    'infrastructure' => '/infrastructures/view/' . $sourceId . '#collaborative',
                    default => '/cooperations/view/' . $sourceId,
                };
                foreach ($partners as $organizationId => $role) {
                    if ($organizationFilter !== null && $organizationId !== $organizationFilter) continue;
                    $organizationName = $organizations[$organizationId] ?? t('common.unknown');
                    yield [
                        'key' => $origin . ':' . $sourceId . ($origin === 'cooperation' ? '' : ':' . $organizationId),
                        'origin' => $origin, 'source_id' => $sourceId,
                        'public' => ($source['public'] ?? false) === true,
                        'organization_id' => $organizationId, 'organization' => $organizationName,
                        'type' => $type, 'type_label' => $typeLabel, 'role' => $role,
                        'context' => $context,
                        'title' => $origin === 'cooperation'
                            ? t('cooperations.title', ['type' => $typeLabel, 'organization' => $organizationName])
                            : ($context ?: t('cooperations.origin_' . $origin)) . ' · ' . $organizationName,
                        'url' => $url, 'start' => $start, 'end' => $end,
                        'dates_known' => $datesKnown, 'status' => $status,
                        'rank' => match ($status) { 'active' => 0, 'future' => 1, 'expired' => 2, default => 3 },
                    ];
                }
            }
        }
    }

    /** Plain text, localized at display time; escape in the rendering context. */
    public static function title(array $cooperation, $database): string
    {
        $organizationId = $cooperation['organization'] ?? '';
        $organization = DB::is_ObjectID($organizationId)
            ? $database->organizations->findOne(['_id' => DB::to_ObjectID($organizationId)]) : null;
        $type = (new Vocabulary())->getValue('cooperation-type', $cooperation['type'] ?? '', t('admin.cooperations'));
        return t('cooperations.title', [
            'type' => $type,
            'organization' => localized($organization['name'] ?? t('common.unknown')),
        ]);
    }
}
