<?php

/**
 * Page for admin dashboard for general settings
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link /admin/general
 *
 * @package OSIRIS
 * @since 1.1.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */
$lang = $lang ?? 'en';
require_once BASEPATH . '/php/LanguageOverrides.php';

$repository = new LanguageOverrides($osiris, BASEPATH . '/lang');
$catalogue = $repository->catalogue($lang);
$overrides = $repository->all($lang);
$_SESSION['language_override_csrf'] ??= bin2hex(random_bytes(32));
$csrfToken = (string) $_SESSION['language_override_csrf'];

$baseUrl = ROOTPATH . '/admin/language-override/' . $lang;
$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$mode = ($_GET['mode'] ?? '') === 'key' ? 'key' : 'text';
$onlyOverrides = ($_GET['only_overrides'] ?? '') === '1';
$selectedKey = is_string($_GET['key'] ?? null) ? $_GET['key'] : '';
$entries = array_filter(
    array_unique(array_merge(array_keys($catalogue), array_keys($overrides))),
    fn(string $key): bool => isset($overrides[$key]) || !empty($catalogue[$key]['editable'])
);
if (!in_array($selectedKey, $entries, true)) $selectedKey = '';
natcasesort($entries);

$currentText = static function (string $key) use ($overrides, $Translations, $lang): string {
    if (isset($overrides[$key])) return (string) $overrides[$key]['value'];
    return $Translations->resolve($key, $lang, OSIRIS_BASE_LANGUAGE);
};

$results = array_values(array_filter($entries, static function (string $key) use ($onlyOverrides, $overrides, $query, $mode, $catalogue, $currentText): bool {
    if ($onlyOverrides && !isset($overrides[$key])) return false;
    if ($query === '') return true;
    if ($mode === 'key') return mb_stripos($key, $query) !== false;

    $current = $currentText($key);
    return ($current !== $key && mb_stripos($current, $query) !== false)
        || mb_stripos($catalogue[$key]['source'] ?? '', $query) !== false
        || mb_stripos($catalogue[$key]['default'] ?? '', $query) !== false;
}));

$pageSize = 20;
$pageCount = max(1, (int) ceil(count($results) / $pageSize));
$page = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT) ?: 1;
$page = max(1, min($pageCount, $page));
$searchParams = ['q' => $query, 'mode' => $mode, 'only_overrides' => $onlyOverrides ? '1' : '0', 'page' => $page];
$searchUrl = static fn(array $params): string => $baseUrl . '?' . http_build_query(array_replace($searchParams, $params));
$pageResults = array_slice($results, ($page - 1) * $pageSize, $pageSize);

$draftValue = null;
$draft = $_SESSION['language_override_draft'] ?? null;
if ($draft !== null && $draft['language'] === $lang && $draft['key'] === $selectedKey) {
    $draftValue = $draft['value'];
    unset($_SESSION['language_override_draft']);
}
$renderEditor = static function (string $selectedKey, ?string $draftValue = null) use ($catalogue, $overrides, $Translations, $lang, $csrfToken, $searchParams, $currentText): void {
    $entry = $catalogue[$selectedKey] ?? null;
    $hasOverride = isset($overrides[$selectedKey]);
    $originalValue = $currentText($selectedKey);
    $editorValue = $draftValue ?? $originalValue;
?>

    <form action="<?= ROOTPATH ?>/crud/admin/language-override/<?= e($lang) ?>" method="post" class="box padded" id="language-override-edit">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="key" value="<?= e($selectedKey) ?>">
        <?php foreach ($searchParams as $name => $value) { ?>
            <input type="hidden" name="search[<?= e($name) ?>]" value="<?= e($value) ?>">
        <?php } ?>

        <?php if (!empty($entry['editable'])) { ?>
            <?php if ($hasOverride) { ?>
                <div class="mb-15">
                    <div class="font-weight-bold"><?= t('admin.standard_translation') ?></div>
                    <div><?= e($Translations->resolve($selectedKey, $lang, OSIRIS_BASE_LANGUAGE, useOverride: false)) ?></div>
                </div>
            <?php } ?>
            <div class="form-group">
                <label for="language-override-value" class="font-weight-bold"><?= t('admin.language_override_value') ?></label>
                <textarea class="form-control w-full" id="language-override-value" name="value"
                    data-original="<?= e($originalValue) ?>"
                    rows="6" maxlength="5000" required><?= "\n" . e($editorValue) ?></textarea>
                <?php if (!empty($entry['placeholders'])) { ?>
                    <small class="text-muted"><?= t('admin.required_placeholders') ?>: <?= e(implode(', ', $entry['placeholders'])) ?></small>
                <?php } ?>
            </div>
        <?php } else { ?>
            <p><?= t('admin.language_key_no_longer_available') ?></p>
            <p><?= e($editorValue) ?></p>
        <?php } ?>

        <details class="mb-20 language-override-result">
            <summary><?= t('admin.language_key') ?> <code><?= e($selectedKey) ?></code></summary>
            <?php if ($entry !== null && $lang !== 'en') { ?>
                <p class="mt-10"><span class="font-weight-bold"><?= t('common.english') ?>:</span> <?= e($entry['source']) ?></p>
            <?php } ?>
        </details>

        <div class="d-flex flex-wrap gap-10">
            <?php if (!empty($entry['editable'])) { ?>
                <button class="btn success" type="submit" id="language-override-save">
                    <i class="ph ph-floppy-disk" aria-hidden="true"></i>
                    <?= t('common.save_changes') ?>
                </button>
            <?php } ?>
            <?php if ($hasOverride) { ?>
                <button class="btn" type="submit" name="delete" value="<?= e($selectedKey) ?>" formnovalidate>
                    <i class="ph ph-arrow-counter-clockwise" aria-hidden="true"></i>
                    <?= t('admin.reset_to_default') ?>
                </button>
            <?php } ?>
        </div>
    </form>

<?php
};
?>

<style>
    .language-override-page {
        max-width: 1200px;
    }

    .language-override-results {
        list-style: none;
        padding: 0;
    }

    .language-override-result {
        overflow-wrap: anywhere;
    }

    .language-override-preview {
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        overflow: hidden;
    }
</style>

<div class="container language-override-page">

    <h1>
        <i class="ph-duotone ph-translate" aria-hidden="true"></i>
        <?= e(t('common.lang_' . $lang)) ?>
    </h1>
    <h2 class="subtitle"><?= t('admin.language_override') ?></h2>
    <p class="text-muted"><?= t('admin.language_override_description') ?></p>

    <form action="<?= e($baseUrl) ?>" method="get" class="box padded mb-20">
        <input type="hidden" name="key" id="language-override-search-key" value="<?= e($selectedKey) ?>">
        <div class="d-flex flex-wrap align-items-end gap-10">
            <div class="flex-grow-1">
                <label for="language-override-search"><?= t('common.search') ?></label>
                <input type="search" name="q" id="language-override-search" class="form-control" value="<?= e($query) ?>">
            </div>
            <div>
                <label class="sr-only" for="language-override-search-mode"><?= t('common.search') ?></label>
                <select id="language-override-search-mode" name="mode" class="form-control">
                    <option value="text" <?= $mode === 'text' ? 'selected' : '' ?>><?= t('admin.language_override_search_by_text') ?></option>
                    <option value="key" <?= $mode === 'key' ? 'selected' : '' ?>><?= t('admin.language_override_search_by_key') ?></option>
                </select>
            </div>
            <button type="submit" class="btn primary">
                <i class="ph ph-magnifying-glass" aria-hidden="true"></i>
                <?= t('action.search') ?>
            </button>
        </div>
        <div class="custom-checkbox mt-10">
            <input type="checkbox" name="only_overrides" value="1" id="language-override-only-custom" <?= $onlyOverrides ? 'checked' : '' ?>>
            <label for="language-override-only-custom"><?= t('admin.language_override_only_custom') ?></label>
        </div>
    </form>

    <div class="row row-eq-spacing">
        <div class="col-md-4">
            <p class="text-muted mb-10"><?= e(t('admin.language_override_result_count', ['count' => count($results)])) ?></p>

            <?php if (!$results) { ?>
                <p><?= t('admin.language_override_no_matches') ?></p>
            <?php } ?>

            <ul class="language-override-results m-0" id="language-override-results">
                <?php foreach ($pageResults as $index => $key) { ?>
                    <li class="mb-5">
                        <a class="d-block box m-0 p-10 language-override-result <?= $key === $selectedKey ? 'border-primary' : '' ?>"
                            href="<?= e($searchUrl(['key' => $key])) ?>#language-override-editor"
                            data-editor-template="language-override-entry-<?= $index ?>"
                            <?= $key === $selectedKey ? 'aria-current="true"' : '' ?>>
                            <span class="language-override-preview"><?= e($currentText($key)) ?></span>
                            <code class="text-muted"><?= e($key) ?></code>
                            <?php if (isset($overrides[$key])) { ?>
                                <small class="badge"><?= t('admin.language_override_customized') ?></small>
                            <?php } ?>
                        </a>
                    </li>
                <?php } ?>
            </ul>

            <?php if ($pageCount > 1) { ?>
                <nav class="d-flex flex-wrap align-items-center gap-10 mt-10" aria-label="<?= e(t('common.search')) ?>">
                    <?php if ($page > 1) { ?>
                        <a class="btn small" href="<?= e($searchUrl(['page' => $page - 1, 'key' => $selectedKey])) ?>"><?= t('navigation.previous') ?></a>
                    <?php } ?>
                    <span><?= $page ?> / <?= $pageCount ?></span>
                    <?php if ($page < $pageCount) { ?>
                        <a class="btn small" href="<?= e($searchUrl(['page' => $page + 1, 'key' => $selectedKey])) ?>"><?= t('navigation.next') ?></a>
                    <?php } ?>
                </nav>
            <?php } ?>
        </div>

        <div class="col-md-8" id="language-override-editor" tabindex="-1"
            data-discard-message="<?= e(t('admin.language_override_discard_changes')) ?>">
            <?php if ($selectedKey === '') { ?>
                <div class="box padded text-muted"><?= t('admin.language_override_select_text') ?></div>
            <?php } else { ?>
                <?php $renderEditor($selectedKey, $draftValue); ?>
            <?php } ?>
        </div>
    </div>
</div>

<?php foreach ($pageResults as $index => $key) { ?>
    <template id="language-override-entry-<?= $index ?>">
        <?php $renderEditor($key); ?>
    </template>
<?php } ?>

<script>
    (() => {
        const editor = document.getElementById('language-override-editor');
        const results = document.getElementById('language-override-results');
        const searchKey = document.getElementById('language-override-search-key');

        let submitting = false;
        const isDirty = () => {
            const input = editor.querySelector('textarea[name="value"]');
            return input !== null && input.value.trim() !== input.dataset.original.trim();
        };
        const updateSave = () => {
            const save = editor.querySelector('#language-override-save');
            if (save) save.disabled = !isDirty();
        };
        editor.addEventListener('input', updateSave);
        editor.addEventListener('submit', () => {
            submitting = true;
        });
        window.addEventListener('beforeunload', event => {
            if (!submitting && isDirty()) {
                event.preventDefault();
                event.returnValue = '';
            }
        });

        results.addEventListener('click', event => {
            const link = event.target.closest('a[data-editor-template]');
            if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

            const template = document.getElementById(link.dataset.editorTemplate);
            if (!template?.content) return;
            event.preventDefault();
            if (link.hasAttribute('aria-current') || (isDirty() && !window.confirm(editor.dataset.discardMessage))) return;

            editor.replaceChildren(template.content.cloneNode(true));
            const previous = results.querySelector('[aria-current]');
            if (previous) {
                previous.removeAttribute('aria-current');
                previous.classList.remove('border-primary');
            }
            link.setAttribute('aria-current', 'true');
            link.classList.add('border-primary');
            searchKey.value = editor.querySelector('input[name="key"]').value;
            window.history.replaceState(window.history.state, '', link.href);
            updateSave();

            if (event.detail === 0 || window.matchMedia('(max-width: 767px)').matches) {
                editor.focus({
                    preventScroll: true
                });
                editor.scrollIntoView({
                    block: 'nearest'
                });
            }
        });
        updateSave();
    })();
</script>