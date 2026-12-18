<?php
require_once __DIR__ . '/LocalizedFields.php';

class CustomFields
{

    private const COLLECTIONS = [
        'activities', 'projects', 'proposals', 'persons', 'groups', 'journals',
        'conferences', 'events', 'deadlines', 'infrastructures', 'initiatives', 'organizations', 'news',
    ];

    public static function isLocalized($field): bool
    {
        return filter_var($field['localized'] ?? false, FILTER_VALIDATE_BOOLEAN) && in_array($field['format'] ?? '', ['string', 'text', 'text-format'], true);
    }

    public static function preservesNumericStrings($field): bool
    {
        return in_array($field['format'] ?? null, ['string', 'text', 'text-format', 'list', 'str-list'], true);
    }

    /** Stable field IDs remain usable in saved searches, independently of UI language. */
    public static function queryPaths($database): array
    {
        $paths = [];
        foreach ($database->adminFields->find() as $field) {
            if (self::isLocalized($field)) $paths[$field['id']] = $field['id'] . '.en';
        }
        return $paths;
    }

    public static function filterPaths(array $filter, array $paths): array
    {
        $result = [];
        foreach ($filter as $key => $value) {
            $result[$paths[$key] ?? $key] = in_array($key, ['$and', '$or', '$nor'], true)
                ? array_map(fn($clause) => self::filterPaths($clause, $paths), $value) : $value;
        }
        return $result;
    }

    /** Normal saves only configure new fields; existing localization is immutable. */
    public static function definitionValues(array $definition, $previous = []): array
    {
        $definition['localized'] = !empty($previous)
            ? self::isLocalized($previous)
            : filter_var($definition['localized'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $definition['format'] ??= $previous['format'] ?? 'string';
        if (self::isLocalized($previous) && $definition['format'] !== $previous['format']) {
            throw new InvalidArgumentException(t('admin.localized_field_locked'));
        }
        if ($definition['localized'] && !in_array($definition['format'], ['string', 'text', 'text-format'], true)) {
            throw new InvalidArgumentException(t('admin.localized_text_formats_only'));
        }
        return $definition;
    }

    /** Explicit, one-way conversion. Existing maps make retries idempotent. */
    public static function convertToLocalized($field, $database): void
    {
        if (self::isLocalized($field)) return;
        if (!in_array($field['format'] ?? '', ['string', 'text', 'text-format'], true)) {
            throw new InvalidArgumentException(t('admin.localized_text_formats_only'));
        }
        $id = $field['id'];
        if (!preg_match('/^[A-Za-z0-9_-]+$/D', $id)) throw new InvalidArgumentException('Invalid field ID.');
        foreach (self::COLLECTIONS as $collection) {
            foreach ($database->$collection->find([$id => ['$exists' => true]]) as $document) {
                $value = $document[$id] ?? null;
                if ($value instanceof Traversable) $value = iterator_to_array($value);
                if ($value === null || is_array($value)) continue;
                $database->$collection->updateOne(['_id' => $document['_id']], ['$set' => [$id => ['en' => (string) $value]]]);
            }
        }
        $database->adminFields->updateOne(['id' => $id], ['$set' => ['localized' => true]]);
    }

    public $fields = array();
    public $form = array();
    private DB $DB;
    private $user = '';
    private $lang = 'en';
    public $usecase = 'list';

    function __construct($form = array())
    {

        $this->form = DB::doc2Arr($form);

        $this->DB = new DB;
        $this->fields = $this->DB->db->adminFields->find([], ['sort' => ['name' => 1]])->toArray();
        $this->fields = array_column($this->fields, null, 'id');

        $this->user = $_SESSION['username'] ?? '';
        $this->lang = t('common.this_language');
    }

    public function name(string $module)
    {
        $field = $this->fields[$module] ?? null;
        if (!isset($field)) return $module;
        return e($this->lang($field['name'], $field['name_de'] ?? null));
    }


    public function value(string $module, $default = '')
    {
        $field = $this->fields[$module] ?? null;
        if (!isset($field)) return $default;

        if (!empty($field['conditional']) && ConditionalFields::answer($field, $this->form) !== true) return '';
        $format = $field['format'] ?? '';
        if (!array_key_exists($field['id'], $this->form)) return $default;

        $val = ($this->form[$field['id']] ?? '');
        if (self::isLocalized($field)) $val = localized($val);
        if ($val instanceof Traversable) $val = iterator_to_array($val);

        if ($format == 'date') {
            if (!class_exists(Document::class)) require_once __DIR__ . '/Document.php';
            return Document::format_date($val);
        }
        if ($format == 'url' && !empty($val) && $val != '-') {
            if (!preg_match('~^https?://~i', $val)) return e($val);
            return '<a href="' . e($val) . '" target="_blank" rel="noopener noreferrer" class="link">' . e($val) . '</a>';
        }

        // only in german because standard is always english
        if (isset($field['values']) && !empty($field['values'])) {
            if (is_array($val)) {
                $values = [];
                foreach ($val as $v) {
                    // check if the value is in the custom field values
                    foreach ($field['values'] as $f) {
                        if (in_array($v, DB::doc2Arr($f))) {
                            $values[] = $this->lang(...$f);
                            continue 2;
                        }
                    }
                    $values[] = $v;
                }
                return implode(", ", $values);
            } else {
                foreach ($field['values'] as $f) {
                    if (in_array($val, DB::doc2Arr($f))) return $this->lang(...$f);
                }
            }
        }

        if ($val === true || $val === false) {
            if ($this->usecase == 'list') return $val ? t('common.yes') : t('common.no');
            if (!isset($field['name'])) {
                $field['name'] = $module;
            }
            $label = '[' . $this->lang($field['name'], $field['name_de'] ?? null) . ']';
            return $val ? $label : '';
        }
        if (is_array($val)) {
            return implode(", ", array_map(function ($item) {
                return e(strval($item));
            }, $val));
        }
        if (is_string($val) && $format !== 'text-format') {
            return e($val);
        }
        return $val;
    }

    private function lang($en, $de = null)
    {
        if ($de === null) return $en;
        if ($this->lang == "de") return $de;
        return $en;
    }


    private function val(string $module, $default = '')
    {
        $val = $this->form[$module] ?? $default;
        if (is_string($val)) {
            return e($val);
        }
        return $val;
    }

    function render_help(?string $text): string
    {
        if (!$text) return '';
        // $hid = 'help-'.preg_replace('/[^a-z0-9_-]+/i','-',$inputId);
        return '<div class="form-help" role="note">' . $text . '</div>';
    }

    function custom_field(string $module, $req = false, $props = [])
    {
        $field = $this->DB->db->adminFields->findOne(['id' => $module]);
        if (!isset($field)) {
            echo '<b>Data field <code>' . $module . '</code> is not defined. </b>';
            return;
        }
        if (!empty($field['conditional']) && empty($props['_conditional_input'])) {
            ConditionalFields::render($field, $this->form, $req, $props, function () use ($module, $req, $props) {
                $props['_conditional_input'] = true;
                $props['width'] = 12;
                $this->custom_field($module, $req, $props);
            });
            return;
        }
        $width = $field['width'] ?? 12;
        // $width = 12 / $width;
        $labelClass = ($req ? "required" : "");
        $label = lang($field['name'] ?? $field['id'], $field['name_de'] ?? null);
        $help = '';

        if (isset($props['label'])) {
            $label = lang($props['label'], $props['label_de'] ?? null);
        }
        if (isset($props['width']) && $props['width'] > 0 && $props['width'] <= 12) {
            $width = $props['width'];
        }
        if (isset($props['required']) && $props['required'] == true) {
            $labelClass = "required";
        }
        if (isset($props['help'])) {
            $help = lang($props['help'], $props['help_de'] ?? null);
            $labelClass .= " has-help";
        }

        if (CustomFields::isLocalized($field)) {
            $form = $this->form;
            if (!array_key_exists($module, $form)) $form[$module] = $field['default'] ?? '';
            echo '<div class="data-module col-sm-' . $width . '" data-module="' . e($module) . '">';
            localizedField($form, $module, e($label), [
                'type' => ['string' => 'text', 'text' => 'textarea', 'text-format' => 'richtext'][$field['format']],
                'required' => $req || !empty($props['required']),
            ]);
            echo $this->render_help($help);
            echo '</div>';
            return;
        }

        if ($field['format'] == 'bool') {
            echo '<div class="data-module col-sm-' . $width . '" data-module="' . $module . '">';
            echo '<label for="' . $module . '" class="' . $labelClass . ' floating-title">' . $label . '</label>';

            $val = boolval($this->val($module, $field['default'] ?? ''));
            echo '<br>
                <div class="custom-radio d-inline-block">
                    <input type="radio" id="' . $module . '-true" value="true" name="values[' . $module . ']" ' . ($val == true ? 'checked' : '') . '>
                    <label for="' . $module . '-true">' . t('common.yes') . '</label>
                </div>
                <div class="custom-radio d-inline-block ml-20">
                    <input type="radio" id="' . $module . '-false" value="false" name="values[' . $module . ']" ' . ($val == false ? 'checked' : '') . '>
                    <label for="' . $module . '-false">' . t('common.no') . '</label>
                </div>';
            echo $this->render_help($help);
            echo '</div>';
            return;
        } elseif ($field['format'] == 'bool-check') {
            echo '<div class="data-module col-sm-' . $width . '" data-module="' . $module . '">';
            echo '<input type="hidden" name="values[' . $module . ']" value="false">';
            echo '<div class="custom-checkbox">';
            echo '<input type="checkbox" id="' . $module . '" name="values[' . $module . ']" value="true" ' . ($this->val($module, $field['default'] ?? '') == 'true' ? 'checked' : '') . '>';
            echo '<label for="' . $module . '">' . $label . '</label>';
            echo '</div>';
            echo $this->render_help($help);
            echo '</div>';
            return;
        }
        $value = ($this->val($module, ''));
        if (!array_key_exists($module, $this->form) && isset($field['default']) && !empty($field['default'])) {
            $value = $field['default'];
        }

        if ($field['format'] == 'wikidata') {
?>
            <style>
                .wikidata-results {
                    margin-top: .5rem;
                    border: 1px solid var(--border-color, #ddd);
                    border-radius: .5rem;
                    overflow: hidden;
                }

                .wikidata-result {
                    display: block;
                    width: 100%;
                    padding: .75rem;
                    text-align: left;
                    background: white;
                    border: 0;
                    border-bottom: 1px solid #eee;
                    cursor: pointer;
                }

                .wikidata-result:hover {
                    background: #f6f8f8;
                }

                .wikidata-result span,
                .wikidata-selection span {
                    display: block;
                    color: #666;
                }

                .wikidata-result small,
                .wikidata-selection small {
                    color: #888;
                }

                .wikidata-selection {
                    margin-top: .75rem;
                    padding: .75rem;
                    border-radius: .5rem;
                    background: #f3fafa;
                    display: flex;
                    gap: 1rem;
                    align-items: center;
                    justify-content: space-between;
                }
            </style>
            <div class="data-module col-sm-<?= $width ?> wikidata-widget" id="wikidata-widget-<?= $module ?>" data-lang="<?= t('common.this_language') ?>" data-module="<?= $module ?>">
                <label for="wikidata-search-<?= $module ?>" class="<?= $labelClass ?> floating-title"><?= $label ?></label>
                <input type="text" class="wikidata-search form-control"
                    placeholder="<?= t('common.search_wikidata') ?>">

                <input type="hidden" name="values[<?= $module ?>][id]" class="wikidata-id" value="<?= $value['id'] ?? '' ?>">
                <input type="hidden" name="values[<?= $module ?>][label]" class="wikidata-label" value="<?= $value['label'] ?? '' ?>">
                <input type="hidden" name="values[<?= $module ?>][description]" class="wikidata-description" value="<?= $value['description'] ?? '' ?>">

                <div class="wikidata-results"></div>
                <div class="wikidata-selected">
                    <?php if (!empty($value) && isset($value['id'])): ?>
                        <div class="wikidata-selection" data-id="<?= $value['id'] ?>">
                            <div>
                                <strong><?= $value['label'] ?? $value['id'] ?></strong>
                                <span><?= $value['description'] ?? '' ?></span>
                            </div>
                            <button type="button" class="btn btn-sm btn-light" onclick="removeWikidataSelection(this);">&times;</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <script>
                initWikidataWidget($("#wikidata-widget-<?= $module ?>"));
            </script>
        <?php
            return;
        }

        if ($field['format'] == 'text-format') {
            $value = $this->form[$module] ?? '';
            if (empty($value)) $value = $field['default'] ?? '';
            $value = RichText::sanitize((string) $value);
            $id = rand(1000, 9999);
        ?>
            <div class="data-module col-sm-<?= $width ?> lang-<?= t('common.this_language') ?>" data-module="<?= $module ?>">
                <label for="description" class="floating-title <?= $labelClass ?>"><?= $label ?></label>
                <div class="form-group title-editor" id="<?= $module ?>-quill"><?= $value ?></div>
                <textarea name="values[<?= $module ?>]" id="<?= $module ?>" class="d-none" readonly><?= e($value) ?></textarea>

                <script>
                    quillEditor('<?= $module ?>');
                </script>
                <?= $this->render_help($help) ?>
            </div>
        <?php
            return;
        }
        if ($field['format'] == 'str-list') {
            $rand_id = bin2hex(random_bytes(4));
        ?>

            <div class="data-module col-sm-<?= $width ?>" data-module="<?= $module ?>">
                <label for="list-input-<?= $rand_id ?>" class="<?= $labelClass ?> floating-title"><?= $label ?></label>
                <div id="list-widget-<?= $rand_id ?>" class="list-widget" data-name="values[<?= $module ?>][]">
                    <input
                        id="list-input-<?= $rand_id ?>"
                        class="list-widget-input"
                        type="text"
                        autocomplete="off"
                        placeholder="<?= t('common.enter_value_and_press_enter') ?>" />
                </div>
                <?= $this->render_help($help) ?>
            </div>
            <script>
                initListWidget($("#list-widget-<?= $rand_id ?>"), <?= je($this->val($module, [])) ?>);
            </script>
        <?php
            return;
        }

        if ($field['format'] == 'list' && ($field['multiple'] ?? false)) {
        ?>
            <div class="data-module col-sm-<?= $width ?>" data-module="<?= $module ?>">
                <label for="<?= $module ?>" class="<?= $labelClass ?> floating-title"><?= $label ?>

                    <?= $this->render_help($help) ?>
                </label>
                <select class="form-control" name="values[<?= $module ?>][]" id="<?= $module ?>" <?= $labelClass ?> multiple <?= $labelClass ?>>
                    <?php
                    if ($value instanceof MongoDB\Model\BSONArray) {
                        $value = DB::doc2Arr($value);
                    }
                    foreach ($field['values'] as $opt) {
                        // if is type MongoDB\Model\BSONArray, convert to array
                        if ($opt instanceof MongoDB\Model\BSONArray) $opt = DB::doc2Arr($opt);
                        $val = $opt;
                        if (is_array($opt)) {
                            $val = $opt[0];
                            $opt = lang(...$opt);
                        }
                        $selected = false;
                        if (is_array($value)) {
                            $selected = in_array($val, $value);
                        } else {
                            $selected = ($value == $val);
                        }
                    ?>
                        <option <?= ($selected ? 'selected' : '') ?> value="<?= $val ?>"><?= $opt ?></option>
                    <?php
                    }
                    ?>
                </select>
            </div>
            <script>
                $('#<?= $module ?>').multiSelect({});
            </script>
            <?php
            return;
        }

        echo '<div class="data-module floating-form col-sm-' . $width . '" data-module="' . $module . '">';

        switch ($field['format']) {
            case 'string':
                // make sure that value is string
                if (!is_string($value)) {
                    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                    $value = e($value);
                }
                echo '<input type="text" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . $value . '" placeholder="custom-field">';
                break;
            case 'text':
                echo '<textarea name="values[' . $module . ']" id="' . $module . '" cols="30" rows="5" class="form-control" placeholder="custom-field" ' . $labelClass . '>' . $value . '</textarea>';
                break;
            case 'int':
                echo '<input type="number" step="1" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . $value . '" placeholder="custom-field">';
                break;
            case 'float':
                echo '<input type="number" step="any" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . $value . '" placeholder="custom-field">';
                break;
            case 'list':
                $multiple = $field['multiple'] ?? false;
                $name = 'values[' . $module . ']' . ($multiple ? '[]' : '');
                echo '<select class="form-control" name="' . $name . '" id="' . $module . '" ' . $labelClass . ' ' . ($multiple ? 'multiple' : '') . '>';
                if (!$req) {
                    echo '<option value="" ' . (empty($value) ? 'selected' : '') . '>-</option>';
                }
                if ($value instanceof MongoDB\Model\BSONArray) {
                    $value = DB::doc2Arr($value);
                }
                // keep track if any field was selected
                $any = empty($value) || $value == ($field['default'] ?? ''); // empty value is also a selection

                foreach ($field['values'] as $opt) {
                    // if is type MongoDB\Model\BSONArray, convert to array
                    if ($opt instanceof MongoDB\Model\BSONArray) $opt = DB::doc2Arr($opt);
                    $val = $opt;
                    if (is_array($opt)) {
                        $val = $opt[0];
                        $opt = lang(...$opt);
                    }
                    $selected = false;
                    if (is_array($value)) {
                        $selected = in_array($val, $value);
                    } else {
                        $selected = ($value == $val);
                    }
                    if ($selected) $any = true;
                    echo '<option ' . ($selected ? 'selected' : '') . ' value="' . $val . '">' . $opt . '</option>';
                }
                if ($field['others'] ?? false) {
                    // if nothing was selected but value is not empty, select others
                    echo '<option ' . (!$any ? 'selected' : '') . ' value="others">' . t('common.others_please_specify') . ':</option>';
                    // echo '</select>';
            ?>
            <?php
                }
                echo '</select>';
                break;
            case 'date':
                echo '<input type="date" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . valueFromDateArray($value) . '" placeholder="custom-field">';
                break;
            case 'url':
                echo '<input type="url" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . $value . '" placeholder="custom-field">';
                break;
            default:
                echo '<input type="text" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . $value . '">';
                break;
        }

        echo '<label for="' . $module . '" class="' . $labelClass . '">' . $label . '</label>';
        echo $this->render_help($help);

        if ($field['format'] == 'list' && ($field['others'] ?? false)) {
            $any = $any ?? true;
            echo '<input type="text" class="other-input ' . ($any ? 'hidden" disabled' : '"') . ' name="values[' . $module . ']" id="' . $module . '-others" ' . $labelClass . ' value="' . $value . '">';
            ?>
            <script>
                $('#<?= $module ?>').on('change', function() {
                    if ($(this).val() == 'others') {
                        $('#<?= $module ?>-others').removeClass('hidden').attr('disabled', false);
                    } else {
                        $('#<?= $module ?>-others').addClass('hidden').attr('disabled', true);
                    }
                });
            </script>
            <style>
                .other-input {
                    color: var(--text-color);
                    background-color: white;
                    border: var(--border-width) solid var(--border-color);
                    border-radius: var(--border-radius);
                }

                .other-input::before {
                    content: '<?= t('common.other_CustomFields') ?>';
                    display: inline-block;
                }
            </style>
<?php
        }
        echo '</div>';
    }
}
