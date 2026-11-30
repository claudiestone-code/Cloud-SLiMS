<?php
/**
 * Modern public (OPAC) template - settings
 *
 * Every option below can be changed by staff in
 * System > Theme > Public Theme > Customize.
 */

$sysconf['template']['base'] = 'php';
// the layout is responsive, so phones keep this theme instead of "lightweight"
$sysconf['template']['responsive'] = 1;

$sysconf['template']['modern_hero_title'] = '';
$sysconf['template']['modern_hero_subtitle'] = 'A shared space to read, learn, and explore. Browse our school library collection.';
$sysconf['template']['modern_audience'] = '';
$sysconf['template']['modern_hours_weekday_label'] = 'Monday–Friday';
$sysconf['template']['modern_hours_weekday'] = '07:00–14:00 WIB';
$sysconf['template']['modern_hours_weekend_label'] = 'Saturday–Sunday';
$sysconf['template']['modern_hours_weekend'] = 'Closed';
$sysconf['template']['modern_hours_short'] = 'Mon–Fri, 07:00–14:00 WIB';
$sysconf['template']['modern_recent_items'] = 3;
$sysconf['template']['modern_sample_badge'] = 1;
$sysconf['template']['visitor_log_voice'] = 1;

// values read by shared SLiMS code (catalog API, visitor counter page)
$sysconf['template']['classic_popular_collection_item'] = 6;
$sysconf['template']['classic_new_collection_item'] = 6;
$sysconf['template']['classic_library_disableslide'] = 0;
$sysconf['template']['classic_slide_transition'] = 'fade';
$sysconf['template']['classic_slide_animation'] = 'none';
$sysconf['template']['classic_slide_delay'] = 5000;

$sysconf['template']['option'][$sysconf['template']['theme']] = [
    'hero_title' => [
        'dbfield' => 'modern_hero_title',
        'label' => __('Home page title (leave empty to use "Library name + Library")'),
        'type' => 'text',
        'max' => 120,
        'default' => '',
    ],
    'hero_subtitle' => [
        'dbfield' => 'modern_hero_subtitle',
        'label' => __('Home page introduction'),
        'type' => 'longtext',
        'max' => 255,
        'default' => $sysconf['template']['modern_hero_subtitle'],
    ],
    'audience' => [
        'dbfield' => 'modern_audience',
        'label' => __('Who the library serves (leave empty for "For students and teachers of ...")'),
        'type' => 'text',
        'max' => 160,
        'default' => '',
    ],
    'hours_weekday_label' => [
        'dbfield' => 'modern_hours_weekday_label',
        'label' => __('Opening days'),
        'type' => 'text',
        'max' => 40,
        'default' => $sysconf['template']['modern_hours_weekday_label'],
    ],
    'hours_weekday' => [
        'dbfield' => 'modern_hours_weekday',
        'label' => __('Opening hours on those days'),
        'type' => 'text',
        'max' => 40,
        'default' => $sysconf['template']['modern_hours_weekday'],
    ],
    'hours_weekend_label' => [
        'dbfield' => 'modern_hours_weekend_label',
        'label' => __('Other days'),
        'type' => 'text',
        'max' => 40,
        'default' => $sysconf['template']['modern_hours_weekend_label'],
    ],
    'hours_weekend' => [
        'dbfield' => 'modern_hours_weekend',
        'label' => __('Opening hours on other days'),
        'type' => 'text',
        'max' => 40,
        'default' => $sysconf['template']['modern_hours_weekend'],
    ],
    'hours_short' => [
        'dbfield' => 'modern_hours_short',
        'label' => __('Short opening hours (page footer)'),
        'type' => 'text',
        'max' => 60,
        'default' => $sysconf['template']['modern_hours_short'],
    ],
    'recent_items' => [
        'dbfield' => 'modern_recent_items',
        'label' => __('Number of recently added books on the home page'),
        'type' => 'dropdown',
        'default' => 3,
        'data' => [[3, '3'], [6, '6'], [9, '9']],
    ],
    'sample_badge' => [
        'dbfield' => 'modern_sample_badge',
        'label' => __('Show "Sample data" note (turn off when using real library data)'),
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Show')], [0, __('Hide')]],
    ],
    'visitor_log_voice' => [
        'dbfield' => 'visitor_log_voice',
        'label' => __('Visitor Log Voice'),
        'type' => 'dropdown',
        'default' => 1,
        'data' => [[1, __('Yes')], [0, __('No')]],
    ],
];
