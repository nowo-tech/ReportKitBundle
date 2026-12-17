# Feature Specification: S2 pages and S3 subscriptions, runs and mail

**Feature Branch**: `feat/s2-s3-subscriptions-runs`
**Created**: 2026-11-23 (written down 2026-12-17 from the shipped 0.2.0 – 0.5.0 behaviour)
**Status**: Implemented (0.2.0 pages, access and owner; 0.3.0 subscriptions and scheduled runs; 0.4.0 hardening; 0.5.0 after-commit work at transaction level 0)
**Input**: Contract 221-C ([`docs/CONTRACT.md`](../../docs/CONTRACT.md)) §4.1–4.3, §5, §6.1, §6.3–6.5, §8, §9, §10, §11; owner Q-O answers (all as recommended, 2026-11-12).

Baseline: [`../001-baseline/spec.md`](../001-baseline/spec.md); model and renderers: [`../002-s1-model-renderers/spec.md`](../002-s1-model-renderers/spec.md).
Operational docs: [`docs/USAGE.md`](../../docs/USAGE.md), [`docs/SECURITY.md`](../../docs/SECURITY.md), [`docs/CONCURRENCY.md`](../../docs/CONCURRENCY.md).

## User scenarios

### US-1 — A viewer opens only the reports they may see (P1)
**Given** a viewer with access to two of three contexts, **When** they open a report type and ask for an unknown or unreadable context, **Then** the page answers "all accessible" (never an error that reveals existence), and a type the viewer has no permission for is neither listed nor reachable (403).

### US-2 — A viewer schedules a report by e-mail (P1)
**Given** an open report page, **When** the viewer submits the schedule dialog (CSRF), **Then** one subscription is stored for them (at most `subscriptions.max_per_owner`), and another person's subscription id answers 404.

### US-3 — A due subscription runs once, as its owner (P1)
**Given** a due subscription, **When** the dispatcher ticks (several workers, redelivered messages), **Then** exactly one run row exists per (subscription, slot), the report is built as the owner at run time, and the owner's current e-mail receives it; an inactive owner, a missing type or a context the owner lost pauses the run with the reason.

### US-4 — A person's data goes with them (P2)
**When** the owner is erased or exported, **Then** their subscriptions and run rows are deleted or listed; report content is never stored.

## Requirements

| ID | Requirement |
| --- | --- |
| FR-ACCESS-001 | Viewer path: the scope resolver gives the contexts the viewer may report on; an unknown or unreadable context falls back to "all accessible"; the access checker narrows to the contexts granting the type's permission; none gives 403. The default checker is unconfigured (refuses) until the host provides one; the owner resolver reads the owner from a property or a host resolver. |
| FR-SUB-001 | Subscriptions are looked up by id and owner (404 for another owner's id), CSRF on every POST with a per-subscription token id, at most `subscriptions.max_per_owner`; stored in DBAL tables with the configured prefix; identifiers compare exactly (FR-DB-001); the schedule is computed in local time and stored in UTC. |
| FR-RUN-001 | Scheduled runs: an atomic claim per due row (claim token, `next_run_at` advanced in the same statement), at most `schedule.batch` rows per tick, a unique run row per (subscription, slot), built as the owner at run time with no stored token; pause with reason when the owner, type or context is no longer valid; handlers stop after `messenger.max_seconds` and re-dispatch; retention pruning of run rows in batches. |
| FR-MAIL-001 | Mail goes only to the owner's current e-mail from the directory, with links from the router's `default_uri` / `links.base_url`, in the owner's locale (restored on exception); attachments above `mail.max_attachment_bytes` are dropped and the mail carries the link; an unready mailer skips the run and keeps the schedule. |
| FR-EVENT-001 | Events carry ids only and are dispatched after commit, at transaction level 0 (0.5.0), so a listener never sees uncommitted state. |
| FR-UI-001 | Pages: report list, report page (sections from the same view model as the PDF, filter form, export menu, schedule dialog), subscription form and show page, operator page (never shows report content); seven locales; every template overridable. |
| FR-DATA-001 | Personal data: an eraser (key `report_kit`) deletes the owner's subscriptions and runs inside the erasure transaction; an export provider (section `report_subscriptions`) lists subscriptions and run history; export and erasure cover every bundle table. |
| FR-BUILD-001 | Shared application services of S2 / S3: `ReportBuilder` builds a report for a request and a scope, `ContextChoice` carries a picked context and `PdfSectionView` is the shared section view for the page and the PDF. |

## Success criteria

- 100 % line coverage of `src/`; the worker-mode simulation of FR-WORKER-002 stays green with S3 enabled.
- [`code-inventory.md`](../001-baseline/code-inventory.md) maps every file under `src/` to one of these FRs or to S0 / S1.
