<?php

require_once 'droptrigger.civix.php';

/**
 * Implements hook_civicrm_config().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_config/
 */
function droptrigger_civicrm_config(&$config) {
  _droptrigger_civix_civicrm_config($config);
}

/**
 * Implements hook_civicrm_install().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_install
 */
function droptrigger_civicrm_install() {
  _droptrigger_civix_civicrm_install();
}

/**
 * Implements hook_civicrm_enable().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_enable
 */
function droptrigger_civicrm_enable() {
  _droptrigger_civix_civicrm_enable();
}

/**
 * Implements hook_civicrm_triggerInfo().
 *
 * Drops the triggers matched by the droptrigger_rules setting.
 */
function droptrigger_civicrm_triggerInfo(&$info, $tableName) {
  \Civi\Droptrigger\TriggerRules::filter($info);
}
