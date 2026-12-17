# Code inventory — 100% traceability

**Specs**: [`spec.md`](spec.md) (S0), [`../002-s1-model-renderers/spec.md`](../002-s1-model-renderers/spec.md) (S1) and [`../003-s2-s3-access-subscriptions-runs/spec.md`](../003-s2-s3-access-subscriptions-runs/spec.md) (S2 / S3)
**Package**: `nowo-tech/report-kit-bundle`
**Last audited**: 2026-12-17 (0.5.0; every file maps to a requirement of specs 001, 002 or 003)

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
| `src/Application/Access/UnconfiguredReportAccessChecker.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Identity/RandomIdGenerator.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Owner/PropertyOwnerResolver.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Rendering/PdfSectionView.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Application/ReportBuilder.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Application/Run/DispatchPass.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Run/DueReportsDispatcher.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Run/MailHandOverFailure.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Run/PruneReport.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Run/ReportLinksInterface.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Run/RunResult.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Run/RunRetention.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Run/ScheduledReportRunner.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Scope/NoContextScopeResolver.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Application/Subscription/SubscriptionMapper.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Application/Subscription/Subscriptions.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Contract/ContextChoice.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Contract/Event/ReportAccessCheckEvent.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/Event/ReportExportedEvent.php` | FR-EVENT-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/Event/ReportKitEvents.php` | FR-EVENT-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/Event/ReportSubscriptionChangedEvent.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Contract/Event/ScheduledReportFailedEvent.php` | FR-EVENT-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/Event/ScheduledReportPausedEvent.php` | FR-EVENT-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/Event/ScheduledReportSentEvent.php` | FR-EVENT-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/Exception/ReportAccessDeniedException.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/Exception/ReportKitConflictException.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Contract/Exception/SubscriptionChangedException.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Contract/Exception/SubscriptionLimitException.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Contract/Exception/UnknownReportTypeException.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Contract/Frequency.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Contract/MailAttachment.php` | FR-MAIL-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/Message/DispatchDueReportsMessage.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/Message/PruneReportRunsMessage.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/Message/RunScheduledReportMessage.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/OwnerDirectoryInterface.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/OwnerResolverInterface.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/PauseReason.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Contract/PreparedReport.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Contract/ReportAccessCheckerInterface.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/ReportBuilderInterface.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Contract/ReportKitAccessCheckerInterface.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/ReportMailerInterface.php` | FR-MAIL-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/ReportScopeResolverInterface.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/RunStatus.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Contract/Schedule.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Contract/ScheduledReportMail.php` | FR-MAIL-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Contract/SubscriptionId.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Contract/SubscriptionView.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Contract/SubscriptionsInterface.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Contract/TranslationDomain.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/DependencyInjection/Compiler/TwigNamespacePass.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/DependencyInjection/Compiler/WebUiRequirementsPass.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Domain/IdGeneratorInterface.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Domain/ReportRun.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Domain/Subscription.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Domain/SubscriptionOwnerLock.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Domain/SubscriptionStoreInterface.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Cache/PermissionCheckerWarmer.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Infrastructure/Collation/ReportKitExactKeyColumns.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Console/DispatchDueCommand.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Infrastructure/Console/ForgetOwnerCommand.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Infrastructure/Console/PruneRunsCommand.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Infrastructure/Doctrine/Entity/ReportRunRecord.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Doctrine/Entity/SubscriptionOwnerLockRecord.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Doctrine/Entity/SubscriptionRecord.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Doctrine/ReportKitMetadataListener.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Http/ReportKitConflictListener.php` | FR-BUILD-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-EXPORT-001 |
| `src/Infrastructure/Identity/UuidV7IdGenerator.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Infrastructure/Mail/DisabledReportMailer.php` | FR-MAIL-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Infrastructure/Mail/SymfonyReportMailer.php` | FR-MAIL-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Infrastructure/Messenger/DispatchDueReportsHandler.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Infrastructure/Messenger/PruneReportRunsHandler.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Infrastructure/Messenger/RunScheduledReportHandler.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Infrastructure/Owner/DoctrineOwnerDirectory.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Persistence/AfterCommitConnection.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Persistence/AfterCommitMiddleware.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Persistence/AfterCommitQueue.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Persistence/AfterCommitQueueResetListener.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Persistence/DbalSubscriptionStore.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Infrastructure/Scheduler/ReportKitScheduleProvider.php` | FR-RUN-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Infrastructure/Security/AllowAllReportKitAccessChecker.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Infrastructure/Security/ConfigurableReportKitAccessChecker.php` | FR-ACCESS-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)) |
| `src/Presentation/Form/ReportFilterType.php` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Presentation/Form/ScheduleType.php` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Presentation/Http/GuestViewer.php` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Presentation/Http/ReportController.php` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Presentation/Http/ReportKitGuard.php` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Presentation/Http/ReportRateLimiter.php` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Presentation/Http/SubscriptionController.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Presentation/Http/SubscriptionRows.php` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Presentation/Http/Viewer.php` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Presentation/Routing/ReportRouteLoader.php` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Presentation/Routing/RouterReportLinks.php` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Presentation/View/ScreenSections.php` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Resources/config/doctrine/ReportRun.orm.xml` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Resources/config/doctrine/Subscription.orm.xml` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Resources/config/doctrine/SubscriptionOwnerLock.orm.xml` | FR-SUB-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-DB-001 |
| `src/Resources/views/email/scheduled_report.html.twig` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Resources/views/email/scheduled_report.txt.twig` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Resources/views/web/_dialog_form.html.twig` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Resources/views/web/_sections.html.twig` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Resources/views/web/form.html.twig` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Resources/views/web/index.html.twig` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |
| `src/Resources/views/web/show.html.twig` | FR-UI-001 ([003](../003-s2-s3-access-subscriptions-runs/spec.md)), FR-HTTP-001 |

| Total production sources | 170 |
| --- | --- |
