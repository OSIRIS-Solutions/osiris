/* Independent organization searches and fields, shared by all form editors. */
(() => {
    if (window.OsirisOrganizations) { window.OsirisOrganizations.init(); return; }
    const idOf = value => String(value?.$oid ?? value ?? '');
    const normalize = org => ({...org, id: idOf(org.id ?? org._id)});
    async function request(url, options = {}) {
        const response = await fetch(url, options);
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.json();
    }
    async function create(org) {
        const values = new URLSearchParams();
        Object.entries(org).forEach(([key, value]) => {
            if (value == null || key === 'id') return;
            if (Array.isArray(value)) value.forEach(item => values.append(`values[${key}][]`, item));
            else values.append(`values[${key}]`, value);
        });
        const result = await request(ROOTPATH + '/crud/organizations/create', {method: 'POST', body: values});
        if (!result.id) throw new Error(result.msg || 'Organization could not be created.');
        return normalize({...org, ...result});
    }
    function searchWidget(root) {
        if (root.organizationSearch) return;
        const labels = JSON.parse(root.dataset.labels);
        const query = root.querySelector('[data-org-query]');
        const results = root.querySelector('[data-org-results]');
        const status = root.querySelector('[data-org-status]');
        const prefill = root.dataset.orgMode === 'prefill';
        let sequence = 0;
        let selecting = false;
        async function choose(org, imported = false) {
            if (selecting) return;
            selecting = true;
            root.setAttribute('aria-busy', 'true');
            try {
                const selected = imported && !prefill ? await create(org) : normalize(org);
                ++sequence;
                if (!root.dispatchEvent(new CustomEvent('organization:selected', {bubbles: true, cancelable: true, detail: selected}))) return false;
                results.replaceChildren(); query.value = ''; status.textContent = '';
                if (!root.closest('[data-organization-field]') || root.closest('[data-organization-field]').dataset.multiple === 'true') query.focus();
                return true;
            } catch (error) { status.textContent = labels.error + ' ' + error.message; }
            finally { selecting = false; root.removeAttribute('aria-busy'); }
        }
        function show(data, imported) {
            results.replaceChildren();
            status.textContent = data.length ? '' : labels.empty;
            data.forEach(org => {
                const button = document.createElement('button');
                button.type = 'button'; button.className = 'organization-search-result';
                const name = document.createElement('strong'); name.textContent = org.name;
                const location = document.createElement('small'); location.className = 'd-block text-muted'; location.textContent = org.location || '';
                button.append(name, location); button.setAttribute('aria-label', labels.select + ': ' + org.name);
                button.disabled = imported && !prefill && root.dataset.canCreate !== 'true';
                button.addEventListener('click', () => choose(org, imported)); results.append(button);
            });
        }
        async function search(rorOnly = prefill) {
            const text = query.value.trim();
            if (!text) { status.textContent = labels.query; query.focus(); return; }
            const current = ++sequence;
            status.textContent = labels.searching; root.setAttribute('aria-busy', 'true'); results.replaceChildren();
            try {
                if (!rorOnly) {
                    const local = await request(ROOTPATH + '/api/organizations?' + new URLSearchParams({search: text, limit: 10}));
                    if (current !== sequence) return;
                    if (local.data?.length) {
                        show(local.data, false);
                        const more = document.createElement('button'); more.type = 'button'; more.className = 'btn link'; more.textContent = labels.ror;
                        more.addEventListener('click', () => search(true)); results.append(more); return;
                    }
                }
                const rorId = text.match(/^(?:https?:\/\/ror\.org\/)?(0[a-z0-9]{6}[0-9]{2})\/?$/i)?.[1];
                const response = await request('https://api.ror.org/v2/organizations' + (rorId ? '/' + rorId : '?' + new URLSearchParams({query: text})));
                if (current !== sequence) return;
                show(rorId ? [translateROR(response)] : (response.items || []).map(item => translateROR(item)), true);
            } catch (error) { if (current === sequence) status.textContent = labels.error + ' ' + error.message; }
            finally { if (current === sequence) root.removeAttribute('aria-busy'); }
        }
        root.querySelector('[data-org-search]').addEventListener('click', () => search());
        query.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); search(); } });
        root.querySelectorAll('[data-org-suggestion]').forEach(button => button.addEventListener('click', () => choose(JSON.parse(button.dataset.orgSuggestion))));
        root.organizationSearch = {choose, search, labels};
        if (root.dataset.orgTable) tableSelection(root);

    }
    // Partner editors share the search while keeping their existing table inputs.
    function tableSelection(root) {
        const table = document.querySelector(root.dataset.orgTable);
        const labels = root.organizationSearch.labels;
        root.addEventListener('organization:selected', event => {
            const org = event.detail;
            const field = root.dataset.orgMode === 'roles' ? 'organization' : 'collaborators';
            if ([...table.querySelectorAll('input[type="hidden"]')].some(input => input.value === org.id)) {
                event.preventDefault(); root.querySelector('[data-org-status]').textContent = labels.duplicate; return;
            }
            const row = table.insertRow();
            const info = row.insertCell();
            const name = document.createElement('strong'); name.textContent = org.name;
            const place = document.createElement('small'); place.className = 'd-block text-muted'; place.textContent = org.location || '';
            const input = document.createElement('input'); input.type = 'hidden'; input.name = `values[${field}][]`; input.value = org.id;
            info.append(name, place, input);
            const extra = row.insertCell();
            if (root.dataset.orgMode === 'roles') {
                const select = document.createElement('select'); select.name = 'values[role][]'; select.className = 'form-control'; select.required = true;
                ['partner', 'coordinator', 'associated'].forEach(role => select.add(new Option(labels[role], role)));
                extra.append(select);
            } else {
                const wrapper = document.createElement('div'); wrapper.className = 'custom-radio';
                const radio = document.createElement('input'); radio.type = 'radio'; radio.name = 'values[coordinator]'; radio.value = org.id; radio.id = root.id + '-coordinator-' + org.id;
                radio.required = !!document.getElementById('collaborative-yes')?.checked;
                const label = document.createElement('label'); label.htmlFor = radio.id; label.className = 'empty';
                radio.setAttribute('aria-label', labels.coordinator + ': ' + org.name);
                wrapper.append(radio, label); extra.append(wrapper);
            }
            const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'btn small link text-danger'; remove.innerHTML = '<i class="ph ph-x"></i>'; remove.setAttribute('aria-label', labels.remove + ': ' + org.name);
            remove.addEventListener('click', () => { row.remove(); table.dispatchEvent(new Event('change', {bubbles: true})); });
            row.insertCell().append(remove);
            table.dispatchEvent(new Event('change', {bubbles: true}));
        });
    }
    function fieldWidget(root) {
        if (root.dataset.organizationInitialized) return;
        root.dataset.organizationInitialized = 'true';
        const search = root.querySelector('[data-organization-search]');
        const selected = root.querySelector('[data-org-selected]');
        const validator = root.querySelector('[data-org-validation]');
        const open = root.querySelector('[data-org-open]');
        const multiple = root.dataset.multiple === 'true';
        let previousHash = '';
        const initial = selected.innerHTML;
        function update() { validator.value = selected.querySelector('[data-org-id]') ? 'selected' : ''; }
        function close() { location.hash = previousHash || 'close-modal'; open.focus(); }
        open.addEventListener('click', () => { previousHash = location.hash; setTimeout(() => search.querySelector('[data-org-query]').focus(), 0); });
        root.querySelector('[data-org-close]').addEventListener('click', event => { event.preventDefault(); close(); });
        validator.addEventListener('invalid', () => { previousHash = location.hash; location.hash = open.hash; search.querySelector('[data-org-query]').focus(); });
        root.addEventListener('click', event => {
            const remove = event.target.closest('[data-org-remove]');
            if (remove) { remove.closest('[data-org-id]').remove(); update(); root.dispatchEvent(new Event('change', {bubbles: true})); open.focus(); }
        });
        root.addEventListener('organization:selected', event => {
            const org = event.detail;
            if ([...selected.querySelectorAll('[data-org-id]')].some(row => row.dataset.orgId === org.id)) {
                event.preventDefault();
                search.querySelector('[data-org-status]').textContent = search.organizationSearch.labels.duplicate; return;
            }
            if (!multiple) selected.replaceChildren();
            const row = document.createElement('div'); row.className = 'd-flex align-items-center justify-content-between mb-10'; row.dataset.orgId = org.id;
            const text = document.createElement('div');
            const name = document.createElement('strong'); name.textContent = org.name;
            const place = document.createElement('small'); place.className = 'd-block text-muted'; place.textContent = org.location || ''; text.append(name, place);
            const input = document.createElement('input'); input.type = 'hidden'; input.name = root.dataset.inputName; input.value = org.id;
            const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'btn small link text-danger'; remove.dataset.orgRemove = ''; remove.innerHTML = '<i class="ph ph-x"></i>'; remove.setAttribute('aria-label', search.organizationSearch.labels.remove);
            row.append(text, input, remove); selected.append(row); update();
            root.dispatchEvent(new Event('change', {bubbles: true}));
            if (!multiple) close();
        });
        root.closest('form')?.addEventListener('reset', () => setTimeout(() => { selected.innerHTML = initial; update(); }, 0));
        update();
    }
    function init() {
        document.querySelectorAll('[data-organization-search]').forEach(searchWidget);
        document.querySelectorAll('[data-organization-field]').forEach(fieldWidget);
    }
    window.OsirisOrganizations = {init, create, normalize};
    window.addOrganization = async id => {
        const data = Object.fromEntries(['name', 'type', 'location', 'country', 'lat', 'lng', 'url'].map(key => [key, document.getElementById('org-' + key)?.value || '']));
        if (['name', 'type', 'country'].some(key => !data[key])) { toastWarning(lang('activities.please_fill_out_all_required_fields')); return; }
        const search = document.getElementById(id);
        if (await search.organizationSearch.choose(data, true)) location.hash = 'close-modal';
        else toastError(search.querySelector('[data-org-status]').textContent);
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
    else init();
})();
function translateROR(o) {
    let name = ""
    let synonyms = []
    o.names.forEach(n => {
        if (n.types.includes("ror_display")) {
            name = n.value
        } else {
            synonyms.push(n.value)
        }
    })
    if (name == "") {
        name = o.names[0].value ?? o.id
    }
    let location = o.locations[0] ?? {}
    let location_name = null;
    if (location && location.geonames_details) {
        location = location.geonames_details
        location_name = location.name ?? '';
        if (location.country_name) {
            location_name += ', ' + location.country_name
        }
    }
    let link = o.links ? o.links[0] : null
    if (link && link.value) {
        link = link.value
    }
    let org = {
        ror: o.id,
        name: name,
        location: location_name,
        country: location.country_code ?? null,
        lat: location.lat ?? null,
        lng: location.lng ?? null,
        type: o.types[0],
        types: o.types,
        url: link,
        synonyms: synonyms,
        chosen: false
    }
    return org
}

function getCoordinates(locationId = '#location', countryId = '#country', latId = '#lat', lngId = '#lng') {
    let loc = $(locationId).val();
    console.log(loc);

    if (!loc || loc.length === 0) {
        toastError(lang('organizations.please_provide_a_location_first'));
        return;
    }
    let url = 'https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(loc) + '&accept-language=' + document.documentElement.lang;
    if ($(countryId).val() && $(countryId).val().length > 0) {
        url += '&countrycodes=' + $(countryId).val().toUpperCase();
    }

    fetch(url)
        .then(response => response.json())
        .then(data => {
            console.log(data);
            if (data && data.length > 0) {
                const place = data[0];
                $(latId).val(place.lat);
                $(lngId).val(place.lon);
                const name = place.display_name;

                toastSuccess(lang('organizations.location_coordinates_updated', { name }));
            } else {
                toastError(lang('organizations.location_not_found_please_refine_your_search'));
            }
        })
        .catch(error => {
            console.error('Error fetching location data:', error);
            toastError(lang('organizations.an_error_occurred_while_fetching_location_data'));
        });

}
