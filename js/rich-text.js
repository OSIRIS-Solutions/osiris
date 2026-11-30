// Scoped to RichText::render(..., shorten: true); descriptions without JS remain readable.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-rich-text-preview]').forEach(function (container) {
        const content = container.querySelector('.rich-text-content');
        const toggle = container.querySelector('.rich-text-toggle');
        const label = toggle.querySelector('span');
        const icon = toggle.querySelector('i');
        let expanded = false;
        content.classList.add('is-preview');
        const update = () => {
            toggle.hidden = !expanded && content.scrollHeight <= content.clientHeight + 1 && !content.querySelector('img');
        };
        toggle.addEventListener('click', function () {
            expanded = !expanded;
            content.classList.toggle('is-preview', !expanded);
            toggle.setAttribute('aria-expanded', String(expanded));
            label.textContent = expanded ? toggle.dataset.lessLabel : toggle.dataset.moreLabel;
            icon.classList.toggle('ph-caret-down', !expanded);
            icon.classList.toggle('ph-caret-up', expanded);
            update();
        });
        if (typeof ResizeObserver !== 'undefined') new ResizeObserver(update).observe(content);
        update();
    });
});
