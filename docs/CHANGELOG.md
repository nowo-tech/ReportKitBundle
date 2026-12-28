# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Table of contents

- [[Unreleased]](#unreleased)
- [[0.5.0] - 2026-12-14](#050---2026-12-14)
- [[0.4.1] - 2026-12-13](#041---2026-12-13)
- [[0.4.0] - 2026-11-30](#040---2026-11-30)
- [[0.3.0] - 2026-11-23](#030---2026-11-23)
- [[0.2.0] - 2026-11-23](#020---2026-11-23)
- [[0.1.0] - 2026-11-22](#010---2026-11-22)

## [Unreleased]

### Changed

- CI and docs: XLSX/ODS export needs PHP 8.3+ with a patched `openspout/openspout` (>= 4.33.1 on PHP 8.3, >= 5.16.1 on
  PHP 8.4+). Every release that allows PHP 8.2 (4.28.x) is affected by GHSA-84qc-g7hh-cwgg, so the PHP 8.2 CI cell runs
  without OpenSpout and the XLSX tests skip themselves there. The bundle itself still installs on PHP 8.2 (CSV, JSON,
  PDF).

## [0.5.0] - 2026-12-14

### Fixed

- `kernel.reset` (Messenger resets the services after every message, the test client between requests) no longer
  drops after-commit work: it now runs through the same level check as the request boundary. At nesting level 0 the
  ready work runs first; inside a host transaction nothing runs and nothing is dropped, so events of a unit that
  already committed are no longer lost (audit ZJM R1).
- A write made inside a savepoint that the host rolled back is no longer announced: held work remembers its nesting
  level, a rollback to a savepoint drops what was written at that level or deeper, and a released savepoint hands it
  to the enclosing level (audit ZJM R2, the NotifyKit QL-M2 design).
- The public `drain()` returns `false` when it is called by after-commit work while the queue drains (nothing ran
  there; the outer drain runs it).
- After-commit events ran inside the driver commit (audit ZJM): a host listener of a joined write that wrote in its
  own `transactional()` opened a savepoint outside any transaction, at DBAL nesting level 1 (duplicates after a
  retry on MySQL, a lost row and a connection stuck at level 1 on PostgreSQL). The outermost commit now only marks
  the held work ready; it runs once the connection is back at level 0, at the store's next unit of work or at the
  request / command / message boundary at the latest.
- A failed driver commit (a PostgreSQL deferred constraint, a lost connection) now drops the held after-commit work
  before the failure is rethrown; it was kept and announced with the next transaction of the connection.
- The bundle's connection still inside a transaction at the end of a request, command or message is logged as a
  warning; its after-commit work waits for a later boundary (audit ZJM-2 / N2).
- `AfterCommitQueue::drain()` is no longer re-entrant: a listener that calls back into the bundle while events are
  delivered no longer delivers the rest first; events arrive in commit order (audit ZJM N1).

### Added

- `doctrine.close_open_transaction_at_boundary` (default `false`): close the bundle's connection, rolling its
  transaction back, when it is still inside a transaction at a request / command / message boundary (FrankenPHP
  worker mode).
- Service `nowo_report_kit.after_commit` (`AfterCommitQueueResetListener::drain()`): delivers committed events now
  when the connection is at nesting level 0, for daemons without a request / console / Messenger boundary.

### Changed

- **`doctrine/dbal` ^4.0** (was `^3.9 || ^4.0`): nested `transactional()` needs savepoints, which DBAL 3 only uses
  when enabled; the suite failed on DBAL 3. Beacon is on DBAL 4.
- Dependency updates (2026-12) and the code/test fixes the new tool versions require; no runtime change.

## [0.4.1] - 2026-12-13

### Fixed

- CI: `composer audit --locked` no longer fails on GHSA-2fjp-6r8q-fg35 (`smalot/pdfparser` <= 2.14.0, dev-only test
  dependency, no fixed release); documented ignore in `composer.json` and `docs/SECURITY.md` (REQ-CI-003).

### Changed

- README: canonical worker-mode sentence "This bundle is **FrankenPHP worker mode friendly**." (REQ-DOCS-017).
- Spec Kit code inventory brought up to date: 170/170 files under `src/` (was 67).

## [0.4.0] - 2026-11-30

### Added

- **Twig namespace `@NowoReportKitBundle`** (REQ-TWIG-002, `DependencyInjection\Compiler\TwigNamespacePass`): every path Symfony gives `@NowoReportKit` is given to `@NowoReportKitBundle` in the same order: host `twig.paths`
  entries for `NowoReportKit`, the override directory `<twig.default_path>/bundles/NowoReportKitBundle/` (by default
  `templates/bundles/NowoReportKitBundle/`), the bundle views, and the `!` variants (audit ZFQ-L1), so every host override applies through
  both names. Every bundle default (`formats.pdf.template`,
  `mail.template`, `web_ui.templates.*` and the schedule pages), view and doc now uses it.

### Deprecated

- The Twig namespace **`@NowoReportKit`** (and `@!NowoReportKit`): it keeps every path it had (host `twig.paths`
  entries, the `<twig.default_path>/bundles/NowoReportKitBundle/` override, the bundle views), the new namespace gets
  the same ones, and it is removed in the next major. Use `@NowoReportKitBundle`.

### Security

- **Private temporary directories hardened** (SiteBackup audit EN-I3 rules, REQ-SEC-004; target 0.4.0):
  `PrivateTempDirectory` now creates each per-render leaf exclusively (non-recursive `mkdir` that fails when the name
  exists, 128-bit random suffix, 5 attempts, then a clear error; before, `mkdir(..., true)` silently accepted an
  existing directory, so a name planted on a shared temp dir could be reused) and sets 0700 explicitly. The base
  (`temp_dir`, or the system temp dir) is checked first and refused, fail closed, when it is a symbolic link, owned by
  another user (root accepted, as `/tmp`; checked right after the leaf `mkdir` too, so it holds without ext-posix,
  audit ZFQ-L2), or group / world writable without the sticky bit; a missing configured
  base is created 0700. The XLSX workbook file is created with `fopen` mode `x` and 0600 (new
  `PrivateTempDirectory::createFile()`); `discard()` never descends into a symbolic link given as the directory.

### Fixed

- The Dompdf font cache directory is 0700 (was 0775): created so at `cache:warmup`, and an existing 0.3.x directory is
  tightened at the next warmup (audit ZFQ-I5).

### Changed

- PHP 8.6: `composer.json` allows PHP below 8.7 (was below 8.6). CI adds a forward-compatibility workflow with a
  PHP 8.6 cell and a Symfony 8.2 cell (both stable, no allowed failures).

### Internal

- **Deptrac layer check** (REQ-ARCH-002): `deptrac.yaml` with a strict ruleset (Domain / Application framework-free,
  uncovered dependencies and unassigned classes fail), `composer deptrac`, `make deptrac`, part of
  `make release-check` and of the CI PHPStan job. See [ARCHITECTURE.md](ARCHITECTURE.md#architecture-checks).
- Fixes from the first run, behaviour unchanged: `Subscriptions`, `ScheduledReportRunner` and `DueReportsDispatcher`
  mint ids and run tokens through the new `Domain\IdGeneratorInterface` (new optional last constructor argument; the
  container wires the symfony/uid adapter `Infrastructure\Identity\UuidV7IdGenerator`, a hand-built service falls back
  to a plain-PHP UUIDv7); the `@internal` `PdfSectionView` moved from `Infrastructure\Rendering` to
  `Application\Rendering` (the page and the PDF share it); the UI and the mailer read the translation domain from
  `Contract\TranslationDomain::NAME` (`NowoReportKitBundle::TRANSLATION_DOMAIN` keeps the same value).
- Two legacy dependencies stay in `skip_violations` until 1.0.0 (`ReportKitConflictException` on transaction-doctrine
  types, `ScheduledReportRunner`'s `?LocaleSwitcher` argument).
- Demo: Symfony 8.2.

## [0.3.0] - 2026-11-23

### Added

- **S3 subscriptions and scheduled runs** (contract 221-C §4.1–4.3, §5, §6.1, §6.3–6.5, §9, §11; target 0.3.0):
  - Value objects and ports: `SubscriptionId`, `Frequency`, `Schedule` (daily / weekly / monthly 1–28, hour, IANA time
    zone; `next()` computes slots in local time and returns UTC: a skipped local hour runs after the gap, a repeated
    one runs once), `PauseReason`, `RunStatus`, `SubscriptionView`, `SubscriptionsInterface` (`create()`, `ofOwner()`,
    `get()`, `setEnabled()`, `delete()`), `OwnerDirectoryInterface`, `ReportMailerInterface`, `ScheduledReportMail`,
    `MailAttachment`, the messages `DispatchDueReportsMessage`, `RunScheduledReportMessage`, `PruneReportRunsMessage`,
    the events `ReportSubscriptionChangedEvent`, `ScheduledReportSentEvent`, `ScheduledReportPausedEvent`,
    `ScheduledReportFailedEvent`, the exceptions `SubscriptionLimitException`, `SubscriptionChangedException`,
    `ReportKitConflictException`.
  - Tables `<prefix>report_subscription`, `<prefix>report_run` (unique `(subscription_id, slot_at)`) and
    `<prefix>report_owner_lock`: plain domain classes with XML mapping (default) and attribute twins
    (`doctrine.mapping: attribute`), prepended on `doctrine.entity_manager`; written through DBAL only.
  - Scheduled runs **as the owner at run time**: the directory, the type, the scope resolver, the access checker and
    `ReportAccessCheckEvent` are asked again on every attempt; owner inactive / lost access / lost context / type removed
    pause with the reason; an unready mailer skips and keeps the schedule (Q-O9); `schedule.max_failures` failures in a
    row pause with `repeated_failure`. PDF always attached when enabled (Q-O7), XLSX / CSV on request, files over
    `mail.max_attachment_bytes` replaced by the link.
  - Atomic claim (`DueReportsDispatcher`), idempotent run per slot with a lease and a `sending` mark before the
    hand-over (never two mails per slot), run log, retention (`retention.run_days`).
  - Messenger handlers (`#[AsMessageHandler]`) for the three messages, the Symfony Scheduler schedule
    `nowo_report_kit` (`schedule.enabled` + `symfony/scheduler`), the commands `nowo:report-kit:dispatch-due` (`--sync`)
    and `nowo:report-kit:prune`.
  - Default owner directory over the Doctrine user class (`owner.class`; `getEmail()`, `getLocale()`, `getTimezone()`,
    `isEnabled()` / `isActive()`, `getDisplayName()`), default mailer on Symfony Mailer with the templates
    `@NowoReportKit/email/scheduled_report.{html,txt}.twig` (owner's locale, absolute links from `links.base_url` /
    `default_uri`), MailKit readiness bridge.
  - Pages: *Schedule by e-mail* on the report page and a *Scheduled by e-mail* table on the list, with pause / resume /
    delete; each opens one lazy UiKit remote dialog (fragment on `X-Nowo-Dialog`, 422 in place, 204 +
    `X-Nowo-Redirect`), full pages without JavaScript; FormKit CSRF forms (403 on a bad token), the version the page
    showed posted back (409 `SUBSCRIPTION_CHANGED`). Templates `@NowoReportKit/web/{form,_dialog_form}.html.twig`.
  - REQ-RUNTIME-003: one transaction per unit through transaction-doctrine (replay, PostgreSQL `lock_timeout`), the
    per-owner lock row for `max_per_owner`, row locks and optimistic versions, `ReportKitConflictListener` (409 / 503 +
    `X-Conflict-Code: CONFLICT_001|CONFLICT_002`), events after the commit of a host transaction
    (`AfterCommitMiddleware`), two-connection race tests on SQLite, MySQL 8.4, MariaDB 11.4 and PostgreSQL 16
    ([CONCURRENCY.md](CONCURRENCY.md)).
  - REQ-SEC-006: binary NO PAD collation of the identifier columns (`utf8mb4_0900_bin` / `utf8mb4_nopad_bin`), `===`
    re-checks of every owner- and id-keyed read, `ReportKitExactKeyColumns` (tag `nowo_migrations_kit.exact_key_columns`).
  - Owner erasure (audit ZAD-L2): `SubscriptionsInterface::forgetOwner()` and `nowo:report-kit:forget-owner` delete an
    owner's subscriptions, run rows and lock row (exact match). Call it when a person is deleted until the S4 eraser.
  - A warning is logged when the mail links resolve to a local host (set `links.base_url` or `default_uri`, ZAD-I6).
  - Configuration: `mail.mailer`, `mail.from`, `concurrency.*`, `conflict_response.*`; container parameter
    `nowo_report_kit.subscriptions`. Translations in the seven locales.
  - Demo: Doctrine on MySQL, a people directory, the schedule dialog, a "run the due reports now" demo button and the
    Mailpit check in the Playwright e2e.

### Changed

- **Upgrade note (ZAD-I7):** with `owner.class` / `owner.directory` and DoctrineBundle, `subscriptions.enabled: auto`
  turns the subscriptions on after `composer update`: run the migration for the three tables first, or set it to
  `false`. Scheduled reports send report data by e-mail: review your DPIA. See UPGRADING.
- `subscriptions.enabled` accepts `true | false | "auto"` and defaults to `auto` (on with DoctrineBundle and an owner
  directory); `true` without them refuses to build.
- New required packages: `doctrine/dbal`, `doctrine/orm` (mapping only), `doctrine/persistence`,
  `nowo-tech/transaction-contract`, `nowo-tech/transaction-doctrine`, `nowo-tech/migrations-kit-contracts`, `psr/log`,
  `symfony/console`, `symfony/uid`.

### Security

- Scheduled runs never reuse an access decision: zero contexts on a real scope resolver fail closed at run time as on
  the pages (audit ZY-M1), a subscribed context that is no longer accessible pauses instead of widening, the mail goes
  only to the directory's current address of exactly that owner, and the runner refuses to run inside a transaction
  (the mail would leave before the commit). Audit ZAD fixes: a run slot is held by one attempt at a time (lease
  token): a superseded attempt can no longer reopen a sent slot and cause a second mail (ZAD-L1); a pause or delete
  during the build stops the mail (ZAD-I1); owners can be erased and owner ids should not be reusable (ZAD-L2).

## [0.2.0] - 2026-11-23

### Added

- **S2 pages** (contract 221-C §4.2–4.3, §6.1, §6.4, §7.1, §8; target 0.2.0):
  - Host SPIs: `ReportScopeResolverInterface` (contexts a person may report on, as `ContextChoice {ref, label}`; at
    most 5,000 per build), `ReportAccessCheckerInterface` (`allows()` per context, `allowsWithoutContext()` for
    personal / instance-wide types), `OwnerResolverInterface` (user → `OwnerRef`). Defaults: `NoContextScopeResolver`,
    `UnconfiguredReportAccessChecker` (grants nothing; a type with a permission and no checker fails `cache:warmup`),
    `PropertyOwnerResolver` (`owner.type` + `owner.id_field`).
  - `ReportBuilderInterface` (`available()`, `prepare()`, `build()`): scope resolver → access checker (answer
    intersected with the scope, exact keys) → `ReportAccessCheckEvent` (listeners grant within the scope or deny) →
    parameters → type. `PreparedReport`, `UnknownReportTypeException`, `ReportAccessDeniedException` (with a reason).
  - Report pages on UiKit + FormKit (`web_ui.enabled`, routes through the `nowo_report_kit_ui` loader under
    `web_ui.path_prefix`): the list of the types the viewer may open, the report page (sections from the PDF view
    model with the same bounds: key figures, SVG series with a dark twin, shares as progress meters, tables; GET filter
    form on the FormKit `filter` profile; Export menu) and `GET {prefix}/{type}/export.{csv|xlsx|pdf}`.
  - REQ-UI-002 access: `web_ui.security.access_roles` (default `ROLE_USER`), `access_checker`
    (`ReportKitAccessCheckerInterface`), `allow_unauthenticated` (demo only); the container refuses to build the pages
    without SecurityBundle, UiKit or FormKit.
  - Rate limits `limits.views` (report page) and `limits.exports` (export routes) per owner in `limits.cache_pool`
    (429 + `Retry-After`).
  - `ReportExportedEvent` (owner, type, format, effective context, rows, bytes) after every export response;
    `ReportKitEvents`.
  - Templates `@NowoReportKit/web/{index,show,_sections}.html.twig` (overridable, `web_ui.templates.*`); translations
    in the seven locales.
  - Demo: two report types ("Signups per day", "Orders by status" with a permission), demo scope and access checker,
    sign-in as alice / bob, Playwright e2e (filters, export in each format, 403, sign-in redirect) and screenshots.

### Changed

- `nowo-tech/ui-kit-bundle` ^2.68, `nowo-tech/form-kit-bundle` ^2.24, `symfony/form`, `symfony/rate-limiter`,
  `symfony/routing`, `symfony/security-core` and `symfony/event-dispatcher` are now required (contract §2).
- The report list counts under `limits.views` and hides a type whose scope exceeds 5,000 contexts instead of failing;
  a type's `ReportLimitExceededException` / `InvalidReportArgumentException` during the page or export build answers
  503 instead of 500; report HTML pages send `Cache-Control: no-store, private` (audit ZY-L2, ZY-L3, ZY-I3).
- `ParameterSchema::RESERVED` adds `type` (the export route's parameter; audit ZY-I1).
- The builder intersects contexts by key sets (`isset`) instead of nested `in_array` (audit ZY-L1).

### Removed

- Unused dev dependencies `symfony/browser-kit`, `symfony/css-selector`, `symfony/dom-crawler`.

### Security

- **Zero contexts fail closed** (audit ZY-M1): with a real scope resolver, a person who has no context for a type with
  `context: true` is refused that type (not listed; 403 `NO_CONTEXT` on the page and every export), with or without a
  permission. Only `ReportAccessCheckerInterface::allowsWithoutContext()` (now also asked for permission-less context
  types) or an explicit `ReportAccessCheckEvent::grant()` opens it, and that build carries the new
  `ReportRequest::$contextFreeGrant` flag so the type can decide what a context-free build shows.

## [0.1.0] - 2026-11-22

### Added

- **S1 model + renderers** (contract 221-C §4, §6.2, §8, §11; target 0.1.0), registered only when
  `nowo_report_kit.enabled` is true:
  - Report model: `Report`, `ReportSection` (key values with delta, tone and sparkline; tables with chart kind and
    presentation style; scalar cells only; hard cap 50,000 rows), `OwnerRef`, `ContextRef`, `ReportFormat`.
  - Parameter schema: `ParameterSchema`, `ParameterDefinition` (choice / int / bool / date), `ReportParameters`,
    `ReportRequest` (with the UTC `ReportWindow`) and `ReportParametersResolverInterface`; an unknown, unreadable or
    look-alike context falls back to "all accessible" and is flagged, and `AbstractReportType` writes the filters line
    and the file name from the effective scope (audit ZE-I3).
  - Type registry (tagged / autoconfigured `ReportTypeInterface`, `types.order`, `types.disabled`, duplicate and invalid
    keys refused) and the optional `AbstractReportType` base.
  - Renderers: CSV (UTF-8 BOM, formula-injection guard through ControllerKit's `CsvSafeWriter` when installed or the
    bundle's identical guard, Q-O4), XLSX (OpenSpout 4.28+ / 5.x, strings never formulas, Excel-safe sheet names), JSON,
    PDF (generalised Beacon template with brand header, cards, SVG charts, tables, footer *page x of y* and running
    header), server-side SVG charts (stacked columns, sparklines, light / dark).
  - `PdfDocumentRendererInterface` (Q-O10): closed Dompdf for any template — remote, JavaScript and PHP off, only
    `data://` allowed, private per-call chroot removed in `finally`, HTML size guard, font cache built at warmup
    (audit ZE-I5).
  - `ReportBrandResolverInterface` with the brand-contracts default (scoped provider, provider, neutral brand);
    `ReportSettingsProviderInterface` (rule 8); `ReportExporterInterface` with the render time budget;
    `RenderedFileResponder` (`no-store, private`, safe `Content-Disposition`).
  - Limits: `max_rows_per_section` (at most 50,000), `pdf_max_rows` (table rows, cards and share bars), series columns
    (min(366, `pdf_max_rows`)), sparkline points (366), `pdf_max_cell`, `render_seconds` (between sections and inside
    Dompdf at every page through its callbacks), `max_pdf_html_bytes`; every PDF cut prints the truncation note.
  - `PdfDocumentRendererInterface::renderHtml()` for HTML the host already rendered (Beacon invoices and receipts) and
    `PdfOptions::$deadline`.
  - Report titles, filters lines, summaries, glance lines, badge labels and context labels are cleaned (valid UTF-8, no
    control characters).
  - `brand.context_type` (default `project`): only contexts of that type are brand scopes.
  - `conflict` with `nowo-tech/controller-kit-bundle <2.3.1` (its CSV guard lacks the separator rule).
  - Configuration: new key `temp_dir`; template names and `owner.class` validated, and the PDF template must exist at
    `cache:warmup` (audit ZE-I4); a translator is required, Twig for the PDF.
  - Translations of the report texts in the seven locales; `docs/TEMPLATES.md`, `docs/CONCURRENCY.md`.
  - Tests: golden files (CSV bytes in two locales, XLSX sheets, JSON), PDF text extraction, Dompdf-closed tests with a
    spy on the `http` / `https` wrappers and a positive control, the shared formula-guard table, both host kinds, and
    `WorkerExportLoopTest` (500 alternating PDF / XLSX / CSV exports, two owners, two locales, no temp file left,
    translator locale untouched, memory drift < 4 MiB).

  - Worker mode: Dompdf's global warning list and static image cache are emptied after every render, and the
    `LC_NUMERIC` / `pcre.jit` / mbstring encoding values Dompdf changes are restored even when a render fails, so a
    long-lived worker neither grows nor keeps paths to removed files or a changed locale (Beacon's renderer has the same
    exposure).

### Changed

- Demo: runs in UiKit's demo platform shell (`nowo-tech/ui-kit-bundle` ^2.60); the demo's own header is gone and the pages use the shell page headers and section cards. Demo only, no bundle change.
- Demo (`demo/symfony8`) brought up to the house demo rules: dev stack with `symfony/web-profiler-bundle`, `symfony/debug-bundle`, Twig Inspector and Hot Reload (dev/test only, Caddy `mercure` + `hot_reload`) (REQ-DEMO-001); pages rendered on UiKit's admin layout instead of a hand-written CDN shell (REQ-DEMO-014); Flex pin `extra.symfony.require` `8.1.*` (REQ-DEMO-012); Playwright e2e suite (`demo/symfony8/e2e`, home page renders, no console errors), `make test-e2e` / `make demo-screenshots`, a `Demo e2e` CI workflow and an overview WebP screenshot in the README (REQ-DEMO-013).

### Documentation

- README: standard badge line (Packagist Downloads, GitHub stars), "Found this useful?" line, canonical `## Documentation` list with `### Additional documentation`, Tests and coverage with TS/JS and Python N/A (REQ-DOCS-002/004/009/019, REQ-TEST-007). `docs/CONTRACT.md` has a table of contents (REQ-DOCS-005), `docs/SPEC-DRIVEN-DEVELOPMENT.md` links the Spec Kit manual (REQ-SPECKIT-002) and `docs/SECURITY.md` carries the release security checklist (REQ-SEC-002).

### Added

- S0 scaffold (contract 221-C, [CONTRACT.md](CONTRACT.md)): the bundle class `NowoReportKitBundle`, the strict configuration
  tree `nowo_report_kit` with every key of the contract (`enabled: false` by default; nothing is registered in S0) and the
  container parameters `nowo_report_kit.enabled`, `nowo_report_kit.api_prefix`, `nowo_report_kit.table_prefix` and
  `nowo_report_kit.config`.
- Quality gates: PHPUnit (100 % coverage gate), PHPStan level 8 with the FrankenPHP worker rulesets, PHP-CS-Fixer,
  Rector, Igor, CI matrix (PHP 8.2 to 8.5, Symfony 7.4 and 8.1), a SQLite / MySQL / PostgreSQL job, a worker test (one
  kernel kept alive, 2,000 requests) and the FrankenPHP demo smoke test.
- Docs set, Spec Kit baseline, Flex recipe, demo skeleton (Symfony 8.1, FrankenPHP worker mode, MySQL).
