<?php

require_once __DIR__ . '/FormBuilder.php';
require_once __DIR__ . '/LocalizedFields.php';
require_once __DIR__ . '/../setup/defaults.php';

/** Shared rules for initiative forms and their simple objectives. */
final class Initiatives
{
    /** Publish only configured metadata, without audit data or raw memberships. */
    public static function portfolioMetadata($database, string $entity, array $document): array
    {
        global $Settings;
        if ($entity === 'initiatives') {
            require_once BASEPATH . '/php/Modules.php';
            $modules = new Modules($document, entity: 'initiatives');
            $fields = array_values(array_filter(self::fields($database), fn($field) => empty($field['props']['roles'])));
            $modules->setFields($fields);
            $keys = [];
            foreach ($modules->getPortfolioFields() as $module) {
                $keys = array_merge($keys, array_keys($modules->all_modules[$module]['fields'] ?? [$module => '']));
            }
            $keys = array_merge($keys, ['start', 'end', 'start_date', 'end_date']);
            if ($Settings->featureEnabled('topics')) $keys[] = 'topics';
            else $keys = array_diff($keys, ['topics']);
            // Operational fields and person memberships are never published as raw metadata.
            $keys = array_diff($keys, ['_id', 'id', 'public', 'created', 'created_by', 'updated', 'updated_by', 'history', 'persons', 'initiatives', 'objectives']);
            $result = array_intersect_key($document, array_flip($keys));
            $result += array_intersect_key($document, ['inactive' => true]);
            foreach (['start', 'end'] as $key) if (array_key_exists($key, $result) && isset($document[$key . '_date'])) $result[$key . '_date'] = $document[$key . '_date'];
            foreach ($database->adminFields->find() as $field) {
                if (isset($result[$field['id']]) && CustomFields::isLocalized($field)) $result[$field['id']] = apiLocalized($result[$field['id']]);
            }
        } else {
            $result = array_intersect_key($document, array_flip(['initiative', 'code', 'name', 'description', 'type', 'start_date', 'end_date', 'inactive']));
        }
        $result['id'] = (string) $document['_id'];
        if (isset($result['initiative'])) $result['initiative'] = (string) $result['initiative'];
        return apiLocalizedFields($result, ['name', 'title', 'description']);
    }

    public static function fields($database): array
    {
        $definition = $database->adminGeneral->findOne(['id' => 'initiative-fields']);
        return FormBuilder::prepareFields(
            DB::doc2Arr($definition['fields'] ?? setupDefinition('initiatives')['fields']),
            FormBuilder::INITIATIVE_SYSTEM_FIELDS
        );
    }

    public static function visibleFields(array $fields, array $roles): array
    {
        return array_values(array_filter($fields, fn($field) =>
            empty($field['props']['roles']) || in_array($field['props']['roles'], $roles, true)
        ));
    }

    /** Prepare detail content using the same value formatter as activity views. */
    public static function details(array $initiative, array $fields): array
    {
        include_once __DIR__ . '/Modules.php';
        include_once __DIR__ . '/Document.php';

        $modules = new Modules($initiative, entity: 'initiatives');
        $modules->setFields($fields);
        $format = new Document(false, 'list');
        // This is entity data, so activity type/schema initialization is unnecessary.
        $format->doc = $initiative;
        $details = [];
        $heading = null;
        foreach ($fields as $field) {
            $type = $field['type'] ?? 'field';
            $props = DB::doc2Arr($field['props'] ?? []);
            if ($type === 'heading') {
                // Delay headings until their section contains visible content.
                $heading = ['type' => 'heading', 'value' => lang($props['text'] ?? '', $props['text_de'] ?? null)];
                continue;
            }
            if (in_array($type, ['paragraph', 'hr'], true)) {
                $value = $type === 'hr' ? '' : lang($props['text'] ?? '', $props['text_de'] ?? null);
                if ($type === 'paragraph' && trim($value) !== '') {
                    if ($heading && trim($heading['value']) !== '') $details[] = $heading;
                    $heading = null;
                    $details[] = ['type' => $type, 'value' => $value];
                } elseif ($type === 'hr' && $details && $heading === null) {
                    $details[] = ['type' => 'hr', 'value' => ''];
                }
                continue;
            }
            if (!in_array($type, ['field', 'custom'], true)) continue;
            $id = $field['id'];
            if (in_array($id, ['name', 'name-loc', 'persons', 'persons-role', 'units', 'departments'], true)) continue;
            global $Settings;
            if ($id === 'topics' && (!$Settings->featureEnabled('topics') || empty($initiative['topics']))) continue;
            $value = $id === 'topics' ? $Settings->printTopics($initiative['topics'] ?? [], '', false) : $format->get_field($id, '', 'initiatives');
            if ($value === null || $value === '' || $value === '-') continue;
            $customFormat = $format->custom_fields[$id]['format'] ?? null;
            $richtext = in_array($id, ['abstract', 'description', 'details', 'abstract-loc', 'description-loc'], true)
                || $customFormat === 'text-format';
            if (($customFormat !== null && !in_array($customFormat, ['url', 'text-format'], true))
                || in_array($id, ['subtitle', 'details', 'abstract'], true)) {
                $value = nl2br(e($value));
            }
            if ($heading && trim($heading['value']) !== '') $details[] = $heading;
            $heading = null;
            $details[] = ['type' => 'field', 'id' => $id, 'label' => $modules->get_name($id), 'value' => $value, 'richtext' => $richtext];
        }
        while ($details && end($details)['type'] === 'hr') array_pop($details);
        return $details;
    }

    /** Keys actually offered to this user by the form. */
    public static function editableValues(array $input, array $fields, array $modules): array
    {
        $keys = [];
        foreach ($fields as $field) {
            if (in_array($field['type'] ?? '', ['field', 'custom'], true)) {
                $keys = array_merge($keys, $modules[$field['id']]['fields'] ?? []);
            }
        }
        $reserved = ['_id', 'id', 'inactive', 'created', 'created_by', 'updated', 'updated_by', 'objectives'];
        $keys = array_diff($keys, $reserved);
        return array_replace(array_fill_keys($keys, null), array_intersect_key($input, array_flip($keys)));
    }

    /** Accept only fields offered by the current form, never system metadata. */
    public static function formValues(array $input, array $fields, array $modules): array
    {
        $values = self::editableValues($input, $fields, $modules);
        if (array_key_exists('units', $values)) {
            if (!class_exists('Groups')) require_once __DIR__ . '/Groups.php';
            $values['units'] = Groups::normalizeLinks($values['units'], (new DB())->db,
                in_array('departments', array_column($fields, 'id'), true));
        }
        foreach ($fields as $field) {
            if (!in_array($field['type'] ?? '', ['field', 'custom'], true)) continue;
            $module = $modules[$field['id']] ?? null;
            if ($module === null) continue;
            foreach ($module['fields'] as $key) {
                if (!array_key_exists($key, $values)) continue;
                // In a date range only the start is required; an empty end means ongoing.
                $required = !empty($field['props']['required']) && $key !== 'end';
                $value = $values[$key];
                if ($required && (str_ends_with($field['id'], '-loc') || !empty($module['localized']))) {
                    $value = is_array($value) ? ($value[OSIRIS_BASE_LANGUAGE] ?? '') : $value;
                }
                if ($required && ($value === null || $value === [] || (is_string($value) && trim(strip_tags($value)) === ''))) {
                    throw new InvalidArgumentException(t('initiatives.required_field') . ': ' . $key);
                }
            }
        }
        $name = $values['name'] ?? null;
        if (is_array($name)) $name = $name[OSIRIS_BASE_LANGUAGE] ?? '';
        if (!is_string($name) || trim($name) === '') {
            throw new InvalidArgumentException(t('initiatives.name_required'));
        }
        if (is_string($values['name'])) $values['name'] = trim($values['name']);
        foreach (['start', 'end'] as $key) {
            if (array_key_exists($key, $values)) $values[$key] = self::dateInput($values[$key]);
        }
        if (!empty($values['start']) && !empty($values['end']) && $values['end'] < $values['start']) {
            throw new InvalidArgumentException(t('initiatives.invalid_date_range'));
        }
        return $values;
    }

    public static function objectiveValues(array $input): array
    {
        foreach (['code', 'name', 'type', 'start_date', 'end_date'] as $field) {
            if (isset($input[$field]) && !is_string($input[$field])) {
                throw new InvalidArgumentException(t('initiatives.invalid_objective_field') . ': ' . $field);
            }
        }
        if (!is_string($input['name'] ?? null) || trim($input['name']) === '') {
            throw new InvalidArgumentException(t('initiatives.objective_title_required'));
        }
        $description = $input['description'] ?? [];
        if (is_string($description)) $description = ['en' => $description];
        if (!is_array($description)) {
            throw new InvalidArgumentException(t('initiatives.invalid_objective_field') . ': description');
        }
        $description = normalizeLocalizedValues($description);
        require_once __DIR__ . '/Vocabulary.php';
        $type = trim($input['type'] ?? '') ?: 'objective';
        $vocabulary = new Vocabulary();
        if (!in_array($type, array_column($vocabulary->getValues('objective-type'), 'id'), true)) {
            throw new InvalidArgumentException(t('initiatives.invalid_objective_field') . ': type');
        }
        $start = self::dateInput($input['start_date'] ?? null);
        $end = self::dateInput($input['end_date'] ?? null);
        if ($start !== null && $end !== null && $end < $start) {
            throw new InvalidArgumentException(t('initiatives.invalid_date_range'));
        }
        return [
            'code' => trim($input['code'] ?? ''),
            // Keep the existing name key as the objective title for compatibility.
            'name' => trim($input['name']),
            'description' => $description,
            'type' => $type,
            'start_date' => $start,
            'end_date' => $end,
            'start' => $start === null ? null : valiDate($start),
            'end' => $end === null ? null : valiDate($end),
        ];
    }

    /** Retain only safe form inputs when redisplaying an invalid objective. */
    public static function objectiveDraft(array $input): array
    {
        $draft = array_filter(array_intersect_key($input, array_flip([
            'code', 'name', 'description', 'type', 'start_date', 'end_date', 'public',
        ])), 'is_string');
        if (is_array($input['description'] ?? null)) $draft['description'] = normalizeLocalizedValues($input['description']);
        return $draft;
    }

    public static function dateInput($value): ?string
    {
        if ($value === null || $value === '') return null;
        if (!is_string($value) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
            throw new InvalidArgumentException(t('initiatives.invalid_date'));
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value || !checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4))) {
            throw new InvalidArgumentException(t('initiatives.invalid_date'));
        }
        return $value;
    }

    /** Canonical, unique string IDs for stored initiative and objective relationships. */
    public static function normalizeLinks($values): array
    {
        if ($values instanceof Traversable) $values = iterator_to_array($values);
        if (!is_array($values)) $values = empty($values) ? [] : [$values];
        $links = [];
        foreach ($values as $value) {
            if ($value instanceof MongoDB\BSON\ObjectId) $value = (string) $value;
            if (!is_string($value) || !DB::is_ObjectID($value)) continue;
            $id = strtolower($value);
            $links[$id] = $id;
        }
        return array_values($links);
    }

    /** Rebuild initiative links from this submission, including the selected objectives' parents. */
    public static function resolveLinks(array $values, $database): array
    {
        if (!array_key_exists('objectives', $values)) return $values;
        $values['objectives'] = self::normalizeLinks($values['objectives']);
        $initiatives = self::normalizeLinks($values['initiatives'] ?? []);
        if ($values['objectives'] !== []) {
            foreach ($database->objectives->find(['_id' => ['$in' => array_map([DB::class, 'to_ObjectID'], $values['objectives'])]], ['projection' => ['initiative' => 1]]) as $objective) {
                $initiatives[] = $objective['initiative'] ?? null;
            }
        }
        // Do not merge previously stored links: removing an objective must remove its implicit initiative.
        $values['initiatives'] = self::normalizeLinks($initiatives);
        return $values;
    }

    /** An objective is selectable only within its own and its initiative's period. */
    public static function selectionBounds($document, $parent = []): array
    {
        $start = max(valueFromDateArray($document['start_date'] ?? $document['start'] ?? null) ?? '', valueFromDateArray($parent['start_date'] ?? $parent['start'] ?? null) ?? '');
        $ends = array_filter([valueFromDateArray($document['end_date'] ?? $document['end'] ?? null), valueFromDateArray($parent['end_date'] ?? $parent['end'] ?? null)]);
        return ['start' => $start, 'end' => $ends ? min($ends) : '', 'archived' => !empty($document['inactive']) || !empty($parent['inactive'])];
    }

    /** Partial dates cover the known year/month; a range without an end uses its start. */
    public static function activityPeriod(array $input): ?array
    {
        $start = $input['start_date'] ?? $input['start'] ?? null;
        if (!empty($start)) {
            $start = valueFromDateArray($start);
            $end = valueFromDateArray($input['end_date'] ?? $input['end'] ?? null) ?: $start;
            try {
                if (self::dateInput($start) === null || self::dateInput($end) === null) return null;
            } catch (InvalidArgumentException $e) {
                return null;
            }
            return [$start, max($start, $end)];
        }
        $year = (int) ($input['year'] ?? 0);
        $month = (int) ($input['month'] ?? 0);
        $day = (int) ($input['day'] ?? 0);
        if ($year < 1900 || $year > 2155 || $month < 0 || $month > 12 || $day < 0 || $day > 31 || ($day && !$month)) return null;
        if ($day && !checkdate($month, $day, $year)) return null;
        $start = sprintf('%04d-%02d-%02d', $year, $month ?: 1, $day ?: 1);
        $end = $day ? $start : ($month ? date('Y-m-t', strtotime($start)) : "$year-12-31");
        return [$start, $end];
    }

    public static function matchesPeriod(array $bounds, ?array $period): bool
    {
        return $period !== null && !$bounds['archived']
            && (!$bounds['start'] || !$bounds['end'] || $bounds['start'] <= $bounds['end'])
            && (!$bounds['start'] || $bounds['start'] <= $period[1])
            && (!$bounds['end'] || $bounds['end'] >= $period[0]);
    }

    /** Existing links remain valid; new out-of-period links require the additional right. */
    public static function validateActivitySelection(array $input, $previous, $database, $settings): void
    {
        if ($settings->hasPermission('initiatives.select-outside-period')) return;
        $activity = array_replace(DB::doc2Arr($previous), $input);
        // Cached dates must not override a newly entered year or date range.
        if (array_key_exists('year', $input) && !array_key_exists('start', $input)) {
            unset($activity['start'], $activity['end'], $activity['start_date'], $activity['end_date']);
        } elseif (array_key_exists('start', $input)) {
            unset($activity['start_date'], $activity['end_date']);
        }
        $period = self::activityPeriod($activity);
        foreach (['initiatives', 'objectives'] as $field) {
            if (!array_key_exists($field, $input)) continue;
            $old = self::normalizeLinks($previous[$field] ?? []);
            $new = array_filter(self::normalizeLinks($input[$field]), fn($id) => !in_array($id, $old, true));
            foreach ($new as $id) {
                $document = $database->$field->findOne(['_id' => DB::to_ObjectID($id)]);
                $parent = $field === 'objectives' && $document ? $database->initiatives->findOne(['_id' => DB::to_ObjectID($document['initiative'])]) : [];
                if (!$document || ($field === 'objectives' && !$parent) || !self::matchesPeriod(self::selectionBounds($document, $parent), $period)) {
                    abortwith(403, t('initiatives.selection_outside_period'));
                }
            }
        }
    }

    public static function period($document): string
    {
        $start = $document['start_date'] ?? $document['start'] ?? null;
        $end = $document['end_date'] ?? $document['end'] ?? null;
        if (empty($start)) {
            return empty($end) ? t('common.open_end') : t('initiatives.deadline') . ': ' . format_date($end);
        }
        return format_date($start) . ' – ' . (empty($end) ? t('common.open_end') : format_date($end));
    }

    public static function isExpired($document, ?string $today = null): bool
    {
        $end = $document['end_date'] ?? null;
        if (empty($end) && !empty($document['end']['year'])) {
            $end = sprintf('%04d-%02d-%02d', $document['end']['year'], $document['end']['month'] ?? 12, $document['end']['day'] ?? 31);
        }
        return !empty($end) && $end < ($today ?? date('Y-m-d'));
    }

    public static function canView($settings): bool
    {
        return $settings->hasPermission('initiatives.view') || $settings->hasPermission('initiatives.edit');
    }

    public static function requireAccess(bool $edit = false): void
    {
        global $Settings;
        if (!$Settings->featureEnabled('initiatives')) {
            http_response_code(404);
            abortwith(404, t('common.initiatives'), '/');
        }
        if ($edit ? !$Settings->hasPermission('initiatives.edit') : !self::canView($Settings)) {
            http_response_code(403);
            abortwith(403, t('initiatives.no_permission'), '/initiatives');
        }
    }

    /** Visible content for exactly one initiative or objective; saved initiative links include objective parents. */
    public static function linkedContents($database, $settings, array $association): array
    {
        $contents = ['publications' => [], 'activities' => [], 'projects' => [], 'proposals' => [], 'events' => [], 'infrastructures' => [], 'deadlines' => []];
        $activities = $database->activities->find($settings->getActivityFilter($association), ['sort' => ['year' => -1, 'month' => -1, 'day' => -1]]);
        foreach ($activities as $activity) $contents[($activity['type'] ?? '') === 'publication' ? 'publications' : 'activities'][] = DB::doc2Arr($activity);
        foreach (['projects' => 'projects', 'proposals' => 'projects', 'events' => null, 'infrastructures' => 'infrastructures', 'deadlines' => 'deadlines'] as $entity => $feature) {
            if ($feature !== null && !$settings->featureEnabled($feature)) continue;
            $filter = $association;
            if (in_array($entity, ['projects', 'proposals'], true) && !$settings->hasPermission($entity . '.view')) {
                $filter['$or'] = [['persons.user' => $_SESSION['username']], ['created_by' => $_SESSION['username']]];
            }
            if ($entity === 'infrastructures' && !$settings->hasPermission('infrastructures.view')) $filter['persons.user'] = $_SESSION['username'];
            $collection = $entity === 'events' ? 'conferences' : $entity;
            foreach ($database->$collection->find($filter, ['sort' => ['start_date' => -1, 'start' => -1, 'date' => -1]]) as $document) $contents[$entity][] = DB::doc2Arr($document);
        }
        return $contents;
    }

    /** Current entries first, with past and archived entries still accessible. */
    public static function sortCurrentFirst(array $documents): array
    {
        usort($documents, fn($a, $b) => ((int) (!empty($a['inactive']) || self::isExpired($a)) <=> (int) (!empty($b['inactive']) || self::isExpired($b)))
            ?: strnatcasecmp(self::text($a['name'] ?? ''), self::text($b['name'] ?? '')));
        return $documents;
    }

    public static function findObjective($database, string $id)
    {
        $objective = DB::is_ObjectID($id) ? $database->objectives->findOne(['_id' => DB::to_ObjectID($id)]) : null;
        if (!$objective) return abortwith(404, t('initiatives.objective'), '/initiatives');
        return $objective;
    }

    public static function find($database, string $id)
    {
        $initiative = DB::is_ObjectID($id) ? $database->initiatives->findOne(['_id' => DB::to_ObjectID($id)]) : null;
        if (empty($initiative)) {
            http_response_code(404);
            abortwith(404, t('common.initiative'), '/initiatives');
        }
        return $initiative;
    }

    /** Plain-text fallback for scalar, localized and compound field values. */
    public static function text($value): string
    {
        if ($value === null) return '';
        if (is_bool($value)) return t($value ? 'common.yes' : 'common.no');
        if ($value instanceof Traversable) $value = iterator_to_array($value);
        if (is_array($value)) {
            if (isset($value['year'])) return sprintf('%04d-%02d-%02d', $value['year'], $value['month'] ?? 1, $value['day'] ?? 1);
            if (isset($value['en']) || isset($value['de'])) return strip_tags(localized($value));
            return implode(', ', array_filter(array_map([self::class, 'text'], $value), fn($item) => $item !== ''));
        }
        return strip_tags((string) $value);
    }
}
