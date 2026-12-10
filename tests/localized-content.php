<?php
// Remaining display/export paths must resolve language maps before string operations.
ob_start(); require __DIR__ . '/initiatives.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
require_once BASEPATH . '/php/Levenshtein.php';
loadIsolated('php/Portfolio.php');
$title = ['en' => 'English <i>title</i>', 'de' => 'Deutscher <i>Titel</i>'];
$abstract = ['en' => 'English abstract', 'de' => 'Deutsche Zusammenfassung'];
foreach (['plain', 'array', 'bson'] as $shape) {
    $value = static fn($translations) => $shape === 'plain' ? $translations['en'] : ($shape === 'bson' ? new MongoDB\Model\BSONDocument($translations) : $translations);
    $doc = ['type' => 'publication', 'subtype' => 'article', 'year' => 2026, 'title' => $value($title), 'abstract' => $value($abstract), 'authors' => [['last' => 'Tester', 'first' => 'T.']]];
    $format = new Document(false, 'print'); $format->doc = $doc;
    foreach (['en', 'de'] as $code) {
        $format->setLanguage($code);
        $expectedTitle = $title[$shape === 'plain' ? 'en' : $code];
        $expectedAbstract = $abstract[$shape === 'plain' ? 'en' : $code];
        $bibtex = $format->bibtex(); $ris = $format->RIS();
        check(str_contains($bibtex, 'Title = {' . strip_tags($expectedTitle) . '}') && str_contains($bibtex, $expectedAbstract)
            && str_contains($ris, 'TI  - ' . $expectedTitle) && str_contains($ris, $expectedAbstract),
            "BibTeX and RIS resolve $shape fields in $code using the renderer language.");
    }
    check($format->doc === $doc, 'Exporting does not replace stored translations with display strings.');
    $osiris->activities = new MemoryCollection();
    $id = new MongoDB\BSON\ObjectId(); $osiris->activities->insertOne(['_id' => $id] + $doc);
    $duplicates = new Levenshtein($osiris);
    $match = $duplicates->findDuplicate('English title');
    check($match[0] === (string) $id && $match[2] === 100.0, "Duplicate matching accepts $shape titles and compares base-language plain text.");
}
// The word cloud must include localized titles/abstracts instead of silently skipping them.
$source = file_get_contents(BASEPATH . '/routes/api/dashboard.php');
$start = strpos($source, '    $text = "";');
$end = strpos($source, '    $pattern =', $start);
$result = [['title' => new MongoDB\Model\BSONDocument($title), 'abstract' => $abstract]];
eval(substr($source, $start, $end - $start));
check(str_contains($text, 'English title') && str_contains($text, 'English abstract'), 'Word clouds include localized content and still remove HTML tags.');
// Exercise breadcrumb language selection without bootstrapping the portfolio application.
$portfolio = (new ReflectionClass(Portfolio::class))->newInstanceWithoutConstructor();
$languageProperty = new ReflectionProperty(Portfolio::class, 'lang');
$languageProperty->setValue($portfolio, 'de');
$items = $portfolio->getBreadCrumb('unit', ['id' => 'lab', 'name' => new MongoDB\Model\BSONDocument(['en' => 'Laboratory', 'de' => 'Labor'])], '/portfolio');
check(end($items)['name'] === 'Labor', 'Portfolio breadcrumbs resolve BSON names in the requested portfolio language.');
$items = $portfolio->getBreadCrumb('topic', ['id' => 'climate', 'name' => 'Climate', 'name_de' => 'Klima'], '/portfolio');
check(is_string(end($items)['name']), 'Breadcrumbs continue to accept entities with legacy separate language fields.');
ob_end_clean(); echo $baselineOutput; echo 'Localized content checks passed (' . ($checks - $baselineChecks) . " checks).\n";
