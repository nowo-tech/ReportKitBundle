# Upgrading

## Table of contents

- [Unreleased (to 0.5.0)](#unreleased-to-050)
- [To 0.5.0](#to-050)
- [To 0.4.1](#to-041)
- [To 0.4.0](#to-040)
  - [Twig namespace `@NowoReportKitBundle` (REQ-TWIG-002)](#twig-namespace-noworeportkitbundle-req-twig-002)
  - [Temporary directories fail closed](#temporary-directories-fail-closed)
- [Unreleased (S3, to 0.3.0)](#unreleased-s3-to-030)
- [To 0.3.0](#to-030)
- [To 0.2.0](#to-020)
- [To 0.1.0](#to-010)

## Unreleased (to 0.5.0)

## To 0.5.0

From **0.4.1**:

```bash
composer update nowo-tech/report-kit-bundle
```

From **0.4.1**:

```bash
composer update nowo-tech/report-kit-bundle --with-dependencies
```

- **`doctrine/dbal` ^4.0 is required** (0.4.x allowed `^3.9`). A host still on DBAL 3 stays on 0.4.x until it moves
  to DBAL 4.
- Events of a write that joined your transaction (`ReportSubscriptionChangedEvent`, `ScheduledReport*Event`) no
  longer fire inside your `commit()`: they fire at the bundle's next call on that connection or at the end of the
  request / command / message at the latest. A listener may now write in its own `transactional()`. Code that read
  those events right after `commit()` in the same request must move that read to after the request boundary.
- A connection still inside a transaction at the end of a request / command / message is reported with a warning;
  worker-mode hosts that never keep a transaction open across a request may set
  `doctrine.close_open_transaction_at_boundary: true` to close it there. See the delivery model in
  [USAGE.md](USAGE.md) (events can be lost on `exit()`, a fatal error or a killed process; daemons call
  `nowo_report_kit.after_commit`'s `drain()`).

## To 0.4.1

From **0.4.0**:

```bash
composer update nowo-tech/report-kit-bundle
```

## To 0.4.0

From **0.3.0**:

```bash
composer update nowo-tech/report-kit-bundle
```

```bash
composer update nowo-tech/report-kit-bundle
```

No new configuration option.

### Twig namespace `@NowoReportKitBundle` (REQ-TWIG-002)

The bundle templates are now `@NowoReportKitBundle/…`. The new namespace gets every path Symfony gives the old
`@NowoReportKit`, in the same order: your `twig.paths` entries for `NowoReportKit`, the override directory
`<twig.default_path>/bundles/NowoReportKitBundle/` (by default `templates/bundles/NowoReportKitBundle/`; it does not
move), then the bundle views. Your overrides therefore apply through both names. `@NowoReportKit/…` keeps working but is
deprecated and goes in the next major; a new `twig.paths` entry may name either namespace for now, `NowoReportKitBundle`
from the next major. Update your configuration (`formats.pdf.template`, `mail.template`, `web_ui.templates.*`), your templates
(`include`, `extends`, `embed`, `form_theme`) and your PHP render calls:

```bash
# find
grep -rnE "@!?NowoReportKit/" config templates src
# replace (GNU sed; on macOS use sed -i '')
grep -rlE "@!?NowoReportKit/" config templates src | xargs sed -i -E 's#@(!?)NowoReportKit/#@\1NowoReportKitBundle/#g'
```

### Temporary directories fail closed

Exports (PDF, XLSX) and the font-cache warmup now **fail closed** with a
`RuntimeException` naming the directory when the temp base is unsafe:

- `temp_dir` (or, when it is null, `sys_get_temp_dir()`) is a symbolic link: point `temp_dir` at the real path;
- it is owned by another user than the PHP process (root is accepted): `chown` it to the PHP user. The rule holds
  without ext-posix too: the bundle compares the base's owner with the owner of the leaf it just created, then removes
  the leaf and refuses;
- it is group or world writable without the sticky bit (for example created under a `umask` of 002, mode 0775):
  `chmod 0700` it (or `1777` for a shared directory), or remove it and let the bundle create it 0700.

Every ancestor of `temp_dir` must be trusted (writable only by root or the PHP user): the bundle checks the base, not
its parents.

A `temp_dir` that does not exist is now created 0700 instead of with the umask's mode. The Dompdf font cache under
`%kernel.cache_dir%/nowo_report_kit/fonts` is created 0700 (an existing one is set to 0700 at warmup): when `cache:warmup` and the web server run as different
users, the renderer falls back to the per-call directory (slower first page, no error), as it already did for an
unwritable cache.

## Unreleased (S3, to 0.3.0)

## To 0.3.0

From **0.2.0**:

```bash
composer update nowo-tech/report-kit-bundle
```

From **0.2.0**:

```bash
composer update nowo-tech/report-kit-bundle
```

New required packages: `doctrine/dbal` ^3.9 || ^4, `doctrine/orm` ^3.3 (mapping only), `doctrine/persistence`,
`nowo-tech/transaction-contract` ^1.0, `nowo-tech/transaction-doctrine` ^1.9, `nowo-tech/migrations-kit-contracts` ^1.0,
`psr/log`, `symfony/console`, `symfony/uid`. Suggested: `symfony/mailer`, `symfony/messenger`, `symfony/scheduler` +
`dragonmantank/cron-expression`, `nowo-tech/mail-kit-bundle`, `nowo-tech/migrations-kit-bundle`.

> **Before deploying 0.3.0 (audit ZAD-I7):** if your host already sets `owner.class` or `owner.directory` and runs
> DoctrineBundle, the subscriptions turn **on** with the default `subscriptions.enabled: auto`: the *Schedule by
> e-mail* action and the subscriptions table appear, and the report list reads the new tables. **Run the migration
> for the three new tables first, or set `subscriptions.enabled: false`.** Nothing is mailed until you turn on
> `schedule.enabled` (or call `nowo:report-kit:dispatch-due`), and mails go only to each owner. Report data then leaves
> the application by e-mail (attachments): review your data-protection assessment (DPIA) for sensitive reports, and
> erase owners with `forgetOwner()` / `nowo:report-kit:forget-owner` when you delete a person (see SECURITY.md).

- **`subscriptions.enabled` is now `true | false | "auto"` (default `auto`).** `auto` turns the subscriptions on only
  when DoctrineBundle is registered **and** an owner directory is configured (`owner.directory`, or `owner.class` for
  the Doctrine directory). A 0.2 host with neither keeps working unchanged. `true` without DoctrineBundle or a
  directory now refuses to build (it was a no-op in 0.2). Set `false` to keep the subscriptions off.
- New keys: `owner.directory` was already accepted, now used; `mail.mailer` (null), `mail.from` (null),
  `concurrency.attempts` (3), `concurrency.lock_timeout_ms` (5000), `conflict_response.status` (409),
  `conflict_response.retry_after` (1). The container parameter `nowo_report_kit.subscriptions` says whether they are on.
- **Schema (additive, three new tables)** when the subscriptions are on. Create them with your migration tool (the
  mapping is prepended on `doctrine.entity_manager` on standard hosts): `<prefix>report_subscription`,
  `<prefix>report_run` (unique `(subscription_id, slot_at)`, with the run lease token `lease_token`), `<prefix>report_owner_lock`. On MySQL / MariaDB the
  identifier columns use `utf8mb4_0900_bin` / `utf8mb4_nopad_bin` (set `doctrine.dbal.server_version` with the full
  version); nothing to convert, the tables are new. A DDD host with `doctrine.auto_mapping: false` registers
  `src/Resources/config/doctrine` (type `xml`, prefix `Nowo\ReportKitBundle\Domain`) on its entity manager.
- With `web_ui.enabled` and the subscriptions on, the pages need FormKit's CSRF forms (`framework.csrf_protection`) and
  a session; three new routes (`nowo_report_kit_schedule`, `nowo_report_kit_subscription_toggle`,
  `nowo_report_kit_subscription_delete`) under the same prefix: your firewall rule for the prefix covers them.
- `ReportController` now receives the subscriptions service (internal class); `web_ui.templates.index` and `.show`
  overrides get the new variables `subscriptions` (UiKit `Table` or null) and `dialog_id`.
- Turn the runs on with `schedule.enabled: true` and either consume `scheduler_nowo_report_kit` or call
  `nowo:report-kit:dispatch-due` from your scheduler ([USAGE.md](USAGE.md#scheduled-e-mail-subscriptions-s3)). Do not
  wrap `RunScheduledReportMessage` in the `doctrine_transaction` middleware.

## To 0.2.0

From **0.1.0**:

```bash
composer update nowo-tech/report-kit-bundle
```

Additive. New required packages: `nowo-tech/ui-kit-bundle` ^2.68, `nowo-tech/form-kit-bundle` ^2.24,
`symfony/form`, `symfony/rate-limiter`, `symfony/routing`, `symfony/security-core`, `symfony/event-dispatcher`.

- New keys `web_ui.security.access_checker` (null) and `web_ui.security.allow_unauthenticated` (false).
- **A report type that declares a permission now needs `scope.access_checker`**: without it every build of that type is
  refused and `cache:warmup` fails with the list of those types.
- The report pages are off until `web_ui.enabled: true`. Then register UiKit, FormKit and SecurityBundle, import the
  routes and protect the prefix:

  ```yaml
  # config/routes/nowo_report_kit.yaml
  nowo_report_kit:
      resource: .
      type: nowo_report_kit_ui
  # config/packages/security.yaml
  security:
      access_control:
          - { path: ^/reports, roles: ROLE_USER }
  ```

- No schema change (S2 has no table).

## To 0.1.0

First release. Install it with:

```bash
composer require nowo-tech/report-kit-bundle
```

No release yet. The first tag follows [ROADMAP.md](ROADMAP.md). Every schema change in 1.x is additive and will be
listed here with its DDL.

S1 adds the configuration key `temp_dir` (default null) and validates the template names and `owner.class` (audit
ZE-I4): a value that was accepted by the S0 tree but is not a Twig template name or an existing class now refuses to
build.
