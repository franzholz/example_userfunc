<?php

defined('TYPO3') || die('Access denied.');

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

call_user_func(function ($extensionKey, $table): void {
    $pluginType = 'plugin';
    $extensionName = str_replace(' ', '', ucwords(str_replace('_', ' ', $extensionKey)));
    $pluginSignature = strtolower($extensionName . '_' . $pluginType);

    $selectItem = [
        'label' => 'LLL:EXT:' . $extensionKey . '/Resources/Private/Language/locallang_tca.xlf:pi_example_' . $pluginType,
        'value' => $pluginSignature,
        'icon' => 'example-userfunc-' . $pluginType ,
        'group' => 'plugin',
        'description' => 'example userfunc plugin'
    ];

    ExtensionManagementUtility::addPlugin(
        $selectItem,
        'CType',
        $extensionKey,
    );

    // Activate the display of the FlexForm field
    ExtensionManagementUtility::addToAllTCAtypes(
        'tt_content',
        '--div--;Configuration,pi_flexform,',
        $pluginSignature,
        'after:subheader',
    );

    ExtensionManagementUtility::addPiFlexFormValue(
        '*',
        'FILE:EXT:' . $extensionKey . '/Configuration/FlexForms/flexform_ds_pi_' . $pluginType . '.xml',
        $pluginSignature,
    );

}, 'example_userfunc', basename(__FILE__, '.php'));

