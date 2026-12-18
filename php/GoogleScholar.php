<?php

// include(BASEPATH . '/php/simple_html_dom.php');

require_once __DIR__ . '/simple_html_dom.php';

class GoogleScholarException extends RuntimeException
{
    private $diagnostics;

    function __construct($message, array $diagnostics)
    {
        parent::__construct($message);
        $this->diagnostics = $diagnostics;
        error_log('Google Scholar: ' . json_encode($this->toArray(), JSON_INVALID_UTF8_SUBSTITUTE));
    }

    function toArray()
    {
        return ['error' => $this->getMessage(), 'diagnostics' => $this->diagnostics];
    }
}

class GoogleScholar
{
    // adapted from https://github.com/fredrike/googlescholar-api
    private $html = null;
    private $user = null;

    function __construct($user)
    {
        $this->html = new simple_html_dom();
        $this->user = $user;
    }

    protected function fetchPage($url)
    {
        $warning = null;
        $http_response_header = [];
        $context = stream_context_create(['http' => [
            'timeout' => 20,
            // Read error pages too, so their status and content can be diagnosed.
            'ignore_errors' => true,
        ]]);
        set_error_handler(function ($severity, $message) use (&$warning) {
            $warning = $message;
            return true;
        }, E_WARNING);
        try {
            $body = file_get_contents($url, false, $context);
        } finally {
            restore_error_handler();
        }

        $status = null;
        $contentType = null;
        foreach ($http_response_header as $header) {
            if (preg_match('~^HTTP/\S+\s+(\d{3})~i', $header, $match)) {
                // Redirects add another header block. Keep the final response.
                $status = (int) $match[1];
                $contentType = null;
            } elseif (stripos($header, 'Content-Type:') === 0) {
                $contentType = trim(substr($header, 13));
            }
        }
        return ['body' => $body, 'status' => $status, 'content_type' => $contentType, 'transport_error' => $warning];
    }

    private function loadPage($url, $selector)
    {
        $response = $this->fetchPage($url);
        $body = $response['body'];
        // Never reuse a previous page after a failed request.
        $this->html->clear();
        $this->html->load(is_string($body) ? $body : '');
        $pageTitle = trim($this->html->find('title', 0)->plaintext ?? '');
        // A short text excerpt helps identify consent, CAPTCHA or JavaScript pages.
        // Do not return raw HTML, scripts, cookies or response headers.
        $text = preg_replace('~<(script|style)\b[^>]*>.*?</\1\s*>~is', '', (string) $body);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        $diagnostics = [
            'url' => $url,
            'http_status' => $response['status'],
            'content_type' => $response['content_type'],
            'page_title' => $pageTitle,
            'response_excerpt' => mb_substr($text, 0, 500),
            'expected_selector' => $selector,
        ];
        if ($body === false) {
            $diagnostics['transport_error'] = $response['transport_error'];
            throw new GoogleScholarException('Google Scholar: Request failed (network, TLS or timeout error).', $diagnostics);
        }
        if ($response['status'] === null || $response['status'] < 200 || $response['status'] >= 300) {
            throw new GoogleScholarException('Google Scholar: Unexpected HTTP status ' . ($response['status'] ?? 'unknown') . '.', $diagnostics);
        }
        if (trim($body) === '') {
            throw new GoogleScholarException('Google Scholar: Empty response.', $diagnostics);
        }
        if ($this->html->find($selector, 0) === null) {
            throw new GoogleScholarException('Google Scholar: Expected content is missing (' . $selector . '). Google may have returned a block, consent or JavaScript page, or changed its HTML structure.', $diagnostics);
        }
    }

    function getAllUserEntries()
    {
        $result = array(
            "total_citations" => 0,
            "citations_per_year" => array(),
            "publications" => array(),
        );
        $url = "http://scholar.google.se/citations?user=" . $this->user;
        $url .= "&view_op=list_works&sortby=pubdate"; // sort by date
        $url .= "&pagesize=100"; // pagination limit
        $url .= "&cstart=0"; // pagination offset
        $this->loadPage($url, '#gsc_a_t');

        $result['total_citations'] = $this->html->find("#gsc_rsb_st td.gsc_rsb_std", 0)->plaintext ?? 0;

        $years = $this->html->find('.gsc_g_t');
        $scores = $this->html->find('.gsc_g_al');
        foreach ($scores as $key => $score) {
            $result['citations_per_year'][trim($years[$key]->plaintext)] = trim($score->plaintext);
        }

        // $str = " \"publications\": [";
        foreach ($this->html->find("#gsc_a_t .gsc_a_tr") as $pub) {
            // dump($pub);
            // dump($pub->find(".gsc_a_at", 0));
            $el = array();
            $el['title'] = trim($pub->find(".gsc_a_at", 0)->plaintext);
            $href = trim($pub->find(".gsc_a_at", 0)->href);
            $href = explode(':', $href);
            $href = end($href);
            $el['link'] = $href;
            $el['authors'] = trim($pub->find(".gs_gray", 0)->plaintext);
            $el['venue'] = trim($pub->find(".gs_gray", 1)->plaintext);
            if (!is_numeric($pub->find(".gsc_a_ac", 0)->plaintext))
                $el['citations'] = 0;
            else
                $el['citations'] = $pub->find(".gsc_a_ac", 0)->plaintext;

            if ($pub->find(".gsc_a_h", 0)->plaintext == " ")
                $el['year'] = 0;
            else
                $el['year'] = $pub->find(".gsc_a_h", 0)->plaintext;

            $result['publications'][] = $el;
        }
        return $result;
    }

    function googleDocLink($doc)
    {
        return "https://scholar.google.com/citations?view_op=view_citation&hl=de&user=$this->user&citation_for_view=$this->user:$doc";
    }

    function getDocumentDetails($doc)
    {
        $url = $this->googleDocLink($doc);
        $this->loadPage($url, '#gsc_oci_title');
        $result = array();
        $result['title'] = trim($this->html->find("#gsc_oci_title", 0)->plaintext);

        $links = $this->html->find("#gsc_oci_title_gg", 0);
        $result['doi'] = '';
        if (!empty($links)) {
            // $doi = preg_match("/^10.\d{4,9}\/[-._;()\/:A-Za-z0-9]+$/i", $links, $match);
            $doi = preg_match("/(10\.\d{4,9}\/[^\s&\"\']+)/", $links->innertext, $match);
            $doi = $match[0] ?? '';
            $result['doi'] = $doi; //trim($this->html->find(".gsc_oci_title_ggi", 0)->plaintext);
        }

        foreach ($this->html->find("#gsc_oci_table .gs_scl") as $field) {
            $k = trim($field->find(".gsc_oci_field", 0)->plaintext);
            $v = trim($field->find(".gsc_oci_value", 0)->plaintext);
            if ($k == 'Autoren') $v = explode(', ', $v);
            $result[$k] = $v;
        }
        return $result;
    }
}
