# Drop CiviCRM Database Triggers

[![Run unit tests](https://github.com/greenpeace-cee/at.greenpeace.droptrigger/actions/workflows/unit-tests.yml/badge.svg)](https://github.com/greenpeace-cee/at.greenpeace.droptrigger/actions/workflows/unit-tests.yml)

This extension drops database triggers set by CiviCRM, using the
`hook_civicrm_triggerInfo` hook.

The extension is licensed under [AGPL-3.0](LICENSE.txt).

## Requirements

* PHP 8.5+
* CiviCRM 6.21+

## Installation (Web UI)

This extension has not yet been published for installation via the web UI.

## Installation (CLI, Zip)

Sysadmins and developers may download the `.zip` file for this extension and
install it with the command-line tool [cv](https://github.com/civicrm/cv).

```bash
cd <extension-dir>
cv dl at.greenpeace.droptrigger@https://github.com/greenpeace-cee/at.greenpeace.droptrigger/archive/master.zip
```

## Installation (CLI, Git)

Sysadmins and developers may clone the [Git](https://en.wikipedia.org/wiki/Git) repo for this extension and
install it with the command-line tool [cv](https://github.com/civicrm/cv).

```bash
git clone https://github.com/greenpeace-cee/at.greenpeace.droptrigger.git
cv en droptrigger
```

## Configuration

The setting `droptrigger_rules` lists the triggers to drop. By default, it drops
CiviCRM's trigger that updates the modified date of a case when one of its
activities is updated or deleted. That trigger slows down bulk updates of
activities.

A rule maps keys of a trigger as declared in `hook_civicrm_triggerInfo`
(`table`, `when`, `event`, `sql`) to regular expressions. A trigger is dropped
if all patterns of at least one rule match. Lists, such as several events, are
matched as one comma-separated string. The default:

```json
[{"table": "/^civicrm_activity$/", "when": "/^BEFORE$/", "sql": "/civicrm_case/"}]
```

The setting applies to all domains and has no form. Change it with the
`Setting` API, which validates the rules and rebuilds the triggers. If you set
it in `civicrm.settings.php`, rebuild the triggers yourself
(`cv flush --triggers`). Invalid rules drop no triggers and log an error.

## Development

Run the tests in a buildkit/civibuild environment:

```bash
CIVICRM_UF=UnitTests phpunit9
```
