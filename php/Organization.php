<?php

/**
 * Class for all organization associated methods.
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @package OSIRIS
 * @since 1.4.1
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

include_once 'DB.php';

class Organization
{
    public const LEGACY_COOPERATION_FIELDS = ['is_collaborator', 'collaboration_start_date', 'collaboration_end_date'];

    function __construct() {}

    /** Accept form IDs, BSON arrays and a legacy single reference; store unique string IDs. */
    public static function normalizeLinks($value): array
    {
        if ($value instanceof Traversable) $value = iterator_to_array($value);
        if (is_array($value) && isset($value['$oid'])) $value = [$value];
        if (!is_array($value)) $value = [$value];
        $ids = [];
        foreach ($value as $id) {
            if ($id instanceof Traversable) $id = iterator_to_array($id);
            if (is_array($id)) $id = $id['$oid'] ?? null;
            if ($id instanceof MongoDB\BSON\ObjectId) $id = (string) $id;
            if (!is_string($id) || !DB::is_ObjectID($id)) continue;
            $ids[strtolower($id)] = strtolower($id);
        }
        return array_values($ids);
    }

    /** Names for plain API/export values, or escaped links for HTML output. */
    public static function formatLinks($database, $value, bool $html = true): string
    {
        if ($value instanceof Traversable) $value = iterator_to_array($value);
        if (is_array($value) && isset($value['$oid'])) $value = [$value];
        if (!is_array($value)) $value = [$value];
        $labels = [];
        foreach ($value as $item) {
            $ids = self::normalizeLinks($item);
            $id = $ids[0] ?? null;
            $org = $id ? $database->organizations->findOne(['_id' => DB::to_ObjectID($id)]) : null;
            $name = $org ? ($org['name'] ?? '') : (is_scalar($item) || $item instanceof Stringable ? (string) $item : '');
            if ($name === '') continue;
            $labels[(string) ($id ?? $name)] = $html && $org
                ? '<a href="' . ROOTPATH . '/organizations/view/' . e($id) . '">' . e($name) . '</a>'
                : ($html ? e($name) : $name);
        }
        return implode(', ', $labels);
    }

    /** Join string references to organization documents whose _id remains an ObjectId. */
    public static function lookupStage(string $field, string $as, bool $multiple = false): array
    {
        return ['$lookup' => [
            'from' => 'organizations',
            'let' => ['ids' => ['$map' => [
                'input' => $multiple ? ['$ifNull' => ['$' . $field, []]] : ['$' . $field],
                'as' => 'id',
                'in' => ['$convert' => ['input' => '$$id', 'to' => 'objectId', 'onError' => null, 'onNull' => null]],
            ]]],
            'pipeline' => [['$match' => ['$expr' => ['$in' => ['$_id', '$$ids']]]]],
            'as' => $as,
        ]];
    }

    public static function renderCard($organization): string
    {
        $type = $organization['type'] ?? '';
        return '
            <a href="' . ROOTPATH . '/organizations/view/' . rawurlencode((string) $organization['_id']) . '" class="module">
                <h6 class="m-0">' . e(localized($organization['name'] ?? '')) . '</h6>
                <ul class="horizontal mb-0">
                    <li><i class="ph ph-map-pin-area"></i> ' . e($organization['location'] ?? '') . '</li>
                    <li>' . self::getIcon($type) . ' ' . e($type) . '</li>
                </ul>
            </a>';
    }

    public static function getIcon($ico, $cls = null)
    {
        $icons = [
            'Education' => 'graduation-cap',
            'Healthcare' => 'heartbeat',
            'Company' => 'buildings',
            'Archive' => 'archive',
            'Nonprofit' => 'hand-heart',
            'Government' => 'bank',
            'Facility' => 'warehouse',
            'Other' => 'house',
            'default' => 'house',
            'Funder' => 'hand-coins',
            'education' => 'graduation-cap',
            'healthcare' => 'heartbeat',
            'company' => 'buildings',
            'archive' => 'archive',
            'nonprofit' => 'hand-heart',
            'government' => 'bank',
            'facility' => 'warehouse',
            'other' => 'house',
            'default' => 'house',
            'funder' => 'hand-coins',
        ];
        $icon = $icons[$ico] ?? $icons['default'];
        return '<i class="ph ph-' . $icon . ' ' . $cls . '" aria-hidden="true"></i>';
    }


    public static function getLogo($org, $class = "org-logo", $alt = "", $type = "")
    {
        $icon = self::getIcon($org['type'] ?? 'default');
        $placeholder = '<div class="org-logo-placeholder">' . $icon . '</div> ';
        if (!isset($org) || empty($org) || !isset($org['image'])) {
            return $placeholder;
        }
        $img = $org['image'];
        if (!isset($img) || empty($img)) {
            return $placeholder;
        }
        $type = $img['type'];
        if ($img['type'] == 'svg') {
            $type = 'image/svg+xml';
        } else {
            $type = 'image/' . $img['type'];
        }
        $img = $img['data']->getData();
        return "<img src='data:$type;base64,$img' alt='" . e($alt) . "' class='$class'>";
    }

    public static function printLogo($org, $class = "org-logo", $alt = "")
    {
        echo self::getLogo($org, $class, $alt);
    }
}
