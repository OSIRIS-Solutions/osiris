(() => {
    'use strict';

    const button = document.getElementById('download-migration-report');
    const report = document.getElementById('migration-report');
    if (!button || !report) return;

    button.hidden = false;
    button.addEventListener('click', () => {
        const exported = document.implementation.createHTMLDocument(report.querySelector('h1').textContent);
        exported.documentElement.lang = document.documentElement.lang;
        const charset = exported.createElement('meta');
        charset.setAttribute('charset', 'utf-8');
        exported.head.prepend(charset);

        // Keep the saved report self-contained and prevent embedded content from running.
        const policy = exported.createElement('meta');
        policy.httpEquiv = 'Content-Security-Policy';
        policy.content = "default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'";
        exported.head.append(policy);
        const style = exported.createElement('style');
        style.textContent = `
            body { font: 16px/1.5 system-ui, sans-serif; color: #222; background: #f5f5f5; margin: 2rem; }
            .migration-report { max-width: 980px; margin: 2rem auto; }
            .migration-card { background: white; border: 1px solid #ccc; border-radius: .75rem; padding: 1.25rem; margin-bottom: 1rem; }
            .migration-card h3 { margin-top: 0; }
            .migration-card > :last-child { margin-bottom: 0; }
            .migration-summary { display: flex; flex-wrap: wrap; gap: .75rem; margin: 1rem 0; }
            .migration-stat { background: #f5f5f5; border-radius: .5rem; padding: .75rem; }
            .migration-stat strong { font-size: 1.4rem; margin-right: .5rem; }
            .migration-ok, .text-success { color: #217348; }
            .migration-error, .text-danger { color: #b00020; }
            .migration-muted, .text-muted { color: #555; }
            .table-responsive { overflow-x: auto; }
            table { width: 100%; border-collapse: collapse; }
            th, td { padding: .5rem; border: 1px solid #ccc; text-align: left; overflow-wrap: anywhere; }
            @media print {
                body { background: white; margin: 0; font-size: 11pt; }
                .migration-card { break-inside: avoid; }
                tr { break-inside: avoid; }
                thead { display: table-header-group; }
                .table-responsive { overflow: visible; }
            }
        `;
        exported.head.append(style);
        const content = report.cloneNode(true);
        content.querySelectorAll('script, iframe, object, embed').forEach(element => element.remove());
        exported.body.append(content);

        const blob = new Blob(['<!doctype html>\n', exported.documentElement.outerHTML], { type: 'text/html;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `OSIRIS-migration-report-${new Date().toISOString().replace(/[:.]/g, '-')}.html`;
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    });
})();
