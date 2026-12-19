<?php

defined('TYPO3') || die('Access denied.');

(static function () {
    \TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addTcaSelectItem(
        'tt_content',
        'CType',
        [
            'label' => 'LLL:EXT:oauth2_server/Resources/Private/Language/locallang_be.xlf:plugin.oauth2server_consent.title',
            'value' => 'oauth2server_consent',
            'icon' => 'mimetypes-x-content-consent',
            'group' => 'forms',
        ]
    );
    $GLOBALS['TCA']['tt_content']['ctrl']['typeicon_classes']['oauth2server_consent'] = 'mimetypes-x-content-consent';
    $GLOBALS['TCA']['tt_content']['types']['oauth2server_consent'] = $GLOBALS['TCA']['tt_content']['types']['header'];
})();
