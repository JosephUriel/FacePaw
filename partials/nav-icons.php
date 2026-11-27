<?php
$icons = [
    'home' => '<path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 21v-7h6v7"/>',
    'map' => '<path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15"/>',
    'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/>',
    'report' => '<rect x="3" y="3" width="18" height="18" rx="5"/><path d="M12 8v8M8 12h8"/>',
    'account' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2"/>',
    'lost' => '<path d="M19 10c0 5-7 10-7 10s-7-5-7-10a7 7 0 0 1 14 0Z"/><path d="M12 7v3m0 3h.01"/>',
    'found' => '<path d="M19 10c0 5-7 10-7 10s-7-5-7-10a7 7 0 0 1 14 0Z"/><path d="m9.5 10 1.5 1.5 3.5-3.5"/>',
    'reports' => '<rect x="5" y="5" width="14" height="16" rx="2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6m-6 4h6"/>',
    'sign-in' => '<path d="M13 5h5a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-5M4 12h10m-4-4 4 4-4 4"/>',
    'sign-out' => '<path d="M11 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h5m1-7h8m-4-4 4 4-4 4"/>',
    'moon' => '<path d="M20.9 13.35A9 9 0 1 1 10.65 3.1 7 7 0 0 0 20.9 13.35Z"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42m0-14.14-1.42 1.42M6.35 17.65l-1.42 1.42"/>',
    'stats' => '<rect x="3" y="3" width="18" height="18" rx="5"/><path d="M8 16v-3m4 3v-5m4 5V8"/>',
    'clinic' => '<rect x="4" y="5" width="16" height="15" rx="4"/><path d="M9 5V3h6v2m-3 5v6m-3-3h6"/>',
    'adoption' => '<path d="M20.2 10c0 3.4-4.1 6.8-7.2 9.2a1.6 1.6 0 0 1-2 0C7.9 16.8 3.8 13.4 3.8 10a4.5 4.5 0 0 1 8.2-2.6 4.5 4.5 0 0 1 8.2 2.6Z"/>',
];

$navIcon = static function (string $name) use ($icons): void {
    ?>
    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?= $icons[$name] ?></svg>
    <?php
};
