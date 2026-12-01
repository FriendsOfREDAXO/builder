<?php
$text = (string) ($elementData['text'] ?? '');

$sectionBg = (string) ($elementData['section_bg'] ?? '');
$sectionBgImage = (string) ($elementData['section_bg_image'] ?? '');
$sectionPadding = (string) ($elementData['section_padding'] ?? '');
$containerWidth = (string) ($elementData['container_width'] ?? 'uk-container');
$sectionLight = !empty($elementData['section_light']);
$enableSection = !isset($elementData['enable_section']) || !empty($elementData['enable_section']);
$enableContainer = !isset($elementData['enable_container']) || !empty($elementData['enable_container']);

$headline = trim((string) ($elementData['headline'] ?? ''));
$headlineLevel = in_array($elementData['headline_level'] ?? '', ['h2', 'h3', 'h4'], true) ? (string) $elementData['headline_level'] : 'h2';
$downloads = \FriendsOfREDAXO\Builder\Fields\BeMediaListField::files($elementData['downloads'] ?? '');
$media = \FriendsOfREDAXO\Builder\Fields\BeMediaListField::files($elementData['media'] ?? '');
$marginTop = in_array($elementData['margin_top'] ?? '', ['uk-margin-top', 'uk-margin-medium-top', 'uk-margin-large-top'], true) ? (string) $elementData['margin_top'] : '';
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
    $attachments = $fragment->parse('ycb_elements/attachments.php');
}

$wrapper = new rex_fragment();
$wrapper->setVar('enable_section', $enableSection, false);
$wrapper->setVar('enable_container', $enableContainer, false);
$wrapper->setVar('section_bg', $sectionBg, false);
$wrapper->setVar('section_bg_image', $sectionBgImage, false);
$wrapper->setVar('section_padding', $sectionPadding, false);
$wrapper->setVar('container_width', $containerWidth, false);
$wrapper->setVar('section_light', $sectionLight, false);

$wrapperClose = new rex_fragment();
$wrapperClose->setVar('mode', 'close', false);
$wrapperClose->setVar('enable_section', $enableSection, false);
$wrapperClose->setVar('enable_container', $enableContainer, false);
$wrapperClose->setVar('section_bg_image', $sectionBgImage, false);
$wrapperClose->setVar('container_width', $containerWidth, false);
?>
<?= $wrapper->parse('ycb_elements/wrapper.php') ?>
        <?php if ($hasExtras || '' !== $marginTop): ?>
            <div class="uk-panel uk-width-1-1<?= '' !== $marginTop ? ' ' . $marginTop : '' ?>"><?= '' !== $headline ? '<' . $headlineLevel . '>' . rex_escape($headline) . '</' . $headlineLevel . '>' : '' ?><?= $text ?><?= $attachments ?></div>
        <?php elseif ($text !== ''): ?>
            <div><?= $text ?></div>
        <?php endif; ?>
<?= $wrapperClose->parse('ycb_elements/wrapper.php') ?>
