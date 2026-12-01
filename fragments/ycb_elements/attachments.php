<?php

/**
 * Downloads, Videos und Bilder eines Eintrags. Im Projekt überschreibbar (gleicher Fragment-Pfad).
 * Vars: downloads (list<string>), media (list<string>), title (string), framework (uikit|plain)
 *
 * @var rex_fragment $this
 */

use FriendsOfREDAXO\Builder\MediaAltResolver;

$downloads = (array) $this->getVar('downloads', [], false);
$media = (array) $this->getVar('media', [], false);
$title = (string) $this->getVar('title', '', false);
$isVideo = static fn (string $file): bool => in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['mp4', 'webm', 'ogv', 'mov', 'm4v'], true);
$plain = 'plain' === (string) $this->getVar('framework', 'uikit', false);
$images = array_values(array_filter($media, static fn (string $f): bool => !$isVideo($f)));
?>
<?php if ($plain): ?>
<?php if ($downloads): ?>
<ul>
    <?php foreach ($downloads as $file): $item = rex_media::get($file); if (!$item) { continue; } ?>
    <li><a href="<?= rex_escape(rex_url::media($file)) ?>"><?= rex_escape($item->getTitle() ?: $file) ?> (<?= rex_escape(strtoupper($item->getExtension()) . ', ' . $item->getFormattedSize()) ?>)</a></li>
    <?php endforeach ?>
</ul>
<?php endif ?>
<?php foreach ($media as $file): ?>
    <?php if ($isVideo($file)): ?>
<p><video controls preload="metadata" style="max-width:100%" src="<?= rex_escape(rex_url::media($file)) ?>"></video></p>
    <?php else: ?>
<p><img src="<?= rex_escape(rex_media_manager::getUrl(\FriendsOfREDAXO\Builder\Config\MediaTypeRegistry::buildVirtualType('starter_cards_original', 800), $file)) ?>" alt="<?= rex_escape(MediaAltResolver::resolve($file, '', $title)) ?>" style="max-width:100%;height:auto" loading="lazy"></p>
    <?php endif ?>
<?php endforeach ?>
<?php return; endif ?>
<?php if ($downloads): ?>
<div class="klxm-downloads uk-margin">
    <div class="uk-child-width-1-2@m uk-grid-small" uk-grid>
    <?php foreach ($downloads as $file): $item = rex_media::get($file); if (!$item) { continue; } $name = $item->getTitle() ?: $file; $meta = strtoupper($item->getExtension()) . ', ' . $item->getFormattedSize(); ?>
        <div>
            <a class="uk-link-reset uk-card uk-card-default uk-card-body uk-padding-small uk-display-block" href="<?= rex_escape(rex_url::media($file)) ?>" aria-label="<?= rex_escape($name . ' (' . $meta . ')') ?>">
                <span class="uk-flex uk-flex-middle"><span uk-icon="icon: file-text; ratio: 1.3" class="uk-margin-small-right" aria-hidden="true"></span>
                <span><?= rex_escape($name) ?><span class="uk-display-block uk-text-meta"><?= rex_escape($meta) ?></span></span></span>
            </a>
        </div>
    <?php endforeach ?>
    </div>
</div>
<?php endif ?>
<?php foreach (array_filter($media, $isVideo) as $file): $item = rex_media::get($file); ?>
<div class="uk-margin"><video controls preload="metadata" class="uk-width-1-1" src="<?= rex_escape(rex_url::media($file)) ?>"<?= $item && $item->getTitle() ? ' aria-label="' . rex_escape($item->getTitle()) . '"' : '' ?>></video></div>
<?php endforeach ?>
<?php if ($images): ?>
<div class="<?= 1 === count($images) ? 'uk-child-width-1-1' : 'uk-child-width-1-2@s uk-child-width-1-3@m' ?>" uk-grid="masonry: true" uk-lightbox="animation: slide">
    <?php foreach ($images as $file): $alt = MediaAltResolver::resolve($file, '', $title); $caption = rex_media::get($file)?->getTitle() ?? ''; ?>
    <div><a href="<?= rex_escape(rex_url::media($file)) ?>"<?= '' !== $caption ? ' data-caption="' . rex_escape($caption) . '"' : '' ?>><img src="<?= rex_escape(rex_media_manager::getUrl(\FriendsOfREDAXO\Builder\Config\MediaTypeRegistry::buildVirtualType('starter_cards_original', 800), $file)) ?>" alt="<?= rex_escape($alt) ?>" loading="lazy"></a></div>
    <?php endforeach ?>
</div>
<?php endif ?>
