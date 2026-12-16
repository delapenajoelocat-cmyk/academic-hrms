<?php
declare(strict_types=1);
function icon(string $name, int $size = 20, string $class = 'icon', bool $decorative = true): string
{
    $paths = [
        'menu' => '<path d="M4 7h24M4 16h24M4 25h24"/>',
        'dashboard' => '<rect x="4" y="4" width="10" height="10" rx="2"/><rect x="18" y="4" width="10" height="10" rx="2"/><rect x="4" y="18" width="10" height="10" rx="2"/><rect x="18" y="18" width="10" height="10" rx="2"/>',
        'users' => '<path d="M16 15a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z"/><path d="M6 28v-2a6 6 0 0 1 6-6h8a6 6 0 0 1 6 6v2"/><path d="M25 6.5a4 4 0 0 1 0 7.7M27 20a5 5 0 0 1 3 4.6V26"/>',
        'calendar' => '<rect x="4" y="5" width="24" height="23" rx="3"/><path d="M9 3v5M23 3v5M4 12h24M9 17h4M17 17h4M9 22h4M17 22h4"/>',
        'clock' => '<circle cx="16" cy="16" r="12"/><path d="M16 9v7l5 3"/>',
        'wallet' => '<path d="M5 7h20a3 3 0 0 1 3 3v14a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V7a4 4 0 0 1 4-4h18"/><path d="M28 12H20a3 3 0 0 0 0 6h8M21 15h.01"/>',
        'chart' => '<path d="M5 27V5M5 27h23"/><path d="M9 22v-7M15 22V9M21 22v-5M27 22V7"/>',
        'bell' => '<path d="M25 22H7l2-3v-5a7 7 0 0 1 14 0v5l2 3Z"/><path d="M13 26a3 3 0 0 0 6 0"/>',
        'plus' => '<path d="M16 5v22M5 16h22"/>',
        'edit' => '<path d="m5 23 13-13 5 5L10 28H5z"/><path d="m17 11 3-3 5 5-3 3"/>',
        'trash' => '<path d="M6 8h20M12 8V5h8v3M9 8l1 20h12l1-20M13 13v10M19 13v10"/>',
        'check' => '<path d="m7 16 6 6L26 9"/>',
        'x' => '<path d="m7 7 18 18M25 7 7 25"/>',
        'search' => '<circle cx="14" cy="14" r="9"/><path d="m21 21 7 7"/>',
        'refresh' => '<path d="M27 16a11 11 0 1 1-3.2-7.8"/><path d="M27 5v7h-7"/>',
        'download' => '<path d="M16 4v16M10 14l6 6 6-6M5 28h22"/>',
        'lock' => '<rect x="6" y="13" width="20" height="15" rx="2"/><path d="M10 13V9a6 6 0 0 1 12 0v4M16 19v4"/>',
        'logout' => '<path d="M14 5H7a2 2 0 0 0-2 2v18a2 2 0 0 0 2 2h7M20 21l5-5-5-5M25 16H11"/>',
        'eye' => '<path d="M3 16s5-8 13-8 13 8 13 8-5 8-13 8S3 16 3 16Z"/><circle cx="16" cy="16" r="3"/>',
        'graduation' => '<path d="m4 11 12-6 12 6-12 6z"/><path d="M8 14v6c4 3 12 3 16 0v-6M28 12v8"/>',
        'briefcase' => '<rect x="4" y="8" width="24" height="19" rx="3"/><path d="M11 8V5h10v3M4 15h24M13 15v3h6v-3"/>',
        'shield' => '<path d="M16 3 27 7v8c0 7-4.4 12-11 14-6.6-2-11-7-11-14V7z"/><path d="m11 16 3 3 7-7"/>',
        'login' => '<path d="M18 5h7a2 2 0 0 1 2 2v18a2 2 0 0 1-2 2h-7M13 20l5-4-5-4M18 16H4"/>',
        'arrow-left' => '<path d="M27 16H5M13 8l-8 8 8 8"/>',
        'arrow-right' => '<path d="M5 16h22M19 8l8 8-8 8"/>',
        'book-open' => '<path d="M16 8c-3-2.2-7-2.5-11-1.5v17c4-1 8-.7 11 1.5 3-2.2 7-2.5 11-1.5v-17c-4-1-8-.7-11 1.5Z"/><path d="M16 8v17"/>',
        'building' => '<rect x="6" y="4" width="20" height="26" rx="2"/><path d="M6 10h20M13 30v-6h6v6M11 14h2M19 14h2M11 19h2M19 19h2"/>',
        'monitor' => '<rect x="3" y="6" width="26" height="17" rx="2"/><path d="M12 27h8M16 23v4"/>',
        'calculator' => '<rect x="8" y="3" width="16" height="26" rx="3"/><rect x="11" y="7" width="10" height="4" rx="1"/><path d="M12 16h2M19 16h2M12 21h2M19 21h2M12 25h2M19 25h2"/>',
        'user-circle' => '<circle cx="16" cy="16" r="13"/><circle cx="16" cy="13" r="4"/><path d="M8.5 26a8 8 0 0 1 15 0"/>',
        'heart-handshake' => '<path d="M16 27S5 20 5 12a6 6 0 0 1 11-3 6 6 0 0 1 11 3c0 8-11 15-11 15Z"/><path d="m11 15 3 3 6-6"/>',
        'phone' => '<path d="M11 4H6a2 2 0 0 0-2 2c0 12 10 22 22 22a2 2 0 0 0 2-2v-5l-6-2-3 3a20 20 0 0 1-9-9l3-3z"/>',
        'mobile' => '<rect x="9" y="3" width="14" height="26" rx="3"/><path d="M15 24h2"/>',
        'facebook' => '<path d="M20 4h-4a6 6 0 0 0-6 6v4H6v6h4v9h6v-9h4l1-6h-5V10a1 1 0 0 1 1-1h3z"/>',
        'paper-plane' => '<path d="m28 4-8 24-5-9-9-5z"/><path d="M15 19 28 4"/>',
        'upload' => '<path d="M16 23V7M10 13l6-6 6 6M5 25v2h22v-2"/>',
        'moon' => '<path d="M26 21a10 10 0 0 1-15-12 10 10 0 1 0 15 12Z"/>',
        'sun' => '<circle cx="16" cy="16" r="5"/><path d="M16 2v3M16 27v3M2 16h3M27 16h3M6.1 6.1l2.1 2.1M23.8 23.8l2.1 2.1M25.9 6.1l-2.1 2.1M8.2 23.8l-2.1 2.1"/>',
        'heart' => '<path d="M16 27S5 20 5 12a6 6 0 0 1 11-3 6 6 0 0 1 11 3c0 8-11 15-11 15Z"/>',
        'settings' => '<circle cx="16" cy="16" r="3"/><path d="M16 3v3M16 26v3M3 16h3M26 16h3M6.8 6.8l2.1 2.1M23.1 23.1l2.1 2.1M25.2 6.8l-2.1 2.1M8.9 23.1l-2.1 2.1"/>',
        'database' => '<ellipse cx="16" cy="7" rx="10" ry="4"/><path d="M6 7v9c0 2.2 4.5 4 10 4s10-1.8 10-4V7M6 16v9c0 2.2 4.5 4 10 4s10-1.8 10-4v-9"/>',
        'file' => '<path d="M8 3h11l5 5v21H8z"/><path d="M19 3v6h5M12 15h8M12 20h8"/>',
        'save' => '<path d="M5 4h16l3 3v21H5z"/><path d="M8 4v7h10V4M8 28v-7h10v7"/>',
        'archive' => '<path d="M6 9h20l-1 16a3 3 0 0 1-3 3H10a3 3 0 0 1-3-3L6 9Z"/><path d="M9 9V6h14v3M12 15h8"/>',
        'filter' => '<path d="M4 6h24M8 16h16M12 26h8"/>',
        'star' => '<path d="M16 3.5l3.9 7.9 8.7 1.3-6.3 6.1 1.5 8.7L16 23.4l-7.8 4.1 1.5-8.7-6.3-6.1 8.7-1.3z"/>',
    ];
    $body = $paths[$name] ?? $paths['dashboard'];
    $safeSize = max(12, min($size, 64));
    $safeClass = preg_replace('/[^a-zA-Z0-9_ -]/', '', $class) ?: 'icon';
    $aria = $decorative ? ' aria-hidden="true"' : ' role="img" aria-label="'.htmlspecialchars($name, ENT_QUOTES, 'UTF-8').'"';
    return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$safeSize.'" height="'.$safeSize.'" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="'.$safeClass.'"'.$aria.'>'.$body.'</svg>';
}
