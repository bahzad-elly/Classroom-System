// BAAMS Classroom System - Shared JavaScript
// Theme Toggle & Language Toggle

(function () {
    const html = document.documentElement;

    // --- THEME TOGGLE ---
    const themeBtn = document.getElementById('theme-toggle');
    if (themeBtn) {
        // Load saved theme
        const savedTheme = localStorage.getItem('baams-theme') || 'light';
        html.setAttribute('data-theme', savedTheme);
        updateThemeBtn(savedTheme);

        themeBtn.addEventListener('click', () => {
            const current = html.getAttribute('data-theme');
            const next = current === 'light' ? 'dark' : 'light';
            html.setAttribute('data-theme', next);
            localStorage.setItem('baams-theme', next);
            updateThemeBtn(next);
        });
    }

    function updateThemeBtn(theme) {
        const btn = document.getElementById('theme-toggle');
        if (!btn) return;
        if (theme === 'dark') {
            btn.innerHTML = '☀️ Light Mode';
        } else {
            btn.innerHTML = '🌙 Dark Mode';
        }
    }

    // --- LANGUAGE TOGGLE ---
    const langBtn = document.getElementById('lang-toggle');
    if (langBtn) {
        const savedLang = localStorage.getItem('baams-lang') || 'en';
        html.setAttribute('data-lang', savedLang);
        if (savedLang === 'ku') {
            html.setAttribute('dir', 'rtl');
            applyTranslations('ku');
            langBtn.innerHTML = '🌐 English';
        } else {
            html.setAttribute('dir', 'ltr');
        }

        langBtn.addEventListener('click', () => {
            const current = html.getAttribute('data-lang') || 'en';
            const next = current === 'en' ? 'ku' : 'en';
            html.setAttribute('data-lang', next);
            html.setAttribute('dir', next === 'ku' ? 'rtl' : 'ltr');
            localStorage.setItem('baams-lang', next);
            langBtn.innerHTML = next === 'ku' ? '🌐 English' : '🌐 کوردی';
            applyTranslations(next);
        });
    }

    // Apply stored theme on page load (even without theme-toggle button)
    const stored = localStorage.getItem('baams-theme');
    if (stored) html.setAttribute('data-theme', stored);

    function applyTranslations(lang) {
        // All translatable elements use data-en and data-ku attributes
        document.querySelectorAll('[data-en]').forEach(el => {
            el.textContent = el.getAttribute('data-' + lang) || el.getAttribute('data-en');
        });
    }
})();
