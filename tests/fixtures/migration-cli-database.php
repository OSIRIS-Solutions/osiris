<?php

/** Isolated database double; never connects to MongoDB. */
class DB
{
    public $db;
    public function __construct() { $this->db = new MigrationCliDatabase(); }
    public static function doc2Arr($value) { return $value instanceof Traversable ? iterator_to_array($value) : ($value ?? []); }
    public function initUser() {
        if (!empty($_SESSION)) throw new RuntimeException('CLI must not impersonate a user.');
        return [];
    }
}

class MigrationCliDatabase
{
    public function __get($name) { return new MigrationCliCollection($name); }
}

class MigrationCliCollection
{
    public function __construct(private string $name) {}
    public function find($filter = [], $options = []) {
        $state = json_decode(file_get_contents(BASEPATH . '/state.json'), true);
        $documents = $this->name === 'adminTypes' ? ($state['activityTypes'] ?? []) : [];
        return new class($documents) implements IteratorAggregate {
            public function __construct(private array $documents) {}
            public function toArray() { return $this->documents; }
            public function getIterator(): Traversable { return new ArrayIterator($this->documents); }
        };
    }
    public function findOne($filter) {
        $state = json_decode(file_get_contents(BASEPATH . '/state.json'), true);
        if ($this->name === 'system' && array_key_exists($filter['key'], $state)) {
            return ['key' => $filter['key'], 'value' => $state[$filter['key']]];
        }
        return null;
    }
    public function updateOne($filter, $update, $options = []) {
        if ($this->name !== 'system') throw new RuntimeException('Unexpected fixture write.');
        $state = json_decode(file_get_contents(BASEPATH . '/state.json'), true);
        $state[$filter['key']] = $update['$set']['value'];
        file_put_contents(BASEPATH . '/state.json', json_encode($state));
    }
}

class Groups { public $tree = []; }
class Categories {}
class Settings
{
    public function __construct($user = []) {}
    public function languages() { return ['en', 'de']; }
}
