<?php

// Run with: php tests/db-unique-id.php (Composer dependencies required; no database).
define('BASEPATH', dirname(__DIR__));
define('DB_STRING', 'mongodb://127.0.0.1');
require __DIR__ . '/../php/DB.php';

// Avoid the constructor: all database access goes through this in-memory collection.
$db = (new ReflectionClass(DB::class))->newInstanceWithoutConstructor();
$persons = new class {
    public array $queries = [];
    public function findOne($filter) {
        $this->queries[] = $filter;
        return null;
    }
};
$db->db = (object) ['persons' => $persons];
foreach ([null, '', '  ', "\t\n", false, true, [], 0] as $id) {
    if ($db->getPersonByUniqueID($id) !== [] || $persons->queries !== []) {
        throw new RuntimeException('An empty or invalid unique ID must not access the database.');
    }
}
foreach (['valid-id', '0'] as $id) {
    $db->getPersonByUniqueID($id);
}
if ($persons->queries !== [['uniqueid' => 'valid-id'], ['uniqueid' => '0']]) {
    throw new RuntimeException('Valid string IDs must retain their exact lookup value.');
}
echo "Unique-ID database guard checks passed.\n";
