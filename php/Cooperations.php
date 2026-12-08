<?php

require_once __DIR__ . '/FormBuilder.php';
require_once __DIR__ . '/Initiatives.php';
require_once __DIR__ . '/Vocabulary.php';
require_once __DIR__ . '/../setup/defaults.php';

/** Form configuration and derived metadata for independent cooperations. */
final class Cooperations
{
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
        return FormBuilder::prepareFields(
            DB::doc2Arr($definition['fields'] ?? setupDefinition('cooperations')['fields']),
            self::SYSTEM_FIELDS
        );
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
