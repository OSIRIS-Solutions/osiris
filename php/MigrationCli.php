<?php

/** Convert the shared HTML migration report to readable terminal output. */
function migrationCliText(string $html): string
{
    $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html);
    $html = preg_replace('#</(?:h[1-6]|p|div|tr|li)>|<br\s*/?>#i', "\n", $html);
    $html = preg_replace('#</(?:strong|th|td)>#i', ' ', $html);
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/[\t ]+/', ' ', $text);
    $text = preg_replace('/\n[\t ]*/', "\n", $text);
    $text = preg_replace('/\n{3,}/', "\n\n", $text);
    $text = trim($text);
    return $text === '' ? '' : $text . "\n";
}

/** Validate options before loading configuration or opening a database connection. */
function migrationCliOptions(array $arguments): array
{
    $options = ['help' => false, 'status' => false, 'lang' => 'en'];
    foreach ($arguments as $argument) {
        if ($argument === '--help' || $argument === '-h') {
            $options['help'] = true;
        } elseif ($argument === '--status') {
            $options['status'] = true;
        } elseif (preg_match('/^--lang=(en|de)$/D', $argument, $matches)) {
            $options['lang'] = $matches[1];
        } else {
            throw new InvalidArgumentException('Unknown option. Use --help for usage.');
        }
    }
    return $options;
}
