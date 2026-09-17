<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\MasterDataController;

/*
|--------------------------------------------------------------------------
| V1 REST API Routes — Citizen Portal & Paramilitary Field Operations
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    // ── Observability & Health Monitoring ──
    Route::get('/health', [\App\Http\Controllers\Api\V1\Observability\ObservabilityController::class, 'health'])->name('api.v1.health');
    Route::get('/metrics', [\App\Http\Controllers\Api\V1\Observability\ObservabilityController::class, 'metrics'])->name('api.v1.metrics');

    // ── Public Citizen Portal Endpoints ──
    Route::prefix('portal')->group(function () {
        Route::get('/meta', [\App\Http\Controllers\Api\V1\Portal\MetaController::class, 'index'])->name('api.v1.portal.meta');
        
        // Complaints
        Route::post('/complaints', [\App\Http\Controllers\Api\V1\Portal\ComplaintApiController::class, 'store'])->name('api.v1.portal.complaints.store');
        Route::get('/complaints/{ticket}', [\App\Http\Controllers\Api\V1\Portal\ComplaintApiController::class, 'show'])->name('api.v1.portal.complaints.show');
        Route::get('/complaints/{ticket}/live', [\App\Http\Controllers\Api\V1\Portal\ComplaintApiController::class, 'live'])->name('api.v1.portal.complaints.live');
        
        // Tips
        Route::post('/tips', [\App\Http\Controllers\Api\V1\Portal\TipApiController::class, 'store'])->name('api.v1.portal.tips.store');
        Route::get('/tips/{token}', [\App\Http\Controllers\Api\V1\Portal\TipApiController::class, 'show'])->name('api.v1.portal.tips.show');

        // Public Announcements & FAQs
        Route::get('/announcements', [\App\Http\Controllers\Api\V1\Portal\ContentApiController::class, 'announcements'])->name('api.v1.portal.announcements.index');
        Route::get('/announcements/{id}', [\App\Http\Controllers\Api\V1\Portal\ContentApiController::class, 'announcement'])->name('api.v1.portal.announcements.show');
        Route::get('/faqs', [\App\Http\Controllers\Api\V1\Portal\ContentApiController::class, 'faqs'])->name('api.v1.portal.faqs');
    });

    // ── Authentication Endpoints (Sanctum SPA & Token) ──
    Route::prefix('auth')->group(function () {
        Route::post('/login', [\App\Http\Controllers\Api\V1\Auth\AuthController::class, 'login'])->name('api.v1.auth.login');
        Route::middleware(['auth:sanctum'])->group(function () {
            Route::get('/user', [\App\Http\Controllers\Api\V1\Auth\AuthController::class, 'user'])->name('api.v1.auth.user');
            Route::post('/logout', [\App\Http\Controllers\Api\V1\Auth\AuthController::class, 'logout'])->name('api.v1.auth.logout');
        });
    });

    // ── Authenticated Field Operations Endpoints ──
    Route::middleware(['auth:sanctum'])->prefix('field')->group(function () {
        Route::get('/master-data', [\App\Http\Controllers\Api\V1\Field\FieldApiController::class, 'masterData'])->name('api.v1.field.master-data');
        Route::get('/alerts', [\App\Http\Controllers\Api\V1\Field\FieldApiController::class, 'alerts'])->name('api.v1.field.alerts');
        Route::post('/sync', [\App\Http\Controllers\Api\V1\Field\FieldApiController::class, 'sync'])->name('api.v1.field.sync');
        Route::post('/attachments', [\App\Http\Controllers\Api\V1\Field\FieldApiController::class, 'uploadAttachment'])->name('api.v1.field.attachments');
        Route::get('/my-engagements', [\App\Http\Controllers\Api\V1\Field\FieldApiController::class, 'myEngagements'])->name('api.v1.field.my-engagements');
        Route::get('/complaints', [\App\Http\Controllers\Api\V1\Field\FieldApiController::class, 'assignedComplaints'])->name('api.v1.field.complaints.index');
        Route::post('/complaints/{id}/action', [\App\Http\Controllers\Api\V1\Field\FieldApiController::class, 'recordComplaintAction'])->name('api.v1.field.complaints.action');
        Route::post('/confiscations', [\App\Http\Controllers\Api\V1\Field\FieldApiController::class, 'recordConfiscation'])->name('api.v1.field.confiscations.store');
    });

    // ── Municipal GIS Heatmap & Correlation Analytics ──
    Route::prefix('analytics')->group(function () {
        Route::get('/heatmap', [\App\Http\Controllers\Api\V1\Analytics\AnalyticsApiController::class, 'heatmap'])->name('api.v1.analytics.heatmap');
        Route::get('/correlation', [\App\Http\Controllers\Api\V1\Analytics\AnalyticsApiController::class, 'correlation'])->name('api.v1.analytics.correlation');
        Route::get('/summary', [\App\Http\Controllers\Api\V1\Analytics\AnalyticsApiController::class, 'summary'])->name('api.v1.analytics.summary');
    });
});

/*
|--------------------------------------------------------------------------
| Legacy Offline Sync API Routes (Backwards Compatibility)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->prefix('offline')->group(function () {
    Route::get('/master-data', [MasterDataController::class, 'index'])
        ->name('api.offline.master-data');

    Route::post('/sync', [SyncController::class, 'sync'])
        ->name('api.offline.sync');
});
