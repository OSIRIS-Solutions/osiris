document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('[data-organization-page]');
    if (!page) return;
    const tabs = Array.from(page.querySelectorAll('[data-organization-tab]'));
    const sections = Array.from(page.querySelectorAll('[data-organization-section]'));

    function showSection() {
        const hash = window.location.hash.slice(1).replace(/^section-/, '');
        const aliases = {'spectrum-container': 'spectrum', 'linked-initiatives': 'initiatives'};
        const target = tabs.find(tab => tab.dataset.organizationTab === (aliases[hash] || hash))
            || tabs.find(tab => tab.classList.contains('active')) || tabs[0];
        if (!target) return;
        tabs.forEach(tab => {
            const active = tab === target;
            tab.classList.toggle('active', active);
            if (active) tab.setAttribute('aria-current', 'page');
            else tab.removeAttribute('aria-current');
        });
        sections.forEach(section => {
            section.hidden = section.dataset.organizationSection !== target.dataset.organizationTab;
            if (section.hidden) return;
            section.querySelectorAll('table.dataTable, #cooperations-table').forEach(table => {
                if (jQuery.fn.DataTable.isDataTable(table)) {
                    jQuery(table).DataTable().columns.adjust().responsive?.recalc();
                } else if (table.dataset.organizationActivities) {
                    initActivities('#' + table.id, {filter: JSON.parse(table.dataset.organizationActivities)});
                }
            });
            const map = section.querySelector('#map');
            if (map && window.Plotly && map._fullLayout) Plotly.Plots.resize(map);
        });
    }
    window.addEventListener('hashchange', showSection);
    showSection();
});
