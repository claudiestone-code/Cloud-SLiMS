<?php
/**
 * Modern admin template - settings
 * (System > Theme > Admin Theme > Customize; saved per staff account)
 */

use SLiMS\Polyglot\Memory;

$options_languages = [];
foreach (Memory::getInstance()->getLanguages() as $lang) {
    $options_languages[] = [$lang[0], trim(Memory::getFlag($lang[0]) . ' ' . $lang[1])];
}

$sysconf['admin_template']['modern_sample_badge'] = $sysconf['admin_template']['modern_sample_badge'] ?? 1;

$sysconf['admin_template']['option'][$sysconf['admin_template']['theme']] = [
    'sample_badge' => [
        'dbfield' => 'modern_sample_badge',
        'label' => __('Show "Sample data" badge (turn off when using real library data)'),
        'type' => 'dropdown',
        'default' => $sysconf['admin_template']['modern_sample_badge'],
        'data' => [[1, __('Show')], [0, __('Hide')]],
    ],
    'language' => [
        'dbfield' => 'default_lang',
        'label' => __('User Language'),
        'type' => 'dropdown',
        'default' => $sysconf['admin_template']['default_lang'] ?? $sysconf['default_lang'],
        'data' => $options_languages,
        'class' => 'form-control',
    ],
];
