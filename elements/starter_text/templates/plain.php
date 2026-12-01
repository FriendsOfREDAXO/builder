<?php
$text = (string) ($elementData['text'] ?? '');

$sectionBg = (string) ($elementData['section_bg'] ?? '');
$sectionPadding = (string) ($elementData['section_padding'] ?? '');
$containerWidth = (string) ($elementData['container_width'] ?? 'uk-container');
$sectionLight = !empty($elementData['section_light']);
$enableSection = !isset($elementData['enable_section']) || !empty($elementData['enable_section']);
$enableContainer = !isset($elementData['enable_container']) || !empty($elementData['enable_container']);

$headline = trim((string) ($elementData['headline'] ?? ''));
$headlineLevel = in_array($elementData['headline_level'] ?? '', ['h2', 'h3', 'h4'], true) ? (string) $elementData['headline_level'] : 'h2';
$downloads = \FriendsOfREDAXO\Builder\Fields\BeMediaListField::files($elementData['downloads'] ?? '');
$media = \FriendsOfREDAXO\Builder\Fields\BeMediaListField::files($elementData['media'] ?? '');
$marginTop = ['uk-margin-top' => '20px', 'uk-margin-medium-top' => '40px', 'uk-margin-large-top' => '70px'][$elementData['margin_top'] ?? ''] ?? '';
$hasExtras = '' !== $headline || $downloads || $media;

// Ein Text nur mit Bild, Video oder Einbettung ist auch Inhalt
if (trim(strip_tags($text)) === '' && !$hasExtras && ('' === $marginTop || '' === trim($text)) && !preg_match('/<(img|iframe|video|audio|oembed|svg|script|hr)\b/i', $text)) {
    return;
}

$attachments = '';
if ($downloads || $media) {
    $fragment = new rex_fragment();
    $fragment->setVar('downloads', $downloads, false);
    $fragment->setVar('media', $media, false);
    $fragment->setVar('title', $headline, false);
    $fragment->setVar('framework', 'plain', false);
    $attachments = $fragment->parse('ycb_elements/attachments.php');
}

use FriendsOfREDAXO\Builder\Starter\StarterConfig;

$sectionStyle = StarterConfig::mapBg($sectionBg, 'plain');
$sectionStyle .= StarterConfig::mapPadding($sectionPadding, 'plain');
if ($sectionLight) {
    $sectionStyle .= 'color:#fff;';
}
$containerStyle = StarterConfig::mapContainer($containerWidth, 'plain');
?>
<?php if ($enableSection): ?>
<section<?= $sectionStyle !== '' ? ' style="' . rex_escape($sectionStyle) . '"' : '' ?>>
<?php endif; ?>
<?php if ($enableContainer): ?>
    <div style="<?= rex_escape($containerStyle) ?>">
<?php endif; ?>
        <div<?= '' !== $marginTop ? ' style="margin-top:' . $marginTop . '"' : '' ?>><?= '' !== $headline ? '<' . $headlineLevel . '>' . rex_escape($headline) . '</' . $headlineLevel . '>' : '' ?><?= $text ?><?= $attachments ?></div>
<?php if ($enableContainer): ?>
    </div>
<?php endif; ?>
<?php if ($enableSection): ?>
</section>
<?php endif; ?>
