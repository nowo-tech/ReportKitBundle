# Report Kit Bundle

[![CI](https://github.com/nowo-tech/ReportKitBundle/actions/workflows/ci.yml/badge.svg)](https://github.com/nowo-tech/ReportKitBundle/actions/workflows/ci.yml) [![Packagist Version](https://img.shields.io/packagist/v/nowo-tech/report-kit-bundle.svg?style=flat)](https://packagist.org/packages/nowo-tech/report-kit-bundle) [![Packagist Downloads](https://img.shields.io/packagist/dt/nowo-tech/report-kit-bundle.svg)](https://packagist.org/packages/nowo-tech/report-kit-bundle) [![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE) [![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php)](https://php.net) [![Symfony](https://img.shields.io/badge/Symfony-7.4%20%7C%208.0%20%7C%208.1%2B-000000?logo=symfony)](https://symfony.com) [![GitHub stars](https://img.shields.io/github/stars/nowo-tech/ReportKitBundle.svg?style=social&label=Star)](https://github.com/nowo-tech/ReportKitBundle) [![Coverage](https://img.shields.io/badge/Coverage-100%25-brightgreen)](#tests-and-coverage)

> ⭐ **Found this useful?** [Install from Packagist](https://packagist.org/packages/nowo-tech/report-kit-bundle) · Give it a **star** on [GitHub](https://github.com/nowo-tech/ReportKitBundle) so more developers can find it.

**Reports and scheduled exports for Symfony: report types with parameter schemas, PDF / XLSX / CSV / JSON renderers, server-side SVG charts, on-screen report pages and per-owner scheduled e-mail subscriptions.**

> 🚧 **Status: S3 (subscriptions), pre-1.0.** The package is built slice by slice from its design contract
> ([docs/CONTRACT.md](docs/CONTRACT.md), 221-C). S1 shipped the report model, the type registry and parameter schema,
> the CSV / XLSX / PDF / JSON renderers, SVG charts, the closed PDF runner and the brand resolver; S2 the scope and
> access SPIs, the report builder and the report pages with their export routes and rate limits; S3 adds the scheduled
> e-mail subscriptions (tables, schedule dialog, claim, runs as the owner, mail, auto-pause, Messenger, Scheduler,
> commands). The operator page, GDPR, bridges and the API land with the next slices in [docs/ROADMAP.md](docs/ROADMAP.md).

> 📋 **Compatible with Symfony 7.4, 8.0 and 8.1** · PHP 8.2+ (Symfony 8.x requires PHP 8.4+)

![FrankenPHP Friendly Worker Mode](docs/images/frankenphp-friendly.png)

This bundle is **FrankenPHP worker mode friendly**.

It is built for the kernel kept alive and not reset between requests: no
request state in services, a worker test (one kernel, 2,000 requests) and a worker export test (500 alternating PDF /
XLSX / CSV exports by two owners in two locales, no temporary file left, flat memory).

**Standard Symfony by default, DDD / hexagonal opt-in:** zero configuration in a standard project; public ports are
interfaces and value objects, bundle-owned tables are mapped in XML and referenced by id, the bundle never flushes your
EntityManager.

![Report Kit Bundle demo: the report page of "Signups per day" with its filters, key figures and daily chart](docs/images/demo/report-page.webp)

## Features

Available: the report model, the type registry with parameter schemas, every renderer, the SVG charts, the generic
PDF runner (S1), the report pages with scope / access SPIs, export routes and rate limits (S2) and the scheduled e-mail
subscriptions (S3, [USAGE](docs/USAGE.md#scheduled-e-mail-subscriptions-s3)). Planned (see the roadmap): operator page,
GDPR, bridges and the API.

- **Report model**: `Report` and `ReportSection` (key values with delta, tone and sparkline; tables with optional chart
  kind and presentation style; truncation note), badges, glance line, link.
- **Report type registry** (tagged `ReportTypeInterface`) with a parameter schema (periods, context, typed extras),
  availability per viewer and a configurable menu order.
- **Renderers**: PDF (closed Dompdf: no remote, no JavaScript, no PHP, private chroot), XLSX (OpenSpout streaming), CSV
  (UTF-8 BOM, formula-injection guard), JSON, and server-side SVG charts with light / dark variants. Dompdf and
  OpenSpout are suggested: a format is on only when its engine is installed (Q-O3).
  XLSX needs PHP 8.3+ with a patched OpenSpout (GHSA-84qc-g7hh-cwgg: >= 4.33.1, or >= 5.16.1 on PHP 8.4+); on PHP 8.2 use CSV, JSON or PDF.
- **Generic PDF runner** `PdfDocumentRendererInterface` for any template (invoices, receipts, mandates).
- **Pages** on UiKit + FormKit: report list, report page (filter form, Export menu; *Schedule by e-mail* dialog in S3),
  export routes with per-person rate limits, host SPIs for the contexts a person may report on and the permission per
  type.
- **Scheduled subscriptions**: daily / weekly / monthly at an hour in the owner's time zone, atomic claim, idempotent
  run per slot, built **as the owner** with an access re-check, branded mail to the owner only, auto-pause with a reason.
- **Operator page**, UserKit eraser and export, bridges for brand-contracts, MailKit, NotifyKit, AuditKit and
  ApiTokenBundle; optional public API `<prefix>/reports/v1` (off by default).

## Installation

```bash
composer require nowo-tech/report-kit-bundle
```

See [docs/INSTALLATION.md](docs/INSTALLATION.md). Nothing is registered while `nowo_report_kit.enabled` is false.

## Configuration

```yaml
# config/packages/nowo_report_kit.yaml
nowo_report_kit:
    enabled: true          # false (default) registers nothing
```

Write a report type and export it: [docs/USAGE.md](docs/USAGE.md).

Every key of the contract is already accepted (strict tree): [docs/CONFIGURATION.md](docs/CONFIGURATION.md).

## Documentation

- [Installation](docs/INSTALLATION.md)
- [Configuration](docs/CONFIGURATION.md)
- [Usage](docs/USAGE.md) (incl. using it from a DDD / hexagonal application)
- [Contributing](docs/CONTRIBUTING.md)
- [Code of Conduct](CODE_OF_CONDUCT.md)
- [Changelog](docs/CHANGELOG.md)
- [Upgrading](docs/UPGRADING.md)
- [Release](docs/RELEASE.md)
- [Security](docs/SECURITY.md)
- [Engram](docs/ENGRAM.md)
- [Spec-driven development](docs/SPEC-DRIVEN-DEVELOPMENT.md)
- [GitHub Spec Kit](docs/SPEC-KIT.md)
- [Roadmap](docs/ROADMAP.md) (slices and open questions)

### Additional documentation

- [Templates](docs/TEMPLATES.md)
- [Design contract (221-C)](docs/CONTRACT.md)
- [Architecture](docs/ARCHITECTURE.md)
- [PSR evaluation (REQ-CS-007)](docs/PSR.md)
- [Demo with FrankenPHP](docs/DEMO-FRANKENPHP.md)
- [FrankenPHP worker audit (kernel not reset)](docs/FRANKENPHP-WORKER-AUDIT.md)
- [Concurrency (REQ-RUNTIME-003)](docs/CONCURRENCY.md)
- [GitHub Actions CI requirements](docs/GITHUB_CI.md)

## Requirements

- PHP >= 8.2, < 8.7
- Symfony 7.4, 8.0 or 8.1

## Demo

`demo/symfony8`: Symfony 8.2, FrankenPHP worker mode, MySQL, on http://localhost:8223 (`make -C demo up`), Mailpit on http://localhost:8224. The demo shell is UiKit; sign in as `alice` or `bob` (demo users, no password) and open `/reports`; schedule a report with *Schedule by e-mail*, then use *Send my due reports now* on the home page and read the mail in Mailpit. Run the Playwright e2e with `make test-e2e` and refresh the screenshots with `make demo-screenshots`.

![Report list of the demo](docs/images/demo/report-list.webp)

![The Schedule by e-mail dialog (S3)](docs/images/demo/schedule-dialog.webp)

## Tests and coverage

```bash
make test               # PHPUnit in Docker
make test-coverage-100  # fails below 100 % of src/
make release-check      # every gate, demo included
```

- Tests: PHPUnit (unit, golden files for CSV / XLSX / JSON, PDF text extraction, Dompdf-closed tests, integration: kernel, both host kinds, database on SQLite / MySQL / PostgreSQL, kept-alive worker and worker export loop)
- PHP: 100% (gate `make test-coverage-100`)
- TS/JS: N/A
- Python: N/A

## License

MIT. See [LICENSE](LICENSE).

## Author

Created by [Héctor Franco Aceituno](https://github.com/HecFranco) at [Nowo.tech](https://nowo.tech).
