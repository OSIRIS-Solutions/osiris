<?php

require_once __DIR__ . '/DB.php';
require_once __DIR__ . '/Settings.php';

class Portfolio extends Settings
{

    private $apikey = null;
    private $preview = false;
    private $lang = 'en';
    private $apipath = '';
    private $basepath = '';

    // init
    function __construct($preview = false)
    {
        parent::__construct();

        // read portfolio settings
        $apikey = $this->get('portfolio_apikey', null);
        if (!empty($apikey)) {
            $this->apikey = $apikey;
        }
        $this->preview = $preview;

        $this->lang = 'en';
        if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'de'])) {
            $this->lang = $_GET['lang'];
        }
        $this->apipath = ($_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST']) . ROOTPATH . '/portfolio';
        $this->apipath = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . $this->apipath;

        // basepath for links depends on portfolio settings
        if ($this->preview) {
            $this->basepath = ROOTPATH . '/preview';
            $this->lang = t('common.this_language');
        } else {
            $this->basepath = $this->get('portfolio_url', ROOTPATH . '/');
            if (substr($this->basepath, -1) === '/') {
                $this->basepath = substr($this->basepath, 0, -1);
            }
            $this->basepath .= '/' . $this->lang;
        }
    }

    function printProfilePicture($user, $root = null, $class = "")
    {
        if ($root === null) {
            $root = $this->get('portfolio_url', ROOTPATH);
        }
        if ($this->isPreview()) {
            $path = ROOTPATH . '/img';
        } else {
            $path = $root . '/assets/img';
        }
        $default = '<img src="' . $path . '/no-photo.png" alt="Profilbild" class="' . $class . '">';
        $userId = null;
        if (is_array($user)) {
            $userId = $user['id'] ?? null;
        } else {
            $userId = $user;
        }
        if (empty($userId)) return $default;
        $user = $this->osiris->persons->findOne(['is_functional' => ['$ne' => true], '_id' => DB::to_ObjectID($userId)]);
        if (empty($user)) return $default;
        if (!($user['public_image'] ?? false)) {
            return $default;
        }
        if ($this->featureEnabled('db_pictures')) {
            $img = $this->osiris->userImages->findOne(['user' => $user['username']]);
            if (empty($img)) {
                return $default;
            }
            if ($img['ext'] == 'svg') {
                $img['ext'] = 'svg+xml';
            }
            return '<img src="data:image/' . $img['ext'] . ';base64,' . ($img['img']) . ' " class="' . $class . '" />';
        } else {
            $img_exist = file_exists(BASEPATH . "/img/users/{$user['username']}.jpg");
            if (!$img_exist) {
                return $default;
            }
            // make sure that caching is not an issue
            $v = filemtime(BASEPATH . "/img/users/{$user['username']}.jpg");
            $id = $user['_id'];
            if ($this->isPreview()) {
                $id = $user['username'];
            }
            $img = $path . "/users/{$id}.jpg?v=$v";
            return ' <img src="' . $img . '" alt="Profilbild" class="' . $class . '">';
        }
    }

    public function replaceLink($a)
    {
        return str_replace("href='/", "href='" . $this->basepath . "/",  $a);
    }

    public function setBasePath($path)
    {
        $this->basepath = $path;
    }

    public function getBasePath()
    {
        return $this->basepath;
    }

    /**
     * Fetch entity details from Portfolio API
     *
     * @param string $type Entity type (e.g., 'person', 'project', 'activity')
     * @param string $id Entity ID
     * @param string $view Optional view parameter
     * @param string $lang Language ('en' or 'de')
     * @return array|null Entity data or null on failure
     */
    public function fetch_entity($type, $id = '', $view = '')
    {
        // Call Portfolio API to get entity details
        $path = $this->apipath;
        $total_path = $path . '/' . urlencode($type);
        if (!empty($id) || $id === '0') {
            $total_path .= '/' . urlencode($id);
        }
        if (!empty($view)) {
            $total_path .= '/' . urlencode($view);
        }
        $total_path .= '?lang=' . urlencode($this->lang);
        if ($this->apikey !== null) {
            $total_path .= '&apikey=' . urlencode($this->apikey);
        }

        $ch = curl_init($total_path);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        $response = curl_exec($ch);
        if (!$ch || curl_errno($ch)) {
            $_SESSION['portfolio_error'] = 'Portfolio API request failed: ' . curl_error($ch);
            curl_close($ch);
            return null;
        }

        $data = json_decode($response, true);
        $status = $data['status'] ?? 200;
        if (empty($data) || $status != 200) {
            return null;
        }
        return self::doc2Arr($data['data'] ?? null);
    }

    function isPreview()
    {
        return $this->preview;
    }

    /**
     * Helper function to convert MongoDB documents to arrays
     */
    public static function doc2Arr($doc)
    {
        if (empty($doc)) return array();
        if (is_array($doc)) return $doc;
        if ($doc instanceof MongoDB\Model\BSONArray) {
            return $doc->bsonSerialize();
        }
        if ($doc instanceof MongoDB\Model\BSONDocument) {
            return iterator_to_array($doc);
        }
        if ($doc instanceof MongoDB\Driver\Cursor) {
            return DB::doc2Arr($doc->toArray());
        }
        return $doc;
    }


    function getTopics()
    {
        $topics = $this->fetch_entity('topics');
        if (empty($topics) || !is_array($topics)) {
            return [];
        }
        return $topics;
    }

    /**
     * Build hierarchy array similar to the Vue implementation.
     *
     * @param array $groups List of units (each item should have: id, parent, order, name, name_de)
     * @param string|int $id Active unit id
     * @return array hierarchy rows, each row enriched with fields like: level, active, open, openable
     */
    function build_unit_hierarchy($id): array
    {
        $id = (string)$id;
        if (empty($id)) {
            $id = '0';
        }
        $groups = $this->fetch_entity('units');

        // Build quick lookup maps
        $byId = [];
        $childrenByParent = [];
        foreach ($groups as $g) {
            if (!isset($g['id'])) continue;
            $gid = (string)$g['id'];
            $byId[$gid] = $g;
            if ($g['level'] === 0) {
                $byId['0'] = $g;
            }

            $parentId = isset($g['parent']) ? (string)$g['parent'] : '';
            if (!isset($childrenByParent[$parentId])) {
                $childrenByParent[$parentId] = [];
            }
            $childrenByParent[$parentId][] = $g;
        }

        $getGroup = function ($gid) use ($byId) {
            $gid = (string)$gid;
            return $byId[$gid] ?? null;
        };

        // If group is invalid -> root hierarchy
        $group = $getGroup($id);
        if (!$group) {
            $group = $getGroup('0');
            if (!$group) return []; // no root available
            $id = '0';
        }

        // Get children of active group
        $children = $childrenByParent[(string)($group['id'] ?? '')] ?? [];

        // If no children exist, use parent as active target (like Vue)
        if (count($children) === 0) {
            $parentId = (string)($group['parent'] ?? '0');
            $group = $getGroup($parentId) ?: $getGroup('0');
            if (!$group) return [];
            $children = $childrenByParent[(string)($group['id'] ?? '')] ?? [];
        }

        // Sort children by 'order' (optional)
        usort($children, function ($a, $b) {
            $ao = (int)($a['order'] ?? 0);
            $bo = (int)($b['order'] ?? 0);
            return $ao <=> $bo;
        });

        // Collect parents of active group
        $parents = [];
        $parent = $getGroup((string)($group['parent'] ?? ''));
        while ($parent) {
            $parents[] = $parent;
            $parent = $getGroup((string)($parent['parent'] ?? ''));
        }
        $parents = array_reverse($parents);

        // Helper that produces the "hierarchy value" object
        $getHierarchyValue = function (array $g, bool $isOpen = false, int $level = 0, string $activeId = '') use ($childrenByParent) {
            $isActive = ((string)($g['id'] ?? '') === $activeId);
            if ($activeId === '0' && $g['level'] === 0) {
                $isActive = true;
            }
            // check if group has children
            $hasChildren = false;
            if (isset($childrenByParent[(string)($g['id'] ?? '')])) {
                $hasChildren = count($childrenByParent[(string)($g['id'] ?? '')]) > 0;
            }
            return [
                'id' => (string)($g['id'] ?? ''),
                'parent' => isset($g['parent']) ? (string)$g['parent'] : '',
                'name' => $g['name'] ?? '',
                'name_de' => $g['name_de'] ?? null,
                'order' => $g['order'] ?? null,
                // These fields drive your template logic/classes
                'level' => $level,
                'active' => $isActive,
                'open' => $isOpen,          // corresponds to Vue "true" in parents + active group
                'openable' => $hasChildren,      // tweak if you want only some items to be openable
                'hide' => $g['hide'] ?? false,            // set true if you later want to hide non-relevant nodes
            ];
        };

        // Build hierarchy: parents (open), active group (open+active), children (not open)
        $hierarchy = [];
        $level = 0;

        foreach ($parents as $p) {
            $hierarchy[] = $getHierarchyValue($p, true, $level, $id);
            $level++;
        }

        // Active group
        $hierarchy[] = $getHierarchyValue($group, true, $level, $id);

        // Children of active group
        foreach ($children as $c) {
            $hierarchy[] = $getHierarchyValue($c, false, $level + 1, $id);
        }

        return $hierarchy;
    }

    function getBreadCrumb($type, $data, $base = null, $usecase = 'portfolio')
    {
        $items = [];
        if ($base === null)
            $base = $this->getBasePath();

        $id = $data['id'] ?? '';
        $name = is_array($data['name'] ?? null) || ($data['name'] ?? null) instanceof Traversable
            ? localized($data['name'], $usecase === 'portfolio' ? $this->lang : null)
            : lang($data['name'] ?? $id, $data['name_de'] ?? null);

        // Home
        if ($usecase === 'portfolio') {
            $items[] = [
                'name' => t('common.research'),
                'path' => $base . '/',
            ];
        } else if ($usecase === 'portal') {
            $items[] = [
                'name' => t('portal.portal'),
                'path' => $base . '/info',
            ];
        } else {
            switch ($type) {
                case 'activity':
                    $breadcrumb = [
                        ['name' => t('common.activities'), 'path' => "/activities"],
                        ['name' => $name, 'path' => "/activities/view/$id"],
                    ];
                    break;

                case 'person':
                    $breadcrumb = [
                        ['name' => t('portal.user'), 'path' => "/user/browse"],
                        ['name' => $name, 'path' => "/profile/$id"],
                    ];
                    break;

                case 'project':
                    $breadcrumb = [
                        ['name' => t('common.projects'), 'path' => "/projects"],
                        ['name' => $name, 'path' => "/projects/view/$id"],
                    ];
                    break;

                case 'unit':
                    $breadcrumb = [
                        ['name' => t('common.units'), 'path' => "/groups"],
                        ['name' => $name, 'path' => "/groups/view/$id"],
                    ];
                    break;
                case 'infrastructure':
                    $breadcrumb = [
                        ['name' => t('common.infrastructures'), 'path' => "/infrastructures"],
                        ['name' => $name, 'path' => "/infrastructures/view/$id"],
                    ];
                    break;
                default:
                    break;
            }
            $breadcrumb[] = ['name' => t('common.preview')];
            return $breadcrumb;
        }
        // Type-specific
        switch ($type) {
            case 'activity':
                if ($data['type'] == 'publication') {
                    $items[] = ['name' => t('portal.all_publications'), 'path' => $base . "/publications"];
                } else {
                    $items[] = ['name' => t('common.all_activities'), 'path' => $base . "/activities"];
                }
                $items[] = ['name' => $name, 'path' => $base . "/activities/view/$id"];
                break;

            case 'person':
                $items[] = ['name' => t('portal.all_staff'), 'path' => $base . "/persons"];
                $items[] = ['name' => $data['displayname'] ?? $name, 'path' => $base . "/person/$id"];
                break;

            case 'project':
                $items[] = ['name' => t('portal.all_projects'), 'path' => $base . "/projects"];
                $items[] = ['name' => $name, 'path' => $base . "/projects/view/$id"];
                break;

            case 'unit':
                // $items[] = ['name' => lang('common.units'), 'path' => $base."/groups"];
                $items[] = ['name' => $name, 'path' => $base . "/groups/view/$id"];
                break;

            case 'infrastructure':
                $items[] = ['name' => t('portal.all_infrastructures'), 'path' => $base . "/infrastructures"];
                $items[] = ['name' => $name, 'path' => $base . "/infrastructure/$id"];
                break;

            case 'topic':
                // $items[] = ['name' => lang('All Topics', 'Alle Themen'), 'path' => $base . "/topics"];
                $items[] = ['name' => $name, 'path' => $base . "/topic/$id"];
                break;
            default:
                break;
        }
        return $items;
    }

    function renderBreadCrumb($type, $data, $base = null)
    {
        $items = $this->getBreadCrumb($type, $data, $base);

        // Render breadcrumb HTML
        $html = '<div class="breadcrumb-container">
  <nav aria-label="breadcrumbs" class="container-lg">
    <ul class="breadcrumb">';
        foreach ($items as $i => $el) {
            $isLast = ($i === count($items) - 1);
            $name = e($el['name'] ?? '');
            $url = $el['path'] ?? '#';

            if (!$isLast) {
                $html .= '<li>
            <a href="' . $url . '">
              ' . $name . '
            </a>
          </li>';
            } else {
                $html .= '<li class="active" aria-current="page">
            <a>' . $name . '</a>
          </li>';
            }
        }

        $html .= '</ul>
    </nav>
</div>';

        return $html;
    }

    /** The database selection and public output use the same configured sources. */
    public static function newsFilter(array $filter, array $configuration): array
    {
        $sources = [];
        if ($configuration['original_portfolio']) {
            $sources[] = ['publication_mode' => 'outlets'];
            $sources[] = ['publication_mode' => ['$ne' => 'outlets'], 'visibility' => 'public'];
        }
        $outlets = array_column(array_filter($configuration['outlets'], static fn($outlet) => !empty($outlet['portfolio'])), 'id');
        if ($outlets) {
            $sources[] = ['outlet_requests' => ['$elemMatch' => ['outlet_id' => ['$in' => $outlets], 'status' => ['$in' => ['approved', 'released']]]]];
        }
        unset($filter['visibility']);
        return ['$and' => [$filter, ['internal_only' => ['$ne' => true]],
            $sources ? ['$or' => $sources] : ['_id' => ['$exists' => false]]]];
    }

    /** Public news output: drafts, feedback and history are never exposed. */
    public static function newsProjection(bool $detail = false): array
    {
        $fields = ['title', 'title_de', 'teaser', 'teaser_de', 'date', 'publication_mode', 'visibility',
            'internal_only', 'outlet_requests', 'editorial_contributions'];
        if ($detail) $fields = array_merge($fields, ['content', 'content_de', 'image', 'activities', 'persons', 'projects', 'infrastructures', 'topics', 'events', 'featured']);
        return ['_id' => 0, 'id' => ['$toString' => '$_id']] + array_fill_keys($fields, 1);
    }

    public static function newsOutput(array $news, array $configuration, bool $detail = false): ?array
    {
        require_once __DIR__ . '/NewsEditorial.php';
        if (($news['internal_only'] ?? false) === true) return null;
        $original = !empty($configuration['original_portfolio']) &&
            (($news['publication_mode'] ?? '') === 'outlets' || ($news['visibility'] ?? '') === 'public');
        $fields = ['id', 'date'];
        if ($detail) $fields = array_merge($fields, ['image', 'activities', 'persons', 'projects', 'infrastructures', 'topics', 'events', 'featured']);
        if ($original) {
            $fields = array_merge($fields, ['title', 'title_de', 'teaser', 'teaser_de']);
            if ($detail) $fields = array_merge($fields, ['content', 'content_de']);
        }
        $result = array_intersect_key($news, array_fill_keys($fields, true));
        $result['outlets'] = [];
        $requests = array_column(NewsEditorial::requests($news), null, 'outlet_id');
        $contributions = NewsEditorial::contributions($news);
        foreach ($configuration['outlets'] as $outlet) {
            $id = $outlet['id'];
            $request = $requests[$id] ?? [];
            $contribution = $contributions[$id] ?? null;
            if (empty($outlet['portfolio']) || $contribution === null || !NewsEditorial::isReleased($request)) continue;
            $format = ($contribution['format'] ?? 'plain') === 'html' ? 'html' : 'plain';
            $item = ['id' => $id, 'name' => ['en' => $outlet['name']['en'] ?? '', 'de' => $outlet['name']['de'] ?? ''], 'format' => $format];
            foreach (NewsOutlets::fields($outlet) as $field) {
                if ($field === 'content' && !$detail) continue;
                $item[$field] = ['en' => $contribution[$field]['en'] ?? '', 'de' => $contribution[$field]['de'] ?? ''];
                if ($field === 'content' && $format === 'html') $item[$field] = array_map('sanitize_rich_text', $item[$field]);
            }
            $result['outlets'][] = $item;
        }
        return $original || $result['outlets'] ? $result : null;
    }

    public static function newsListing(iterable $news, array $configuration): array
    {
        $result = [];
        foreach ($news as $item) {
            $item = self::newsOutput(DB::doc2Arr($item), $configuration);
            if ($item !== null) $result[] = $item;
        }
        return $result;
    }
}
