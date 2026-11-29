(() => {
    const key = 'agnes-theme';
    const saved = localStorage.getItem(key) || localStorage.getItem('darkTheme');
    if (saved === 'dark' || saved === 'true') {
        document.documentElement.classList.add('dark-theme');
    }
})();
