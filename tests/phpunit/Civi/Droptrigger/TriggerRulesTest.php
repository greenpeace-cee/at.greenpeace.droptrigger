<?php

namespace Civi\Droptrigger;

use Civi\Droptrigger\Test\DroptriggerTestCase;

/**
 * The droptrigger_rules setting decides which triggers are dropped.
 *
 * Not transactional: changing the setting rebuilds the triggers.
 *
 * @group headless
 */
class TriggerRulesTest extends DroptriggerTestCase {

  private const CASE_RULE = [
    'table' => '/^civicrm_activity$/',
    'when' => '/^BEFORE$/',
    'sql' => '/civicrm_case/',
  ];

  protected function setUp(): void {
    parent::setUp();
    $this->resetRules();
  }

  protected function tearDown(): void {
    $this->resetRules();
    parent::tearDown();
  }

  public function testChangingRulesRebuildsTriggers(): void {
    $this->assertSame(['BEFORE INSERT'], $this->getActivityTriggers());

    $this->setRules([['table' => '/^civicrm_activity$/', 'event' => '/^INSERT$/']]);
    $this->assertSame(['BEFORE DELETE', 'BEFORE UPDATE'], $this->getActivityTriggers());

    $this->setRules([]);
    $this->assertSame(['BEFORE DELETE', 'BEFORE INSERT', 'BEFORE UPDATE'], $this->getActivityTriggers());
  }

  public static function ruleOrderProvider(): array {
    $insertRule = ['table' => '/^civicrm_activity$/', 'event' => '/^INSERT$/'];
    $otherRule = ['table' => '/^civicrm_contact$/', 'sql' => '/no such statement/'];
    return [
      'matching rule first' => [[$insertRule, $otherRule]],
      'matching rule last' => [[$otherRule, $insertRule]],
    ];
  }

  /**
   * @dataProvider ruleOrderProvider
   */
  public function testAnyMatchingRuleDropsTrigger(array $rules): void {
    $this->setRules($rules);
    $this->assertSame(['BEFORE DELETE', 'BEFORE UPDATE'], $this->getActivityTriggers());
  }

  public static function invalidRulesProvider(): array {
    return [
      'not a list' => ['/civicrm_case/'],
      'empty rule' => [[[]]],
      'unknown key' => [[['tabel' => '/^civicrm_activity$/']]],
      'invalid pattern' => [[['sql' => '/(/']]],
      'pattern not a string' => [[['sql' => ['/civicrm_case/']]]],
    ];
  }

  /**
   * @dataProvider invalidRulesProvider
   */
  public function testInvalidRulesSetWithoutApiDropNothing($rules): void {
    \Civi::settings()->set('droptrigger_rules', $rules);
    $this->assertSame(['BEFORE DELETE', 'BEFORE INSERT', 'BEFORE UPDATE'], $this->getActivityTriggers());
  }

  /**
   * @dataProvider invalidRulesProvider
   */
  public function testInvalidRulesAreRejected($rules): void {
    $message = NULL;
    try {
      $this->setRules($rules);
    }
    catch (\CRM_Core_Exception $e) {
      $message = $e->getMessage();
    }
    $this->assertStringStartsWith('droptrigger_rules', (string) $message);
    $this->assertSame([self::CASE_RULE], \Civi::settings()->get('droptrigger_rules'));
  }

  private function resetRules(): void {
    \Civi::settings()->revert('droptrigger_rules');
    \Civi::rebuild(['triggers' => TRUE])->execute();
  }

  private function setRules($rules): void {
    \Civi\Api4\Setting::set(FALSE)
      ->addValue('droptrigger_rules', $rules)
      ->execute();
  }

}
