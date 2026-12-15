function navigate(key) {
    const sections = $('.infrastructure > section');
    const target = sections.filter((_, section) => section.id === key);
    if (!target.length) return;

    sections.hide();
    target.show();
    $('#infrastructure-nav .btn').removeClass('active').removeAttr('aria-current');
    $('#btn-' + key).addClass('active').attr('aria-current', 'page');

    target.find('table.dataTable').each(function () {
        if ($.fn.DataTable.isDataTable(this)) {
            $(this).DataTable().columns.adjust().responsive?.recalc();
        }
    });
    if (window.Plotly) {
        target.find('.js-plotly-plot').each(function () {
            if (this._fullLayout) Plotly.Plots.resize(this);
        });
    }

    window.location.hash = 'section-' + key;
}

$(document).ready(function () {
    function hashSection() {
        const key = window.location.hash.replace(/^#(?:section-)?/, '');
        return key === 'infra-stat-edit-box' ? 'statistics' : key;
    }

    const key = hashSection();
    const selected = $('#infrastructure-nav .btn.active').attr('id')?.replace(/^btn-/, '') || 'general';
    navigate(document.getElementById('btn-' + key) ? key : selected);
    window.addEventListener('hashchange', () => navigate(hashSection()));
});
