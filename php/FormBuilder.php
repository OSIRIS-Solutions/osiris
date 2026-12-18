<?php

require_once __DIR__ . '/Language.php';

final class FormBuilder
{
    public const INITIATIVE_SYSTEM_FIELDS = [
        'name' => ['required' => true],
        'date-range-ongoing' => ['required' => true],
    ];

    public const PROJECT_SYSTEM_FIELDS = ['persons-project' => ['required' => true]];

    public readonly array $systemFields;

    public static array $tagLabels = [
        'publication' => ['en' => 'Publication', 'de' => 'Publikation'],
        'general' => ['en' => 'General', 'de' => 'Allgemein'],
        'authors' => ['en' => 'Users', 'de' => 'Nutzende'],
        'layout' => ['en' => 'Layout', 'de' => 'Layout'],
        'location' => ['en' => 'Location', 'de' => 'Ort'],
        'event' => ['en' => 'Event', 'de' => 'Ereignis'],
        'date' => ['en' => 'Date', 'de' => 'Datum'],
        'teaching' => ['en' => 'Teaching', 'de' => 'Lehre'],
        'organizations' => ['en' => 'Organisations', 'de' => 'Organisationen'],
        'people' => ['en' => 'People', 'de' => 'Personen'],
    ];

    public array $errors = [];
    public $modules = [];
    public $tags = [];
    public $canBeCopied = false;

    public function __construct(
        public readonly string $entityLabel,
        public readonly string $redirectUrl,
        public readonly string $entity = 'activities',
        public readonly string $backUrl = ROOTPATH . '/admin',
        ?array $systemFields = null,
        private readonly bool $showCustomFields = true
    ) {

        $this->systemFields = $systemFields
            ?? (in_array($this->entity, ['projects', 'proposals'], true) ? self::PROJECT_SYSTEM_FIELDS : []);

        if ($this->entity === 'activities') {
            $this->canBeCopied = true;
        }

        include_once __DIR__ . '/DB.php';
        include_once __DIR__ . '/Modules.php';

        $DB = new DB();
        $osiris = $DB->db;

        global $Translations;
        $Translations ??= new Language(BASEPATH . '/lang');
        $Modules = new Modules();
        foreach ($Modules->all_modules as $key => $value) {
            if (($value['show'] ?? true) === false) {
                continue;
            }
            if (!in_array($this->entity, $value['entities'] ?? [])) {
                continue;
            }
            $this->modules[$key] = [
                'id' => $key,
                'name' => $value['name'] ?? $key,
                'name_de' => $value['name_de'] ?? null,
                'label' => t($value['label']),
                'label_en' => $Translations->resolve($value['label'], 'en', 'en'),
                'label_de' => $Translations->resolve($value['label'], 'de', 'en'),
                'width' => $value['width'] ?? '12',
                'fields' => array_keys($value['fields'] ?? []),
                'type' => 'field',
                'portfolio' => $value['portfolio'] ?? false,
                'tags' => implode(',', $value['tags'] ?? []),
            ];
            foreach ($value['tags'] ?? [] as $tag) {
                if (!in_array($tag, $this->tags)) {
                    $this->tags[] = $tag;
                }
            }
        }
        // remove important tag from tags
        if (($key = array_search('important', $this->tags)) !== false) {
            unset($this->tags[$key]);
        }

        if ($showCustomFields) {
            require_once __DIR__ . '/CustomFields.php';
            $custom_fields = $osiris->adminFields->find()->toArray();
            foreach ($custom_fields as $f) {
                // Built-in IDs are reserved; a custom field must not replace a system module.
                if (isset($this->modules[$f['id']])) continue;
                $this->modules[$f['id']] = [
                    'id' => $f['id'],
                    'name' => $f['name'],
                    'name_de' => $f['name_de'] ?? null,
                    'label' => $f['name'] ?? $f['id'],
                    'label_de' => $f['name_de'] ?? null,
                    'width' => $f['width'] ?? '12',
                    'fields' => [$f['id']],
                    'type' => 'custom',
                    'localized' => CustomFields::isLocalized($f),
                ];
            }
        }
        foreach ($this->systemFields as $id => $rules) {
            if (!isset($this->modules[$id]) || $this->modules[$id]['type'] !== ($rules['type'] ?? 'field')) {
                $this->errors[] = t('admin.form_field_unavailable', ['field' => $id]);
                unset($this->modules[$id]);
            }
        }
    }


    /** Localized modules can satisfy the same system-field requirement as their plain variant. */
    public static function systemFieldsFor(array $fields, array $systemFields): array
    {
        $ids = array_column(array_filter($fields, fn($field) => ($field['type'] ?? '') === 'field'), 'id');
        foreach ($systemFields as $id => $rules) {
            if (in_array($id . '-loc', $ids, true)) {
                unset($systemFields[$id]);
                $systemFields[$id . '-loc'] = $rules;
            }
        }
        return $systemFields;
    }

    /** Add missing system fields without changing the positions of existing fields. */
    public static function prepareFields(array $fields, array $systemFields): array
    {
        $systemFields = self::systemFieldsFor($fields, $systemFields);
        $missing = $systemFields;
        foreach ($fields as &$field) {
            $id = $field['id'] ?? '';
            if (!isset($systemFields[$id]) || ($field['type'] ?? '') !== ($systemFields[$id]['type'] ?? 'field')) {
                continue;
            }
            unset($missing[$id]);
            // System fields must remain visible to everyone filling in the form.
            unset($field['props']['roles']);
            if ($systemFields[$id]['required'] ?? false) {
                $field['props']['required'] = true;
                $field['props']['recommended'] = false;
            }
        }
        unset($field);

        $added = [];
        foreach ($missing as $id => $rules) {
            $added[] = ['id' => $id, 'type' => $rules['type'] ?? 'field', 'props' => [
                'required' => $rules['required'] ?? false,
            ]];
        }
        return array_merge($added, $fields);
    }

    /** Skip unavailable inputs for display, while retaining errors that block saving. */
    public function availableFields(array $fields): array
    {
        $available = [];
        foreach ($fields as $field) {
            // MongoDB keeps nested fields and properties as BSON documents.
            $field = DB::doc2Arr($field);
            $field['props'] = DB::doc2Arr($field['props'] ?? []);
            if (!is_array($field) || (isset($field['id']) && !is_string($field['id']))) {
                $this->errors[] = t('admin.invalid_form_schema');
                continue;
            }
            $type = $field['type'] ?? 'field';
            $id = $field['id'] ?? '';
            // Older definitions may still mark an existing custom field as a system field.
            if ($type === 'field' && ($this->modules[$id]['type'] ?? null) === 'custom') {
                $type = $field['type'] = 'custom';
            }
            if (in_array($type, ['field', 'custom'], true)
                && (!isset($this->modules[$id]) || $this->modules[$id]['type'] !== $type)) {
                $this->errors[] = t('admin.form_field_unavailable', ['field' => $id]);
                continue;
            }
            $available[] = $field;
        }
        $this->errors = array_values(array_unique($this->errors));
        return $available;
    }

    /** Validate submitted fields against the catalogue; return messages instead of throwing. */
    public function validateSchema(array $fields): array
    {
        $errors = $this->errors;
        if (!array_is_list($fields)) return array_merge($errors, [t('admin.invalid_form_schema')]);
        $seen = [];
        foreach ($fields as $field) {
            if (!is_array($field) || !in_array($field['type'] ?? '', ['field', 'custom', 'heading', 'paragraph', 'hr'], true)
                || (isset($field['props']) && !is_array($field['props']))) {
                return array_merge($errors, [t('admin.invalid_form_schema')]);
            }
            if (in_array($field['type'], ['heading', 'paragraph', 'hr'], true)) continue;
            $id = $field['id'] ?? null;
            if (!is_string($id)) return array_merge($errors, [t('admin.invalid_form_schema')]);
            if (!isset($this->modules[$id]) || $this->modules[$id]['type'] !== $field['type']) {
                $errors[] = t('admin.form_field_unavailable', ['field' => $id]);
            }
            if (isset($seen[$id])) $errors[] = t('admin.the_form_contains_duplicate_ids') . $id;
            $seen[$id] = true;
        }
        return array_values(array_unique(array_merge($errors, self::validateFields($fields, $this->systemFields))));
    }

    public static function validateFields(array $fields, array $systemFields = []): array
    {
        foreach ($fields as $field) {
            if (!is_array($field) || !is_string($field['type'] ?? null)
                || (in_array($field['type'], ['field', 'custom'], true) && !is_string($field['id'] ?? null))
                || (isset($field['props']) && !is_array($field['props']))) return [t('admin.invalid_form_schema')];
        }
        $errors = self::validateSystemFields($fields, $systemFields);
        $ids = array_column(array_filter($fields, fn($field) => ($field['type'] ?? '') === 'field'), 'id');
        foreach ($ids as $id) {
            if (str_ends_with($id, '-loc') && in_array(substr($id, 0, -4), $ids, true)) {
                $errors[] = t('admin.use_only_one_version_of_each_field') . ' (' . $id . ')';
            }
        }
        if (count(array_intersect($ids, ['initiatives', 'objectives', 'initiatives-objectives'])) > 1) {
            $errors[] = t('initiatives.combined_conflict');
        }
        if (count(array_intersect($ids, ['units', 'departments'])) > 1) {
            $errors[] = t('admin.use_either_units_or_departments');
        }
        if (count(array_intersect($ids, ['persons', 'persons-role'])) > 1) {
            $errors[] = t('admin.use_either_persons_or_persons_with_roles');
        }
        return $errors;
    }

    /** Check submitted schemas against trusted configuration, never client-side flags. */
    public static function validateSystemFields(array $fields, array $systemFields): array
    {
        $errors = [];
        $systemFields = self::systemFieldsFor($fields, $systemFields);
        foreach ($systemFields as $id => $rules) {
            $matches = array_values(array_filter($fields, fn($field) => ($field['id'] ?? '') === $id));
            if (count($matches) !== 1
                || ($matches[0]['type'] ?? '') !== ($rules['type'] ?? 'field')
                || !empty($matches[0]['props']['roles'])
                || (($rules['required'] ?? false) && (
                    ($matches[0]['props']['required'] ?? false) !== true
                    || !empty($matches[0]['props']['recommended'])
                ))) {
                $errors[] = t('admin.form_system_field_invalid', ['field' => $id]);
            }
        }
        return $errors;
    }
}
