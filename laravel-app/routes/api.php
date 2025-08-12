<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\AnalyticsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/user', [AuthController::class, 'user']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::put('/auth/password', [AuthController::class, 'changePassword']);

    Route::get('/dashboard', [LeaveRequestController::class, 'dashboard']);
    Route::apiResource('leave-types', LeaveTypeController::class);
    
    Route::apiResource('leave-requests', LeaveRequestController::class);
    Route::post('/leave-requests/{leaveRequest}/approve', [LeaveRequestController::class, 'approve']);
    Route::post('/leave-requests/{leaveRequest}/reject', [LeaveRequestController::class, 'reject']);
    Route::post('/leave-requests/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel']);
    Route::get('/pending-approvals', [LeaveRequestController::class, 'pendingApprovals']);
    Route::post('/leave-requests/bulk-approve', [LeaveRequestController::class, 'bulkApprove']);
    Route::post('/leave-requests/bulk-reject', [LeaveRequestController::class, 'bulkReject']);
    
    // Analytics endpoints
    Route::prefix('analytics')->group(function () {
        Route::get('/overview', [AnalyticsController::class, 'getOverview']);
        Route::get('/department/{departmentId}', [AnalyticsController::class, 'getDepartmentAnalytics']);
        Route::get('/trends/monthly', [AnalyticsController::class, 'getMonthlyTrends']);
        Route::get('/user/{userId}/summary', [AnalyticsController::class, 'getUserSummary']);
        Route::get('/leave-types', [AnalyticsController::class, 'getLeaveTypeBreakdown']);
        Route::get('/peak-periods', [AnalyticsController::class, 'getPeakPeriods']);
        Route::get('/health', [AnalyticsController::class, 'healthCheck']);
    });
    
    // Reporting endpoints
    Route::prefix('reports')->group(function () {
        Route::get('/export/csv', [AnalyticsController::class, 'exportCSV']);
        Route::get('/monthly/{year}/{month}', [AnalyticsController::class, 'getMonthlyReport']);
        Route::post('/custom', [AnalyticsController::class, 'generateCustomReport']);
    });
});