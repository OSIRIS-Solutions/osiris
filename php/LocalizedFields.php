<?php

require_once __DIR__ . '/RichText.php';

/**
 * Render a multilingual form field.
 *
 * Example:
 * localizedField($form, 'name', lang('forms.full_name'), ['required' => true]);
 * localizedField($form, "research.$i.title", lang('common.title'), ['group' => "research.$i"]);
 * localizedField($form, "research.$i.subtitle", lang('common.subtitle'), ['group' => "research.$i"]);
 *
 * Supported options:
 * - type: text (default), textarea or richtext
 * - required: whether the base language is required
 * - class: additional classes for a text input
 * - root: outer input name (default: values); null omits the outer name
 * - group: fields with the same group share one language switcher
 * - languages: additional languages shared by all fields in a group
 * - show_tabs: render the switcher even when another field already controls the group
 * - hide_label: keep the label accessible but hide it visually
 * - disabled: disable all language inputs
 * - list: datalist id for text inputs; {language} is replaced with the language key
 */
function localizedField($form, string $name, string $label, array $options = []): void
{
    global $Settings;
    static $renderedGroups = [];

    $baseLanguage = OSIRIS_BASE_LANGUAGE;
    $type = $options['type'] ?? 'text';
    $required = $options['required'] ?? false;
    $hideLabel = $options['hide_label'] ?? false;
    $disabled = $options['disabled'] ?? false;
    $root = array_key_exists('root', $options) ? $options['root'] : 'values';
    if ($root !== null && !is_string($root)) {
        throw new InvalidArgumentException('The localized field root must be a string or null.');
    }
    $group = $options['group'] ?? null;
    if ($group !== null && (!is_string($group) || $group === '')) {
        throw new InvalidArgumentException('The localized field group must be a non-empty string or null.');
    }
    $inputClass = trim('form-control ' . ($options['class'] ?? ''));
    $list = $options['list'] ?? null;
    if ($list !== null && !is_string($list)) {
        throw new InvalidArgumentException('The localized field list must be a string or null.');
    }
    $translations = localizedFieldValues($form, $name, $baseLanguage);
    $configuredLanguages = $Settings->contentLanguages();
    $path = localizedFieldPath($name);

    $languages = array_values(array_filter(
        array_unique(array_merge([$baseLanguage], $configuredLanguages, $options['languages'] ?? [], array_keys($translations))),
        fn($language) => $language !== 'keys' && preg_match('/^[a-z]{2}(?:-[A-Za-z]{2})?$/', $language)
    ));

    $fieldId = preg_replace('/[^A-Za-z0-9_-]/', '-', $name);
    $showLanguageTabs = ($options['show_tabs'] ?? false) || $group === null || !isset($renderedGroups[$group]);
    $tabFieldId = $showLanguageTabs || $group === null
        ? $fieldId
        : ($renderedGroups[$group] ?? $fieldId);
    if ($group !== null && !isset($renderedGroups[$group])) {
        $renderedGroups[$group] = $fieldId;
    }
    ?>
    <div class="form-group localized-field"
         data-localized-field="<?= e($fieldId) ?>"
         <?= $group === null ? '' : 'data-localized-group="' . e($group) . '"' ?>
         data-base-language="<?= e($baseLanguage) ?>">
        <div class="localized-field-heading">
            <label for="<?= e($fieldId . '-' . $baseLanguage) ?>"
                   class="<?= trim(($required ? 'required ' : '') . ($hideLabel ? 'sr-only' : '')) ?>">
                <?= $label ?>
            </label>
            <?php if ($showLanguageTabs) { ?>
                <div class="localized-language-tabs" role="tablist" aria-label="<?= e($label) ?>">
                <?php foreach ($languages as $language) {
                    $translation = $translations[$language] ?? '';
                    $hasValue = localizedValueHasContent($translation, $type);
                    $flag = localizedLanguageFlag($language);
                    $isBaseLanguage = $language === $baseLanguage;
                    $tabLabel = t('common.lang_' . $language);
                    if ($isBaseLanguage) {
                        $tabLabel .= ' · ' . t('common.default_language');
                    }
                    ?>
                    <button type="button"
                            id="<?= e($fieldId . '-' . $language . '-tab') ?>"
                            class="localized-language-tab <?= $hasValue ? 'has-value' : 'is-empty' ?> <?= $isBaseLanguage ? 'active' : '' ?>"
                            data-language="<?= e($language) ?>"
                            role="tab"
                            tabindex="<?= $isBaseLanguage ? '0' : '-1' ?>"
                            aria-selected="<?= $isBaseLanguage ? 'true' : 'false' ?>"
                            aria-controls="<?= e($fieldId . '-' . $language . '-panel') ?>"
                            aria-label="<?= e($tabLabel) ?>"
                            title="<?= e($tabLabel) ?>"
                            onclick="selectLocalizedLanguage(this)">
                        <?php if ($flag !== null) { ?>
                            <img src="<?= e($flag) ?>" class="localized-language-flag" alt="" aria-hidden="true">
                        <?php } ?>
                        <span><?= e(strtoupper($language)) ?></span>
                        <?php if ($isBaseLanguage) { ?>
                            <i class="ph-fill ph-star localized-default-language" aria-hidden="true"></i>
                        <?php } ?>
                        <span class="localized-language-status" aria-hidden="true"></span>
                    </button>
                <?php } ?>
                </div>
            <?php } elseif ($group !== null) { ?>
                <div class="localized-language-indicator" aria-live="polite">
                    <?php foreach ($languages as $language) {
                        $flag = localizedLanguageFlag($language);
                        $isBaseLanguage = $language === $baseLanguage;
                        $languageLabel = t('common.lang_' . $language);
                        ?>
                        <span data-language="<?= e($language) ?>"
                              aria-label="<?= e($languageLabel) ?>"
                              title="<?= e($languageLabel) ?>"
                              <?= $isBaseLanguage ? '' : 'hidden' ?>>
                            <i class="ph ph-link-simple" aria-hidden="true"></i>
                            <?php if ($flag !== null) { ?>
                                <img src="<?= e($flag) ?>" class="localized-language-flag" alt="" aria-hidden="true">
                            <?php } ?>
                            <span aria-hidden="true"><?= e(strtoupper($language)) ?></span>
                        </span>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>

        <div class="localized-language-panels">
            <?php foreach ($languages as $language) {
                $translation = $translations[$language] ?? '';
                $isBaseLanguage = $language === $baseLanguage;
                ?>
                <div class="localized-language-panel"
                     id="<?= e($fieldId . '-' . $language . '-panel') ?>"
                     data-language="<?= e($language) ?>"
                     role="tabpanel"
                     aria-labelledby="<?= e($tabFieldId . '-' . $language . '-tab') ?>"
                     <?= $isBaseLanguage ? '' : 'hidden' ?>>
                    <?php renderLocalizedFieldInput(
                        $path,
                        $root,
                        $fieldId,
                        $language,
                        $translation,
                        $type,
                        $inputClass,
                        $required && $isBaseLanguage,
                        $list === null ? null : str_replace('{language}', $language, $list),
                        $disabled
                    ); ?>
                </div>
            <?php } ?>
        </div>
    </div>
    <?php
}

/**
 * Normalize the current language map. Plain strings are treated as base-language values.
 */
function localizedFieldValues($form, string $name, string $baseLanguage): array
{
    if ($form instanceof Traversable) {
        $form = iterator_to_array($form);
    }
    if (!is_array($form)) {
        return [$baseLanguage => ''];
    }

    $path = localizedFieldPath($name);
    $fieldName = array_pop($path);
    $container = $form;

    foreach ($path as $segment) {
        if ($container instanceof Traversable) {
            $container = iterator_to_array($container);
        }
        if (!is_array($container) || !array_key_exists($segment, $container)) {
            $container = [];
            break;
        }
        $container = $container[$segment];
    }

    if ($container instanceof Traversable) {
        $container = iterator_to_array($container);
    }
    if (!is_array($container)) {
        $container = [];
    }

    $value = $container[$fieldName] ?? null;
    if ($value instanceof Traversable) {
        $value = iterator_to_array($value);
    }
    if (is_array($value)) {
        return $value;
    }

    return [$baseLanguage => (string) ($value ?? '')];
}

/**
 * Convert a developer-friendly dot path into its individual form-name segments.
 */
function localizedFieldPath(string $name): array
{
    $path = explode('.', $name);
    if ($name === '' || in_array('', $path, true)) {
        throw new InvalidArgumentException('Localized field names must be non-empty dot paths.');
    }

    return $path;
}

/**
 * Build a PHP-compatible input name from a field path and its language.
 */
function localizedFieldInputName(array $path, ?string $root, string $language): string
{
    $segments = array_merge($path, [$language]);
    $root ??= '';

    if ($root === '') {
        $first = array_shift($segments);
        return $first . implode('', array_map(fn($segment) => '[' . $segment . ']', $segments));
    }

    return $root . implode('', array_map(fn($segment) => '[' . $segment . ']', $segments));
}

function localizedLanguageFlag(string $language): ?string
{
    $language = strtolower(explode('-', $language)[0]);
    $flag = match ($language) {
        'en' => 'gb',
        'ja' => 'jp',
        'uk' => 'ua',
        'da' => 'dk',
        default => $language,
    };
    $file = BASEPATH . '/img/flags/' . $flag . '.svg';

    return is_file($file) ? ROOTPATH . '/img/flags/' . $flag . '.svg' : null;
}

function localizedValueHasContent($value, string $type): bool
{
    $value = trim((string) ($value ?? ''));
    if ($value === '') return false;
    if ($type !== 'richtext') return true;

    $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], '', $value)));
    return trim(str_replace("\xc2\xa0", ' ', $text)) !== ''
        || preg_match('/<(img|video|iframe)\b/i', $value) === 1;
}

function renderLocalizedFieldInput(
    array $path,
    ?string $root,
    string $fieldId,
    string $language,
    $value,
    string $type,
    string $inputClass,
    bool $required,
    ?string $list = null,
    bool $disabled = false
): void {
    $id = $fieldId . '-' . $language;
    $inputName = localizedFieldInputName($path, $root, $language);

    if ($type === 'richtext') {
        $value = RichText::sanitize((string) $value); ?>
        <div class="localized-quill" id="<?= e($id) ?>-quill"><?= $value ?></div>
        <textarea name="<?= e($inputName) ?>"
                  id="<?= e($id) ?>"
                  class="d-none localized-value"
                  <?= $disabled ? 'disabled' : '' ?>
                  readonly><?= e($value) ?></textarea>
    <?php } elseif ($type === 'textarea') { ?>
        <textarea class="<?= e($inputClass) ?> localized-value" rows="4"
                  name="<?= e($inputName) ?>" id="<?= e($id) ?>"
                  <?= $disabled ? 'disabled' : '' ?> <?= $required ? 'required' : '' ?>><?= e($value) ?></textarea>
    <?php } else { ?>
        <input type="text"
               class="<?= e($inputClass) ?> localized-value"
               name="<?= e($inputName) ?>"
               id="<?= e($id) ?>"
               value="<?= e($value) ?>"
               <?= $list === null ? '' : 'list="' . e($list) . '"' ?>
               <?= $disabled ? 'disabled' : '' ?>
               <?= $required ? 'required' : '' ?>>
    <?php }
}


/** Preserve translation strings and normalize title markup like the ordinary title field. */
function normalizeLocalizedValues(array $values, bool $title = false, bool $richtext = true): array
{
    $translations = [];
    foreach ($values as $language => $value) {
        if (!preg_match('/^[a-z]{2}(?:-[A-Za-z]{2})?$/D', (string) $language) || !is_scalar($value)) continue;
        $value = trim((string) $value);
        if ($title) $value = trim(str_replace(['<p>', '</p>'], ' ', $value));
        if ($richtext) $value = RichText::sanitize($value);
        $translations[$language] = localizedValueHasContent($value, $richtext ? 'richtext' : 'text') ? $value : '';
    }
    return $translations;
}
