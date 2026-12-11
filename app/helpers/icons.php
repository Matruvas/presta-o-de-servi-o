<?php

declare(strict_types=1);

function iconSvg(string $name, string $className = 'icon'): string
{
    $icons = [
        'search' => '<circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path>',
        'map-pin' => '<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle>',
        'arrow-right' => '<path d="M5 12h14"></path><path d="m13 6 6 6-6 6"></path>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"></path>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"></path>',
        'user' => '<circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path>',
        'bolt' => '<path d="m13 2-9 12h7l-1 8 9-12h-7l1-8Z"></path>',
        'pipe' => '<path d="M7 3v5a4 4 0 0 0 4 4h2a4 4 0 0 1 4 4v5"></path><path d="M3 3h8M17 21h4"></path>',
        'building' => '<path d="M4 21V8l8-5 8 5v13"></path><path d="M8 21v-6h8v6M8 10h.01M12 10h.01M16 10h.01"></path>',
        'sparkles' => '<path d="m12 3-1.5 4.5L6 9l4.5 1.5L12 15l1.5-4.5L18 9l-4.5-1.5L12 3Z"></path><path d="m5 14-.8 2.2L2 17l2.2.8L5 20l.8-2.2L8 17l-2.2-.8L5 14ZM19 14l-.6 1.4L17 16l1.4.6L19 18l.6-1.4L21 16l-1.4-.6L19 14Z"></path>',
        'computer' => '<rect x="3" y="4" width="18" height="12" rx="2"></rect><path d="M8 20h8M12 16v4"></path>',
        'tools' => '<path d="m14.7 6.3 3-3a4 4 0 0 1-5 5l-8.5 8.5a2.1 2.1 0 0 1-3-3l8.5-8.5a4 4 0 0 1 5-5l-3 3Z"></path>',
        'paint' => '<path d="M14 3h7v7h-7z"></path><path d="M14 7H9a4 4 0 0 0-4 4v1a3 3 0 0 1-3 3v3h10v-3a3 3 0 0 1-3-3v-1a1 1 0 0 1 1-1h4"></path>',
        'leaf' => '<path d="M20 4C12 4 5 7 5 14c0 3 2 5 5 5 7 0 10-7 10-15Z"></path><path d="M5 20c3-5 7-8 12-11"></path>',
        'car' => '<path d="M5 17H3v-5l2-5h14l2 5v5h-2"></path><path d="M6 17v2M18 17v2M5 12h14"></path><circle cx="7" cy="17" r="1.5"></circle><circle cx="17" cy="17" r="1.5"></circle>',
        'truck' => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7z"></path><circle cx="7" cy="18" r="2"></circle><circle cx="18" cy="18" r="2"></circle>',
        'key' => '<circle cx="8" cy="15" r="4"></circle><path d="m11 12 8-8M15 8l3 3M13 10l2 2"></path>',
        'snowflake' => '<path d="M12 2v20M4.2 6.5l15.6 11M4.2 17.5l15.6-11M9 4l3 3 3-3M9 20l3-3 3 3M4 10l4 1-1 4M20 14l-4-1 1-4"></path>',
        'check' => '<path d="m5 12 4 4L19 6"></path>',
        'shield' => '<path d="M12 22S20 18 20 12V5l-8-3-8 3v7c0 6 8 10 8 10Z"></path><path d="m9 12 2 2 4-5"></path>',
        'star' => '<path d="m12 2.5 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5-5.8-3.1-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9L12 2.5Z"></path>',
        'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"></path>',
        'whatsapp' => '<path d="M20.5 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20l1.1-4.7A8.5 8.5 0 1 1 20.5 11.5Z"></path><path d="M8.5 8.5c.5 3 2.5 5 5.5 6.5l1.5-1.5 2 1-.5 2c-4.5.5-8.5-3-9-7.5l.5-.5Z"></path>',
        'clock' => '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><path d="m21 15-5-5L5 21"></path>',
    ];

    $body = $icons[$name] ?? $icons['search'];

    return '<svg class="' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}
