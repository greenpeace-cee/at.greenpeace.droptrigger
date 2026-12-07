<?php

namespace Civi\Droptrigger;

use Civi\Test;
use Civi\Test\HeadlessInterface;
use PHPUnit\Framework\TestCase;

/**
 * After a trigger rebuild, updating or deleting a case's activities leaves the
 * case's modified date alone. Filing an activity on a case still updates it.
 *
 * Not transactional: rebuilding triggers commits. Each test rebuilds first,
 * then writes its data in a transaction that tearDown() rolls back.
 *
 * @group headless
 */
class CaseModifiedDateTest extends TestCase implements HeadlessInterface {

  private const OLD_DATE = '2000-01-01 00:00:00';

  /**
   * @var \CRM_Core_Transaction|null
   */
  private $transaction;

  /**
   * @var int
   */
  private $clientId;

  /**
   * @var int
   */
  private $caseId;

  public function setUpHeadless() {
    return Test::headless()
      ->install(['civi_case'])
      ->installMe(__DIR__)
      ->apply();
  }

  protected function tearDown(): void {
    if ($this->transaction) {
      $this->transaction->rollback()->commit();
      $this->transaction = NULL;
    }
    parent::tearDown();
  }

  public static function rebuildProvider(): array {
    return [
      'all tables' => [NULL],
      'civicrm_activity only' => ['civicrm_activity'],
    ];
  }

  /**
   * @dataProvider rebuildProvider
   */
  public function testUpdateAndDeleteKeepCaseModifiedDate(?string $table): void {
    \CRM_Core_DAO::triggerRebuild($table);
    $this->setUpCase();
    $activityId = $this->createActivity();
    $this->fileOnCase($activityId);
    $this->setCaseModifiedDate(self::OLD_DATE);
    $params = [1 => [$activityId, 'Integer']];

    \CRM_Core_DAO::executeQuery("UPDATE civicrm_activity SET subject = 'Changed' WHERE id = %1", $params);
    $this->assertSame(self::OLD_DATE, $this->getCaseModifiedDate(), 'update');

    \CRM_Core_DAO::executeQuery('DELETE FROM civicrm_activity WHERE id = %1', $params);
    $this->assertSame(self::OLD_DATE, $this->getCaseModifiedDate(), 'delete');
  }

  /**
   * @dataProvider rebuildProvider
   */
  public function testOtherTriggersAreKept(?string $table): void {
    \CRM_Core_DAO::triggerRebuild($table);
    $this->setUpCase();
    $this->setCaseModifiedDate(self::OLD_DATE);

    // with a civicrm_activity rebuild, this checks the civicrm_case_activity
    // trigger of the last full rebuild
    $this->fileOnCase($this->createActivity());
    $this->assertNotSame(self::OLD_DATE, $this->getCaseModifiedDate());

    $activityInsertTriggers = \CRM_Core_DAO::singleValueQuery(
      "SELECT COUNT(*) FROM information_schema.TRIGGERS
       WHERE TRIGGER_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE = 'civicrm_activity'
         AND ACTION_TIMING = 'BEFORE' AND EVENT_MANIPULATION = 'INSERT'"
    );
    $this->assertEquals(1, $activityInsertTriggers);
  }

  private function setUpCase(): void {
    $this->transaction = new \CRM_Core_Transaction();
    \Civi\Api4\CaseType::create(FALSE)
      ->addValue('name', 'droptrigger_test')
      ->addValue('title', 'droptrigger_test')
      ->addValue('definition', [
        'activityTypes' => [['name' => 'Open Case', 'max_instances' => 1], ['name' => 'Meeting']],
        'caseRoles' => [],
      ])
      ->execute();
    \CRM_Case_XMLProcessor::flushStaticCaches();
    \CRM_Core_PseudoConstant::flush();
    \Civi::cache('metadata')->clear();

    $this->clientId = \Civi\Api4\Contact::create(FALSE)
      ->addValue('contact_type', 'Individual')
      ->addValue('first_name', 'Case')
      ->addValue('last_name', 'Client')
      ->execute()
      ->single()['id'];
    $this->caseId = (int) civicrm_api3('Case', 'create', [
      'contact_id' => $this->clientId,
      'case_type_id' => 'droptrigger_test',
      'subject' => 'Test case',
      'status_id' => 'Open',
    ])['id'];
  }

  private function createActivity(): int {
    return \Civi\Api4\Activity::create(FALSE)
      ->addValue('activity_type_id:name', 'Meeting')
      ->addValue('subject', 'Test activity')
      ->addValue('source_contact_id', $this->clientId)
      ->execute()
      ->single()['id'];
  }

  private function fileOnCase(int $activityId): void {
    \CRM_Core_DAO::executeQuery(
      'INSERT INTO civicrm_case_activity (case_id, activity_id) VALUES (%1, %2)',
      [1 => [$this->caseId, 'Integer'], 2 => [$activityId, 'Integer']]
    );
  }

  private function setCaseModifiedDate(string $date): void {
    \CRM_Core_DAO::executeQuery(
      'UPDATE civicrm_case SET modified_date = %1 WHERE id = %2',
      [1 => [$date, 'String'], 2 => [$this->caseId, 'Integer']]
    );
  }

  private function getCaseModifiedDate(): string {
    return \CRM_Core_DAO::singleValueQuery(
      'SELECT modified_date FROM civicrm_case WHERE id = %1',
      [1 => [$this->caseId, 'Integer']]
    );
  }

}
