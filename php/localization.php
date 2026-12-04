<?php

// Shared interface and content localization for HTTP and CLI entry points.
class Html
{
    public function __construct(
        public readonly string $value
    ) {}
}

require_once BASEPATH . '/php/Language.php';
$Translations = new Language(BASEPATH . '/lang');

function currentLanguage(): string
{
    global $USER, $Settings;
    $default = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', 0, 2) === 'de' ? 'de' : 'en';
    $language = $_GET['lang'] ?? $_COOKIE['osiris-language'] ?? ($USER['lang'] ?? $default);

    $supported = $Settings !== null ? $Settings->languages() : ['en', 'de'];
    return in_array($language, $supported, true) ? $language : OSIRIS_BASE_LANGUAGE;
}

function replaceTranslationPlaceholders(string $translation, array $replace): string
{
    foreach ($replace as $key => $value) {
        $replacement = $value instanceof Html ? $value->value : (string) $value;
        $translation = str_replace('{{' . $key . '}}', $replacement, $translation);
    }

    return $translation;
}

/**
 * Translate a versioned interface key.
 */
function t(string $key, array $replace = []): string
{
    global $Translations;
    if (!isset($Translations) || !$Translations instanceof Language) {
        $Translations = new Language(BASEPATH . '/lang');
    }

    $result = $Translations->resolve($key, currentLanguage(), OSIRIS_BASE_LANGUAGE);
    return replaceTranslationPlaceholders($result, $replace);
}

function translate(string $key, array $replace = []): string
{
    return t($key, $replace);
}

/**
 * Resolve a localized content value for the requested or current language.
 *
 * Localized content is stored as an associative array, for example:
 * ['en' => 'Research Group', 'de' => 'Forschungsgruppe'].
 * Plain strings remain supported while existing data is migrated gradually.
 */
function localized($value, ?string $language = null, ?string $fallbackLanguage = null): string
{
    if (is_string($value) || is_numeric($value)) {
        return (string) $value;
    }

    if ($value instanceof Traversable) {
        $value = iterator_to_array($value);
    }
    if (!is_array($value)) {
        return '';
    }

    $fallbackLanguage ??= OSIRIS_BASE_LANGUAGE;
    $language ??= currentLanguage();

    // The admin-only interface language "keys" has no equivalent for content.
    if ($language === 'keys') {
        $language = $fallbackLanguage;
    }

    foreach (array_unique([$language, $fallbackLanguage]) as $candidate) {
        $translation = $value[$candidate] ?? null;
        if ((is_string($translation) || is_numeric($translation)) && trim((string) $translation) !== '') {
            return (string) $translation;
        }
    }

    // Content may have been entered in just one of the configured languages.
    foreach ($value as $translation) {
        if (is_string($translation) && trim($translation) !== '') return $translation;
    }
    return '';
}

/**
 * Language requested by an API consumer. "all" keeps complete language maps.
 */
function apiLanguage(): string
{
    global $Settings;

    $language = strtolower(trim((string) ($_GET['lang'] ?? currentLanguage())));
    if ($language === 'all') return 'all';

    $available = isset($Settings) && $Settings instanceof Settings
        ? $Settings->contentLanguages()
        : [OSIRIS_BASE_LANGUAGE];

    return in_array($language, $available, true) ? $language : OSIRIS_BASE_LANGUAGE;
}

/**
 * Resolve localized content for API output, or return its complete map.
 */
function apiLocalized($value)
{
    if (is_string($value) || is_numeric($value)) {
        return (string) $value;
    }
    if (apiLanguage() !== 'all') {
        return localized($value, apiLanguage());
    }
    if ($value instanceof Traversable) {
        $value = iterator_to_array($value);
    }
    return is_array($value) ? $value : '';
}

/**
 * Localize selected document fields.
 */
function apiLocalizedFields(array $document, array $fields): array
{
    foreach ($fields as $field) {
        if (!array_key_exists($field, $document)) continue;
        $document[$field] = apiLocalized($document[$field]);
    }
    return $document;
}

/**
 * Localize every entry in a list of language maps.
 */
function apiLocalizedList($values): array
{
    if ($values instanceof Traversable) $values = iterator_to_array($values);
    if (!is_array($values)) $values = [];

    $result = [];
    foreach ($values as $value) {
        if (is_string($value) || is_numeric($value)) {
            $result[] = (string) $value;
            continue;
        }
        if ($value instanceof Traversable) $value = iterator_to_array($value);
        if (!is_array($value)) continue;

        $localizedValue = apiLocalized($value);
        if ($localizedValue !== '' && $localizedValue !== []) $result[] = $localizedValue;
    }
    return $result;
}

/**
 * Backwards-compatible wrapper for interface keys and legacy EN/DE calls.
 */
function lang($en, ?string $de = null, array $replace = []): string
{
    // Keep existing callers working while individual data structures migrate
    // from name/name_de fields to localized content arrays.
    if (is_array($en) || $en instanceof Traversable) {
        return localized($en);
    }

    $en = (string) $en;
    $language = currentLanguage();

    // Preserve the legacy two-language format: lang('Login', 'Anmelden').
    if ($de !== null) {
        return $language === 'de' ? $de : $en;
    }

    // Plain text without a translation key remains unchanged.
    if (!str_contains($en, '.') || str_contains($en, ' ')) {
        return $en;
    }

    return t($en, $replace);
}
