<?php

/**
 * Edit details of a organization
 * Created in cooperation with DSMZ
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 *
 * @package     OSIRIS
 * @since       1.3.8
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

function val($index, $default = '')
{
    $val = $GLOBALS['form'][$index] ?? $default;
    if (is_string($val)) {
        return e($val);
    }
    if ($val instanceof MongoDB\Model\BSONArray) {
        return implode(',', DB::doc2Arr($val));
    }
    return $val;
}

function sel($index, $value)
{
    return strtolower(val($index)) == strtolower($value) ? 'selected' : '';
}

$form = $GLOBALS['form'] ?? [];

if (empty($form) || !isset($form['_id'])) {
    $formaction = ROOTPATH . "/crud/organizations/create";
    $url = ROOTPATH . "/organizations/view/*";
} else {
    $formaction = ROOTPATH . "/crud/organizations/update/" . $form['_id'];
    $url = ROOTPATH . "/organizations/view/" . $form['_id'];
}

?>

<div class="container" style="max-width: 80rem;">
    <?php if (empty($form) || !isset($form['_id'])) { ?>

        <h1 class="title">
            <i class="ph-duotone ph-building-office" aria-hidden="true"></i>
            <?= t('organizations.new_organisation') ?>
        </h1>

    <?php } else { ?>
        <h1 class="title">
            <i class="ph-duotone ph-building-office" aria-hidden="true"></i>
            <?= t('organizations.edit_organisation') ?>
        </h1>
    <?php } ?>
    <form action="<?= $formaction ?>" method="post" class="form">
        <input type="hidden" name="redirect" value="<?= $url ?>">

        <?php if (!isset($form['_id'])): ?>
            <?php
            $orgSearch = ['id' => 'organization-prefill', 'mode' => 'prefill', 'label' => t('organizations.search_in_ror')];
            include BASEPATH . '/components/organization-search.php';
            ?>
            <p class="text-muted mt-0"><?= t('organizations.ror_prefill_hint') ?></p>
        <?php endif; ?>

        <div class="form-group">
            <label for="ror">
                <?= t('organizations.ror_id') ?>
                <!-- <span class="badge kdsf">KDSF-B-15-1</span> -->
            </label>

            <div class="input-group">
                <input type="text" class="form-control" name="values[ror]" id="ror" value="<?= $form['ror'] ?? '' ?>">
                <div class="input-group-append" data-toggle="tooltip" data-title="<?= t('organizations.retreive_updated_information_from_ror') ?>">
                    <button class="btn" type="button" onclick="updateOrgByROR($('#ror').val())"><i class="ph ph-arrows-clockwise"></i></button>
                </div>
            </div>
        </div>

        <h5>
            <?= t('organizations.basic_information') ?>
        </h5>

        <div class="form-group">
            <label for="name" class="required">
                <?= t('common.name_of_the_organisation') ?>
                <!-- <span class="badge kdsf">KDSF-B-15-2</span> -->
            </label>
            <input type="text" class="form-control" name="values[name]" id="name" required value="<?= $form['name'] ?? '' ?>">
        </div>

        <div class="form-group">
            <label for="synonym-input"><?= t('common.synonyms_alternative_names_acronyms') ?></label>

            <div id="list-widget" class="list-widget" data-name="values[synonyms][]">
                <input
                    id="synonym-input"
                    class="list-widget-input"
                    type="text"
                    autocomplete="off"
                    placeholder="Synonym eingeben und Enter drücken" />
            </div>
        </div>

        <!-- url -->
        <div class="form-group">
            <label for="org-url"><?= t('organizations.url_of_the_organisation') ?></label>
            <input type="url" class="form-control" name="values[url]" id="org-url" value="<?= $form['url'] ?? '' ?>">
        </div>

        <div class="row row-eq-spacing">
            <!-- <div class="col-sm">
                <label for="type_kdsf">
                    <?= t('common.type_of_organisation') ?>
                </label>
                <select name="values[org_type]" id="org_type" class="form-control">
                    <option value="" disabled <?= sel('org_type', '') ?>><?= t('common.select_type') ?></option>
                    <option value="university" <?= sel('org_type', 'university') ?>><?= t('organizations.university') ?></option>
                    <option value="applied-sciences" <?= sel('org_type', 'applied-sciences') ?>><?= t('organizations.university_of_applied_sciences') ?></option>
                    <option value="research-institute" <?= sel('org_type', 'research-institute') ?>><?= t('organizations.research_institute') ?></option>
                    <option value="funder" <?= sel('org_type', 'funder') ?>><?= t('common.funder') ?></option>
                    <option value="healthcare" <?= sel('org_type', 'healthcare') ?>><?= t('common.healthcare') ?></option>
                    <option value="company" <?= sel('org_type', 'company') ?>><?= t('organizations.company') ?></option>
                    <option value="other" <?= sel('org_type', 'other') ?>><?= t('common.other') ?></option>
                </select>
            </div> -->
            <div class="col-sm">
                <label for="type">
                    <?= t('organizations.type_of_organisation_from_ror') ?>
                </label>
                <select name="values[type]" id="type" class="form-control">
                    <option value="" disabled <?= sel('type', '') ?>><?= t('common.select_type') ?></option>
                    <option value="education" <?= sel('type', 'education') ?>><?= t('common.education') ?></option>
                    <option value="funder" <?= sel('type', 'funder') ?>><?= t('common.funder') ?></option>
                    <option value="healthcare" <?= sel('type', 'healthcare') ?>><?= t('common.healthcare') ?></option>
                    <option value="company" <?= sel('type', 'company') ?>><?= t('common.company') ?></option>
                    <option value="archive" <?= sel('type', 'archive') ?>><?= t('common.archive') ?></option>
                    <option value="nonprofit" <?= sel('type', 'nonprofit') ?>><?= t('common.non_profit') ?></option>
                    <option value="government" <?= sel('type', 'government') ?>><?= t('common.government') ?></option>
                    <option value="facility" <?= sel('type', 'facility') ?>><?= t('common.facility') ?></option>
                    <option value="other" <?= sel('type', 'other') ?>><?= t('common.other') ?></option>
                </select>
            </div>
        </div>




        <h5>
            <?= t('organizations.location_information') ?>
        </h5>
        <div class="row row-eq-spacing mt-0">

            <div class="col-sm">
                <label for="location">
                    <?= t('common.location_edit') ?>
                </label>
                <input type="text" class="form-control" name="values[location]" id="location" value="<?= $form['location'] ?? '' ?>">
            </div>

            <div class="col-sm">
                <label for="country">
                    <?= t('common.country') ?>
                    <!-- <span class="badge kdsf">KDSF-B-15-3</span> -->
                </label>
                <select name="values[country]" id="country" class="form-control">
                    <option value="" disabled <?= sel('country', '') ?>><?= t('common.select_country') ?></option>
                    <?php foreach ($DB->getCountries(t('common.field_name_language')) as $key => $value) { ?>
                        <option value="<?= $key ?>" <?= sel('country', $key) ?>><?= $value ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>


        <div class="row row-eq-spacing align-items-end">
            <div class="col-sm">
                <label for="lat">
                    <?= t('common.latitude') ?>
                </label>
                <input type="number" class="form-control" name="values[lat]" id="lat" value="<?= $form['lat'] ?? '' ?>" step="any">
            </div>
            <div class="col-sm">
                <label for="lng">
                    <?= t('common.longitude') ?>
                </label>
                <input type="number" class="form-control" name="values[lng]" id="lng" value="<?= $form['lng'] ?? '' ?>" step="any">
            </div>
            <div class="col-sm">
                <button type="button" class="btn" onclick="getCoordinates('#location', '#country', '#lat', '#lng')">
                    <i class="ph ph-map-pin"></i>
                    <?= t('common.get_coordinates_by_location') ?>
                </button>
            </div>
        </div>

        <small class="text-muted">
            <?= t('common.geographical_coordinates_are_required_to_correctly_display_the_organisation') ?>
        </small>
        <br><br>


        <script src="<?= ROOTPATH ?>/js/list-widget.js?v=<?= OSIRIS_BUILD ?>"></script>
        <script src="<?= ROOTPATH ?>/js/organizations.js?v=<?= OSIRIS_BUILD ?>"></script>
        <script>
            let organizationSynonyms;
            $(function() {
                organizationSynonyms = initListWidget($("#list-widget"), <?= je($form['synonyms'] ?? []) ?>);
                document.getElementById('organization-prefill')?.addEventListener('organization:selected', event => {
                    fillOrganizationForm(event.detail);
                });
            });
            $('#ror').on('change', function() {
                const ror = $(this).val();
                $(this).removeClass('is-invalid');
                $('#submit').prop('disabled', false);
                if (!ror || ror.length === 0) {
                    return;
                }

                // check if ROR is missing the https://
                if (ror.match(/^0[a-z|0-9]{6}[0-9]{2}$/)) {
                    $(this).val('https://ror.org/' + ror);
                    toastWarning(<?= je(t('organizations.ror_id_is_missing_the_url_prefix_we_updated_that_for_you_please_check')) ?>);
                    return;
                }

                // check if ROR is valid
                const regex = /^(https?:\/\/)?(www\.)?ror\.org\/0[a-z|0-9]{6}[0-9]{2}$/;
                if (!regex.test(ror)) {
                    toastError(<?= je(t('organizations.invalid_ror_id_format_please_enter_a_valid_ror_id')) ?>);
                    $(this).addClass('is-invalid');
                    $('#submit').prop('disabled', true);
                    return;
                }

            });

            function fillOrganizationForm(org) {
                for (const field of ['ror', 'name', 'type', 'location', 'country', 'lat', 'lng']) {
                    $('#' + field).val(org[field] ?? '');
                }
                $('#org-url').val(org.url ?? '');
                $('#list-widget .list-widget-item').remove();
                (org.synonyms || []).forEach(value => organizationSynonyms.addItem(value));
                $('#ror').trigger('change');
            }

            function updateOrgByROR(ror) {
                console.info('updateOrgByROR')
                if (!ror) {
                    toastError('Please provide a ROR ID')
                    return
                }
                var url = 'https://api.ror.org/v2/organizations/' + ror.trim().replace(/^https?:\/\/(?:www\.)?ror\.org\//i, '').replace(/\/$/, '')
                $.ajax({
                    type: "GET",
                    url: url,
                    dataType: "json",
                    beforeSend: function() {
                        $('.loader').addClass('show')
                    },
                    success: function(response) {
                        $('.loader').removeClass('show')
                        var org = translateROR(response)
                        if (org.ror) {
                            fillOrganizationForm(org)
                            toastSuccess('Organization information updated from ROR')
                        } else {
                            toastError('ROR ID not found')
                        }
                    },
                    error: function(response) {
                        var errors = response.responseJSON.errors
                        if (errors) {
                            toastError(errors.join(', '))
                        } else {
                            toastError(response.responseText)
                        }
                        $('.loader').removeClass('show')
                    }
                })
            }
        </script>

        <button type="submit" class="btn secondary" id="submit"><?= t('action.save') ?></button>
    </form>
</div>