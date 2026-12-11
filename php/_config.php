<?php

require_once __DIR__ . "/RichText.php";

require_once __DIR__ . "/ConditionalFields.php";


// implement newer functions in case they don't exist
if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle)
    {
        return $needle !== '' && strpos($haystack, $needle) !== false;
    }
}
if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle)
    {
        return (string)$needle !== '' && strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}
if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle)
    {
        return $needle !== '' && substr($haystack, -strlen($needle)) === (string)$needle;
    }
}

/**
 * Escape output for safe HTML rendering (attributes + text).
 * Always use this when echoing user or DB content.
 */
function e($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

/** User documentation by default; languages other than German use English. */
function wikiUrl(string $path = 'users/'): string
{
    $languagePrefix = currentLanguage() === 'de' ? '' : 'en/';
    return 'https://wiki.osiris-app.de/' . $languagePrefix . ltrim($path, '/');
}

// helper functions for all CRUD methods
function validateValues($values, $DB, ?string $entity = null, $old = [], $nested = false, $numericAllowed = true)
{
    if (!is_array($values)) return $values;
    $first = max(intval($values['first_authors'] ?? 1), 1);
    unset($values['first_authors']);
    $last = max(intval($values['last_authors'] ?? 1), 1);
    unset($values['last_authors']);

    require_once __DIR__ . '/CustomFields.php';
    $localizedCustom = [];
    $richTextCustom = [];
    foreach ($DB->db->adminFields->find() as $field) {
        if (CustomFields::isLocalized($field)) $localizedCustom[$field['id']] = $field;
        if (($field['format'] ?? '') === 'text-format') $richTextCustom[$field['id']] = true;
    }

    foreach ($values as $key => $value) {
        $numericAllowedForField = $numericAllowed;
        $customFieldFormat = $DB->getCustomFieldFormat($key);
        if (!empty($customFieldFormat) && in_array($customFieldFormat, ['string', 'text', 'text-format', 'list', 'str-list'])) {
            $numericAllowedForField = false;
        }


        if (isset($localizedCustom[$key])) {
            $translations = is_array($value) ? $value : ['en' => (string) ($value ?? '')];
            $values[$key] = normalizeLocalizedValues($translations, false, $localizedCustom[$key]['format'] === 'text-format');
        } else if ((isset($richTextCustom[$key]) || in_array($key, ['abstract', 'abstract_de', 'description', 'description_de'], true)) && is_string($value)) {
            $values[$key] = RichText::sanitize($value);
        } else if (in_array($key, ['title', 'name', 'subtitle', 'abstract', 'description'], true) && is_array($value)) {
            require_once __DIR__ . '/LocalizedFields.php';
            $values[$key] = normalizeLocalizedValues($value, $key === 'title', !in_array($key, ['name', 'subtitle'], true));
        } else if (in_array($key, ['initiatives', 'objectives'], true) && (is_array($value) || $value instanceof Traversable || $value === '' || (is_string($value) && DB::is_ObjectID($value)))) {
            if (!class_exists('Initiatives')) require_once __DIR__ . '/Initiatives.php';
            $values[$key] = Initiatives::normalizeLinks($value);
        } else if (in_array($key, ['organization', 'university', 'coordinator_organization'], true)) {
            if (!class_exists('Organization')) require_once __DIR__ . '/Organization.php';
            $values[$key] = Organization::normalizeLinks($value)[0] ?? (is_string($value) && $value !== '' ? $value : null);
        } else if (in_array($key, ['funding_organization', 'organizations'], true)) {
            if (!class_exists('Organization')) require_once __DIR__ . '/Organization.php';
            $values[$key] = Organization::normalizeLinks($value);
        } else if ($key === 'persons' && in_array($entity, ['projects', 'proposals'], true)) {
            require_once __DIR__ . '/ProjectPersons.php';
            $values[$key] = ProjectPersons::normalize($value, $DB);
        } else if ($key === 'persons' && in_array($entity, ['activities', 'initiatives', 'conferences', 'events', 'deadlines', 'cooperations'], true)) {
            require_once __DIR__ . '/PersonField.php';
            $values[$key] = PersonField::normalize($value, $DB);
        } else if (in_array($entity, ['projects', 'proposals'], true) && in_array($key, ['topics', 'kdsf-ffk', 'nagoya_countries', 'tags', 'countries'], true)) {
            $items = $value instanceof Traversable ? iterator_to_array($value) : (is_array($value) ? $value : []);
            $values[$key] = array_values(array_unique(array_map('strval', array_filter($items, fn($item) => is_scalar($item) && (string) $item !== ''))));
        } else if (in_array($entity, ['projects', 'proposals'], true) && $key === 'research-countries') {
            $values[$key] = [];
            foreach (is_array($value) || $value instanceof Traversable ? $value : [] as $country) {
                if (is_string($country)) {
                    [$iso, $role] = array_pad(explode(';', $country, 2), 2, 'both');
                } else {
                    $country = DB::doc2Arr($country);
                    $iso = $country['iso'] ?? '';
                    $role = $country['role'] ?? 'both';
                }
                if (!is_string($iso) || !preg_match('/^[A-Z]{2}$/', $iso)) continue;
                $values[$key][] = ['iso' => $iso, 'role' => is_string($role) ? $role : 'both'];
            }
        } else if ($entity === 'cooperations' && $key === 'internal_number' && is_string($value)) {
            $values[$key] = trim($value);
        } else if (in_array($entity, ['projects', 'proposals'], true) && in_array($key, ['acronym', 'internal_number', 'funding_number'], true) && is_string($value)) {
            $values[$key] = trim($value);
        } else if ($key == 'id') {
            // do not validate id, it is set by the database
            continue;
        } else if ($key == 'doi') {
            if (empty($value) || !str_contains($value, '10.')) {
                $values[$key] = null;
            } elseif (!str_starts_with($value, '10.')) {
                $parts = explode('10.', $value, 2);
                $values[$key] = strtolower("10." . ($parts[1] ?? ''));
            } else {
                $values[$key] = strtolower($value);
            }
        } else if ($key == 'authors' || $key == "editors" || $key == 'supervisors') {
            $values[$key] = array();
            $i = 0;
            foreach ($value as $author) {
                if (is_array($author)) {
                    $author['approved'] = ($author['user'] ?? '') == $_SESSION['username'];
                    if (isset($author['aoi'])) {
                        $author['aoi'] = boolval($author['aoi']);
                    }
                    if (isset($author['sws'])) {
                        $author['sws'] = floatval($author['sws']);
                    }
                    $values[$key][] = $author;
                    continue;
                }
                $author = explode(';', $author, 3);
                if (count($author) == 1) {
                    $user = $author[0];
                    $temp = $DB->getPerson($user);
                    $author = [$temp['last'], $temp['first'], true];
                } else {
                    $user = $DB->getUserFromName($author[0], $author[1]);
                }
                $vals = [
                    'last' => $author[0],
                    'first' => $author[1],
                    'aoi' => boolval($author[2]),
                    'user' => $user,
                    'approved' => $user == $_SESSION['username']
                ];
                if ($key == "editors") {
                    $values[$key][] = $vals;
                } else {
                    if ($i < $first) {
                        $pos = 'first';
                    } elseif ($i + $last >= count($value)) {
                        $pos = 'last';
                    } else {
                        $pos = 'middle';
                    }
                    $vals['position'] = $pos;
                    $values[$key][] = $vals;
                }
                $i++;
            }
        } else if ($key == 'sws') {
            foreach ($value as $i => $v) {
                $values['authors'][$i]['sws'] = $v;
            }
            unset($values['sws']);
        } else if ($key == 'user') {
            $user = $DB->getPerson($value);
            $values["authors"] = [
                [
                    'last' => $user['last'],
                    'first' => $user['first'],
                    'aoi' => true,
                    'user' => $value,
                    'approved' => $value == $_SESSION['username']
                ]
            ];
        } else if ($key == 'kdsf-ffk') {
            $values[$key] = array_map('strval', $value);
            continue;
        } else if ($key == 'countries' && is_array($value) && strlen($value[0]) > 2) {
            $countries = [];
            foreach ($value as $country) {
                $country = explode(';', $country, 2);
                $countries[] = [
                    'country' => $country[0],
                    'role' => $country[1] ?? ''
                ];
            }
            $values[$key] = $countries;
        } else if (is_array($value)) {
            $values[$key] = validateValues($value, $DB, $entity, [], true, $numericAllowedForField);
        } else if ($key == 'issn') {
            if (empty($value)) {
                $values[$key] = array();
            } else {
                $values[$key] = explode(' ', $value);
                $values[$key] = array_unique($values[$key]);
            }
        } else if ($value === 'true') {
            $values[$key] = true;
        } else if ($value === 'false') {
            $values[$key] = false;
        } else if ($key == 'invited_lecture' || $key == 'open_access') {
            $values[$key] = boolval($value);
        } else if ($key == 'oa_status') {
            $values['open_access'] = $value != 'closed';
        } else if ($key == 'title' || $key == 'title_de') {
            // strip <p> tags
            $values[$key] = str_replace(['<p>', '</p>'], ' ', $value ?? '');
            $values[$key] = RichText::sanitize(trim($values[$key]));
            if ($values[$key] === '' || $values[$key] == '<br>' || $values[$key] == '<br/>') {
                $values[$key] = null;
            }
        } else if ($key === 'epub') {
            $values['epub-delay'] = endOfCurrentQuarter(true);
            // value is boolean
            $values[$key] = boolval($value);
        } else if (in_array($key, ['aoi', 'correction'])) {
            $values[$key] = boolval($value);
        } else if ($value === '') {
            $values[$key] = null;
        } else if ($key === 'epub-delay' || $key === 'end-delay') {
            // will be converted otherwise
            $values[$key] = endOfCurrentQuarter(true);
        } else if ($key == 'start' || $key == 'end') {
            if (DateTime::createFromFormat('Y-m-d', $value) !== FALSE) {
                $values[$key] = valiDate($value);
                $values[$key . '_date'] = $value;
                if ($key == 'start') {
                    if (!isset($values['year']) && isset($values[$key]['year'])) {
                        $values['year'] = $values[$key]['year'];
                    }
                    if (!isset($values['month']) && isset($values[$key]['month'])) {
                        $values['month'] = $values[$key]['month'];
                    }
                    if (!isset($values['day']) && isset($values[$key]['day'])) {
                        $values['day'] = $values[$key]['day'];
                    }
                }
            } else {
                $values[$key] = null;
            }
        } else if ($key == 'month' || $key == 'year' || $key == 'day') {
            $values[$key] = intval($value);
        } else if ($key == 'room') {
            // do not connvert room numbers to integers
        } else if (is_numeric($value) && $numericAllowedForField) {
            if (str_starts_with($value, "0")) {
                $values[$key] = trim($value);
            } elseif (is_float($value + 0)) {
                $values[$key] = floatval($value);
            } else {
                $values[$key] = intval($value);
            }
        } else if (is_string($value)) {
            $values[$key] = trim($value);
            if ($values[$key] === '') {
                $values[$key] = null;
            }
        }
    }

    if (isset($values['journal']) && !isset($values['role']) && isset($values['year'])) {
        if (!isset($values['open_access']) || !$values['open_access']) {
            $values['open_access'] = $DB->get_oa($values);
        }
        if (!isset($values['correction'])) $values['correction'] = false;

        $values['impact'] = $DB->get_impact($values);
    }
    if (($values['type'] ?? '') == 'misc' && ($values['iteration'] ?? '') == 'annual') {
        $values['end-delay'] = endOfCurrentQuarter(true);
    }

    if (isset($values['year']) && ($values['year'] < 1900 || $values['year'] > (CURRENTYEAR ?? 2055) + 5)) {
        echo "The year $values[year] is not valid!";
        die();
    }
    if (isset($values['month']) && ($values['month'] < 1 || $values['month'] > 12)) {
        echo "The month $values[month] is not valid!";
        die();
    }
    // if year and month are set, but start is not, set start
    if (isset($values['year']) && isset($values['month']) && !isset($values['start']) && !isset($values['end'])) {
        $values['start'] = array(
            'year' => $values['year'],
            'month' => $values['month'],
            'day' => $values['day'] ?? 1,
        );
        $values['start_date'] = toISOdate($values['year'], $values['month'], $values['day'] ?? 1);
        $values['end'] = $values['start'];
        $values['end_date'] = $values['start_date'];
    }
    if (isset($values['objectives']) && is_array($values['objectives'])) {
        if (!class_exists('Initiatives')) require_once __DIR__ . '/Initiatives.php';
        $values = Initiatives::resolveLinks($values, $DB->db);
    }
    return $nested ? $values : ConditionalFields::normalize($values, $DB, $old);
}

function shortenName($name, $maxLength = 30)
{
    return get_preview($name, $maxLength);
}

function get_preview($html, $length = 150)
{
    // 1. Entferne HTML-Tags
    if (empty($html)) return '';
    $text = strip_tags($html);

    if (empty($text)) return '';

    // 2. Kürze den Text auf die gewünschte Länge
    if (mb_strlen($text) > $length) {
        $preview = mb_substr($text, 0, $length);
        // 3. Stelle sicher, dass das letzte Wort nicht abgeschnitten wird
        $preview = mb_substr($preview, 0, strrpos($preview, ' ')) . '...';
    } else {
        $preview = $text;
    }

    return $preview;
}

function toISOdate($year, $month = 1, $day = 1)
{
    return str_pad($year, 4, '0', STR_PAD_LEFT) . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
}

function valiDate($date)
{
    if (empty($date)) return null;
    $t = explode('-', $date, 3);
    return array(
        'year' => intval($t[0]),
        'month' => intval($t[1] ?? 1),
        'day' => intval($t[2] ?? 1),
    );
}

function printMsg($msg = '', $type = 'info', $header = '')
{
    if (isset($_SESSION['msg']) && !empty($_SESSION['msg'])) {
        $msg = $_SESSION['msg'];
        unset($_SESSION["msg"]);
    }
    if (isset($_SESSION['msg_type']) && !empty($_SESSION['msg_type'])) {
        $type = $_SESSION['msg_type'];
        unset($_SESSION["msg_type"]);
    }
    if (empty($msg)) return;
    $class = "blue";
    if ($type == 'success') {
        $class = "success";
        $header = t('common.success_config');
    } elseif ($type == 'error') {
        $class = "danger";
        if ($header == "") {
            $header = t('common.error');
        }
    } elseif ($type == 'warning') {
        $class = "signal";
        if ($header == "") {
            $header = t('common.warning_config');
        }
    }

    echo "<div class='alert $class block show my-10' role='alert'>
          <a class='close' onclick=\"$(this).closest('.alert').remove()\" aria-label='Close'>
          <span aria-hidden='true'>&times;</span>
        </a> ";
    echo "<div>";
    if (!empty($header)) {
        echo " <h4 class='title'>$header</h4>";
    }
    echo "$msg";
    echo "</div>";
    echo "</div>";
}

function readCart()
{
    $cart = $_COOKIE['osiris-cart'] ?? '';
    if (empty($cart)) return array();
    $cart = explode(',', $cart);
    return $cart;
}

function emptyCart()
{
    setcookie('osiris-cart', '', time() - 3600, "/");
}

function currentGET(array $exclude = [], array $include = [])
{
    if (empty($_GET) && empty($include)) return '?';

    $get = "?";
    foreach (array_merge($_GET, $include) as $name => $value) {
        if (in_array($name, $exclude) || $name == 'msg') continue;
        if (is_array($value)) {
            foreach ($value as $v) {
                // if (empty($v)) continue;
                if ($get !== "?") $get .= "&";
                $get .= $name . "[]=" . $v;
            }
        } elseif (!empty($value)) {
            if ($get !== "?") $get .= "&";
            $get .= $name . "=" . $value;
        }
    }
    return $get;
}
function CallAPI($method, $url, $data = [])
{
    $curl = curl_init();

    $headers = ['Accept: application/json'];
    // Optional: identify your app (helpful for API operators)
    $userAgent = 'OSIRIS/1.0 (+https://osiris-app.de)';

    switch ($method) {
        case "POST":
            curl_setopt($curl, CURLOPT_POST, 1);
            if ($data) curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
            break;
        case "JSON":
            curl_setopt($curl, CURLOPT_POST, 1);
            $headers[] = 'Content-Type: application/json';
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
            break;
        case "PUT":
            curl_setopt($curl, CURLOPT_PUT, 1);
            break;
        default:
            if ($data) $url = sprintf("%s?%s", $url, http_build_query($data));
    }

    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($curl, CURLOPT_USERAGENT, $userAgent);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);

    // Timeouts (important for "async-ish" background calls)
    curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($curl, CURLOPT_TIMEOUT, 8);

    $result = curl_exec($curl);
    if ($result === false) {
        throw new Exception(curl_error($curl), curl_errno($curl));
    }

    return $result;
}

function redirect($url)
{
    header("Location: " . ROOTPATH . $url);
}

function endOfCurrentQuarter($as_string = false)
{
    $q = CURRENTYEAR . '-' . (3 * CURRENTQUARTER) . '-' . (CURRENTQUARTER == 1 || CURRENTQUARTER == 4 ? 31 : 30) . ' 23:59:59';
    if ($as_string) {
        return $q;
    }
    return new DateTime($q);
}

function print_list($list)
{
    if ($list instanceof MongoDB\Model\BSONArray) {
        $list = $list->bsonSerialize();
    }
    return implode(', ', $list);
}


function getDateTime($date)
{
    if (empty($date)) return null;
    if ($date instanceof DateTime) return $date;
    if ($date instanceof MongoDB\BSON\UTCDateTime) {
        // MongoDB\BSON\UTCDateTime 
        $d = $date->toDateTime();
    } else if (isset($date['year'])) {
        //date instanceof MongoDB\Model\BSONDocument
        $d = new DateTime();
        $d->setDate(
            $date['year'],
            $date['month'] ?? 1,
            $date['day'] ?? 1
        );
    } else {
        if (is_string($date)) {
            $d = date_create($date);
        } else {
            $d = null;
        }
    }
    return $d;
}

function valueFromDateArray($date)
{
    // this function is used to generate a input:date-like string from arrays
    if (is_string($date)) return $date;
    if (empty($date) || !isset($date['year'])) return '';
    $d = new DateTime();
    $d->setDate(
        $date['year'],
        $date['month'] ?? 1,
        $date['day'] ?? 1
    );
    return date_format($d, "Y-m-d");
}

function fromToDate($from, $to, $continuous = false)
{
    if ($from == $to) {
        return format_date($from);
    }
    if (empty($to)) {
        if (!$continuous) {
            return format_date($from);
        } else {
            return format_date($from) . ' - ' . t('common.today');
        }
    }
    // $to = date_create($to);
    $from = format_date($from);

    $to = format_date($to);

    $f = explode('.', $from, 3);
    $t = explode('.', $to, 3);

    $from = $f[0] . ".";
    if ($f[1] != $t[1] || $f[2] != $t[2]) {
        $from .= $f[1] . ".";
    }
    if ($f[2] != $t[2]) {
        $from .= $f[2];
    }

    return $from . '-' . $to;
}

function fromToYear($from, $to, $continuous = false)
{
    $from = format_date($from, "Y");
    if (!empty($to))
        $to = format_date($to, "Y");

    if ($from == $to) {
        return $from;
    }
    if (empty($to)) {
        if (!$continuous) {
            return $from;
        } else {
            return $from . ' - ' . t('common.today');
        }
    }

    return $from . ' - ' . $to;
}

function getYear($doc)
{
    if (isset($doc['year'])) return $doc['year'];
    if (isset($doc['start'])) return $doc['start']['year'];
    if (isset($doc['dates'])) {
        if (isset($doc['dates'][0]['start'])) return $doc['dates'][0]['start']['year'];
        if (isset($doc['dates']['start'])) return $doc['dates']['start']['year'];
        // return $doc['start']['year'];
    }
}

function getQuarter($time)
{
    // this function takey either the month, a date string, 
    // or an date array and returns the quarter
    if (empty($time)) {
        return 0;
    }
    if (isset($time['month'])) {
        return ceil($time['month'] / 3);
    }
    if (isset($time['start'])) {
        $time = $time['start'];
    }
    if (isset($time['dates']) && !empty($time['dates'])) {
        $time = reset($time['dates']);
    }
    if (is_int($time)) {
        return ceil($time / 3);
    }

    try {
        $date = getDateTime($time);
        if ($date === null) return 0;
        $month = date_format($date, 'n');
    } catch (TypeError $th) {
        $month = 1;
    }

    return ceil($month / 3);
}

function inQuarter($start, $end = null, $qarter = CURRENTQUARTER, $year = CURRENTYEAR)
{
    // check if time period in selected quarter
    if (empty($end)) {
        $end = $start;
    }
    $qstart = new DateTime($year . '-' . (3 * $qarter - 2) . '-1 00:00:00');
    $qend = new DateTime($year . '-' . (3 * $qarter) . '-' . ($qarter == 1 || $qarter == 4 ? 31 : 30) . ' 23:59:59');

    $start = new DateTime($start);
    $end = new DateTime($end);
    if ($start <= $qstart && $qstart <= $end) {
        return true;
    } elseif ($qstart <= $start && $start <= $qend) {
        return true;
    }
    return false;
}

function inCurrentQuarter($year, $month)
{
    // check if time period in selected quarter
    $qstart = new DateTime(CURRENTYEAR . '-' . (3 * CURRENTQUARTER - 2) . '-1 00:00:00');
    $qend = new DateTime(CURRENTYEAR . '-' . (3 * CURRENTQUARTER) . '-' . (CURRENTQUARTER == 1 || CURRENTQUARTER == 4 ? 31 : 30) . ' 23:59:59');

    $time = new DateTime();
    $time->setDate($year, $month, 15);
    if ($time <= $qstart && $qstart <= $time) {
        return true;
    } elseif ($qstart <= $time && $time <= $qend) {
        return true;
    }
    return false;
}

function format_date($date, $format = "d.m.Y")
{
    // dump($date);
    $d = getDateTime($date);
    if ($d === null) return '';
    return date_format($d, $format);
}
function rawdump($element)
{
    echo json_encode($element, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (!empty(json_last_error())) {
        var_dump(json_last_error_msg()) . PHP_EOL;
        var_export($element);
    }
}
function dump($element, $escaped = true)
{
    if ($element instanceof MongoDB\Model\BSONArray) {
        $element = $element->bsonSerialize();
    }
    if ($escaped) {
        echo '<pre class="code">';
        echo e(json_encode($element, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        echo "</pre>";
    } else {
        echo json_encode($element, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }
    if (!empty(json_last_error())) {
        var_dump(json_last_error_msg()) . PHP_EOL;
        var_export($element);
    }
}

function bool_icon($bool)
{
    if ($bool) {
        return '<i class="ph ph-check-circle text-success"></i>';
    } else {
        return '<i class="ph ph-x-circle text-danger"></i>';
    }
}

function flatten(array $array)
{
    $return = array();
    array_walk_recursive($array, function ($a) use (&$return) {
        $return[] = $a;
    });
    return $return;
}

// function time_elapsed_string(string $datetime, $full = false)
// {
//     $now = new DateTime;
//     $ago = new DateTime($datetime);
//     $diff = $now->diff($ago);

//     $string = array(
//         'y' => lang('common.year'),
//         'm' => lang('common.month'),
//         'w' => lang('week', 'Woche'),
//         'd' => lang('day', 'Tag'),
//         'h' => lang('hour', 'Stunde'),
//         'i' => lang('minute', 'Minute'),
//         's' => lang('second', 'Sekunde'),
//     );
//     foreach ($string as $k => &$v) {
//         $item = ($k == 'w') ? floor($diff->d / 7) : $diff->$k;
//         if ($item) {
//             if ($item > 1) {
//                 if ($k == 'm' || $k == 'y' || $k == 'd') {
//                     $v .= lang('s', 'en');
//                 } else {
//                     $v .= lang('s', 'n');
//                 }
//             }
//             $v = $item . ' ' . $v;
//         } else {
//             unset($string[$k]);
//         }
//     }

//     if (!$full) $string = array_slice($string, 0, 1);
//     if (!$diff->invert) {
//         return $string ? lang('in ', 'in ') . implode(', ', $string) : lang('just now', 'gerade eben');
//     }
//     return $string ? lang('', 'vor ') . implode(', ', $string) . lang(' ago', '') : lang('just now', 'gerade eben');
// }
function time_elapsed_string(string $date): string
{
    $today = new DateTime('today');
    $given = new DateTime($date);
    $given->setTime(0, 0, 0);

    $diff = $today->diff($given);
    $days = (int) $diff->format('%r%a');

    if ($days === 0) {
        return t('common.today');
    }

    if ($days === -1) {
        return t('common.yesterday');
    }

    if ($days === 1) {
        return t('common.tomorrow');
    }

    $units = [
        'y' => [t('common.year'), t('common.years')],
        'm' => [t('common.month'), t('common.months')],
        'w' => [t('common.week'), t('common.weeks')],
        'd' => [t('common.day'), t('common.days_view')],
    ];

    $value = null;
    $label = null;

    if ($diff->y > 0) {
        $value = $diff->y;
        $label = $units['y'][$value > 1 ? 1 : 0];
    } elseif ($diff->m > 0) {
        $value = $diff->m;
        $label = $units['m'][$value > 1 ? 1 : 0];
    } elseif ($diff->d >= 7) {
        $value = floor($diff->d / 7);
        $label = $units['w'][$value > 1 ? 1 : 0];
    } else {
        $value = $diff->d;
        $label = $units['d'][$value > 1 ? 1 : 0];
    }

    if ($days > 0) {
        return t('common.in') . $value . ' ' . $label;
    }

    return t('common.text_826bb269e2') . $value . ' ' . $label . t('common.ago');
}

// function time_until($datetime, $full = false, $type = 'str'){
//     $now = new DateTime;
//     if ($type == 'str') {
//         $future = new DateTime($datetime);
//     } else {
//         $future = new DateTime();
//         $future->setTimestamp($datetime);
//     }
//     $diff = $now->diff($future);

//     $diff->w = floor($diff->d / 7);
//     $diff->d -= $diff->w * 7;

//     $string = array(
//         'y' => lang('year', 'Jahre'),
//         'm' => lang('month', 'Monate'),
//         'w' => lang('week', 'Woche'),
//         'd' => lang('day', 'Tage'),
//         'h' => lang('hour', 'Stunde'),
//         'i' => lang('minute', 'Minute'),
//         's' => lang('second', 'Sekunde'),
//     );

//     foreach ($string as $k => &$v) {
//         if ($diff->$k) {

// }


function adjustBrightness($hex, $steps)
{
    // Steps should be between -255 and 255. Negative = darker, positive = lighter
    $steps = max(-255, min(255, $steps));

    // Normalize into a six character long hex string
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) == 3) {
        $hex = str_repeat(substr($hex, 0, 1), 2) . str_repeat(substr($hex, 1, 1), 2) . str_repeat(substr($hex, 2, 1), 2);
    }

    // Split into three parts: R, G and B
    $color_parts = str_split($hex, 2);
    $return = '#';

    foreach ($color_parts as $color) {
        $color   = hexdec($color); // Convert to decimal
        $color   = max(0, min(255, $color + $steps)); // Adjust color
        $return .= str_pad(dechex($color), 2, '0', STR_PAD_LEFT); // Make two char hex code
    }

    return $return;
}
/**
 * Generate a very light background color from a given hex color.
 * The resulting color keeps the hue, but is much brighter and less saturated.
 *
 * @param string $hex
 * @return string
 */
function lightBackgroundColor(string $hex, $brightness = 0.95): string
{
    $hex = ltrim($hex, '#');

    if (strlen($hex) === 3) {
        $hex = preg_replace('/(.)/', '$1$1', $hex);
    }

    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));

    // RGB -> HSL
    $r /= 255;
    $g /= 255;
    $b /= 255;

    $max = max($r, $g, $b);
    $min = min($r, $g, $b);
    $l = ($max + $min) / 2;

    if ($max === $min) {
        $h = $s = 0;
    } else {
        $d = $max - $min;

        $s = $l > 0.5
            ? $d / (2 - $max - $min)
            : $d / ($max + $min);

        switch ($max) {
            case $r:
                $h = (($g - $b) / $d) + ($g < $b ? 6 : 0);
                break;
            case $g:
                $h = (($b - $r) / $d) + 2;
                break;
            default:
                $h = (($r - $g) / $d) + 4;
        }

        $h /= 6;
    }

    // Make color lighter and less saturated
    $l = $brightness;
    $s *= 0.25;

    // HSL -> RGB
    if ($s == 0) {
        $r = $g = $b = $l;
    } else {
        $q = $l < 0.5
            ? $l * (1 + $s)
            : $l + $s - $l * $s;

        $p = 2 * $l - $q;

        $hue2rgb = function ($p, $q, $t) {
            if ($t < 0) $t += 1;
            if ($t > 1) $t -= 1;
            if ($t < 1 / 6) return $p + ($q - $p) * 6 * $t;
            if ($t < 1 / 2) return $q;
            if ($t < 2 / 3) return $p + ($q - $p) * (2 / 3 - $t) * 6;
            return $p;
        };

        $r = $hue2rgb($p, $q, $h + 1 / 3);
        $g = $hue2rgb($p, $q, $h);
        $b = $hue2rgb($p, $q, $h - 1 / 3);
    }

    return sprintf(
        '#%02X%02X%02X',
        round($r * 255),
        round($g * 255),
        round($b * 255)
    );
}

function getFileIcon($type)
{
    switch ($type) {
        case 'pdf':
            return 'file-pdf';
        case 'txt':
            return 'file-txt';
        case 'md':
            return 'file-md';
        case 'csv':
            return 'file-csv';
        case 'xlsx':
        case 'xls':
            return 'file-xls';
        case 'pptx':
        case 'ppt':
            return 'file-ppt';
        case 'docx':
        case 'doc':
            return 'file-doc';
        case 'zip':
        case 'gz':
            return 'file-zip';
        case 'png':
        case 'gif':
        case 'jpg':
        case 'jpeg':
        case 'svg':
            return 'file-image';
        case 'mp4':
        case 'mpeg':
            return 'file-video';
        case 'json':
            return 'file-code';
        default:
            return 'file';
    }
}

/**
 * Return the last day of the Week/Month/Quarter/Year that the
 * current/provided date falls within
 *
 * @param string   $period The period to find the last day of. ('year', 'quarter', 'month', 'week')
 * @param DateTime|null $date   The date to use instead of the current date
 *
 * @return DateTime
 * @throws InvalidArgumentException
 */
function lastDayOf($period, $date = null)
{
    $period = strtolower($period);
    $validPeriods = array('year', 'quarter', 'month', 'week');

    if (!in_array($period, $validPeriods))
        throw new InvalidArgumentException('Period must be one of: ' . implode(', ', $validPeriods));

    $newDate = ($date === null) ? new DateTime() : clone $date;

    switch ($period) {
        case 'year':
            $newDate->modify('last day of december ' . $newDate->format('Y'));
            break;
        case 'quarter':
            $month = $newDate->format('n');

            if ($month < 4) {
                $newDate->modify('last day of march ' . $newDate->format('Y'));
            } elseif ($month > 3 && $month < 7) {
                $newDate->modify('last day of june ' . $newDate->format('Y'));
            } elseif ($month > 6 && $month < 10) {
                $newDate->modify('last day of september ' . $newDate->format('Y'));
            } elseif ($month > 9) {
                $newDate->modify('last day of december ' . $newDate->format('Y'));
            }
            break;
        case 'month':
            $newDate->modify('last day of this month');
            break;
        case 'week':
            $newDate->modify(($newDate->format('w') === '0') ? 'now' : 'sunday this week');
            break;
    }

    return $newDate;
}

/** Available contact links from profile details, in fallback order. */
function getProfileContactMethods($person, $allowed): array
{
    $socials = $person['socials'] ?? [];
    $values = [
        'mail' => $person['mail'] ?? '',
        'slack' => $socials['slack'] ?? '',
        'teams' => $socials['teams'] ?? '',
        'matrix' => $socials['matrix'] ?? ''
    ];
    $hosts = [
        'slack' => ['slack.com'],
        'teams' => ['teams.microsoft.com', 'teams.cloud.microsoft'],
        'matrix' => ['matrix.to', 'www.matrix.to']
    ];
    $methods = [];
    foreach ($values as $type => $value) {
        if (!filter_var($allowed[$type] ?? false, FILTER_VALIDATE_BOOLEAN) || !is_string($value)) continue;
        $value = trim($value);
        if ($type === 'mail') {
            if (filter_var($value, FILTER_VALIDATE_EMAIL)) $methods[$type] = 'mailto:' . $value;
            continue;
        }
        // if (!filter_var($value, FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?? ''), ['http', 'https'])) continue;
        // $host = strtolower(parse_url($value, PHP_URL_HOST) ?? '');
        // if (isset($hosts[$type]) && !in_array($host, $hosts[$type], true)
        //     && !($type === 'slack' && str_ends_with($host, '.slack.com'))) continue;
        $socialMedia = json_decode(file_get_contents(BASEPATH . "/data/social-media.json"), true);
        if (isset($socialMedia[$type])) {
            $pattern = $socialMedia[$type]['validator'] ?? null;
            if ($pattern) {
                $regex = '~' . $pattern . '~i';
                if (preg_match($regex, $value)) {
                    $methods[$type] = $value;
                }
            }
        }
    }
    return $methods;
}

function socialLogo($type)
{
    switch ($type) {
        case 'researchgate':
            return 'ph-student';
        case 'youtube':
            return 'ph-youtube-logo';
        case 'github':
            return 'ph-github-logo';
        case 'linkedin':
            return 'ph-linkedin-logo';
        case 'xing':
            return 'ph-xing-logo';
        case 'mastodon':
            return 'ph-mastodon-logo';
        case 'bluesky':
            return 'ph-butterfly';
        case 'instagram':
            return 'ph-instagram-logo';
        case 'facebook':
            return 'ph-facebook-logo';
        case 'X':
            return 'ph-x-logo';
        case 'x':
            return 'ph-x-logo';
        case 'matrix':
            return 'ph-matrix-logo';
        case 'website':
            return 'ph-browser';
        case 'twitter':
            return 'ph-twitter-logo';
        case 'orcid':
            return 'ph-student';
        case 'email':
            return 'ph-email-logo';
        case 'teams':
            return 'ph-microsoft-teams-logo';
        case 'slack':
            return 'ph-slack-logo';
        case 'mail':
            return 'ph-envelope';
        case 'telegram':
            return 'ph-telegram-logo';
        case 'reddit':
            return 'ph-reddit-logo';
        case 'tiktok':
            return 'ph-tiktok-logo';
        default:
            return 'ph-link';
    }
}

function getNextColor()
{
    static $palatte = [
        "#1f77b4",
        "#ff7f0f",
        "#2ba02b",
        "#d62727",
        "#9467bd",
        "#8c564b",
        "#e377c2",
        "#7f7f7f",
        "#bcbd22",
        "#17becf",
        "#ffbb78",
        "#aec7e8",
        "#98df8a",
        "#ff9896",
    ];
    static $index = 0;

    $color = $palatte[$index];
    $index = ($index + 1) % count($palatte); // Zurück zum Anfang, wenn Ende erreicht

    return $color;
}
function format_month($month)
{
    if (empty($month)) return '';
    $month = intval($month);
    $array = [
        1 => t('common.january'),
        2 => t('common.february'),
        3 => t('common.march'),
        4 => t('common.april'),
        5 => t('common.may'),
        6 => t('common.june'),
        7 => t('common.july'),
        8 => t('common.august'),
        9 => t('common.september'),
        10 => t('common.october'),
        11 => t('common.november'),
        12 => t('common.december')
    ];
    return $array[$month];
}

/**
 * Render the page view for a not found item
 *
 * @param string $entity The type of the item (e.g. "activity", "person", etc.)
 * @param string $link The link to the overview page of the item type (default: "/activities")
 * @return string $html
 */
function notFoundPage($entity = "item", $link = '/activities', $linkMsg = '')
{
    $html = '<div class="not-found">';
    $html .= '<img src="' . ROOTPATH . '/img/sophie/sophie-nothing-here.png" alt="Nothing here">';
    $html .= '<div class="">';
    $html .= '<h1>';
    $html .= t('common.entity_not_found', replace: ['entity' => $entity]);
    $html .= '</h1>';
    $html .= '<p>';
    $html .= t('common.the_entity_you_are_looking_for_does_not_exist_or_has_been_deleted', replace: ['entity' => $entity]);
    $html .= '</p>';
    $html .= '<a href="' . ROOTPATH . $link . '" class="btn cta">';
    $html .= $linkMsg ?: t('admin.go_back_to_overview');
    $html .= '</a>';
    $html .= '</div>';
    $html .= '</div>';
    return $html;
}

// no permission page
function noPermissionPage($message = "", $link = '', $linkMsg = '')
{
    if ($message == '') {
        $message = t('common.you_do_not_have_permission_to_access_this_page');
    }
    // if no link is provided, link to last page
    $html = '<div class="not-found">';
    $html .= '<img src="' . ROOTPATH . '/img/sophie/sophie-no-permission.png" alt="No permission">';
    $html .= '<div class="">';
    $html .= '<h1>';
    $html .= t('common.no_permission');
    $html .= '</h1>';
    $html .= '<p>';
    $html .= $message;
    $html .= '</p>';
    $html .= '<a href="' . ROOTPATH . $link . '" class="btn cta">';
    $html .= $linkMsg ?: t('admin.go_back_to_overview');
    $html .= '</a>';
    $html .= '</div>';
    $html .= '</div>';
    return $html;
}

function lockedPage($id)
{
    $html = '<div class="not-found">';
    $html .= '<img src="' . ROOTPATH . '/img/sophie/sophie-locked.png" alt="Locked">';
    $html .= '<div class="">';
    $html .= '<h1>';
    $html .= t('common.this_activity_is_locked');
    $html .= '</h1>';
    $html .= '<p>';
    $html .= t('common.this_activity_is_locked_and_cannot_be_edited_or_deleted_due_to_our_reportin');
    $html .= '</p>';
    $html .= '<a href="' . ROOTPATH . '/activities/view/' . $id . '" class="btn cta">';
    $html .= t('navigation.go_back_to_activity');
    $html .= '</a>';
    $html .= '</div>';
    $html .= '</div>';
    return $html;
}

function errorPage($message, $link = '/', $linkMsg = '')
{
    $html = '<div class="not-found">';
    $html .= '<img src="' . ROOTPATH . '/img/sophie/sophie-error.png" alt="Error">';
    $html .= '<div class="">';
    $html .= '<h1>';
    $html .= t('common.an_error_occurred');
    $html .= '</h1>';
    $html .= '<p>';
    $html .= $message;
    $html .= '</p>';
    $html .= '<a href="' . ROOTPATH . $link . '" class="btn cta">';
    $html .= $linkMsg ?: t('admin.go_back_to_overview');
    $html .= '</a>';
    $html .= '</div>';
    $html .= '</div>';
    return $html;
}

function abortwith($code, $item = '', $link = '', $linkMsg = '')
{
    include BASEPATH . "/php/init.php";
    include BASEPATH . "/header.php";
    if ($link == '') {
        $link = $_SERVER['HTTP_REFERER'] ?? '/activities';
        $linkMsg = t('navigation.go_back');
    }
    switch ($code) {
        case 403:
            echo noPermissionPage($item, $link, $linkMsg);
            break;
        case 404:
            echo notFoundPage($item, $link, $linkMsg);
            break;
        default:
            echo errorPage($item, $link, $linkMsg);
            break;
    }
    include BASEPATH . "/footer.php";
    die();
}


function formatBytes($bytes, $precision = 1)
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $factor = floor((strlen($bytes) - 1) / 3);
    return sprintf("%.{$precision}f", $bytes / pow(1024, $factor)) . ' ' . $units[$factor];
}

function get_contrast_color($hexcolor)
{
    $hexcolor = str_replace('#', '', $hexcolor);
    $r = hexdec(substr($hexcolor, 0, 2));
    $g = hexdec(substr($hexcolor, 2, 2));
    $b = hexdec(substr($hexcolor, 4, 2));
    $brightness = ($r * 299 + $g * 587 + $b * 114) / 1000;
    return $brightness > 128 ? '#000000' : '#FFFFFF';
}


function badgeDeprecated()
{ ?>
    <span class="badge danger" data-toggle="tooltip" data-title="<?= t('admin.this_feature_is_deprecated_and_is_currently_not_maintained') ?>">
        <i class="ph ph-warning"></i>
        <?= t('admin.deprecated') ?>
    </span>
<?php
}

function badgeBeta()
{ ?>
    <span class="badge signal" data-toggle="tooltip" data-title="<?= t('admin.this_is_a_beta_feature_and_may_not_work_as_expected_use_at_your_own_risk') ?>">
        <i class="ph ph-flask"></i>
        <?= t('admin.beta') ?>
    </span>
<?php
}

/** Create a person-list preview; null leaves unsupported originals unchanged. */
function createPersonThumbnail(string $bytes): ?array
{
    if (!function_exists('imagecreatefromstring')) return null;
    $dimensions = @getimagesizefromstring($bytes);
    if (!$dimensions || $dimensions[0] * $dimensions[1] > 20000000) return null;
    $source = @imagecreatefromstring($bytes);
    if ($source === false) return null;

    $scale = min(160 / imagesx($source), 240 / imagesy($source), 1);
    $width = max(1, (int) round(imagesx($source) * $scale));
    $height = max(1, (int) round(imagesy($source) * $scale));
    $preview = imagecreatetruecolor($width, $height);
    imagealphablending($preview, false);
    imagesavealpha($preview, true);
    imagefill($preview, 0, 0, imagecolorallocatealpha($preview, 0, 0, 0, 127));
    imagecopyresampled($preview, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
    ob_start();
    if (function_exists('imagewebp')) {
        $success = imagewebp($preview, null, 80);
        $mime = 'image/webp';
    } else {
        $success = imagepng($preview);
        $mime = 'image/png';
    }
    $thumbnail = ob_get_clean();
    imagedestroy($preview);
    imagedestroy($source);
    return $success && $thumbnail !== '' ? ['bytes' => $thumbnail, 'mime' => $mime] : null;
}

/**
 * JSON encode with hex options, e.g. for safely embedding in JavaScript.
 */
function je($var)
{
    return json_encode($var, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); 
}
