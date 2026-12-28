(() => {
    try {
        if (localStorage.getItem('wc_theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    } catch {
        // Abaikan jika penyimpanan dibatasi browser
    }
})();
