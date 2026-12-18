<?php

/**
 * Class for all project associated methods.
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @package OSIRIS
 * @since 1.3.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

require_once "DB.php";

// require_once "Country.php";

class Groups
{
    public $groups = array();
    public $tree = array();
    private $DB;
    private $osiris;

    private $UNITS = [
        'institute' => [
            'name' => [
                'en' => 'Institute',
                'de' => 'Institut',
                'fr' => 'Institut',
                'es' => 'Instituto',
                'jp' => '研究所',
                'it' => 'Istituto'
            ],
            'head' => [
                'en' => 'Directorate',
                'de' => 'Direktorat',
                'fr' => 'Direction',
                'es' => 'Dirección',
                'jp' => '所長',
                'it' => 'Direzione'
            ]
        ],
        'department' => [
            'name' => [
                'en' => 'Department',
                'de' => 'Abteilung',
                'fr' => 'Département',
                'es' => 'Departamento',
                'jp' => '部',
                'it' => 'Dipartimento'
            ],
            'head' => [
                'en' => 'Head of Department',
                'de' => 'Abteilungsleitung',
                'fr' => 'Direction du Département',
                'es' => 'Dirección del Departamento',
                'jp' => '部長',
                'it' => 'Direzione del Dipartimento'
            ]
        ],
        'group' => [
            'name' => [
                'en' => 'Group',
                'de' => 'Gruppe',
                'fr' => 'Groupe',
                'es' => 'Grupo',
                'jp' => 'グループ',
                'it' => 'Gruppo',
            ],
            'head' => [
                'en' => 'Head of Group',
                'de' => 'Arbeitsgruppenleitung',
                'fr' => 'Direction du Groupe',
                'es' => 'Dirección del Grupo',
                'jp' => 'グループ長',
                'it' => 'Direzione del Gruppo',
            ]
        ],
        'research group' => [
            'name' => [
                'en' => 'Research Group',
                'de' => 'Forschungsgruppe',
                'fr' => 'Groupe de Recherche',
                'es' => 'Grupo de Investigación',
                'jp' => '研究グループ',
                'it' => 'Gruppo di Ricerca',
            ],
            'head' => [
                'en' => 'Head of Research Group',
                'de' => 'Leitung der Forschungsgruppe',
                'fr' => 'Direction du Groupe de Recherche',
                'es' => 'Dirección del Grupo de Investigación',
                'jp' => '研究グループ長',
                'it' => 'Direzione del Gruppo di Ricerca',
            ]
        ],
        'junior research group' => [
            'name' => [
                'en' => 'Junior Research Group',
                'de' => 'Nachwuchsgruppe',
                'fr' => 'Groupe de Recherche Junior',
                'es' => 'Grupo de Investigación Junior',
                'jp' => 'ジュニア研究グループ',
                'it' => 'Gruppo di Ricerca Junior',
            ],
            'head' => [
                'en' => 'Head of Junior Research Group',
                'de' => 'Leitung der Nachwuchsgruppe',
                'fr' => 'Direction du Groupe de Recherche Junior',
                'es' => 'Dirección del Grupo de Investigación Junior',
                'jp' => 'ジュニア研究グループ長',
                'it' => 'Direzione del Gruppo di Ricerca Junior',
            ]
        ],
        'infrastructure' => [
            'name' => [
                'en' => 'Infrastructure',
                'de' => 'Infrastruktur',
                'fr' => 'Infrastructure',
                'es' => 'Infraestructura',
                'jp' => 'インフラ',
                'it' => 'Infrastruttura',
            ],
            'head' => [
                'en' => 'Head of Infrastructure',
                'de' => 'Leitung der Infrastruktur',
                'fr' => 'Direction de l\'Infrastructure',
                'es' => 'Dirección de la Infraestructura',
                'jp' => 'インフラ責任者',
                'it' => 'Direzione dell\'Infrastruttura',
            ]
        ],
        'unit' => [
            'name' => [
                'en' => 'Unit',
                'de' => 'Einheit',
                'fr' => 'Unité',
                'es' => 'Unidad',
                'jp' => 'ユニット',
                'it' => 'Unità',
            ],
            'head' => [
                'en' => 'Head of Unit',
                'de' => 'Leitung der Organisationseinheit',
                'fr' => 'Direction de l\'Unité',
                'es' => 'Dirección de la Unidad',
                'jp' => 'ユニット長',
                'it' => 'Direzione dell\'Unità',
            ]
        ],
        'staff unit' => [
            'name' => [
                'en' => 'Staff Unit',
                'de' => 'Stabsstelle',
                'fr' => 'Unité de Personnel',
                'es' => 'Unidad de Personal',
                'jp' => 'スタッフユニット',
                'it' => 'Unità di Personale',
            ],
            'head' => [
                'en' => 'Head of Staff Unit',
                'de' => 'Leitung der Stabsstelle',
                'fr' => 'Direction de l\'Unité de Personnel',
                'es' => 'Dirección de la Unidad de Personal',
                'jp' => 'スタッフユニット長',
                'it' => 'Direzione dell\'Unità di Personale',
            ]
        ]
    ];

    function __construct()
    {
        $this->DB = new DB;
        $this->osiris = $this->DB->db;

        $groups = $this->osiris->groups->find(
            [],
            [
                'sort' => ['level' => 1, 'order' => 1, 'inactive' => 1],
                'projection' => ['id' => 1, 'name' => 1, 'parent' => 1, 'unit' => 1, 'color' => 1, 'inactive' => 1, 'level' => 1, 'head' => 1]
            ]
        )->toArray();
        foreach ($groups as $g) {
            $g = DB::doc2Arr($g);
            $this->groups[$g['id']] = $g;
        }

        $g = array_values($this->groups);
        if (empty($g)) {
            $this->tree = [];
            return;
        }
        $this->tree = $this->tree($g)[0] ?? [];
    }


    private function tree($data, $parent = 0, $depth = 0)
    {
        $ni = count($data);
        if ($ni === 0 || $depth > 100) return ''; // Make sure not to have an endless recursion
        $tree = [];
        for ($i = 0; $i < $ni; $i++) {
            if ($data[$i]['parent'] == $parent) {
                $color = $data[$i]['color'] ?? null;
                if ((empty($color) || $color == '#000000') && $depth == 1) {
                    // if the group is a department and has no color, set a default color
                    $color = self::getNextColor();
                }
                $tree[] = [
                    'id' => $data[$i]['id'],
                    'name' => localized($data[$i]['name']),
                    'unit' => $data[$i]['unit'],
                    'color' => $color,
                    'level' => $depth,
                    'inactive' => $data[$i]['inactive'] ?? false,
                    // 'head' => $v,
                    'children' => $this->tree($data, $data[$i]['id'], $depth + 1),
                ];
            }
        }
        return $tree;
    }


    public function getGroup($id)
    {
        $group = $this->groups[$id] ?? [
            'id' => '',
            'name' => 'Unknown Unit',
            'color' => '#000000',
            'level' => -1,
            'unit' => 'Unknown',
            'head' => []
        ];
        if (isset($group['head'])) {
            $head = $group['head'];
            if (is_string($head)) $group['head'] = [$head];
            else $group['head'] = DB::doc2Arr($head);
        }

        if ($group['level'] == 1 && $group['color'] == '#000000') {
            // if the group is a department and has no color, set a default color
            $group['color'] = self::getNextColor();
        }

        return $group;
    }

    public function findGroup($name)
    {
        // global $Settings;
        if (empty($name)) return null;
        $filter = [
            '$or' => [
                ['id' => $name],
                ['name.de' => $name],
                ['name.en' => $name],
                ['synonyms' => $name]
            ]
        ];
        // foreach ($Settings->contentLanguages() as $language) {
        //     $filter['$or'][] = ["name.$language" => $name];
        // }
        $result = $this->osiris->groups->findOne($filter);
        if ($result) return DB::doc2Arr($result);
        return null;
    }

    public function getName($id)
    {
        $group = $this->getGroup($id);
        if (empty($group)) return t('people.unknown_unit');
        return localized($group['name']);
    }

    public function getUnit($unit = null, $key = null)
    {
        if ($unit !== null)
            $unit = strtolower($unit);
        if (isset($this->UNITS[$unit])) {
            $info = $this->UNITS[$unit];
        } else {
            $info = $this->UNITS['unit'];
            $info['name'] = ucfirst($unit);
        }
        if ($key === null) return $info;

        if ($key == 'name')
            return localized($info['name']);
        if ($key == 'head')
            return localized($info['head']);
        return $info[$key] ?? '';
    }

    public function getUnitKeys(){
        return array_keys($this->UNITS);
    }

    public function cssVar($id)
    {
        $color = $this->getGroup($id)['color'] ?? '#000000';
        return "style=\"--highlight-color: $color;\"";
    }

    public function deptHierarchy($depts, $level = false)
    {
        $result = ['level' => 0, 'name' => '', 'id' => ''];
        if (empty($depts)) return $result;
        foreach ($depts as $d) {
            foreach ($this->getParents($d) as $id) {
                $dept = $this->getGroup($id);
                if (!isset($dept['level'])) $dept['level'] = $this->getLevel($id);
                if ($dept['level'] === $level) return $dept;
                if ($dept['level'] > $result['level'])
                    $result = $dept;
            }
        }
        return $result;
    }
    public function deptHierarchies($depts)
    {
        $result = [];
        foreach ($depts as $d) {
            $p = $this->getParents($d);
            if ($p && $p[0] && !in_array($p[0], $result)) {
                $result[] = $p[0];
            }
        }
        return $result;
    }


    public function allPersonUnits($units)
    {
        $result = $units;
        foreach ($units as $d) {
            $p = $this->getParents($d, true);
            if ($p && $p[0] && !in_array($p[0], $result)) {
                $result[] = $p[0];
            }
        }
        return $result;
    }
    public function editPermission($id, $user = null)
    {
        if ($user === null) $user = $_SESSION['username'];
        $edit_perm = false;

        // get user units
        $user = $this->DB->getPerson($user);
        if (!empty($user) && !empty($user['units'])) {
            $units = DB::doc2Arr($user['units']);
            $unit = array_filter($units, function ($unit) use ($id) {
                return $unit['unit'] == $id;
            });
            if (!empty($unit)) {
                $unit = array_values($unit)[0];
                if (isset($unit['editor']) && $unit['editor']) {
                    return true;
                }
            }
        }

        // get all parent units
        $parents = $this->getParents($id);
        foreach ($parents as $p) {
            // if ($p == $id) continue;
            $g = $this->getGroup($p);
            if (isset($g) && isset($g['head'])) {
                $head = $g['head'];
                if (is_string($head)) $head = [$head];
                else $head = DB::doc2Arr($head);
                if (in_array($_SESSION['username'], $head)) {
                    $edit_perm = true;
                    break;
                }
            }
        }
        return $edit_perm;
    }

    public function getHierarchy()
    {
        $groups = array_values($this->groups);
        return Groups::hierarchyList($groups);
    }

    static function hierarchyList($datas, $parent = 0, $depth = 0)
    {
        $ni = count($datas);
        if ($ni === 0 || $depth > 10) return ''; // Make sure not to have an endless recursion
        $tree = '<ul class="list">';
        for ($i = 0; $i < $ni; $i++) {
            if ($datas[$i]['parent'] == $parent) {
                $tree .= '<li>';
                $tree .= "<a class='colorless' href='" . ROOTPATH . "/groups/view/" . $datas[$i]['id'] . "' >";
                $tree .= localized($datas[$i]['name']);
                $tree .= "</a>";
                $tree .= Groups::hierarchyList($datas, $datas[$i]['id'], $depth + 1);
                $tree .= '</li>';
            }
        }
        $tree .= '</ul>';
        return $tree;
    }

    /** Explicit references only; never expand to parent units. */
    public static function normalizeLinks($values, $database, bool $departmentsOnly = false): array
    {
        if ($values instanceof Traversable) $values = iterator_to_array($values);
        if (!is_array($values)) $values = [];
        $ids = array_values(array_unique(array_filter($values, fn($id) => is_string($id) && $id !== '')));
        if (!$ids) return [];
        $filter = ['id' => ['$in' => $ids]];
        if ($departmentsOnly) $filter['level'] = 1;
        $allowed = [];
        foreach ($database->groups->find($filter) as $group) $allowed[] = (string) $group['id'];
        return array_values(array_intersect($ids, $allowed));
    }

    /** Use the explicitly configured level 1 colour; black means no custom colour. */
    public function selectionColor(string $id): string
    {
        $seen = [];
        while (isset($this->groups[$id]) && !isset($seen[$id])) {
            $seen[$id] = true;
            $group = $this->groups[$id];
            if ((int) ($group['level'] ?? -1) === 0) return '#000000';
            if ((int) ($group['level'] ?? -1) === 1) {
                $color = $group['color'] ?? '';
                return preg_match('/^#[0-9a-f]{6}$/iD', $color) && strtolower($color) !== '#000000'
                    ? $color : 'var(--primary-color)';
            }
            $id = (string) ($group['parent'] ?? '');
        }
        return 'var(--primary-color)';
    }

    public function getHierarchyTree()
    {
        $groups = array_values($this->groups);
        return Groups::hierarchyTree($groups);
    }

    static function hierarchyTree($datas, $parent = 0, $depth = 0)
    {
        $ni = count($datas);
        $tree = [];
        if ($ni === 0 || $depth > 1000) return ''; // Make sure not to have an endless recursion
        for ($i = 0; $i < $ni; $i++) {
            if ($datas[$i]['parent'] == $parent) {
                $element = localized($datas[$i]['name']);
                if ($depth > 0) {
                    $element = str_repeat('-', $depth) . ' ' . $element;
                }
                $tree[$datas[$i]['id']] = $element;
                $tree = array_merge($tree, Groups::hierarchyTree($datas, $datas[$i]['id'], $depth + 1));
            }
        }
        return $tree;
    }

    // get the parent of a unit with a certain level
    public function getUnitParent($unit, $level = 1)
    {
        $el = $this->getGroup($unit);
        $i = 0;
        while ($el['level'] > $level) {
            $el = $this->getGroup($el['parent']);
            if ($i++ > 9) break;
        }
        return $el;
    }

    public function getParents($id, $to0 = false)
    {
        $groups = [$id];
        $el = $this->getGroup($id);
        $i = 0;
        while (!empty($el['parent'])) {
            $el = $this->getGroup($el['parent']);
            if (!$to0 && $el['level'] == 0) break; // do not show institute
            $groups[] = $el['id'];
            if ($i++ > 9) break;
        }
        $groups = array_reverse($groups);
        return $groups;
    }

    public function getChildren($id, $only_id = true)
    {
        $el = Groups::findTreeNode($this->tree, $id);
        if (!$only_id)
            return $el;

        $ids = [];
        if ($el == null) return [];
        array_walk_recursive($el, function ($v, $k) use (&$ids) {
            if ($k == 'id') $ids[] = $v;
        });
        return $ids;
    }

    public function getLevel($id)
    {
        $group = $this->getGroup($id);
        $level = $group['level'] ?? null;
        if ($level === null) {
            $parents = $this->getParents($id);
            $level = count($parents);
        }
        return $level;
    }

    private function findTreeNode($array, $find)
    {
        if ($array['id'] == $find) {
            return $array;
        }

        if (empty($array['children'])) {
            return null;
        }

        foreach ($array['children'] as $child) {
            $result = $this->findTreeNode($child, $find);
            if ($result !== null) {
                return $result;
            }
        }

        return null;
    }




    /**
     * Get the hierarchy tree for a given list of person units
     *
     * @param array $personUnits Liste der Einheiten, denen eine Person angehört
     * @return array Hierarchiebaum der Einheiten
     */
    public function getPersonHierarchyTree($personUnits)
    {
        $result = [];

        foreach ($personUnits as $unit) {
            $path = $this->findUnitPath($unit, $this->tree);
            if ($path) {
                $this->mergePaths($result, $path);
            }
        }

        return $result;
    }

    /**
     * Find the path to a specific unit within the hierarchy
     *
     * @param string $unit Die zu findende Einheit
     * @param array $hierarchy Der aktuelle Hierarchieknoten
     * @param array $currentPath Der bisherige Pfad
     * @return array|null Pfad zur Einheit oder null, wenn nicht gefunden
     */
    private function findUnitPath($unit, $hierarchy, $currentPath = [])
    {
        $newPath = array_merge($currentPath, [$hierarchy['id']]);

        if ($hierarchy['id'] === $unit) {
            return $newPath;
        }

        if (!empty($hierarchy['children'])) {
            foreach ($hierarchy['children'] as $child) {
                $path = $this->findUnitPath($unit, $child, $newPath);
                if ($path) {
                    return $path;
                }
            }
        }

        return null;
    }

    /**
     * Merge a path into the result tree
     *
     * @param array $result Referenz auf den Ergebnisbaum
     * @param array $path Der zu mergende Pfad
     */
    private function mergePaths(&$result, $path)
    {
        $current = &$result;
        foreach ($path as $node) {
            if (!isset($current[$node])) {
                $current[$node] = [];
            }
            $current = &$current[$node];
        }
    }

    /**
     * Print the hierarchy tree
     *
     * @param array $tree Der Hierarchiebaum
     * @param int $indent Die aktuelle Einrückungsebene
     */
    public function printPersonHierarchyTree($tree, $indent = 0)
    {
        foreach ($tree as $key => $subTree) {
            echo str_repeat("  ", $indent) . ($indent > 0 ? str_repeat(">", $indent) . " " : "") . "$key<br>";
            if (!empty($subTree)) {
                $this->printPersonHierarchyTree($subTree, $indent + 1);
            }
        }
    }
    public function readableHierarchy($tree, $indent = 0)
    {
        $result = [];
        foreach ($tree as $key => $subTree) {
            $group = $this->getGroup($key);
            $unit = $this->getUnit($group['unit'] ?? null);
            $result[] = [
                'id' => $key,
                'name_en' => localized($group['name'], 'en'),
                'name_de' => localized($group['name'], 'de'),
                'unit_en' => localized($unit['name'], 'en'),
                'unit_de' => localized($unit['name'], 'de'),
                'indent' => $indent,
                'hasChildren' => !empty($subTree) ? true : false
            ];
            // $result[] = str_repeat("  ", $indent) . "$key <br>";
            if (!empty($subTree)) {
                $result = array_merge($result, $this->readableHierarchy($subTree, $indent + 1));
            }
        }
        return $result;
    }

    /**
     * Display the hierarchy tree for a person
     *
     * @param array $personUnits Liste der Einheiten, denen eine Person angehört
     */
    public function displayPersonHierarchy($personUnits)
    {
        $tree = $this->getPersonHierarchyTree($personUnits);
        $this->printPersonHierarchyTree($tree);
    }

    /**
     * Get person unit from username and date
     *
     * @param string $user Username.
     * @param string $date Date in ISO format.
     * @param bool $include_parents Include parent units.
     * @return array Unit array.
     */
    public function getPersonUnit($user, $date = null, $include_parents = false, $only_scientific = true)
    {
        if (is_string($user)) {
            $person = $this->DB->getPerson($user);
        } else {
            $person = $user;
        }
        if (empty($person) || empty($person['units'])) return [];
        if (empty($date)) $date = date('Y-m-d');

        $units = DB::doc2Arr($person['units']);
        $units = array_filter($units, function ($unit) use ($date, $only_scientific) {
            if ($only_scientific && !$unit['scientific']) return false; // we are only interested in scientific units
            if (empty($unit['start'])) return true; // we have basically no idea when this unit was active
            return strtotime($unit['start']) <= $date && (empty($unit['end']) || strtotime($unit['end']) >= $date);
        });

        if ($include_parents) {
            $result = [];
            foreach ($units as $unit) {
                $parents = $this->getParents($unit['unit']);
                $result[] = $parents;
            }
            return $result;
        }
        return $units;
    }


    function getAllPersons($units, $date = null, $include_children = false, $only_scientific = false)
    {
        if (is_string($units)) {
            $units = [$units];
        }
        if ($date === null && $include_children && !$only_scientific) {
            return $this->DB->db->persons->find([
                'is_functional' => ['$ne' => true],
                'current_units' => ['$in' => array_values(array_unique($units))],
                'is_active' => ['$ne' => false]
            ])->toArray();
        }
        if ($include_children && count($units) === 1) {
            $units = array_merge($units, $this->getChildren($units[0]));
        }
        if (empty($date)) $date = date('Y-m-d');

        $filter = [
            'is_functional' => ['$ne' => true],
            'units' => [
                '$elemMatch' => [
                    'unit' => ['$in' => $units],
                    '$and' => [
                        ['$or' => [
                            ['start' => null],
                            ['start' => ['$lte' => $date]]
                        ]],
                        ['$or' => [
                            ['end' => null],
                            ['end' => ['$gte' => $date]]
                        ]]
                    ]
                ]
            ],
            'is_active' => ['$ne' => false]
        ];
        if ($only_scientific) {
            $filter['units']['$elemMatch']['scientific'] = true;
        }

        $persons = $this->DB->db->persons->find($filter)->toArray();
        return $persons;
    }


    function countAllPersons($units, $date = null, $include_children = false, $only_scientific = false)
    {
        $persons = $this->getAllPersons($units, $date, $include_children, $only_scientific);
        return count($persons);
    }

    function getPersonDept($units)
    {
        $units = DB::doc2Arr($units);
        if (empty($units)) return [];
        $depts = [];
        foreach ($units as $unit) {
            if (is_string($unit)) {
                $unitId = $unit;
            } else {
                // Backwards compatibility for callers passing historical assignments.
                if (isset($unit['end']) && !empty($unit['end']) && strtotime($unit['end']) < time()) continue;
                if (isset($unit['start']) && !empty($unit['start']) && strtotime($unit['start']) > time()) continue;
                $unitId = $unit['unit'];
            }
            $unit = $this->getUnitParent($unitId, 1);
            if (empty($unit['id']) || in_array($unit['id'], $depts)) continue;
            $depts[] = $unit['id'];
        }
        return $depts;
    }


    private static function getNextColor()
    {
        static $palatte = [
            '#1f77b4', // Blau
            '#ff7f0e', // Orange
            '#2ca02c', // Grün
            '#d62728', // Rot
            '#9467bd', // Violett
            '#8c564b', // Braun
            '#e377c2', // Pink
            '#7f7f7f', // Grau
            '#bcbd22', // Olivgrün
            '#17becf', // Türkis
            '#000080', // Dunkelblau
            '#800000', // Dunkelrot
            '#008000', // Dunkelgrün
            '#808000', // Oliv
            '#800080', // Dunkelviolett
            '#008080', // Dunkeltürkis
        ];
        static $index = 0;

        $color = $palatte[$index];
        $index = ($index + 1) % count($palatte); // Zurück zum Anfang, wenn Ende erreicht

        return $color;
    }
}
