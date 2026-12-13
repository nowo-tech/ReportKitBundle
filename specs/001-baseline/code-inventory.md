# Code inventory — 100% traceability

**Specs**: [`spec.md`](spec.md) (S0) and [`../002-s1-model-renderers/spec.md`](../002-s1-model-renderers/spec.md) (S1)
**Package**: `nowo-tech/report-kit-bundle`
**Last audited**: 2026-12-13 (0.4.1; S2/S3 files map to docs/CONTRACT.md until their own specs exist)

Scope: every file under `src/`. Audit command: `find src -type f | wc -l` → **170**.

| Source file | Requirement IDs |
| --- | --- |
| `src/Application/Brand/DefaultReportBrandResolver.php` | FR-BRAND-001 |
| `src/Application/Chart/ReportChartSvg.php` | FR-CHART-001 |
| `src/Application/ConfigReportSettingsProvider.php` | FR-EXPORT-001, FR-CONFIG-003 |
| `src/Application/Export/RenderBudget.php` | FR-EXPORT-001 |
| `src/Application/Export/RenderLimits.php` | FR-EXPORT-001, FR-RENDER-PDF |
| `src/Application/Export/ReportExporter.php` | FR-EXPORT-001, FR-WORKER-002 |
| `src/Application/Export/ReportFileName.php` | FR-EXPORT-001, FR-PARAM-002 |
| `src/Application/Export/ReportRendererInterface.php` | FR-EXPORT-001 |
| `src/Application/ReportParametersResolver.php` | FR-PARAM-002 |
| `src/Application/ReportTypeRegistry.php` | FR-TYPES-001 |
| `src/Contract/AbstractReportType.php` | FR-TYPES-002, FR-PARAM-002 |
| `src/Contract/ContextRef.php` | FR-MODEL-002 |
| `src/Contract/Exception/FormatNotEnabledException.php` | FR-EXPORT-001 |
| `src/Contract/Exception/InvalidReportArgumentException.php` | FR-MODEL-001, FR-PARAM-001 |
| `src/Contract/Exception/ReportKitExceptionInterface.php` | FR-MODEL-001 |
| `src/Contract/Exception/ReportLimitExceededException.php` | FR-EXPORT-001, FR-PDF-001 |
| `src/Contract/Guard.php` | FR-MODEL-002, FR-TYPES-001 |
| `src/Contract/OwnerRef.php` | FR-MODEL-002 |
| `src/Contract/ParameterDefinition.php` | FR-PARAM-001 |
| `src/Contract/ParameterSchema.php` | FR-PARAM-001 |
| `src/Contract/ParameterType.php` | FR-PARAM-001 |
| `src/Contract/PdfDocumentRendererInterface.php` | FR-PDF-001 |
| `src/Contract/PdfOptions.php` | FR-PDF-001 |
| `src/Contract/RenderedFile.php` | FR-EXPORT-001, FR-HTTP-001 |
| `src/Contract/Report.php` | FR-MODEL-001 |
| `src/Contract/ReportBrandResolverInterface.php` | FR-BRAND-001 |
| `src/Contract/ReportExporterInterface.php` | FR-EXPORT-001 |
| `src/Contract/ReportFormat.php` | FR-EXPORT-001 |
| `src/Contract/ReportParameters.php` | FR-PARAM-002 |
| `src/Contract/ReportParametersResolverInterface.php` | FR-PARAM-002 |
| `src/Contract/ReportRequest.php` | FR-PARAM-003 |
| `src/Contract/ReportSection.php` | FR-MODEL-001 |
| `src/Contract/ReportSettingsProviderInterface.php` | FR-EXPORT-001, FR-CONFIG-003 |
| `src/Contract/ReportTypeInterface.php` | FR-TYPES-001 |
| `src/Contract/ReportTypeRegistryInterface.php` | FR-TYPES-001 |
| `src/Contract/ReportWindow.php` | FR-PARAM-003 |
| `src/DependencyInjection/Compiler/RenderingRequirementsPass.php` | FR-CONFIG-003 |
| `src/DependencyInjection/ConfigNodes.php` | FR-CONFIG-001, FR-CONFIG-003 |
| `src/DependencyInjection/Configuration.php` | FR-CONFIG-001, FR-CONFIG-003 |
| `src/DependencyInjection/NowoReportKitExtension.php` | FR-CONFIG-001, FR-CONFIG-002, FR-CONFIG-003 |
| `src/Infrastructure/Csv/BuiltInCsvCellGuard.php` | FR-RENDER-CSV |
| `src/Infrastructure/Csv/ControllerKitCsvCellGuard.php` | FR-RENDER-CSV |
| `src/Infrastructure/Csv/CsvCellGuardInterface.php` | FR-RENDER-CSV |
| `src/Infrastructure/Filesystem/PrivateTempDirectory.php` | FR-PDF-001, FR-RENDER-XLSX, FR-WORKER-002 |
| `src/Infrastructure/Pdf/ClosedDompdfOptions.php` | FR-PDF-001 |
| `src/Infrastructure/Pdf/DompdfDeadline.php` | FR-PDF-001, FR-EXPORT-001 |
| `src/Infrastructure/Pdf/DompdfDocumentRenderer.php` | FR-PDF-001, FR-WORKER-002 |
| `src/Infrastructure/Pdf/DompdfFontCacheWarmer.php` | FR-PDF-001 |
| `src/Infrastructure/Pdf/DompdfPhpState.php` | FR-PDF-001, FR-WORKER-002 |
| `src/Infrastructure/Pdf/DompdfWarnings.php` | FR-PDF-001, FR-WORKER-002 |
| `src/Infrastructure/Rendering/CsvReportRenderer.php` | FR-RENDER-CSV |
| `src/Infrastructure/Rendering/JsonReportRenderer.php` | FR-RENDER-JSON |
| `src/Infrastructure/Rendering/PdfReportRenderer.php` | FR-RENDER-PDF, FR-BRAND-001 |
| `src/Infrastructure/Rendering/XlsxReportRenderer.php` | FR-RENDER-XLSX |
| `src/Infrastructure/Twig/TemplateCheckWarmer.php` | FR-CONFIG-003 |
| `src/NowoReportKitBundle.php` | FR-BUNDLE-001, FR-CONFIG-003 |
| `src/Presentation/Http/RenderedFileResponder.php` | FR-HTTP-001 |
| `src/Resources/config/doctrine/README.md` | FR-DB-001 |
| `src/Resources/translations/NowoReportKitBundle.de.yaml` | FR-I18N-001, FR-I18N-002 |
| `src/Resources/translations/NowoReportKitBundle.en.yaml` | FR-I18N-001, FR-I18N-002 |
| `src/Resources/translations/NowoReportKitBundle.es.yaml` | FR-I18N-001, FR-I18N-002 |
| `src/Resources/translations/NowoReportKitBundle.fr.yaml` | FR-I18N-001, FR-I18N-002 |
| `src/Resources/translations/NowoReportKitBundle.it.yaml` | FR-I18N-001, FR-I18N-002 |
| `src/Resources/translations/NowoReportKitBundle.nl.yaml` | FR-I18N-001, FR-I18N-002 |
| `src/Resources/translations/NowoReportKitBundle.pt.yaml` | FR-I18N-001, FR-I18N-002 |
| `src/Resources/views/pdf/report.html.twig` | FR-RENDER-PDF |
| `src/Application/Access/UnconfiguredReportAccessChecker.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Application/Identity/RandomIdGenerator.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Application/Owner/PropertyOwnerResolver.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Application/Rendering/PdfSectionView.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Application/ReportBuilder.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Application/Run/DispatchPass.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Application/Run/DueReportsDispatcher.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Application/Run/MailHandOverFailure.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Application/Run/PruneReport.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Application/Run/ReportLinksInterface.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Application/Run/RunResult.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Application/Run/RunRetention.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Application/Run/ScheduledReportRunner.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Application/Scope/NoContextScopeResolver.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Application/Subscription/SubscriptionMapper.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Application/Subscription/Subscriptions.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Contract/ContextChoice.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Contract/Event/ReportAccessCheckEvent.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Contract/Event/ReportExportedEvent.php` | Events (docs/USAGE.md) |
| `src/Contract/Event/ReportKitEvents.php` | Events (docs/USAGE.md) |
| `src/Contract/Event/ReportSubscriptionChangedEvent.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Contract/Event/ScheduledReportFailedEvent.php` | Events (docs/USAGE.md) |
| `src/Contract/Event/ScheduledReportPausedEvent.php` | Events (docs/USAGE.md) |
| `src/Contract/Event/ScheduledReportSentEvent.php` | Events (docs/USAGE.md) |
| `src/Contract/Exception/ReportAccessDeniedException.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Contract/Exception/ReportKitConflictException.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Contract/Exception/SubscriptionChangedException.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Contract/Exception/SubscriptionLimitException.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Contract/Exception/UnknownReportTypeException.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Contract/Frequency.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Contract/MailAttachment.php` | S3 mail hand-over (docs/CONTRACT.md section 6.3) |
| `src/Contract/Message/DispatchDueReportsMessage.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Contract/Message/PruneReportRunsMessage.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Contract/Message/RunScheduledReportMessage.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Contract/OwnerDirectoryInterface.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Contract/OwnerResolverInterface.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Contract/PauseReason.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Contract/PreparedReport.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Contract/ReportAccessCheckerInterface.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Contract/ReportBuilderInterface.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Contract/ReportKitAccessCheckerInterface.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Contract/ReportMailerInterface.php` | S3 mail hand-over (docs/CONTRACT.md section 6.3) |
| `src/Contract/ReportScopeResolverInterface.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Contract/RunStatus.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Contract/Schedule.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Contract/ScheduledReportMail.php` | S3 mail hand-over (docs/CONTRACT.md section 6.3) |
| `src/Contract/SubscriptionId.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Contract/SubscriptionView.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Contract/SubscriptionsInterface.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Contract/TranslationDomain.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/DependencyInjection/Compiler/TwigNamespacePass.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/DependencyInjection/Compiler/WebUiRequirementsPass.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Domain/IdGeneratorInterface.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Domain/ReportRun.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Domain/Subscription.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Domain/SubscriptionOwnerLock.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Domain/SubscriptionStoreInterface.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Cache/PermissionCheckerWarmer.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Infrastructure/Collation/ReportKitExactKeyColumns.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Console/DispatchDueCommand.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Infrastructure/Console/ForgetOwnerCommand.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Infrastructure/Console/PruneRunsCommand.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Infrastructure/Doctrine/Entity/ReportRunRecord.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Doctrine/Entity/SubscriptionOwnerLockRecord.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Doctrine/Entity/SubscriptionRecord.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Doctrine/ReportKitMetadataListener.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Http/ReportKitConflictListener.php` | S2/S3 (docs/CONTRACT.md, FR-EXPORT-001) |
| `src/Infrastructure/Identity/UuidV7IdGenerator.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Infrastructure/Mail/DisabledReportMailer.php` | S3 mail hand-over (docs/CONTRACT.md section 6.3) |
| `src/Infrastructure/Mail/SymfonyReportMailer.php` | S3 mail hand-over (docs/CONTRACT.md section 6.3) |
| `src/Infrastructure/Messenger/DispatchDueReportsHandler.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Infrastructure/Messenger/PruneReportRunsHandler.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Infrastructure/Messenger/RunScheduledReportHandler.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Infrastructure/Owner/DoctrineOwnerDirectory.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Persistence/AfterCommitConnection.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Persistence/AfterCommitMiddleware.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Persistence/AfterCommitQueue.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Persistence/AfterCommitQueueResetListener.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Persistence/DbalSubscriptionStore.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Infrastructure/Scheduler/ReportKitScheduleProvider.php` | S3 scheduled runs (docs/CONTRACT.md section 6, docs/CONCURRENCY.md) |
| `src/Infrastructure/Security/AllowAllReportKitAccessChecker.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Infrastructure/Security/ConfigurableReportKitAccessChecker.php` | S2 access and owner (docs/CONTRACT.md, docs/SECURITY.md) |
| `src/Presentation/Form/ReportFilterType.php` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Presentation/Form/ScheduleType.php` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Presentation/Http/GuestViewer.php` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Presentation/Http/ReportController.php` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Presentation/Http/ReportKitGuard.php` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Presentation/Http/ReportRateLimiter.php` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Presentation/Http/SubscriptionController.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Presentation/Http/SubscriptionRows.php` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Presentation/Http/Viewer.php` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Presentation/Routing/ReportRouteLoader.php` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Presentation/Routing/RouterReportLinks.php` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Presentation/View/ScreenSections.php` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Resources/config/doctrine/ReportRun.orm.xml` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Resources/config/doctrine/Subscription.orm.xml` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Resources/config/doctrine/SubscriptionOwnerLock.orm.xml` | S3 subscriptions and persistence (docs/CONTRACT.md, FR-DB-001) |
| `src/Resources/views/email/scheduled_report.html.twig` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Resources/views/email/scheduled_report.txt.twig` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Resources/views/web/_dialog_form.html.twig` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Resources/views/web/_sections.html.twig` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Resources/views/web/form.html.twig` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Resources/views/web/index.html.twig` | S2 pages (docs/USAGE.md, FR-HTTP-001) |
| `src/Resources/views/web/show.html.twig` | S2 pages (docs/USAGE.md, FR-HTTP-001) |

| Total production sources | 170 |
| --- | --- |
