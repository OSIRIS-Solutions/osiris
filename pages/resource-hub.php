<?php
require_once BASEPATH . '/php/RichText.php';

/**
 * Resource Hub page
 *
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 *
 * @link        /hub
 * @package     OSIRIS
 * @since       1.2.1
 *
 * @copyright   Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author      Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

$rh = DB::doc2Arr($Settings->get('resource-hub') ?? []);
$cards = DB::doc2Arr($rh['cards'] ?? []);
$imageMap = DB::doc2Arr($rh['image-map'] ?? []);
$backgroundImage = DB::doc2Arr($imageMap['image'] ?? []);
$placements = DB::doc2Arr($imageMap['placements'] ?? []);
$backgroundFile = (string) ($backgroundImage['file'] ?? '');
$hasImageMap = preg_match('#^resource-hub/[a-f0-9]{24}\.(jpg|png|webp)$#', $backgroundFile)
    && is_file(BASEPATH . '/uploads/' . $backgroundFile);

$localizedValue = static function ($value): string {
    $value = DB::doc2Arr($value ?? []);
    if (!is_array($value)) return trim((string) $value);

    $language = t('common.this_language');
    $fallback = $language === 'de' ? 'en' : 'de';
    $localized = trim((string) ($value[$language] ?? ''));
    return $localized !== '' ? $localized : trim((string) ($value[$fallback] ?? ''));
};

$description = trim(strip_tags($localizedValue($rh['description'] ?? [])));
$description = preg_replace('/\s+/u', ' ', $description) ?? $description;
$description = function_exists('mb_substr') ? mb_substr($description, 0, 200) : substr($description, 0, 200);

$resourceHubUrl = static function ($url): ?string {
    $url = trim((string) $url);
    if ($url === '') return null;
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) return ROOTPATH . $url;
    if (str_starts_with($url, '#')) return $url;

    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https', 'mailto'], true) ? $url : null;
};

// Both views use the same prepared data so localization and link validation stay in sync.
$displayCards = [];
foreach ($cards as $index => $rawCard) {
    $card = DB::doc2Arr($rawCard);
    $title = $localizedValue($card['title'] ?? []);
    $content = $localizedValue($card['content'] ?? []);
    if ($title === '' && trim(strip_tags($content)) === '') continue;

    $icon = trim((string) ($card['icon'] ?? ''));
    if (!preg_match('/^[a-z0-9-]+$/', $icon)) $icon = '';

    $validLinks = [];
    foreach (DB::doc2Arr($card['links'] ?? []) as $rawLink) {
        $link = DB::doc2Arr($rawLink);
        $linkTitle = $localizedValue($link['title'] ?? []);
        $url = $resourceHubUrl($link['url'] ?? '');
        if ($linkTitle === '' || $url === null) continue;

        $linkIcon = trim((string) ($link['icon'] ?? ''));
        if (!preg_match('/^[a-z0-9-]+$/', $linkIcon)) $linkIcon = '';
        $validLinks[] = ['title' => $linkTitle, 'url' => $url, 'icon' => $linkIcon];
    }

    $cardId = (string) ($card['id'] ?? 'resource-' . $index);
    $placement = DB::doc2Arr($placements[$cardId] ?? []);
    $x = isset($placement['x']) && is_numeric($placement['x']) ? (float) $placement['x'] : null;
    $y = isset($placement['y']) && is_numeric($placement['y']) ? (float) $placement['y'] : null;
    if ($x === null || $y === null || $x < 0 || $x > 100 || $y < 0 || $y > 100) {
        $x = null;
        $y = null;
    }

    $displayCards[] = [
        'id' => $cardId,
        'title' => $title,
        'content' => $content,
        'icon' => $icon,
        'links' => $validLinks,
        'x' => $x,
        'y' => $y,
    ];
}

$preferredView = (string) ($USER['resource_hub_view'] ?? 'cards');
$currentView = $hasImageMap && $preferredView === 'image-map' ? 'image-map' : 'cards';
$requestedCardId = trim((string) ($_GET['card'] ?? ''));
$targetCardId = '';
$targetCardHasPlacement = false;
foreach ($displayCards as $card) {
    if ($requestedCardId !== '' && hash_equals($card['id'], $requestedCardId)) {
        $targetCardId = $card['id'];
        $targetCardHasPlacement = $card['x'] !== null && $card['y'] !== null;
        break;
    }
}
// An unplaced card cannot be shown on the image map. Show its card without
// changing the user's saved preference.
if ($targetCardId !== '' && $currentView === 'image-map' && !$targetCardHasPlacement) {
    $currentView = 'cards';
}
$hubIcon = $Settings->resourceHubIcon();
$renderSearch = static function () { ?>
    <div id="resource-hub-search" class="resource-hub-search" role="search">
        <div class="input-group">
            <input id="resource-hub-query" type="search" class="form-control" autocomplete="off"
                aria-label="<?= e(t('common.search_resources')) ?>" placeholder="<?= e(t('common.search_resources')) ?>">
            <div class="input-group-append">
                <button type="button" class="btn d-none" id="resource-hub-clear-search"
                    aria-label="<?= e(t('common.clear_resource_search')) ?>"><i class="ph ph-x" aria-hidden="true"></i></button>
            </div>
        </div>
        <div id="resource-hub-search-status" class="resource-hub-search-status" role="status"></div>
    </div>
<?php };
?>

<style>
    /* hide top navbar here */
    .page-wrapper > .navbar-top { display: none; }
    .resource-hub-card-heading { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; }
    .resource-hub-home-prompt { display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; margin-bottom: 1.5rem; }
    .resource-hub-home-prompt-copy { min-width: 0; }
    .resource-hub-home-prompt-actions { display: flex; flex: 0 0 auto; flex-wrap: wrap; gap: .5rem; }
    .resource-hub-home-prompt-actions form { margin: 0; }
    .resource-hub-card-heading h1 { margin: 0; }
    .resource-hub-heading-actions { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: flex-end; gap: .75rem; }
    .resource-hub-search { width: 23rem; max-width: 100%; pointer-events: auto; }
    #resource-hub-card-search-slot, #resource-hub-map-search-slot { min-width: 0; max-width: 100%; }
    .resource-hub-search .form-control { background: var(--box-bg-color); }
    .resource-hub-search input::-webkit-search-cancel-button { display: none; }
    .resource-hub-search-status { font-size: 1.2rem; }
    .resource-hub-search-status:not(:empty) { margin-top: .5rem; }
    .resource-hub-heading-copy { min-width: 0; }
    .resource-hub-card-description { max-width: 60rem; margin: .4rem 0 0; color: var(--muted-color); line-height: 1.4; }
    #resource-hub-card-view > [class^="col"] { display: flex; }
    .resource-hub-card { display: flex; flex-direction: column; width: 100%; padding: 2rem; margin-bottom: 2rem; transition: border-color .2s ease, box-shadow .2s ease; }
    .resource-hub-card.is-targeted { border-color: var(--primary-color); box-shadow: 0 0 0 .3rem var(--primary-color-20), 0 .8rem 2.4rem rgba(0, 0, 0, .12); }
    .resource-hub-card-header { display: flex; align-items: center; gap: 1.25rem; margin-bottom: 1.5rem; }
    .resource-hub-card-icon { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 4.5rem; width: 4.5rem; height: 4.5rem; color: var(--primary-color); background: var(--primary-color-20); border-radius: 50%; font-size: 2.4rem; }
    .resource-hub-card-title { margin: 0; overflow-wrap: anywhere; }
    .resource-hub-card-content { flex-grow: 1; color: var(--text-color); }
    .resource-hub-card-content .rich-text-content > :first-child, .resource-hub-popover-content .rich-text-content > :first-child { margin-top: 0; }
    .resource-hub-card-content .rich-text-content > :last-child, .resource-hub-popover-content .rich-text-content > :last-child { margin-bottom: 0; }
    .resource-hub-card-links, .resource-hub-popover-links { display: flex; flex-direction: column; align-items: flex-start; gap: .75rem; padding-top: 1.5rem; margin-top: 1.5rem; border-top: var(--border-width) solid var(--border-color); }
    .resource-hub-card-links .btn, .resource-hub-popover-links .btn { width: 100%; white-space: normal; text-align: left; height: auto; line-height: 20px; padding: .25rem 1rem; }
    .resource-hub-card-links .btn i, .resource-hub-popover-links .btn i { margin-right: .5rem; color: var(--primary-color); }
    #resource-hub-image-view { position: relative; }
    .resource-hub-image-map-shell { width: 100%; overflow: auto; border-radius: var(--border-radius); }
    .resource-hub-image-map { position: relative; width: 100%; min-width: 40rem; overflow: hidden; line-height: 0; border-radius: var(--border-radius); }
    .resource-hub-image-map::after { content: ''; position: absolute; z-index: 1; inset: 0 0 auto; height: 11rem; pointer-events: none; background: linear-gradient(to bottom, rgba(0, 0, 0, .62), rgba(0, 0, 0, 0)); }
    .resource-hub-image-map > img { display: block; width: 100%; height: auto; }
    .resource-hub-image-heading { position: absolute; z-index: 4; top: 0; right: 0; left: 0; display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1.5rem; pointer-events: none; }
    .resource-hub-image-heading h1 { margin: 0; color: #fff; text-shadow: 0 1px 4px rgba(0, 0, 0, .65); line-height: 1.2; }
    .resource-hub-image-description { max-width: 52rem; margin: .5rem 0 0; color: rgba(255, 255, 255, .94); font-size: 1.3rem; line-height: 1.4; text-shadow: 0 1px 3px rgba(0, 0, 0, .7); }
    .resource-hub-image-heading .btn { flex-shrink: 0; pointer-events: auto; color: #222; background: rgba(255, 255, 255, .9); border-color: rgba(255, 255, 255, .7); box-shadow: 0 .15rem .6rem rgba(0, 0, 0, .22); backdrop-filter: blur(6px); }
    .resource-hub-image-heading .btn:hover, .resource-hub-image-heading .btn:focus { background: #fff; }
    .resource-hub-image-heading .resource-hub-search-status:not(:empty) { padding: .35rem .65rem; border-radius: var(--border-radius); background: var(--box-bg-color); }
    .resource-hub-hotspot { position: absolute; z-index: 2; width: 3.25rem; height: 3.25rem; padding: 0; display: grid; place-items: center; transform: translate(-50%, -50%); color: var(--primary-color); background: var(--box-bg-color); border: 2px solid var(--primary-color); border-radius: 50%; box-shadow: 0 .2rem .9rem rgba(0, 0, 0, .3); font-size: 1.55rem; line-height: 1; cursor: pointer; transition: transform .15s ease, color .15s ease, background .15s ease; }
    .resource-hub-hotspot-label { position: absolute; top: 50%; width: max-content; max-width: 18rem; padding: .7rem 1rem; overflow: hidden; color: var(--text-color); background: #ffffffa0; border: var(--border-width) solid var(--border-color); border-radius: var(--border-radius); box-shadow: 0 .15rem .6rem rgba(0, 0, 0, .2); font-size: 1.2rem; font-weight: 600; line-height: 1.2; text-align: left; text-overflow: ellipsis; white-space: nowrap; transform: translateY(-50%); transition: border-color .15s ease, box-shadow .15s ease; }
    .resource-hub-hotspot.label-right .resource-hub-hotspot-label { left: calc(100% + .5rem); }
    .resource-hub-hotspot.label-left .resource-hub-hotspot-label { right: calc(100% + .5rem); }
    .resource-hub-hotspot:hover, .resource-hub-hotspot:focus, .resource-hub-hotspot.active, .resource-hub-hotspot.is-targeted { z-index: 3; color: var(--box-bg-color); background: var(--primary-color); transform: translate(-50%, -50%) scale(1.12); }
    .resource-hub-hotspot:hover .resource-hub-hotspot-label, .resource-hub-hotspot:focus .resource-hub-hotspot-label, .resource-hub-hotspot.active .resource-hub-hotspot-label, .resource-hub-hotspot.is-targeted .resource-hub-hotspot-label { border-color: var(--primary-color); box-shadow: 0 .2rem .8rem rgba(0, 0, 0, .28); background: var(--box-bg-color); }
    .resource-hub-hotspot.is-search-match { z-index: 3; box-shadow: 0 0 0 .3rem var(--primary-color), 0 .2rem .9rem rgba(0, 0, 0, .3); }
    .resource-hub-hotspot.is-search-muted { z-index: 2; opacity: .25; pointer-events: none; }
    .resource-hub-hotspot.is-search-muted .resource-hub-hotspot-label { display: none; }
    .resource-hub-popover { width: 24rem; max-width: calc(100vw - 2rem); }
    .resource-hub-popover .popover-title { font-size: 1.2rem; }
    .resource-hub-popover-title { display: flex; align-items: center; gap: .5rem; }
    .resource-hub-popover-title i { color: var(--primary-color); font-size: 1.8rem !important; }
    .resource-hub-popover-content { line-height: 1.45; font-size: 1.2rem;}
    @media (max-width: 767px) {
        .resource-hub-home-prompt { align-items: flex-start; flex-direction: column; }
        .resource-hub-card-heading { align-items: flex-start; }
        .resource-hub-image-heading { position: static; flex-wrap: wrap; padding: 0 0 1rem; }
        .resource-hub-image-heading h1 { color: var(--text-color); text-shadow: none; font-size: 2rem; }
        .resource-hub-image-description { color: var(--muted-color); text-shadow: none; }
        .resource-hub-heading-actions { justify-content: flex-start; }
    }
</style>

<?php if (!isset($USER['home_screen']) || !in_array($USER['home_screen'], ['home', 'resource-hub'], true)) { ?>
    <div class="alert primary resource-hub-home-prompt">
        <div class="resource-hub-home-prompt-copy">
            <b><?= t('common.use_this_as_your_start_screen') ?></b><br>
            <span><?= t('common.would_you_like_to_open_this_page_whenever_you_start_osiris') ?></span>
        </div>
        <div class="resource-hub-home-prompt-actions">
            <form action="<?= ROOTPATH ?>/crud/users/set-preference" method="post">
                <input type="hidden" name="key" value="home_screen">
                <input type="hidden" name="value" value="resource-hub">
                <input type="hidden" name="redirect" value="<?= ROOTPATH ?>/hub">
                <button type="submit" class="btn small primary">
                    <i class="ph ph-house" aria-hidden="true"></i>
                    <?= t('common.use_as_start_screen') ?>
                </button>
            </form>
            <form action="<?= ROOTPATH ?>/crud/users/set-preference" method="post">
                <input type="hidden" name="key" value="home_screen">
                <input type="hidden" name="value" value="home">
                <input type="hidden" name="redirect" value="<?= ROOTPATH ?>/hub">
                <button type="submit" class="btn small">
                    <?= t('common.keep_osiris_home') ?>
                </button>
            </form>
        </div>
    </div>
<?php } ?>

<div id="resource-hub-card-heading" class="resource-hub-card-heading <?= $currentView === 'cards' ? '' : 'd-none' ?>">
    <div class="resource-hub-heading-copy">
        <h1><i class="ph-duotone ph-<?= e($hubIcon) ?>"></i> <?= $Settings->resourceHubLabel() ?></h1>
        <?php if ($description !== '') { ?>
            <p class="resource-hub-card-description"><?= e($description) ?></p>
        <?php } ?>
    </div>

    <?php if (!empty($displayCards)) { ?>
        <div class="resource-hub-heading-actions">
            <div id="resource-hub-card-search-slot"><?php if ($currentView === 'cards') $renderSearch(); ?></div>
            <?php if ($hasImageMap) { ?>
                <button type="button" class="btn small" data-resource-hub-view="image-map">
                    <i class="ph ph-image" aria-hidden="true"></i> <?= t('common.image_map') ?>
                </button>
            <?php } ?>
        </div>
    <?php } ?>
</div>

<?php if (empty($rh)) { ?>
    <div class="alert signal">
        <div class="title"><?= t('common.the_resource_hub_is_not_configured') ?></div>
        <?php if ($Settings->hasPermission('admin.see')) { ?>
            <?= t('common.please_configure_it_in_the_resource_hub_section_of_the_admin_panel') ?>
        <?php } else { ?>
            <?= t('common.please_contact_your_administrator_to_configure_the_resource_hub') ?>
        <?php } ?>
    </div>
<?php return;
} ?>

<?php if (empty($displayCards)) { ?>
    <div class="alert signal">
        <div class="title"><?= t('common.no_resources_available_yet') ?></div>
        <?php if ($Settings->hasPermission('admin.see')) { ?>
            <?= t('common.add_the_first_card_in_the_resource_hub_settings') ?>
            <a href="<?= ROOTPATH ?>/admin/resource-hub" class="btn small ml-10"><i class="ph ph-gear" aria-hidden="true"></i> <?= t('common.open_settings') ?></a>
        <?php } else { ?>
            <?= t('common.please_try_again_later') ?>
        <?php } ?>
    </div>
<?php } else { ?>
    <div id="resource-hub-card-view" class="row row-eq-spacing <?= $currentView === 'cards' ? '' : 'd-none' ?>">
        <?php foreach ($displayCards as $card) {
            $contentWithSpaces = preg_replace('/<(?:\/p|\/li|\/div|br)\b[^>]*>/i', ' ', $card['content']);
            $searchContent = html_entity_decode(strip_tags($contentWithSpaces), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $searchText = implode(' ', [$card['title'], $searchContent, ...array_column($card['links'], 'title')]);
        ?>
            <div class="col-md-6 col-xl-4" data-resource-search-text="<?= e($searchText) ?>">
                <article class="card resource-hub-card <?= $targetCardId === $card['id'] ? 'is-targeted' : '' ?>" id="resource-hub-card-<?= e($card['id']) ?>" data-resource-card-id="<?= e($card['id']) ?>">
                    <header class="resource-hub-card-header">
                        <?php if ($card['icon'] !== '') { ?><span class="resource-hub-card-icon"><i class="ph ph-<?= e($card['icon']) ?>" aria-hidden="true"></i></span><?php } ?>
                        <?php if ($card['title'] !== '') { ?><h2 class="resource-hub-card-title"><?= e($card['title']) ?></h2><?php } ?>
                    </header>

                    <div class="resource-hub-card-content"><?= RichText::render($card['content'], shorten: true) ?></div>

                    <?php if (!empty($card['links'])) { ?>
                        <footer class="resource-hub-card-links">
                            <?php foreach ($card['links'] as $link) { ?>
                                <a href="<?= e($link['url']) ?>" class="btn">
                                    <?php if ($link['icon'] !== '') { ?><i class="ph ph-<?= e($link['icon']) ?>" aria-hidden="true"></i><?php } ?>
                                    <?= e($link['title']) ?>
                                </a>
                            <?php } ?>
                        </footer>
                    <?php } ?>
                </article>
            </div>
        <?php } ?>
    </div>

    <?php if ($hasImageMap) { ?>
        <div id="resource-hub-image-view" class="<?= $currentView === 'image-map' ? '' : 'd-none' ?>">
            <div class="resource-hub-image-heading">
                <div class="resource-hub-heading-copy">
                    <h1><i class="ph-duotone ph-<?= e($hubIcon) ?>"></i> <?= $Settings->resourceHubLabel() ?></h1>
                    <?php if ($description !== '') { ?>
                        <p class="resource-hub-image-description"><?= e($description) ?></p>
                    <?php } ?>
                </div>
                <div class="resource-hub-heading-actions">
                    <div id="resource-hub-map-search-slot"><?php if ($currentView === 'image-map') $renderSearch(); ?></div>
                    <button type="button" class="btn small" data-resource-hub-view="cards">
                        <i class="ph ph-squares-four" aria-hidden="true"></i> <?= t('common.cards') ?>
                    </button>
                </div>
            </div>
            <div class="resource-hub-image-map-shell">
                <div class="resource-hub-image-map" id="resource-hub-image-map">
                    <img src="<?= ROOTPATH ?>/uploads/<?= e($backgroundFile) ?>?v=<?= strtotime((string) ($backgroundImage['uploaded'] ?? 'now')) ?>" alt="<?= t('common.resource_hub_image_map') ?>"
                        <?php if (!empty($backgroundImage['width']) && !empty($backgroundImage['height'])) { ?>
                            width="<?= (int) $backgroundImage['width'] ?>" height="<?= (int) $backgroundImage['height'] ?>"
                        <?php } ?>>

                    <?php foreach ($displayCards as $index => $card) {
                        if ($card['x'] === null || $card['y'] === null) continue;
                        $markerIcon = $card['icon'] !== '' ? $card['icon'] : 'map-pin';
                        $labelSide = $card['x'] > 65 ? 'label-left' : 'label-right';
                    ?>
                        <button type="button" class="resource-hub-hotspot <?= $labelSide ?> <?= $targetCardId === $card['id'] ? 'is-targeted' : '' ?>" style="left: <?= number_format($card['x'], 2, '.', '') ?>%; top: <?= number_format($card['y'], 2, '.', '') ?>%;" data-popover-id="resource-hub-popover-<?= $index ?>" data-resource-card-id="<?= e($card['id']) ?>" aria-label="<?= e($card['title'] !== '' ? $card['title'] : t('common.open_resource')) ?>">
                            <i class="ph ph-<?= e($markerIcon) ?>" aria-hidden="true"></i>
                            <?php if ($card['title'] !== '') { ?>
                                <span class="resource-hub-hotspot-label"><?= e($card['title']) ?></span>
                            <?php } ?>
                        </button>
                    <?php } ?>
                </div>
            </div>

            <?php foreach ($displayCards as $index => $card) {
                if ($card['x'] === null || $card['y'] === null) continue;
                $markerIcon = $card['icon'] !== '' ? $card['icon'] : 'map-pin';
            ?>
                <template id="resource-hub-popover-<?= $index ?>">
                    <div class="resource-hub-popover-data">
                        <div class="resource-hub-popover-heading">
                            <span class="resource-hub-popover-title"><i class="ph ph-<?= e($markerIcon) ?>" aria-hidden="true"></i><span><?= e($card['title']) ?></span></span>
                        </div>
                        <div class="resource-hub-popover-body">
                            <div class="resource-hub-popover-content"><?= RichText::render($card['content']) ?></div>
                            <?php if (!empty($card['links'])) { ?>
                                <div class="resource-hub-popover-links">
                                    <?php foreach ($card['links'] as $link) { ?>
                                        <a href="<?= e($link['url']) ?>" class="btn small">
                                            <?php if ($link['icon'] !== '') { ?><i class="ph ph-<?= e($link['icon']) ?>" aria-hidden="true"></i><?php } ?>
                                            <?= e($link['title']) ?>
                                        </a>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </template>
            <?php } ?>
        </div>
    <?php } ?>
<?php } ?>

<?php if (!empty($displayCards)) { ?>
    <?php if ($hasImageMap) { ?><script src="<?= ROOTPATH ?>/js/popover.js"></script><?php } ?>
    <script>
        (function() {
            const viewButtons = document.querySelectorAll('[data-resource-hub-view]');
            const cardHeading = document.getElementById('resource-hub-card-heading');
            const cardView = document.getElementById('resource-hub-card-view');
            const imageView = document.getElementById('resource-hub-image-view');
            const hotspots = $('.resource-hub-hotspot');
            const search = document.getElementById('resource-hub-search');
            const query = document.getElementById('resource-hub-query');
            const clearSearch = document.getElementById('resource-hub-clear-search');
            const status = document.getElementById('resource-hub-search-status');
            const normalize = value => value.toLocaleLowerCase().normalize('NFD')
                .replace(/\p{M}/gu, '').replaceAll('ß', 'ss');
            const cards = Array.from(cardView.querySelectorAll('[data-resource-search-text]'), column => ({
                column,
                id: column.firstElementChild.dataset.resourceCardId,
                text: normalize(column.dataset.resourceSearchText)
            }));
            const searchMessages = <?= json_encode([
                'none' => t('common.no_matching_resources'),
                'one' => t('common.one_matching_resource'),
                'many' => t('common.matching_resources_count'),
                'unplaced' => t('common.resource_matches_in_card_view'),
            ], JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
            let currentView = <?= json_encode($currentView) ?>;
            const targetCard = cardView.querySelector('.resource-hub-card.is-targeted');
            let openTimer;

            if (hotspots.length) {
                hotspots.popover({
                    placement: 'auto top',
                    container: 'body',
                    trigger: 'click',
                    html: true,
                    template: '<div class="popover resource-hub-popover" role="dialog"><div class="arrow"></div><h3 class="popover-title"></h3><div class="popover-content"></div></div>',
                    title: function() {
                        const template = document.getElementById(this.dataset.popoverId);
                        return template ? template.content.querySelector('.resource-hub-popover-heading').innerHTML : '';
                    },
                    content: function() {
                        const template = document.getElementById(this.dataset.popoverId);
                        return template ? template.content.querySelector('.resource-hub-popover-body').innerHTML : '';
                    }
                });

                hotspots.on('click', function(event) {
                    event.stopPropagation();
                    clearTimeout(openTimer);
                    hotspots.not(this).filter('.active').popover('hide').removeClass('active');
                    $(this).toggleClass('active');
                });

                $(document).on('click.resourceHubPopover', function(event) {
                    if ($(event.target).closest('.resource-hub-hotspot, .resource-hub-popover, #resource-hub-search, [data-resource-hub-view]').length) return;
                    closePopovers();
                });
            }

            function closePopovers() {
                clearTimeout(openTimer);
                if (hotspots.length) hotspots.filter('.active').popover('hide').removeClass('active');
            }

            function filterResources() {
                closePopovers();
                const terms = normalize(query.value).trim().split(/\s+/).filter(Boolean);
                const searching = terms.length > 0;
                const matches = new Set();
                for (const card of cards) {
                    const match = terms.every(term => card.text.includes(term));
                    card.column.classList.toggle('d-none', !match);
                    if (match) matches.add(card.id);
                }

                const mapMatches = hotspots.filter(function() {
                    const match = matches.has(this.dataset.resourceCardId);
                    this.classList.toggle('is-search-match', searching && match);
                    this.classList.toggle('is-search-muted', !match);
                    this.disabled = !match;
                    return match;
                });
                clearSearch.classList.toggle('d-none', query.value === '');
                const count = matches.size;
                let message = '';
                if (searching) {
                    message = count === 0 ? searchMessages.none : count === 1
                        ? searchMessages.one : searchMessages.many.replace('{{count}}', count);
                    if (currentView === 'image-map' && count > mapMatches.length) {
                        message += ' ' + searchMessages.unplaced;
                    }
                }
                status.textContent = message;

                if (searching && currentView === 'image-map' && count === 1 && mapMatches.length === 1) {
                    openTimer = setTimeout(function() {
                        const hotspot = mapMatches[0];
                        const shell = hotspot.closest('.resource-hub-image-map-shell');
                        shell.scrollLeft = hotspot.offsetLeft - shell.clientWidth / 2;
                        mapMatches.popover('show').addClass('active');
                    }, 300);
                }
            }

            query.addEventListener('input', filterResources);
            clearSearch.addEventListener('click', function() {
                query.value = '';
                query.focus();
                filterResources();
            });
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') closePopovers();
            });

            function savePreference(view) {
                const body = new URLSearchParams({ key: 'resource_hub_view', value: view });
                fetch(<?= json_encode(ROOTPATH . '/crud/users/set-preference') ?>, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body.toString(),
                    credentials: 'same-origin'
                }).catch(function(error) {
                    console.warn('Resource Hub preference could not be saved.', error);
                });
            }

            function revealTarget() {
                if (!targetCard || query.value.trim() !== '') return;

                if (currentView === 'image-map') {
                    const targetHotspot = hotspots.filter(function() {
                        return this.dataset.resourceCardId === targetCard.dataset.resourceCardId;
                    }).first();
                    if (!targetHotspot.length) return;
                    targetHotspot.get(0).scrollIntoView({ block: 'center', inline: 'center' });
                    targetHotspot.popover('show').addClass('active is-targeted');
                    return;
                }

                targetCard.scrollIntoView({ block: 'center' });
            }

            function setResourceHubView(view) {
                if (view !== 'cards' && view !== 'image-map') return;
                cardHeading.classList.toggle('d-none', view !== 'cards');
                cardView.classList.toggle('d-none', view !== 'cards');
                imageView.classList.toggle('d-none', view !== 'image-map');
                if (view !== currentView) {
                    currentView = view;
                    savePreference(view);
                }
                const searchSlot = view === 'cards' ? 'resource-hub-card-search-slot' : 'resource-hub-map-search-slot';
                document.getElementById(searchSlot).append(search);
                filterResources();
                const visibleHeading = view === 'cards' ? cardHeading : imageView;
                visibleHeading.querySelector('[data-resource-hub-view]').focus({ preventScroll: true });
                requestAnimationFrame(revealTarget);
            }

            viewButtons.forEach(function(button) {
                button.addEventListener('click', function() {
                    setResourceHubView(button.dataset.resourceHubView);
                });
            });

            filterResources();
            requestAnimationFrame(revealTarget);
        })();
    </script>
<?php } ?>
