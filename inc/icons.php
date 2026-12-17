<?php
/**
 * Central icon set (Material Symbols style, 24px).
 * Keeps every page using the same stroke weight and sizing.
 */
function icon(string $name, string $class = 'icon'): string
{
    $paths = [
        'grid'       => '<path d="M4 4h6v6H4V4Zm10 0h6v6h-6V4ZM4 14h6v6H4v-6Zm10 0h6v6h-6v-6Z"/>',
        'box'        => '<path d="M12 2 3 7v10l9 5 9-5V7l-9-5Zm0 2.3 6.6 3.7L12 11.7 5.4 8 12 4.3ZM5 9.7l6 3.4v6.2l-6-3.3V9.7Zm8 9.6v-6.2l6-3.4v6.3l-6 3.3Z"/>',
        'plus'       => '<path d="M11 5h2v6h6v2h-6v6h-2v-6H5v-2h6V5Z"/>',
        'refresh'    => '<path d="M12 5V2L7 6l5 4V7a5 5 0 1 1-5 5H5a7 7 0 1 0 7-7Z"/>',
        'user'       => '<path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5Z"/>',
        'logout'     => '<path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4v-2H6V6h4V4Zm6.6 3.6-1.4 1.4 2 2H9v2h8.2l-2 2 1.4 1.4L21 12l-4.4-4.4Z"/>',
        'search'     => '<path d="M10 4a6 6 0 1 0 3.5 10.9l4.3 4.3 1.4-1.4-4.3-4.3A6 6 0 0 0 10 4Zm0 2a4 4 0 1 1 0 8 4 4 0 0 1 0-8Z"/>',
        'filter'     => '<path d="M3 5h18v2l-7 7v6l-4-2v-4L3 7V5Z"/>',
        'alert'      => '<path d="M12 2 1 21h22L12 2Zm0 3.7L19.6 19H4.4L12 5.7ZM11 10v5h2v-5h-2Zm0 6v2h2v-2h-2Z"/>',
        'clock'      => '<path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm0 2a7 7 0 1 1 0 14 7 7 0 0 1 0-14Zm-1 3v5l4 2.4 1-1.7-3-1.8V8h-2Z"/>',
        'trend'      => '<path d="M3 17.2 9.5 10l4 4L21 6.5V11h2V3h-8l.1 2h4.5l-6 6-4-4L2 16l1 1.2Z"/>',
        'inventory'  => '<path d="M4 3h16a1 1 0 0 1 1 1v3H3V4a1 1 0 0 1 1-1Zm-1 6h18v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9Zm6 3v2h6v-2H9Z"/>',
        'image'      => '<path d="M4 4h16a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Zm1 2v9l4-4 3 3 3-3 4 4V6H5Zm3 1.5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Z"/>',
        'shield'     => '<path d="M12 2 4 5v6c0 5 3.4 9.6 8 11 4.6-1.4 8-6 8-11V5l-8-3Zm0 2.2 6 2.2V11c0 3.9-2.5 7.6-6 8.8C8.5 18.6 6 14.9 6 11V6.4l6-2.2Z"/>',
        'lock'       => '<path d="M12 2a5 5 0 0 0-5 5v2H5v13h14V9h-2V7a5 5 0 0 0-5-5Zm0 2a3 3 0 0 1 3 3v2H9V7a3 3 0 0 1 3-3Zm0 9a1.8 1.8 0 0 1 1 3.3V19h-2v-2.7A1.8 1.8 0 0 1 12 13Z"/>',
        'check'      => '<path d="M9.5 17.5 4 12l1.4-1.4 4.1 4.1L18.6 5.6 20 7l-10.5 10.5Z"/>',
        'arrow-up'   => '<path d="M13 20v-9.2l3.6 3.6L18 13l-6-6-6 6 1.4 1.4L11 10.8V20h2Z"/>',
        'arrow-down' => '<path d="M13 4v9.2l3.6-3.6L18 11l-6 6-6-6 1.4-1.4L11 13.2V4h2Z"/>',
        'sparkle'    => '<path d="m12 2 2.2 5.8L20 10l-5.8 2.2L12 18l-2.2-5.8L4 10l5.8-2.2L12 2Zm7 12 1 2.5 2.5 1-2.5 1-1 2.5-1-2.5-2.5-1 2.5-1 1-2.5Z"/>',
        'menu'       => '<path d="M3 6h18v2H3V6Zm0 5h18v2H3v-2Zm0 5h18v2H3v-2Z"/>',
        'close'      => '<path d="m6.4 5 5.6 5.6L17.6 5 19 6.4 13.4 12l5.6 5.6-1.4 1.4-5.6-5.6L6.4 19 5 17.6 10.6 12 5 6.4 6.4 5Z"/>',
        'package'    => '<path d="M12 2 2 7v10l10 5 10-5V7L12 2Zm0 2.3 7.6 3.8L12 12 4.4 8.1 12 4.3ZM4 10l7 3.5v6.2l-7-3.5V10Zm9 9.7v-6.2L20 10v6.2l-7 3.5Z"/>',
        'mail'       => '<path d="M3 5h18v14H3V5Zm2.4 2L12 11.7 18.6 7H5.4ZM5 17h14V9.3l-7 5-7-5V17Z"/>',
        'trash'      => '<path d="M9 3h6l1 2h4v2H4V5h4l1-2ZM6 9h12l-1 12H7L6 9Zm3 2v8h2v-8H9Zm4 0v8h2v-8h-2Z"/>',
    ];

    $p = $paths[$name] ?? $paths['box'];
    return '<svg class="' . htmlspecialchars($class) . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">' . $p . '</svg>';
}
