
document.querySelectorAll('[data-menu]').forEach(b=>b.addEventListener('click',()=>document.querySelector('aside')?.classList.toggle('open')));
const themeKey = 'sertika.theme';
function applyTheme(theme) {
    const dark = theme === 'dark';
    document.body.classList.toggle('dark', dark);
    document.querySelectorAll('[data-theme]').forEach(button => {
        button.setAttribute('aria-pressed', String(dark));
        button.setAttribute('aria-label', dark ? 'Ganti ke tema terang' : 'Ganti ke tema gelap');
    });
}
try { applyTheme(localStorage.getItem(themeKey)); } catch { applyTheme('light'); }
document.querySelectorAll('[data-theme]').forEach(button => button.addEventListener('click', () => {
    const theme = document.body.classList.contains('dark') ? 'light' : 'dark';
    applyTheme(theme);
    try { localStorage.setItem(themeKey, theme); } catch { /* Storage may be blocked. */ }
}));
window.addEventListener('storage', event => {
    if (event.key === themeKey || event.key === null) applyTheme(event.newValue);
});
window.addEventListener('pageshow', () => {
    try { applyTheme(localStorage.getItem(themeKey)); } catch { /* Keep current theme. */ }
});
document.querySelectorAll('form[data-confirm]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm(f.dataset.confirm))e.preventDefault()}));
