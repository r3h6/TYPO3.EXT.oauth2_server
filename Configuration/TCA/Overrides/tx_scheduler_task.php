<?php

use TYPO3\CMS\Scheduler\Task\TableGarbageCollectionTask;

defined('TYPO3') || die('Access denied.');

// The table only has TCA since TYPO3 v14, see ext_localconf.php for older versions
if (isset($GLOBALS['TCA']['tx_scheduler_task'])) {
    foreach (['authcode', 'accesstoken', 'refreshtoken'] as $token) {
        $GLOBALS['TCA']['tx_scheduler_task']['types'][TableGarbageCollectionTask::class]['taskOptions']['tables']['tx_oauth2server_domain_model_' . $token] = [
            'dateField' => 'expires_at',
            'expirePeriod' => 1,
        ];
    }
}
