<?php

require_once __DIR__ . '/FormBuilder.php';
require_once __DIR__ . '/Initiatives.php';
require_once __DIR__ . '/Vocabulary.php';
require_once __DIR__ . '/../setup/defaults.php';

/** Form configuration and derived metadata for independent cooperations. */
final class Cooperations
{
    private const PROTECTED_FIELDS = ['_id', 'id', 'name', 'title', 'status', 'created', 'created_by', 'updated', 'updated_by', 'documents', 'projects', 'infrastructures', 'activities'];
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

    public static function visibleFields($database): array
    {
        $user = $database->persons->findOne(['username' => $_SESSION['username']]);
        return Initiatives::visibleFields(self::fields($database), DB::doc2Arr($user['roles'] ?? []));
    }

    public static function editableValues(array $input, array $fields, array $modules): array
    {
        return array_diff_key(Initiatives::editableValues($input, $fields, $modules), array_flip(self::PROTECTED_FIELDS));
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
        $values = validateValues(array_diff_key($raw, $core, $unitValues), new DB(), 'cooperations');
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
