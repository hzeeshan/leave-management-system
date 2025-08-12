<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class AnalyticsController extends Controller
{
    private string $fastApiUrl;

    public function __construct()
    {
        $this->fastApiUrl = env('FASTAPI_BASE_URL', 'http://fastapi:8000');
    }

    /**
     * Get analytics overview
     */
    public function getOverview(Request $request): JsonResponse
    {
        try {
            $year = $request->query('year');
            $url = "{$this->fastApiUrl}/api/v1/analytics/overview";
            
            $params = [];
            if ($year) {
                $params['year'] = $year;
            }

            $response = Http::timeout(30)->get($url, $params);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            return response()->json([
                'message' => 'Analytics service unavailable',
                'error' => $response->body()
            ], 503);

        } catch (\Exception $e) {
            Log::error('Analytics overview error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to fetch analytics overview',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get department analytics
     */
    public function getDepartmentAnalytics(Request $request, int $departmentId): JsonResponse
    {
        try {
            $year = $request->query('year');
            $url = "{$this->fastApiUrl}/api/v1/analytics/department/{$departmentId}";
            
            $params = [];
            if ($year) {
                $params['year'] = $year;
            }

            $response = Http::timeout(30)->get($url, $params);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            return response()->json([
                'message' => 'Analytics service unavailable',
                'error' => $response->body()
            ], 503);

        } catch (\Exception $e) {
            Log::error('Department analytics error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to fetch department analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get monthly trends
     */
    public function getMonthlyTrends(Request $request): JsonResponse
    {
        try {
            $year = $request->query('year');
            $url = "{$this->fastApiUrl}/api/v1/analytics/trends/monthly";
            
            $params = [];
            if ($year) {
                $params['year'] = $year;
            }

            $response = Http::timeout(30)->get($url, $params);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            return response()->json([
                'message' => 'Analytics service unavailable',
                'error' => $response->body()
            ], 503);

        } catch (\Exception $e) {
            Log::error('Monthly trends error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to fetch monthly trends',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user summary
     */
    public function getUserSummary(Request $request, int $userId): JsonResponse
    {
        try {
            $year = $request->query('year');
            $url = "{$this->fastApiUrl}/api/v1/analytics/user/{$userId}/summary";
            
            $params = [];
            if ($year) {
                $params['year'] = $year;
            }

            $response = Http::timeout(30)->get($url, $params);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            return response()->json([
                'message' => 'Analytics service unavailable',
                'error' => $response->body()
            ], 503);

        } catch (\Exception $e) {
            Log::error('User summary error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to fetch user summary',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get leave type breakdown
     */
    public function getLeaveTypeBreakdown(Request $request): JsonResponse
    {
        try {
            $year = $request->query('year');
            $url = "{$this->fastApiUrl}/api/v1/analytics/leave-types";
            
            $params = [];
            if ($year) {
                $params['year'] = $year;
            }

            $response = Http::timeout(30)->get($url, $params);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            return response()->json([
                'message' => 'Analytics service unavailable',
                'error' => $response->body()
            ], 503);

        } catch (\Exception $e) {
            Log::error('Leave type breakdown error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to fetch leave type breakdown',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get peak periods analysis
     */
    public function getPeakPeriods(Request $request): JsonResponse
    {
        try {
            $year = $request->query('year');
            $url = "{$this->fastApiUrl}/api/v1/analytics/peak-periods";
            
            $params = [];
            if ($year) {
                $params['year'] = $year;
            }

            $response = Http::timeout(30)->get($url, $params);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            return response()->json([
                'message' => 'Analytics service unavailable',
                'error' => $response->body()
            ], 503);

        } catch (\Exception $e) {
            Log::error('Peak periods error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to fetch peak periods analysis',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export leave data as CSV
     */
    public function exportCSV(Request $request)
    {
        try {
            $params = [];
            if ($request->has('year')) {
                $params['year'] = $request->query('year');
            }
            if ($request->has('department_id')) {
                $params['department_id'] = $request->query('department_id');
            }
            if ($request->has('status')) {
                $params['status'] = $request->query('status');
            }

            $url = "{$this->fastApiUrl}/api/v1/reports/export/csv";
            $response = Http::timeout(60)->get($url, $params);

            if ($response->successful()) {
                $year = $request->query('year', date('Y'));
                return response($response->body(), 200)
                    ->header('Content-Type', 'text/csv')
                    ->header('Content-Disposition', "attachment; filename=leave_data_{$year}.csv");
            }

            return response()->json([
                'message' => 'Export service unavailable',
                'error' => $response->body()
            ], 503);

        } catch (\Exception $e) {
            Log::error('CSV export error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to export CSV',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get monthly report
     */
    public function getMonthlyReport(Request $request, int $year, int $month): JsonResponse
    {
        try {
            $url = "{$this->fastApiUrl}/api/v1/reports/monthly/{$year}/{$month}";
            $response = Http::timeout(30)->get($url);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            return response()->json([
                'message' => 'Report service unavailable',
                'error' => $response->body()
            ], 503);

        } catch (\Exception $e) {
            Log::error('Monthly report error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to fetch monthly report',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate custom report
     */
    public function generateCustomReport(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'department_ids' => 'nullable|array',
                'department_ids.*' => 'integer',
                'user_ids' => 'nullable|array',
                'user_ids.*' => 'integer',
                'leave_types' => 'nullable|array',
                'leave_types.*' => 'string|in:vacation,sick,personal',
                'statuses' => 'nullable|array',
                'statuses.*' => 'string|in:pending,approved,rejected'
            ]);

            $params = [
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ];

            if ($request->has('department_ids')) {
                $params['department_ids'] = $request->input('department_ids');
            }
            if ($request->has('user_ids')) {
                $params['user_ids'] = $request->input('user_ids');
            }
            if ($request->has('leave_types')) {
                $params['leave_types'] = $request->input('leave_types');
            }
            if ($request->has('statuses')) {
                $params['statuses'] = $request->input('statuses');
            }

            $url = "{$this->fastApiUrl}/api/v1/reports/custom";
            $response = Http::timeout(60)->post($url, $params);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            return response()->json([
                'message' => 'Report service unavailable',
                'error' => $response->body()
            ], 503);

        } catch (\Exception $e) {
            Log::error('Custom report error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to generate custom report',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Health check for analytics service
     */
    public function healthCheck(): JsonResponse
    {
        try {
            $response = Http::timeout(5)->get("{$this->fastApiUrl}/health");
            
            if ($response->successful()) {
                return response()->json([
                    'analytics_service' => 'healthy',
                    'fastapi_response' => $response->json()
                ]);
            }

            return response()->json([
                'analytics_service' => 'unhealthy',
                'error' => $response->body()
            ], 503);

        } catch (\Exception $e) {
            return response()->json([
                'analytics_service' => 'unreachable',
                'error' => $e->getMessage()
            ], 503);
        }
    }
}