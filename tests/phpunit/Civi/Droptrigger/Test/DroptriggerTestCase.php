<?php

namespace Civi\Droptrigger\Test;

use Civi\Test;
use Civi\Test\HeadlessInterface;
use PHPUnit\Framework\TestCase;

/**
 * Base class for headless droptrigger tests.
 *
 * @group headless
 */
abstract class DroptriggerTestCase extends TestCase implements HeadlessInterface {

  public function setUpHeadless() {
    return Test::headless()
      ->install(['civi_case'])
      ->installMe(__DIR__)
      ->apply();
  }

  /**
   * Timing and event of each trigger on civicrm_activity, e.g. "BEFORE INSERT"
   *
   * @return string[]
   */
  protected function getActivityTriggers(): array {
    $dao = \CRM_Core_DAO::executeQuery(
      "SELECT CONCAT(ACTION_TIMING, ' ', EVENT_MANIPULATION) AS name
       FROM information_schema.TRIGGERS
       WHERE TRIGGER_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE = 'civicrm_activity'
       ORDER BY ACTION_TIMING, EVENT_MANIPULATION"
    );
    return array_column($dao->fetchAll(), 'name');
  }

}
