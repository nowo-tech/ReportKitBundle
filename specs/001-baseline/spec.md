# Feature Specification: ReportKitBundle baseline

**Feature Branch**: `001-baseline`
**Created**: 2026-11-12
**Status**: Baseline (S0 scaffold, kept as the root of the series; implemented through 0.5.0)
**Input**: Contract 221-C ([`docs/CONTRACT.md`](../../docs/CONTRACT.md)), owner-approved 2026-11-12 with every Q-O
answered as recommended.

Series: S1 model and renderers in [`../002-s1-model-renderers/spec.md`](../002-s1-model-renderers/spec.md); S2 pages, S3 subscriptions, runs and mail in [`../003-s2-s3-access-subscriptions-runs/spec.md`](../003-s2-s3-access-subscriptions-runs/spec.md).

Related: [`docs/SPEC-DRIVEN-DEVELOPMENT.md`](../../docs/SPEC-DRIVEN-DEVELOPMENT.md),
[`docs/CONFIGURATION.md`](../../docs/CONFIGURATION.md), [`docs/ROADMAP.md`](../../docs/ROADMAP.md),
[`code-inventory.md`](code-inventory.md).

## Summary

This file holds the S0 guarantees (they still hold; later slices add services behind `enabled: true`): the bundle registers in a standard Symfony host with zero configuration; the configuration root
`nowo_report_kit` is strict (unknown keys and invalid values are refused with the path in the message) and already holds
every key of the contract; `enabled` defaults to false; with `enabled: false` the bundle registers no service, route, listener or table, whatever the
configuration says (S1 to S3 register theirs only when `enabled: true`); the container parameters `nowo_report_kit.enabled`, `nowo_report_kit.api_prefix`, `nowo_report_kit.table_prefix`
and `nowo_report_kit.config` exist.

## Requirements

| ID | Requirement |
| --- | --- |
| FR-BUNDLE-001 | The bundle class returns the `nowo_report_kit` extension. |
| FR-CONFIG-001 | Strict tree: every key of contract §7 with its default; invalid values name the path. |
| FR-CONFIG-002 | Container parameters published for `security.yaml` (one-value API prefix rule). |
| FR-WORKER-001 | One kernel kept alive serves N requests with no bleed between owners and flat memory. |
| FR-DB-001 | Identifier columns compare exactly on SQLite, MySQL (`utf8mb4_bin`) and PostgreSQL. |
| FR-I18N-001 | Seven translation catalogues with the same keys (en, es, it, fr, pt, de, nl). |

## Success criteria

- `make release-check` green; CI green (matrix, coverage 100 %, PHPStan, CS, databases, demo smoke).
