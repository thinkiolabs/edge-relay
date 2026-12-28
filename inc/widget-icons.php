<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

function widget_icon($name, $size=19, $class='') {
    ?>
    <svg class="<?php echo esc_attr($class); ?>" width="<?php echo absint($size); ?>" height="<?php echo absint($size); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <?php
    switch ($name) {
        case 'page': ?><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/><?php break;
        case 'cdn': ?><path d="M6 18.5a4.5 4.5 0 0 1-.57-8.96A6.5 6.5 0 0 1 18 8.8a4.9 4.9 0 0 1 0 9.7Z"/><?php break;
        case 'security': ?><path d="m12 2 8 3v6c0 5-3.75 8.3-8 11-4.25-2.7-8-6-8-11V5z"/><path d="m8.5 11.5 2.6 2.6 4.7-4.9"/><?php break;
        case 'database': ?><ellipse cx="12" cy="5.5" rx="8" ry="3.2"/><path d="M4 5.5v13c0 4.2 16 4.2 16 0v-13M4 12c0 4.2 16 4.2 16 0"/><?php break;
        case 'speed': ?><path d="M3.7 18.6a10 10 0 1 1 16.6 0H3.7zm8.3-5.3 4-5.1"/><circle cx="12" cy="13.3" r="1.4"/><?php break;
        case 'image': ?><rect x="3" y="3.5" width="18" height="17" rx="2.4"/><circle cx="8.25" cy="8.7" r="1.6"/><path d="m4 18 5-5 3 3 4.7-5 4.3 4.6"/><?php break;
        case 'tools': ?><path d="M14 6.5a5 5 0 0 1 6.4-4.1L17.1 6l1 2.6 3.6-3.2a5.15 5.15 0 0 1-6.4 6.5l-8.6 8.6a2.35 2.35 0 0 1-3.3-3.3l8.6-8.6A5.3 5.3 0 0 1 14 6.5Z" transform="translate(-.5 .3)"/><?php break;
        case 'tune': ?><path d="M3 7h4m6 0h8M3 17h9m6 0h3"/><circle cx="10" cy="7" r="3"/><circle cx="15" cy="17" r="3"/><?php break;
        case 'info': ?><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8v.1" stroke-width="2.4"/><?php break;
        case 'clock': ?><circle cx="12" cy="12" r="9"/><path d="M12 6.8v5.4l3.6 2"/><?php break;
        case 'down': ?><path d="m6 9 6 6 6-6" stroke-width="2"/><?php break;
        case 'more': ?><path d="m6 5 6 6 6-6m-12 8 6 6 6-6"/><?php break;
        case 'ok': ?><path d="m4 12 5 5L20 6" stroke-width="2.4"/><?php break;
        case 'redis': ?><g stroke="none" fill="#cf3a30"><path d="m2 14 10 3.5 10-3.5v3.3c0 .4-.2.7-.6.9L12 22l-9.4-3.8a1 1 0 0 1-.6-.9z"/><path d="m2 9 10 3.5L22 9v3.2l-10 3.9-10-3.9z" fill="#e1463a"/><path d="M2 7.5V5.9L12 2l10 3.9v1.6l-10 3.6z" fill="#ec5647"/><path d="M12 11.1V9.5l10-3.6v1.6zM12 16.1v-3.6L22 9v3.2zM12 22v-4.5L22 14v3.3c0 .4-.2.7-.6.9z" fill="#ae2924"/></g><?php break;
    }
    ?>
    </svg>
    <?php
}
