<?php

namespace Civi\Droptrigger;

/**
 * Removes trigger entries that match a rule of the droptrigger_rules setting.
 *
 * A rule maps keys of a trigger entry (see hook_civicrm_triggerInfo) to
 * regular expressions. A trigger is dropped if all patterns of at least one
 * rule match. List values (e.g. several events) are joined with commas.
 */
class TriggerRules {

  public const KEYS = ['table', 'when', 'event', 'sql'];

  /**
   * Remove the entries matched by a rule from trigger info.
   *
   * Invalid rules drop nothing: values set without the API (e.g. in
   * civicrm.settings.php) are not validated on save.
   */
  public static function filter(array &$info): void {
    $rules = \Civi::settings()->get('droptrigger_rules');
    try {
      self::validate($rules, []);
    }
    catch (\CRM_Core_Exception $e) {
      \Civi::log()->error('No triggers dropped: ' . $e->getMessage());
      return;
    }
    foreach ($info as $id => $trigger) {
      foreach ($rules as $rule) {
        if (self::matches($rule, $trigger)) {
          unset($info[$id]);
          break;
        }
      }
    }
  }

  /**
   * Validate callback of the droptrigger_rules setting.
   *
   * @throws \CRM_Core_Exception
   */
  public static function validate(&$value, array $fieldSpec): bool {
    if (!is_array($value)) {
      throw new \CRM_Core_Exception('droptrigger_rules must be a list of rules');
    }
    foreach ($value as $index => $rule) {
      if (!is_array($rule) || !$rule) {
        throw new \CRM_Core_Exception("droptrigger_rules: rule $index must map trigger keys to patterns");
      }
      foreach ($rule as $key => $pattern) {
        if (!in_array($key, self::KEYS, TRUE)) {
          throw new \CRM_Core_Exception("droptrigger_rules: unknown key '$key' in rule $index, expected one of " . implode(', ', self::KEYS));
        }
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
        if (!is_string($pattern) || @preg_match($pattern, '') === FALSE) {
          throw new \CRM_Core_Exception("droptrigger_rules: invalid pattern for '$key' in rule $index");
        }
      }
    }
    return TRUE;
  }

  /**
   * Post-change callback of the droptrigger_rules setting.
   */
  public static function onChange(): void {
    \Civi::rebuild(['triggers' => TRUE])->execute();
  }

  private static function matches(array $rule, array $trigger): bool {
    foreach ($rule as $key => $pattern) {
      if (!isset($trigger[$key])) {
        return FALSE;
      }
      $value = is_array($trigger[$key]) ? implode(',', $trigger[$key]) : $trigger[$key];
      if (preg_match($pattern, $value) !== 1) {
        return FALSE;
      }
    }
    return TRUE;
  }

}
