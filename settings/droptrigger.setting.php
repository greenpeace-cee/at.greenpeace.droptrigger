<?php

use CRM_Droptrigger_ExtensionUtil as E;

return [
  'droptrigger_rules' => [
    'name' => 'droptrigger_rules',
    'type' => 'Array',
    'default' => [
      [
        'table' => '/^civicrm_activity$/',
        'when' => '/^BEFORE$/',
        'sql' => '/civicrm_case/',
      ],
    ],
    'title' => E::ts('Database triggers to drop'),
    'description' => E::ts('List of rules. A rule maps trigger keys (table, when, event, sql) to regular expressions. Triggers are rebuilt when this setting changes. Applies to all domains.'),
    'is_domain' => 0,
    'is_contact' => 0,
    'validate_callback' => 'Civi\Droptrigger\TriggerRules::validate',
    'post_change' => ['Civi\Droptrigger\TriggerRules::onChange'],
  ],
];
