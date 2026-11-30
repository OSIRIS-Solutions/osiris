<?php
// Run with: php tests/rich-text.php (no database required).
require dirname(__DIR__) . '/php/RichText.php';
function t($key) { return ['common.show_more' => 'Show more', 'common.show_less' => 'Show less'][$key]; }
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); }

$html = '<h2>Grüße</h2><p><strong>Bold</strong><em>Italic</em><u>Underline</u><s>Strike</s><sub>2</sub><sup>3</sup><br></p>' .
    '<ol><li data-list="bullet" class="ql-indent-1"><span class="ql-ui" contenteditable="false"></span>Item</li></ol>' .
    '<blockquote>Quote</blockquote><pre class="ql-syntax">Code &lt;script&gt;</pre>' .
    '<p class="ql-align-center ql-direction-rtl"><span class="ql-font-serif ql-size-large" style="color: #ff0000; background-color: rgb(0, 0, 0)">Color</span></p>';
$safe = RichText::sanitize($html);
check(str_contains($safe, '<strong>Bold</strong>') && str_contains($safe, '<h2>Grüße</h2>') && str_contains($safe, '<sup>3</sup>'), 'Keep the editor formatting and Unicode.');
check(str_contains($safe, 'data-list="bullet"') && str_contains($safe, 'ql-indent-1') && !str_contains($safe, 'ql-ui'), 'Keep list semantics without editing controls.');
check(str_contains($safe, 'ql-align-center') && str_contains($safe, 'background-color: rgb(0, 0, 0)'), 'Keep approved Quill classes and colors.');
check(RichText::sanitize($safe) === $safe, 'Sanitizing twice produces the same result.');
$unsafe = '<p onclick="attack()" id="outside" class="btn ql-align-center" style="position:fixed; background-image:url(javascript:attack());color:red">Text</p>' .
    '<script>attack()</script><style>body{display:none}</style><link rel="stylesheet" href="evil"><svg onload="attack()"><text>SVG</text></svg>' .
    '<iframe src="evil">Frame</iframe><object data="evil">Object</object><form><input autofocus onfocus="attack()"></form>' .
    '<a href="java&#115;cript:attack()" onmouseover="attack()">Bad link</a><a href="data:text/html,attack">Data</a>' .
    '<img src="data:image/svg+xml;base64,PHN2Zz4=" onload="attack()"><img src="file:///etc/passwd">';
$safe = RichText::sanitize($unsafe);
foreach (['onclick', 'onload', 'onmouseover', 'onfocus', '<script', '<style', '<link', '<svg', '<iframe', '<object', '<form', '<input', 'position:', 'background-image:', 'href=', '<img', 'class="btn', 'id="outside"'] as $needle) {
    check(!str_contains($safe, $needle), 'Remove unsafe markup: ' . $needle);
}
check(str_contains($safe, 'Text') && str_contains($safe, 'Bad link') && str_contains($safe, 'color: red'), 'Keep safe text and styles.');
foreach (['javascript:alert(1)', 'java&#x09;script:alert(1)', '//evil.example/image', '/\\evil.example/image', 'file:///tmp/image', 'data:text/html,attack'] as $url) {
    $safe = RichText::sanitize('<p>Text<a href="' . $url . '">Link</a><img src="' . $url . '"></p>');
    check(!str_contains($safe, 'href=') && !str_contains($safe, '<img'), 'Reject unsafe URLs: ' . $url);
}
foreach (['https://example.org/image.png', '/uploads/image.png'] as $url) {
    $safe = RichText::sanitize('<img src="' . $url . '" width="90000" height="90000" style="width:90000px" onerror="attack()" alt="Figure">');
    check(str_contains($safe, 'src="' . $url . '"') && !str_contains($safe, 'width') && !str_contains($safe, 'onerror'), 'Retain safe images without dimensions that override the container.');
}
$image = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
check(str_contains(RichText::sanitize('<img src="' . $image . '">'), $image), 'Retain validated raster data images.');
check(RichText::sanitize('<p>Text<img src="data:image/png;base64,YXR0YWNr"></p>') === '<p>Text</p>', 'Reject invalid image bytes.');
$safeLink = RichText::sanitize('<a href="https://example.org" target="_blank" rel="opener">Link</a>');
check(str_contains($safeLink, 'rel="noopener noreferrer"') && str_contains($safeLink, 'target="_blank"'), 'Protect links opening a new tab.');
check(RichText::sanitize('<unknown><p>Keep me</p></unknown>') === '<p>Keep me</p>', 'Unwrap unsupported containers without losing their text.');
check(RichText::render('<p><br></p>') === '' && RichText::render('<script>attack()</script>') === '', 'Empty or dangerous contents do not produce a container.');
$full = RichText::render($html);
$preview = RichText::render($html, shorten: true);
check(str_contains($full, 'class="rich-text"') && !str_contains($full, 'rich-text-toggle'), 'Full descriptions get scoped styling without a toggle.');
check(str_contains($preview, 'data-rich-text-preview') && str_contains($preview, 'ph-caret-down') && str_contains($preview, 'data-less-label="Show less"'), 'Optional previews include a labelled accessible toggle.');
check(!str_contains($preview, 'class="rich-text-content is-preview"'), 'The full text remains available without JavaScript.');
preg_match('/aria-controls="([^"]+)"/', $preview, $match);
check(str_contains($preview, 'id="' . $match[1] . '"') && !str_contains($full, 'id="' . $match[1] . '"'), 'Each description gets its own toggle target.');
echo "Rich text checks passed.\n";
