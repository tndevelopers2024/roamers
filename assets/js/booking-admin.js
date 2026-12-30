/* Small helpers for the team page. Everything else works without this file. */
(() => {
  'use strict';
  addEventListener('click', async e => {
    const b = e.target.closest('[data-copy]');
    if (!b) return;
    const text = b.textContent;
    try {
      await navigator.clipboard.writeText(b.dataset.copy);
      b.textContent = 'Copied';
      setTimeout(() => { b.textContent = text; }, 2000);
    } catch (err) {
      prompt('Copy this link:', b.dataset.copy); // copying is blocked without https
    }
  });

  addEventListener('change', e => {
    const into = e.target.dataset.into && document.getElementById(e.target.dataset.into);
    if (!into || !e.target.value) return;
    into.value = (into.value.trim() + '\n' + e.target.value).trim();
    e.target.value = '';
    into.focus();
  });

  addEventListener('submit', e => {
    if (e.target.dataset.confirm && !confirm(e.target.dataset.confirm)) return e.preventDefault();
    if (e.target.dataset.sent) return e.preventDefault(); // a double click must not do it twice
    if (e.target.method === 'post') e.target.dataset.sent = '1';
  });
  addEventListener('pageshow', () => document.querySelectorAll('[data-sent]').forEach(f => delete f.dataset.sent));
})();
