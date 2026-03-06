/**
 * BAAMS Classroom System — shared script.js
 * Handles: theme toggle (dark default), language toggle (EN/KU)
 */
(function () {
    'use strict';

    // -------------------------------------------------------
    // THEME — default: DARK (matching index.html)
    // -------------------------------------------------------
    const root = document.documentElement;
    const saved = localStorage.getItem('baams-theme') || 'dark';
    root.setAttribute('data-theme', saved);
    updateThemeBtn(saved);

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('#theme-toggle');
        if (!btn) return;
        const current = root.getAttribute('data-theme');
        const next = current === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-theme', next);
        localStorage.setItem('baams-theme', next);
        updateThemeBtn(next);
    });

    function updateThemeBtn(theme) {
        const btn = document.getElementById('theme-toggle');
        if (!btn) return;
        if (theme === 'dark') {
            btn.innerHTML = '☀️ <span data-en="Light Mode" data-ku="دۆخی ڕووناک">Light Mode</span>';
        } else {
            btn.innerHTML = '🌙 <span data-en="Dark Mode" data-ku="دۆخی تاریک">Dark Mode</span>';
        }
    }

    // -------------------------------------------------------
    // LANGUAGE — default: EN
    // -------------------------------------------------------
    const savedLang = localStorage.getItem('baams-lang') || 'en';
    root.setAttribute('data-lang', savedLang);
    applyLanguage(savedLang);

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('#lang-toggle');
        if (!btn) return;
        const current = root.getAttribute('data-lang');
        const next = current === 'en' ? 'ku' : 'en';
        root.setAttribute('data-lang', next);
        localStorage.setItem('baams-lang', next);
        applyLanguage(next);
        btn.textContent = next === 'en' ? '🌐 کوردی' : '🌐 English';
    });

    function applyLanguage(lang) {
        const key = lang === 'ku' ? 'data-ku' : 'data-en';
        document.querySelectorAll('[data-en],[data-ku]').forEach(function (el) {
            const val = el.getAttribute(key);
            if (val) el.textContent = val;
        });
        // Set lang toggle button label
        const lbtn = document.getElementById('lang-toggle');
        if (lbtn) lbtn.textContent = lang === 'en' ? '🌐 کوردی' : '🌐 English';
        // RTL for Kurdish
        document.body.style.direction = lang === 'ku' ? 'rtl' : 'ltr';
    }

    // -------------------------------------------------------
    // Animate stat progress bars after load
    // -------------------------------------------------------
    window.addEventListener('load', function () {
        document.querySelectorAll('.stat-progress-fill').forEach(function (bar) {
            const target = bar.style.width;
            bar.style.width = '0%';
            setTimeout(function () { bar.style.width = target; }, 150);
        });
    });

})();
