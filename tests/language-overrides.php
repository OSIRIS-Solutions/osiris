<?php
// Exercise the search and editor using the real catalogue and language resolver.
define('BASEPATH', dirname(__DIR__));
define('ROOTPATH', '/osiris');
define('OSIRIS_BASE_LANGUAGE', 'de');
require BASEPATH . '/php/localization.php';

class DB
{
    public static function doc2Arr($value) { return $value; }
}

function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }

$osiris = (object) ['languageOverrides' => new class {
    public array $records = [
        ['language' => 'de', 'key' => 'common.infrastructures', 'value' => 'Forschungsanlagen'],
        ['language' => 'es', 'key' => 'common.infrastructures', 'value' => 'Instalaciones & equipos'],
    ];
    public function find($query, $options): array
    {
        return array_filter($this->records, fn($record) => $record['language'] === $query['language']);
    }
    public function deleteOne($filter): void
    {
        $this->records = array_filter($this->records, fn($record) => array_intersect_assoc($record, $filter) !== $filter);
    }
}];
$Translations->useDatabase($osiris);

function renderOverrides(array $params, string $lang = 'de'): DOMXPath
{
    global $osiris, $Translations;
    $_GET = $params;
    ob_start();
    require BASEPATH . '/pages/admin/language-override.php';
    $html = ob_get_clean();
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    return new DOMXPath($dom);
}

function expect($condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$result = '//ul[contains(@class, "language-override-results")]/li/a';
$editorPanel = '//*[@id="language-override-editor"]';
$editor = $editorPanel . '//textarea[@name="value"]';
$query = ['q' => 'infrastructures.add_new_infrastructure', 'key' => 'common.infrastructures'];
expect(renderOverrides($query)->query($result)->length === 0, 'Text mode excludes matches found only in keys.');
$keySearch = renderOverrides($query + ['mode' => 'key']);
expect($keySearch->query($result)->length === 1, 'Key mode finds the full key.');
$link = $keySearch->query($result)->item(0);
$template = '//*[@id="' . $link->getAttribute('data-editor-template') . '"]';
expect($keySearch->evaluate("string($template//input[@name='key']/@value)") === $query['q']
    && $keySearch->evaluate("string($template//input[@name='search[mode]']/@value)") === 'key'
    && str_contains($link->getAttribute('href'), 'key=' . $query['q']),
    'Each hit includes its own editor, search context and ordinary navigation URL.');
$text = renderOverrides(['q' => 'Forschungsanlagen', 'key' => 'common.infrastructures', 'only_overrides' => '1']);
expect($text->query($result . '[@aria-current="true"]')->length === 1, 'Customized text is searchable and marked as selected.');
expect(trim($text->evaluate("string($editor)")) === 'Forschungsanlagen', 'Editing loads the saved override.');
expect($text->query($editorPanel . '//button[@name="delete"]')->length === 1, 'A saved override can be reset.');
$french = renderOverrides(['key' => 'common.infrastructures'], 'fr');
expect(trim($french->evaluate("string($editor)")) === $Translations->resolve('common.infrastructures', 'fr', 'de'), 'New edits load the current standard text.');
expect($french->query($editorPanel . '//button[@name="delete"]')->length === 0, 'Opening a key does not create an override.');
$spanish = renderOverrides(['key' => 'common.infrastructures'], 'es');
expect(trim($spanish->evaluate("string($editor)")) === 'Instalaciones & equipos', 'Editor text remains escaped.');
expect($Translations->resolve('common.infrastructures', 'de', 'de', useOverride: false) === 'Infrastrukturen',
    'The comparison uses the standard without the selected override.');
$fallback = renderOverrides(['key' => 'common.infrastructures'], 'xx');
expect(trim($fallback->evaluate("string($editor)")) === 'Forschungsanlagen', 'The effective base-language fallback is prefilled.');
$osiris->languageOverrides->records[] = ['language' => 'xx', 'key' => 'common.infrastructures', 'value' => 'Extra override'];
$repository = new LanguageOverrides($osiris, BASEPATH . '/lang');
$repository->save('xx', 'common.infrastructures', 'Forschungsanlagen', 'tester', defaultValue: 'Forschungsanlagen');
expect($repository->value('xx', 'common.infrastructures') === null, 'Returning to the effective fallback removes the override.');
echo "Language override search and editor checks passed.\n";
