function navigate(key) {
    $('section').hide()
    $('section#' + key).show()

    $('.pills .btn').removeClass('active')
    $('.pills .btn#btn-' + key).addClass('active')

    // hash
    window.location.hash = 'section-' + key;
}

function addName(evt, el) {
    var group = $('<div class="input-group d-inline-flex w-auto m-5"> ')
    group.append('<input type="text" name="values[names][]" value="" required class="form-control">')
    // var input = $()
    var btn = $('<a class="btn text-danger">')
    btn.on('click', function () {
        $(this).closest('.input-group').remove();
    })
    btn.html('&times;')

    group.append($('<div class="input-group-append">').append(btn))
    // $(el).prepend(group);
    $(group).insertBefore(el);
}

function addResearchInterest(evt) {
    const list = document.getElementById('research-interests');
    const template = document.getElementById('research-interest-template');
    if (!list || !template) return;

    if (list.querySelectorAll(':scope > .research-interest').length >= 5) {
        toastError(lang('people.max_5_research_interests'));
        return;
    }

    const activeLanguage = list.querySelector('.localized-language-tab.active')?.dataset.language;
    const index = Number(list.dataset.nextIndex || 0);
    const wrapper = document.createElement('div');
    wrapper.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(index)).trim();
    const row = wrapper.firstElementChild;
    list.appendChild(row);
    list.dataset.nextIndex = String(index + 1);

    const tab = activeLanguage
        ? Array.from(row.querySelectorAll('.localized-language-tab'))
            .find(item => item.dataset.language === activeLanguage)
        : row.querySelector('.localized-language-tab.active');
    if (tab) selectLocalizedLanguage(tab, false);
    row.querySelectorAll('.localized-value').forEach(updateLocalizedLanguageStatus);

    const input = row.querySelector('.localized-language-panel:not([hidden]) .localized-value');
    input?.focus();
}

function removeResearchInterest(button) {
    const list = button.closest('#research-interests');
    button.closest('.research-interest')?.remove();
    list?.querySelectorAll('.localized-value').forEach(updateLocalizedLanguageStatus);
}

$(document).ready(function () {

    // read hash to navigate
    var hash = window.location.hash;
    if (hash) {
        hash = hash.replace('#section-', '')
        // check if hash is a valid section
        if ($(`section#${hash}`).length > 0) {
            navigate(hash);
        }
    }

    $.ajax({
        url: ROOTPATH + "/api/groups/tree",
        method: "GET",
        dataType: "json",
        success: function (response) {
            if (response.status === 200) {
                generateCheckboxTree(response.data, $('#organization-tree'));

                // Markiere die vorausgewählten Organisationseinheiten
                preselectCheckboxes(selectedOrgIds);

                // Aktualisiere die Eltern-Checkboxen und öffne die Listen, falls notwendig
                selectedOrgIds.forEach(function (id) {
                    var $checkbox = $('#' + id);
                    updateParentCheckboxes($checkbox);
                    // Öffne die untergeordneten Listen
                    $checkbox.closest('li').parents('ul').show();
                    // Ändere das Icon der Eltern auf "expanded"
                    $checkbox.closest('li').parents('li').find('> span > .toggle-icon').addClass('expanded');
                });
            }
        }
    });
    // Toggle Funktion
    $(document).on('click', '.toggle-icon', function () {
        var $this = $(this);
        $this.parent().siblings('ul').slideToggle(); // Klappt die untergeordneten Einheiten ein/aus
        $this.toggleClass('expanded'); // Wechselt das Icon zwischen plus/minus
    });
    // Event für die Checkbox-Änderung
    $(document).on('change', 'input[type="checkbox"]', function () {
        var $this = $(this);

        // Markiere alle Kinder je nach dem Zustand der aktuellen Checkbox
        // $this.closest('li').find('ul input[type="checkbox"]').prop('checked', $this.is(':checked'));

        if (!$this.is(':checked')) {
            // check if children are checked and intermediate this box
            var $childCheckboxes = $this.closest('li').find('ul input[type="checkbox"]:checked');
            if ($childCheckboxes.length > 0) {
                $this.prop('indeterminate', true);
            }
        }

        // Aktualisiere die Eltern-Checkboxen
        updateParentCheckboxes($this);
    });

});

function generateCheckboxTree(node, $container, depth = 0) {
    var $li = $('<li></li>');
    console.log(node);

    var $span = $('<span></span>');

    var $checkbox = $('<input type="checkbox">').attr('id', node.id).attr('name', 'values[depts][]').val(node.id);
    var $label = $('<label></label>').attr('for', node.id).text(node.name);

    var inactive = node.inactive ?? false;
    if (inactive){
        $li.addClass('inactive')
    }

    // Nur wenn es Kinder gibt, wird das Plus-Icon hinzugefügt
    if (node.children && node.children.length > 0) {
        var $icon = $('<i class="ph ph-caret-right toggle-icon"></i>'); // Phosphoricon Plus-Symbol
        $span.append($icon);
    }

    $span.append($checkbox).append($label);
    $li.append($span);

    if (node.children && node.children.length > 0) {
        var $childrenContainer = $('<ul></ul>');

        // Ebene 2 und tiefer werden standardmäßig zugeklappt
        if (depth >= 1) {
            $childrenContainer.hide();
        }

        $.each(node.children, function (index, child) {
            generateCheckboxTree(child, $childrenContainer, depth + 1);
        });
        $li.append($childrenContainer);
    }

    if (depth === 0) {
        var $ul = $('<ul></ul>');
        $ul.append($li);
        $container.append($ul);
    } else {
        $container.append($li);
    }
}


// Funktion zum Aktualisieren der Eltern-Checkboxen
function updateParentCheckboxes($checkbox) {
    var $parentLi = $checkbox.parents('li').first().parent().closest('li');

    // if parent list is checked already: keep it
    if ($parentLi.find('> span > input[type="checkbox"]').is(':checked')) {
        return;
    }

    if ($parentLi.length > 0) {
        var $childCheckboxes = $parentLi.find('ul input[type="checkbox"]');
        var allChecked = $childCheckboxes.length === $childCheckboxes.filter(':checked').length;
        var noneChecked = $childCheckboxes.filter(':checked').length === 0;

        if (noneChecked) {
            $parentLi.find('> span > input[type="checkbox"]').prop({
                checked: false,
                indeterminate: false
            });
        } else {
            $parentLi.find('> span > input[type="checkbox"]').prop({
                checked: false,
                indeterminate: true
            });
        }

        // Rekursiv die Eltern aktualisieren
        updateParentCheckboxes($parentLi.find('> span > input[type="checkbox"]'));
    }
}

// Funktion zum Vorab-Auswählen der Checkboxen
function preselectCheckboxes(selectedIds) {
    selectedIds.forEach(function (id) {
        $('#' + id).prop('checked', true);
    });
}

function updateScienceUnit(user, unit){
    
    $.ajax({
        url: ROOTPATH + "/crud/users/update-science-unit",
        method: "POST",
        data: {
            user: user,
            unit: unit
        },
        dataType: "html",
        success: function (response) {
            toastSuccess(response);
            location.reload();

        }
    });
}

// Validator functions

function validateEmail(element) {
    var email = String($(element).val() || '').replace(/\s+/g, '');
    $(element).val(email);
    var regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (email === '') {
        $(element).removeClass('is-invalid');
        $(element).removeClass('is-valid');
        return [true, ''];
    } else if (!regex.test(email)) {
        $(element).addClass('is-invalid');
        $(element).removeClass('is-valid');
        return [false, lang('people.please_enter_a_valid_email_address')];
    } else {
        $(element).removeClass('is-invalid');
        $(element).addClass('is-valid');
        return [true, ''];
    }
}

function validateTelephone(element) {
    var telephone = $(element).val();
    var regex = /^\+?[0-9\s\-()]+$/;
    if (telephone === '') {
        $(element).removeClass('is-invalid');
        $(element).removeClass('is-valid');
        return [true, ''];
    } else if (!regex.test(telephone)) {
        $(element).addClass('is-invalid');
        $(element).removeClass('is-valid');
        return [false, lang('people.please_enter_a_valid_telephone_number')];
    } else {
        $(element).removeClass('is-invalid');
        $(element).addClass('is-valid');
        return [true, ''];
    }
}

function validatePassword(element){
    var password = $(element).val();
    let valid = true;

    if (password === '') {
        $(element).removeClass('is-invalid');
        $(element).removeClass('is-valid');
        $('#password-wrong-length').removeClass('text-danger');
        $('#password-wrong-length').removeClass('text-success');
        $('#password-wrong-uppercase').removeClass('text-danger');
        $('#password-wrong-uppercase').removeClass('text-success');
        $('#password-wrong-lowercase').removeClass('text-danger');
        $('#password-wrong-lowercase').removeClass('text-success');
        return [true, ''];
    }

    if (password.length < 8) {
        $(element).addClass('is-invalid');
        $(element).removeClass('is-valid');
        $('#password-wrong-length').addClass('text-danger');
        $('#password-wrong-length').removeClass('text-success');
        valid = false
    }
    else{
        $('#password-wrong-length').removeClass('text-danger');
        $('#password-wrong-length').addClass('text-success');
    }

    if (!/[A-Z]/.test(password)) {
        $(element).addClass('is-invalid');
        $(element).removeClass('is-valid');
        $('#password-wrong-uppercase').addClass('text-danger');
        $('#password-wrong-uppercase').removeClass('text-success');
        valid = false;
    }
    else{
        $('#password-wrong-uppercase').removeClass('text-danger');
        $('#password-wrong-uppercase').addClass('text-success');
    }

    if (!/[a-z]/.test(password)) {
        $(element).addClass('is-invalid');
        $(element).removeClass('is-valid');
        $('#password-wrong-lowercase').addClass('text-danger');
        $('#password-wrong-lowercase').removeClass('text-success');
        valid = false;
    }
    else{
        $('#password-wrong-lowercase').removeClass('text-danger');
        $('#password-wrong-lowercase').addClass('text-success');
    }

    if (valid) {
        $(element).removeClass('is-invalid');
        $(element).addClass('is-valid');
    } else {
        $(element).addClass('is-invalid');
        $(element).removeClass('is-valid');
    }
    return [valid, lang('people.password_does_not_meet_the_requirements')];
}

function validatePassword2(element){
    var password = $('#password').val();
    var password2 = $(element).val();
    if (password2 === '') {
        $(element).removeClass('is-invalid');
        $(element).removeClass('is-valid');
        $('#password2-wrong').hide();
        if (password === '') {
            return [true, ''];
        }
        else {
            return [false, lang('people.please_repeat_the_password')];
        }
    } else if (password !== password2) {
        $(element).addClass('is-invalid');
        $(element).removeClass('is-valid');
        $('#password2-wrong').show();
        return [false, lang('people.passwords_do_not_match')];
    } else {
        $(element).removeClass('is-invalid');
        $(element).addClass('is-valid');
        $('#password2-wrong').hide();
        return [true, ''];
    }
}

function validateGoogleScholar(element){
    var id = String($(element).val() || '').replace(/\s+/g, '');
    $(element).val(id);
    // regex for google scholar id
    var regex = /^[a-zA-Z0-9_-]{12}$/;
    if (id === '') {
        $(element).removeClass('is-invalid');
        $(element).removeClass('is-valid');
        $('#google-scholar-wrong').hide();
        return [true, ''];
    } else if (!regex.test(id)) {
        $(element).addClass('is-invalid');
        $(element).removeClass('is-valid');
        $('#google-scholar-wrong').show();
        return [false, lang('people.google_scholar_id_must_be_12_characters_long_and_can_only_contain_letters_a')];
    } else {
        $(element).removeClass('is-invalid');
        $(element).addClass('is-valid');
        $('#google-scholar-wrong').hide();
        return [true, ''];
    }
}

function validateORCID(element) {
    var orcid = String($(element).val() || '').replace(/\s+/g, '');
    $(element).val(orcid);
    
    // regex for orcid
    var regex = /^\d{4}-\d{4}-\d{4}-\d{3}[0-9X]{1}$/;
    
    if (orcid === '') {
        $(element).removeClass('is-invalid');
        $(element).removeClass('is-valid');
        $('#orcid-wrong').hide();
        return [true, ''];
    } else if (!regex.test(orcid)) {
        $(element).addClass('is-invalid');
        $(element).removeClass('is-valid');
        $('#orcid-wrong').show();
        return [false, lang('people.orcid_must_be_in_the_format_0000_0000_0000_0000')];
    } else {
        $(element).removeClass('is-invalid');
        $(element).addClass('is-valid');
        $('#orcid-wrong').hide();
        return [true, ''];
    }
}

async function loadSocialMediaConfig() {
    try {
        const response = await fetch('/data/social-media');
        if (!response.ok) {
            throw new Error(`HTTP error: ${response.status}`);
        }
        const socialMediaConfig = await response.json();
        return socialMediaConfig;

    } catch (error) {
        console.error('Could not load social media configuration:', error);
        return null;
    }
}

let socialMedia = null;
async function initSocialMedia() {
    socialMedia = await loadSocialMediaConfig();
}

function validateSocial(element) {
    let msg = '';
    const name = $(element).attr('name') || '';
    const match = name.match(/\[socials\]\[([^\]]+)\]/i);
    if (!match) return [true, msg];

    const socialType = match[1].toLowerCase();
    const socialValue = String($(element).val() || '').trim();

    if (socialValue === '') {
        $(element).toggleClass('is-invalid', false);
        return [true, msg];
    }

    const social = socialMedia[socialType];
    if (!social) {
        return [true, msg];
    }

    const pattern = social.validator;

    if (!pattern) {
        $(element).toggleClass('is-invalid', false);
        return [true, msg];
    }

    const regex = new RegExp(pattern);
    if (regex.test(socialValue)) {
        $(element).toggleClass('is-invalid', false);
        return [true, msg];
    }

    // Invalid value
    msg = 'Invalid ' + socialType + ' value';
    $(element).toggleClass('is-invalid', true);
    return [false, msg];
}

// Keep the preference list in sync with the profile fields, including unsaved changes.
function updateContactMethods() {
    if (typeof allowedContactMethods === 'undefined') return;
    const select = $('#contact-button-type');
    const preferred = select.val();
    select.empty();
    Object.keys(contactMethodLabels).forEach(type => {
        if (![true, 1, '1'].includes(allowedContactMethods[type])) return;
        const input = type === 'mail' ? $('#mail') : $(`#socials input[name="values[socials][${type}]"]`);
        const value = String(input.val() || '').trim();
        if (!value) return;
        if (type === 'mail') {
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return;
        } else {
            const social = socialMedia[type];
            if (!social) return;
            const pattern = social.validator;
            if (!pattern) return;
            const regex = new RegExp(pattern);
            if (!regex.test(value)) return;
        }
        select.append($('<option>').val(type).text(contactMethodLabels[type]));
    });
    const types = select.find('option').map((_, option) => option.value).get();
    select.val(types.includes(preferred) ? preferred : types[0]);
    select.prop('disabled', !types.length);
    $('#contact-methods-empty').prop('hidden', !!types.length);
}

$(document).ready(function () {
    $('input[name="values[contact-button]"]').on('change', function () {
        $('#contact-button-settings').prop('hidden', !$('#contact-button-true').is(':checked'));
    });
    $(document).on('input change', '#mail, #socials input', updateContactMethods);
});

function cleanEmptySocials() {
    $('#socials input').each(function() {
        const url = String($(this).val() || '').trim();
        if (url === '') {
            $(this).closest('.input-group').remove();
        }
    });
}

function checkNewPassword() {
    const password = $('#password').val();
    const password2 = $('#password2').val();

    const oldPassword = $('#old_password');
    
    if (password === '' && password2 === '') {
        return true;
    }
    else if (oldPassword.val() === '') {
        toastError(lang('people.please_enter_your_old_password_to_change_your_password'));
        oldPassword.focus();
        oldPassword.addClass('is-invalid');
        return false;
    }
    return true;
}
    

const validators = {
    social: validateSocial,
    googleScholar: validateGoogleScholar,
    orcid: validateORCID,
    password: validatePassword,
    password2: validatePassword2,
    email: validateEmail,
    telephone: validateTelephone
}


function validateUserForm(event) {
    const form = event.currentTarget;
    let valid = true;
    let firstInvalidElement = null;
    
    $('.need-validation').each(function() {
        // Ignore elements with 'disabled' attribute
        if ($(this).is(':disabled')) {
            return;
        }
        const validatorName = $(this).data('validator');
        const validator = validators[validatorName];
        if (validator) {
            const [isValid, msg] = validator(this);
            if (!isValid){
                valid = false;
                toastError(msg);
                $(this).toggleClass('is-invalid', true);
                if (!firstInvalidElement) {
                    firstInvalidElement = this;
                }
            }
            else {
                $(this).toggleClass('is-invalid', false);
            }
        }
    });
   
    cleanEmptySocials();

    if (!checkNewPassword()) {
        valid = false;
    }

    // Check native constraints before the browser tries to focus a hidden tab.
    Array.from(form.elements).forEach(element => {
        if (!element.willValidate) return;
        const isInvalid = !element.validity.valid;
        if (isInvalid) {
            valid = false;
            element.classList.add('is-invalid');
            if (!firstInvalidElement) firstInvalidElement = element;
        } else if (!element.classList.contains('need-validation')) {
            element.classList.remove('is-invalid');
        }
    });

    if (!valid) {
        event.preventDefault();
        if (firstInvalidElement) {
            const tabName = $(firstInvalidElement).closest('section').attr('id');
            if (tabName) {
                navigate(tabName);
            }
            firstInvalidElement.focus();
            firstInvalidElement.reportValidity();
        }
    }
    return valid;
}
