<?php

use Illuminate\Support\Facades\Route;
use Nubicus\PlatformCore\Presentation\Http\Controllers\AuthController;
use Nubicus\PlatformCore\Presentation\Http\Controllers\BrandingController;
use Nubicus\PlatformCore\Presentation\Http\Controllers\DeveloperController;
use Nubicus\PlatformCore\Presentation\Http\Controllers\MarketplaceController;
use Nubicus\PlatformCore\Presentation\Http\Controllers\ModuleRecordController;
use Nubicus\PlatformCore\Presentation\Http\Controllers\NotificationController;
use Nubicus\PlatformCore\Presentation\Http\Controllers\OrganizationController;
use Nubicus\PlatformCore\Presentation\Http\Controllers\PackageToolkitController;
use Nubicus\PlatformCore\Presentation\Http\Controllers\PlatformCoreHubController;
use Nubicus\PlatformCore\Presentation\Http\Controllers\SuperAdminController;
use Nubicus\PlatformCore\Presentation\Http\Controllers\WorkspaceController;

Route::prefix('api/v1')->middleware(['api'])->group(function (): void {
    // Public auth & suspended-account appeal endpoints
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/support/suspension-appeal', [SuperAdminController::class, 'submitSuspensionAppeal']);
    Route::post('/telemetry/frontend-error', [DeveloperController::class, 'logFrontendError']);
    Route::get('/public/branding', [BrandingController::class, 'show']);

    // Authenticated user endpoints
    Route::middleware(['auth:sanctum'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        // Developer Portal (API Manager, Frontend Errors, Database & Architecture Control)
        Route::prefix('/dev')->middleware(['dev.access'])->group(function (): void {
            Route::get('/overview', [DeveloperController::class, 'overview']);
            Route::get('/routes', [DeveloperController::class, 'routes']);
            Route::get('/frontend-errors', [DeveloperController::class, 'frontendErrors']);
            Route::post('/frontend-errors/{id}/resolve', [DeveloperController::class, 'resolveFrontendError']);
            Route::delete('/frontend-errors/resolved', [DeveloperController::class, 'clearResolvedErrors']);
            Route::get('/database', [DeveloperController::class, 'database']);
            Route::get('/database/table/{table}', [DeveloperController::class, 'inspectTable']);
            Route::post('/database/query', [DeveloperController::class, 'runReadOnlyQuery']);
            Route::post('/database/migrate', [DeveloperController::class, 'runMigrations']);
            Route::get('/architecture', [DeveloperController::class, 'architecture']);
            Route::get('/settings', [DeveloperController::class, 'settings']);
            Route::post('/settings', [DeveloperController::class, 'upsertSetting']);
            Route::post('/maintenance/clear-cache', [DeveloperController::class, 'clearCache']);
            Route::get('/diagnostics', [DeveloperController::class, 'diagnostics']);
            Route::post('/outbox/retry', [DeveloperController::class, 'retryOutbox']);
            Route::post('/sql-snippets', [DeveloperController::class, 'storeSqlSnippet']);
            Route::delete('/sql-snippets/{id}', [DeveloperController::class, 'deleteSqlSnippet']);
        });

        // Platform Owner / Super Admin Control Center (SRA.pdf Page 14 & 17)
        Route::prefix('/super-admin')->middleware(['super.admin'])->group(function (): void {
            Route::get('/overview', [SuperAdminController::class, 'overview']);
            Route::post('/tenants', [SuperAdminController::class, 'createTenant']);
            Route::post('/tenants/{id}/status', [SuperAdminController::class, 'setTenantStatus']);
            Route::post('/tenants/{id}/entitle-all', [SuperAdminController::class, 'entitleAllApps']);
            Route::post('/tenants/{id}/support-access', [SuperAdminController::class, 'grantSupportAccess']);
            Route::post('/users/{id}/toggle-super-admin', [SuperAdminController::class, 'toggleSuperAdmin']);
            Route::post('/users/{id}/revoke-sessions', [SuperAdminController::class, 'revokeUserSessions']);
            Route::post('/users/{id}/reset-password', [SuperAdminController::class, 'resetUserPassword']);
            Route::post('/outbox/dispatch-all', [SuperAdminController::class, 'dispatchAllOutbox']);
            Route::post('/outbox/retry-dead-letter', [SuperAdminController::class, 'retryDeadLetterOutbox']);
            Route::post('/support-messages/{id}/resolve', [SuperAdminController::class, 'resolveSupportMessage']);
            Route::post('/announcements', [SuperAdminController::class, 'storeAnnouncement']);
            Route::post('/announcements/{id}/toggle', [SuperAdminController::class, 'toggleAnnouncement']);
            Route::get('/governance', [SuperAdminController::class, 'governance']);
            Route::post('/plans', [SuperAdminController::class, 'upsertTenantPlan']);
            Route::post('/feature-flags', [SuperAdminController::class, 'upsertFeatureFlag']);
            Route::post('/feature-flags/{id}/toggle', [SuperAdminController::class, 'toggleFeatureFlag']);
            Route::post('/security-rules', [SuperAdminController::class, 'storeSecurityRule']);
            Route::post('/security-rules/{id}/toggle', [SuperAdminController::class, 'toggleSecurityRule']);
            Route::delete('/security-rules/{id}', [SuperAdminController::class, 'deleteSecurityRule']);
            Route::post('/branding', [BrandingController::class, 'update']);
            Route::post('/branding/reset', [BrandingController::class, 'reset']);
        });

        // Tenant-scoped workspace & marketplace endpoints
        Route::middleware(['tenant.context'])->group(function (): void {
            Route::get('/workspace/context', [WorkspaceController::class, 'context']);
            Route::get('/workspace/apps', [WorkspaceController::class, 'apps']);
            Route::get('/workspace/dashboard', [WorkspaceController::class, 'dashboard']);
            Route::get('/workspace/global-search', [WorkspaceController::class, 'globalSearch']);
            Route::get('/workspace/notifications', [NotificationController::class, 'index']);
            Route::post('/workspace/notifications', [NotificationController::class, 'store']);
            Route::post('/workspace/notifications/read-all', [NotificationController::class, 'markAllRead']);
            Route::post('/workspace/notifications/{id}/read', [NotificationController::class, 'markRead']);
            Route::get('/workspace/toolkit/{slug}', [PackageToolkitController::class, 'index']);
            Route::post('/workspace/toolkit/{slug}/tasks', [PackageToolkitController::class, 'storeTask']);
            Route::post('/workspace/toolkit/{slug}/tasks/{id}/toggle', [PackageToolkitController::class, 'toggleTask']);
            Route::delete('/workspace/toolkit/{slug}/tasks/{id}', [PackageToolkitController::class, 'deleteTask']);
            Route::post('/workspace/toolkit/{slug}/notes', [PackageToolkitController::class, 'storeNote']);
            Route::delete('/workspace/toolkit/{slug}/notes/{id}', [PackageToolkitController::class, 'deleteNote']);
            Route::post('/workspace/toolkit/{slug}/approvals', [PackageToolkitController::class, 'storeApproval']);
            Route::post('/workspace/toolkit/{slug}/approvals/{id}/decide', [PackageToolkitController::class, 'decideApproval']);
            Route::post('/workspace/toolkit/{slug}/goals', [PackageToolkitController::class, 'storeGoal']);
            Route::post('/workspace/toolkit/{slug}/goals/{id}/progress', [PackageToolkitController::class, 'updateGoalProgress']);
            Route::delete('/workspace/toolkit/{slug}/goals/{id}', [PackageToolkitController::class, 'deleteGoal']);
            Route::post('/workspace/toolkit/{slug}/custom-fields', [PackageToolkitController::class, 'storeCustomField']);
            Route::delete('/workspace/toolkit/{slug}/custom-fields/{id}', [PackageToolkitController::class, 'deleteCustomField']);
            Route::post('/workspace/toolkit/{slug}/schedules', [PackageToolkitController::class, 'storeSchedule']);
            Route::post('/workspace/toolkit/{slug}/schedules/{id}/run', [PackageToolkitController::class, 'runSchedule']);
            Route::post('/workspace/toolkit/{slug}/schedules/{id}/toggle', [PackageToolkitController::class, 'toggleSchedule']);
            Route::delete('/workspace/toolkit/{slug}/schedules/{id}', [PackageToolkitController::class, 'deleteSchedule']);
            Route::post('/workspace/toolkit/{slug}/budgets', [PackageToolkitController::class, 'storeBudget']);
            Route::post('/workspace/toolkit/{slug}/budgets/{id}/spend', [PackageToolkitController::class, 'logBudgetSpend']);
            Route::delete('/workspace/toolkit/{slug}/budgets/{id}', [PackageToolkitController::class, 'deleteBudget']);
            Route::post('/workspace/toolkit/{slug}/slas', [PackageToolkitController::class, 'storeSla']);
            Route::post('/workspace/toolkit/{slug}/slas/{id}/status', [PackageToolkitController::class, 'updateSlaStatus']);
            Route::delete('/workspace/toolkit/{slug}/slas/{id}', [PackageToolkitController::class, 'deleteSla']);
            Route::post('/workspace/toolkit/{slug}/documents', [PackageToolkitController::class, 'storeDocument']);
            Route::post('/workspace/toolkit/{slug}/documents/{id}/bump', [PackageToolkitController::class, 'bumpDocumentVersion']);
            Route::delete('/workspace/toolkit/{slug}/documents/{id}', [PackageToolkitController::class, 'deleteDocument']);
            Route::post('/workspace/toolkit/{slug}/webhooks', [PackageToolkitController::class, 'storeWebhook']);
            Route::post('/workspace/toolkit/{slug}/webhooks/{id}/test', [PackageToolkitController::class, 'testFireWebhook']);
            Route::post('/workspace/toolkit/{slug}/webhooks/{id}/toggle', [PackageToolkitController::class, 'toggleWebhook']);
            Route::delete('/workspace/toolkit/{slug}/webhooks/{id}', [PackageToolkitController::class, 'deleteWebhook']);
            Route::post('/workspace/toolkit/{slug}/rules', [PackageToolkitController::class, 'storeRule']);
            Route::post('/workspace/toolkit/{slug}/rules/{id}/simulate', [PackageToolkitController::class, 'simulateRule']);
            Route::post('/workspace/toolkit/{slug}/rules/{id}/toggle', [PackageToolkitController::class, 'toggleRule']);
            Route::delete('/workspace/toolkit/{slug}/rules/{id}', [PackageToolkitController::class, 'deleteRule']);
            Route::post('/workspace/toolkit/{slug}/comments', [PackageToolkitController::class, 'storeComment']);
            Route::post('/workspace/toolkit/{slug}/comments/{id}/interact', [PackageToolkitController::class, 'interactComment']);
            Route::delete('/workspace/toolkit/{slug}/comments/{id}', [PackageToolkitController::class, 'deleteComment']);
            Route::post('/workspace/toolkit/{slug}/checklists', [PackageToolkitController::class, 'storeChecklist']);
            Route::post('/workspace/toolkit/{slug}/checklists/{id}/toggle-item', [PackageToolkitController::class, 'toggleChecklistItem']);
            Route::delete('/workspace/toolkit/{slug}/checklists/{id}', [PackageToolkitController::class, 'deleteChecklist']);
            Route::get('/workspace/modules-150', [WorkspaceController::class, 'modules150']);
            Route::get('/workspace/modules/{num}/records', [ModuleRecordController::class, 'index']);
            Route::post('/workspace/modules/{num}/records', [ModuleRecordController::class, 'store']);
            Route::post('/workspace/modules/{num}/records/{id}/status', [ModuleRecordController::class, 'updateStatus']);
            Route::get('/workspace/organization', [OrganizationController::class, 'overview']);
            Route::post('/workspace/companies', [OrganizationController::class, 'storeCompany'])
                ->middleware('permission:platform.workspace.manage');
            Route::post('/workspace/branches', [OrganizationController::class, 'storeBranch'])
                ->middleware('permission:platform.workspace.manage');
            Route::post('/workspace/departments', [OrganizationController::class, 'storeDepartment'])
                ->middleware('permission:platform.workspace.manage');
            Route::post('/outbox/dispatch', [WorkspaceController::class, 'dispatchOutbox'])
                ->middleware('permission:platform.workspace.manage');
            Route::post('/workspace/seed-demo', [WorkspaceController::class, 'seedDemo'])
                ->middleware('permission:platform.workspace.manage');
            Route::post('/workspace/members', [OrganizationController::class, 'inviteMember'])
                ->middleware('permission:platform.roles.manage');
            Route::post('/workspace/roles', [OrganizationController::class, 'storeRole'])
                ->middleware('permission:platform.roles.manage');
            Route::get('/workspace/api-keys', [OrganizationController::class, 'apiKeys']);
            Route::post('/workspace/api-keys', [OrganizationController::class, 'createApiKey']);
            Route::delete('/workspace/api-keys/{id}', [OrganizationController::class, 'revokeApiKey']);
            Route::post('/workspace/number-series', [OrganizationController::class, 'storeNumberSeries']);
            Route::post('/workspace/fx-rates', [OrganizationController::class, 'storeFxRate']);
            Route::post('/workspace/fiscal-periods', [OrganizationController::class, 'storeFiscalPeriod']);
            Route::post('/workspace/fiscal-periods/{id}/toggle', [OrganizationController::class, 'toggleFiscalPeriod']);
            Route::get('/workspace/core-hub', [PlatformCoreHubController::class, 'overview']);
            Route::post('/workspace/core-hub/connectors', [PlatformCoreHubController::class, 'saveConnector']);
            Route::post('/workspace/core-hub/connectors/{id}/toggle', [PlatformCoreHubController::class, 'toggleConnector']);
            Route::post('/workspace/core-hub/leads', [PlatformCoreHubController::class, 'captureLead']);
            Route::post('/workspace/core-hub/leads/{id}/status', [PlatformCoreHubController::class, 'updateLeadStatus']);
            Route::post('/workspace/core-hub/mail-config', [PlatformCoreHubController::class, 'saveMailConfig']);
            Route::post('/workspace/core-hub/mail/send', [PlatformCoreHubController::class, 'sendMail']);
            Route::post('/workspace/core-hub/messages', [PlatformCoreHubController::class, 'sendMessage']);
            Route::post('/workspace/core-hub/messages/{id}/pin', [PlatformCoreHubController::class, 'pinMessage']);
            Route::post('/workspace/core-hub/notification-prefs', [PlatformCoreHubController::class, 'saveNotificationPref']);
            Route::post('/workspace/core-hub/tax-rules', [PlatformCoreHubController::class, 'storeTaxRule']);
            Route::post('/workspace/core-hub/tax-rules/{id}/toggle', [PlatformCoreHubController::class, 'toggleTaxRule']);
            Route::post('/workspace/core-hub/approval-rules', [PlatformCoreHubController::class, 'storeApprovalRule']);
            Route::post('/workspace/core-hub/approval-rules/{id}/toggle', [PlatformCoreHubController::class, 'toggleApprovalRule']);
            Route::post('/workspace/core-hub/uoms', [PlatformCoreHubController::class, 'storeUom']);
            Route::post('/workspace/core-hub/holidays', [PlatformCoreHubController::class, 'storeHoliday']);
            Route::delete('/workspace/core-hub/holidays/{id}', [PlatformCoreHubController::class, 'deleteHoliday']);

            Route::get('/audit/events', [WorkspaceController::class, 'auditEvents'])
                ->middleware('permission:platform.audit.view');
            Route::get('/audit/analytics', [WorkspaceController::class, 'auditAnalytics'])
                ->middleware('permission:platform.audit.view');
            Route::post('/audit/alert-rules', [WorkspaceController::class, 'storeAuditAlertRule'])
                ->middleware('permission:platform.audit.view');
            Route::post('/audit/alert-rules/{id}/evaluate', [WorkspaceController::class, 'evaluateAuditAlertRule'])
                ->middleware('permission:platform.audit.view');
            Route::delete('/audit/alert-rules/{id}', [WorkspaceController::class, 'deleteAuditAlertRule'])
                ->middleware('permission:platform.audit.view');
            Route::post('/audit/exports', [WorkspaceController::class, 'logAuditExport'])
                ->middleware('permission:platform.audit.view');

            Route::get('/apps', [MarketplaceController::class, 'index']);
            Route::post('/apps/bulk-uninstall', [MarketplaceController::class, 'bulkUninstall'])
                ->middleware('permission:platform.apps.manage');
            Route::post('/apps/{slug}/entitle', [MarketplaceController::class, 'entitle'])
                ->middleware('permission:platform.apps.manage');
            Route::post('/apps/{slug}/install', [MarketplaceController::class, 'install'])
                ->middleware('permission:platform.apps.manage');
            Route::post('/apps/{slug}/activate', [MarketplaceController::class, 'activate'])
                ->middleware('permission:platform.apps.manage');
            Route::post('/apps/{slug}/disable', [MarketplaceController::class, 'disable'])
                ->middleware('permission:platform.apps.manage');
            Route::post('/apps/{slug}/uninstall', [MarketplaceController::class, 'uninstall'])
                ->middleware('permission:platform.apps.manage');
        });
    });
});
