# FrankenPHP worker mode audit (kernel not reset between requests)

| Field | Value |
|-------|-------|
| Package | `nowo-tech/report-kit-bundle` (`symfony-bundle`) |
| Audited revision | S1 model + renderers (unreleased, branch `feat/s1-model-renderers`) |
| Audit date | 2026-11-22 |
| Method | Manual review of every file under `src/`; PHPStan `ruleset-classic` + `ruleset-worker-strict` + `ruleset-hardening`; Igor (`composer igor`, 57 service files stateless); `WorkerRequestLoopTest` (one kernel, 2,000 requests, two owners alternating, memory drift < 1 MiB); `WorkerExportLoopTest` (one kernel, no services resetter, 500 alternating PDF / XLSX / CSV exports by two owners in two locales, memory drift < 4 MiB) |
| **Verdict** | ✅ **Viable** — every S1 service is `final readonly` and stateless; engines and temporary files live inside one call |

## Table of contents

- [Execution model assumed](#execution-model-assumed)
- [Summary](#summary)
  - [Dompdf function-static caches (audit ZG-L3)](#dompdf-function-static-caches-audit-zg-l3)
- [Services reviewed](#services-reviewed)
- [Rules for the next slices](#rules-for-the-next-slices)
- [Re-audit triggers](#re-audit-triggers)

## Execution model assumed

FrankenPHP worker mode boots the kernel once and serves many requests with the same container. The bundle must work
in the strictest case: **kernel kept alive and NOT reset** (`FRANKENPHP_RESET_KERNEL=false`), with no services
resetter between requests.

## Summary

| Area | Status | Notes |
|------|--------|-------|
| Mutable state in shared services | ✅ | Every S1 service is `final readonly`; the registry's type list is built once from the container and never changes |
| `ResetInterface` / `kernel.reset` | n/a | No memo: brand, settings, scope and formats are resolved per call |
| Cross-owner leakage | ✅ | `WorkerRequestLoopTest` (2,000 requests) and `WorkerExportLoopTest`: every export holds only its owner's contexts, never the other owner's |
| Memory growth | ✅ | < 1 MiB over 2,000 requests; < 4 MiB over 500 exports (Dompdf, OpenSpout) |
| Static properties / `static` locals | ✅ | None (the bundle's extension instance is the Symfony boot-time cache, `@igor-ignore` with justification) |
| Superglobals, `putenv`, `ini_set`, `setlocale`, timezone | ✅ | None set by the bundle. Dompdf sets `LC_NUMERIC`, `pcre.jit` and the mbstring encoding during a render and restores them only when it ends normally; the runner and the font warmer take a snapshot before Dompdf and restore it in `finally` (`DompdfPhpState`, audit ZG-L2, tested with a render stopped by the deadline). Dompdf's **global `$_dompdf_warnings` list**, which it never empties, is emptied after every render (`DompdfWarnings::clear()`); its **static image cache** (`Image\Cache`) is cleared in `finally` even when a render fails |
| Translator locale | ✅ | Pages and exports never change it (texts are translated with the report's locale explicitly). A scheduled run (S3) switches to the owner's locale only inside `LocaleSwitcher::runWithLocale()`, restored even when the run fails; `WorkerScheduledRunsLoopTest` asserts `en` after each of 200 runs |
| Doctrine (S3) | ✅ | DBAL only, on the connection of `doctrine.entity_manager`, resolved per call (a connection the registry replaced is picked up; a lost connection is retried once outside a transaction); every write unit opens and closes its transaction in the call; no managed entity, no flush, clear or reset of any EntityManager. The default owner directory reads the host's user through the host's manager (read only; Messenger's `doctrine_clear_entity_manager` clears it per message) |
| After-commit queue (S3) | ✅ | `AfterCommitQueue` holds the events of a unit that joined a host transaction until the host's commit (weak map keyed by the native connection), then as ready work until the connection is back at nesting level 0 (never inside the driver commit, audit ZJM); at every boundary (`kernel.finish_request` main request, `kernel.terminate`, `console.terminate`, Messenger `WorkerMessageHandled` / `WorkerMessageFailed`) with the connection at level 0 the ready work runs and the queue is emptied, logging what it drops; a connection still inside a transaction is logged and its queue waits for a later boundary, or it is closed with `doctrine.close_open_transaction_at_boundary: true` (recommended in worker mode); `kernel.reset` (on the reset listener, not the queue) goes through the same level check, so it never runs work inside a transaction nor drops committed work (audit ZJM R1); work written inside a savepoint the host rolls back is dropped (audit ZJM R2). The `draining` flag is set and cleared inside one `drain()` call |
| Claims and leases (S3) | ✅ | In the database (claim token, run lease), never in process memory; a crashed worker's claim and lease expire after `schedule.stale_claim_minutes` |
| Resources held open | ✅ | One Dompdf / OpenSpout instance per call; the private directory (chroot, temp dir, OpenSpout temp folder) is removed in `finally`; `WorkerExportLoopTest` asserts the temp root is empty after each export. The rendered file is a `php://temp` stream that PHP frees with the `RenderedFile` |

### Dompdf function-static caches (audit ZG-L3)

Two caches inside Dompdf are function `static` variables the bundle cannot clear: `FontMetrics::getTextWidth()` keeps
the width of every distinct short text measured (≤ 50 bytes, per font and size) and `Helpers::dompdf_getimagesize()`
keeps one entry per image path (random per-call paths). Nothing in them reaches another owner (widths and sizes only),
but they grow with distinct content. `WorkerExportLoopTest` now varies the texts of every export and measured about
**300 bytes per export** (135 KB after 450 exports, PHP 8.2, dompdf 3.1.6), well under its 4 MiB bound.
Mitigation for long-lived workers: recycle them after N requests (FrankenPHP `max_requests` / the worker loop limit)
and run Messenger consumers (S3) with `--limit` / `--memory-limit`.

## Services reviewed

| Class | State | Verdict |
|-------|-------|---------|
| `NowoReportKitBundle` | Extension instance cached at boot | ✅ boot-time only |
| `DependencyInjection\NowoReportKitExtension`, `Configuration`, `ConfigNodes`, `Compiler\RenderingRequirementsPass` | Container build only | ✅ |
| `Application\ReportTypeRegistry` | Ordered type list, built in the constructor from tagged services | ✅ immutable |
| `Application\ReportParametersResolver`, `ConfigReportSettingsProvider`, `Brand\DefaultReportBrandResolver`, `Export\ReportExporter` | Configuration values and injected services only | ✅ |
| `Infrastructure\Rendering\{Csv,Xlsx,Json,Pdf}ReportRenderer`, `Pdf\DompdfDocumentRenderer` | None; engines per call, `RenderBudget` per call | ✅ |
| `Infrastructure\Pdf\DompdfFontCacheWarmer`, `Twig\TemplateCheckWarmer` | Warmup only | ✅ |
| `Presentation\Http\RenderedFileResponder` | None | ✅ |
| `Application\ReportBuilder`, `Scope\NoContextScopeResolver`, `Access\UnconfiguredReportAccessChecker`, `Owner\PropertyOwnerResolver` (S2) | Injected services and configuration only; scope, access and owner are read per call | ✅ |
| `Presentation\Http\ReportController`, `ReportKitGuard`, `ReportRateLimiter`, `Presentation\View\ScreenSections`, `Presentation\Form\ReportFilterType`, `Presentation\Routing\ReportRouteLoader` (S2) | None; the token is read per call, rate-limit counters live in the cache pool | ✅ |
| `Infrastructure\Security\{Configurable,AllowAll}ReportKitAccessChecker`, `Infrastructure\Cache\PermissionCheckerWarmer` (S2) | Configuration only / warmup only | ✅ |
| `Contract\Event\ReportAccessCheckEvent` (S2) | Mutable decision, one instance per build, never a service | ✅ |
| `Application\Subscription\Subscriptions`, `Run\{DueReportsDispatcher,ScheduledReportRunner,RunRetention}` (S3) | Injected services and configuration only; owner, access, directory and settings read per call | ✅ |
| `Infrastructure\Persistence\DbalSubscriptionStore`, `AfterCommitMiddleware`, `AfterCommitConnection` (S3) | No state; connection per call | ✅ |
| `Infrastructure\Persistence\AfterCommitQueue`, `AfterCommitQueueResetListener` (S3) | Held and ready after-commit work (weak map, list), request state | ✅ drained and emptied at every boundary and on `kernel.reset` (listener tag), both only at level 0; a connection left inside a transaction is reported (closed with `doctrine.close_open_transaction_at_boundary`) |
| `Infrastructure\Doctrine\ReportKitMetadataListener`, `Collation\ReportKitExactKeyColumns` (S3) | Prefix only; mapping time | ✅ |
| `Infrastructure\Mail\{SymfonyReportMailer,DisabledReportMailer}`, `Owner\DoctrineOwnerDirectory`, `Presentation\Routing\RouterReportLinks` (S3) | Configuration only; the link generator is built per call (the shared request context is never read or changed) | ✅ |
| `Infrastructure\Messenger\*Handler`, `Console\{DispatchDue,PruneRuns}Command`, `Scheduler\ReportKitScheduleProvider` (S3) | None; the schedule object is built per call | ✅ |
| `Presentation\Http\SubscriptionController`, `SubscriptionRows`, `Presentation\Form\ScheduleType` (S3) | None; forms per request | ✅ |

`tests/Integration/Web/WorkerPagesLoopTest.php` (S2): one kernel kept alive, 300 alternating list / page / CSV
requests by two viewers in two locales; every answer holds only the viewer's own contexts and memory stays under
4 MiB of growth.

`tests/Integration/Worker/WorkerScheduledRunsLoopTest.php` (S3, contract §11): one kernel kept alive, no services
resetter, 200 scheduled runs through the Messenger handler with real PDF / XLSX / CSV renders for an owner in German and
an exception every 10th run (the mailer throws: recorded, rethrown for a retry). After every run the private temp
directory is empty and the translator is back on `en`; 180 mails, 20 failures; memory drift under 8 MiB.

## Rules for the next slices

- No request, user, owner or tenant data in service properties, statics or process caches unless the bundle clears it
  at the request boundary (`kernel.request` / `kernel.terminate` / `kernel.finish_request`, and Messenger
  `WorkerMessageHandledEvent`); memos also implement `ResetInterface` with a test, never relied on alone.
- The bundle never flushes the host's EntityManager; writes use DBAL in an explicit transaction opened and closed in
  the call; a dropped connection is retried once.
- Rate-limit counters live in the cache pool, never in process memory.
- Every stateful path joins `WorkerRequestLoopTest` (N requests, two owners, flat memory).

## Re-audit triggers

Any new service, listener, memo, static, cache or Doctrine access; any change of the worker test.
