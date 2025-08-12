<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\LeaveRequestService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveRequestController extends Controller
{
    protected LeaveRequestService $leaveRequestService;

    public function __construct(LeaveRequestService $leaveRequestService)
    {
        $this->leaveRequestService = $leaveRequestService;
    }
    public function index(Request $request)
    {
        $query = LeaveRequest::with(['user', 'approver']);

        if ($request->user()->role === 'employee') {
            $query->where('user_id', $request->user()->id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('year')) {
            $query->whereYear('start_date', $request->year);
        }

        $leaveRequests = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json($leaveRequests);
    }

    public function store(Request $request)
    {
        $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();
        
        // Validate the request using the service
        $errors = $this->leaveRequestService->validateLeaveRequest($request->only(['leave_type_id', 'start_date', 'end_date']), $user);
        
        if (!empty($errors)) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $errors
            ], 422);
        }

        try {
            $leaveRequest = $this->leaveRequestService->createLeaveRequest($request->only(['leave_type_id', 'start_date', 'end_date', 'reason']), $user);

            return response()->json([
                'message' => 'Leave request submitted successfully',
                'leave_request' => $leaveRequest
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create leave request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show(LeaveRequest $leaveRequest)
    {
        $leaveRequest->load(['user', 'approver']);

        return response()->json($leaveRequest);
    }

    public function update(Request $request, LeaveRequest $leaveRequest)
    {
        if (!$leaveRequest->isPending()) {
            return response()->json([
                'message' => 'Only pending leave requests can be updated.'
            ], 400);
        }

        $request->validate([
            'type' => 'required|in:vacation,sick,personal',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:1000',
        ]);

        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);

        $leaveRequest->update([
            'type' => $request->type,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'reason' => $request->reason,
        ]);

        $leaveRequest->load(['user', 'approver']);

        return response()->json([
            'message' => 'Leave request updated successfully',
            'leave_request' => $leaveRequest
        ]);
    }

    public function approve(Request $request, LeaveRequest $leaveRequest)
    {
        if (!$request->user()->canApproveLeaves()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!$leaveRequest->isPending()) {
            return response()->json([
                'message' => 'Only pending leave requests can be approved.'
            ], 400);
        }

        $request->validate([
            'approval_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $leaveRequest = $this->leaveRequestService->approveRequest($leaveRequest, $request->user(), $request->approval_notes);

            return response()->json([
                'message' => 'Leave request approved successfully',
                'leave_request' => $leaveRequest
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to approve leave request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function reject(Request $request, LeaveRequest $leaveRequest)
    {
        if (!$request->user()->canApproveLeaves()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!$leaveRequest->isPending()) {
            return response()->json([
                'message' => 'Only pending leave requests can be rejected.'
            ], 400);
        }

        $request->validate([
            'approval_notes' => 'required|string|max:1000',
        ]);

        try {
            $leaveRequest = $this->leaveRequestService->rejectRequest($leaveRequest, $request->user(), $request->approval_notes);

            return response()->json([
                'message' => 'Leave request rejected',
                'leave_request' => $leaveRequest
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to reject leave request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function cancel(LeaveRequest $leaveRequest)
    {
        if (!$leaveRequest->canBeCancelled()) {
            return response()->json([
                'message' => 'This leave request cannot be cancelled.'
            ], 400);
        }

        $leaveRequest->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Leave request cancelled successfully'
        ]);
    }

    public function pendingApprovals(Request $request)
    {
        if (!$request->user()->canApproveLeaves()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $pendingRequests = LeaveRequest::with(['user', 'approver'])
            ->where('status', 'pending')
            ->orderBy('created_at', 'asc')
            ->paginate(15);

        return response()->json($pendingRequests);
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $currentYear = now()->year;

        // User's leave statistics
        $leaveStats = [
            'vacation' => [
                'used' => $user->leaveRequests()
                    ->where('type', 'vacation')
                    ->where('status', 'approved')
                    ->whereYear('start_date', $currentYear)
                    ->sum('days_count'),
                'available' => 25
            ],
            'sick' => [
                'used' => $user->leaveRequests()
                    ->where('type', 'sick')
                    ->where('status', 'approved')
                    ->whereYear('start_date', $currentYear)
                    ->sum('days_count'),
                'available' => 10
            ],
            'personal' => [
                'used' => $user->leaveRequests()
                    ->where('type', 'personal')
                    ->where('status', 'approved')
                    ->whereYear('start_date', $currentYear)
                    ->sum('days_count'),
                'available' => 5
            ]
        ];

        // Calculate remaining days
        foreach ($leaveStats as $type => &$stat) {
            $stat['remaining'] = max(0, $stat['available'] - $stat['used']);
        }

        // Recent requests
        $recentRequests = LeaveRequest::with(['approver'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Pending approvals (if user can approve)
        $pendingApprovals = [];
        if ($user->canApproveLeaves()) {
            $pendingApprovals = LeaveRequest::with(['user'])
                ->where('status', 'pending')
                ->orderBy('created_at', 'asc')
                ->limit(5)
                ->get();
        }

        return response()->json([
            'leave_stats' => $leaveStats,
            'recent_requests' => $recentRequests,
            'pending_approvals' => $pendingApprovals,
            'user' => $user
        ]);
    }

    public function bulkApprove(Request $request)
    {
        if (!$request->user()->canApproveLeaves()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'request_ids' => 'required|array',
            'request_ids.*' => 'integer|exists:leave_requests,id',
            'comments' => 'nullable|string|max:1000',
        ]);

        try {
            $results = $this->leaveRequestService->bulkApprove($request->request_ids, $request->user(), $request->comments);

            return response()->json([
                'message' => 'Bulk approval completed',
                'results' => $results
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to perform bulk approval',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function bulkReject(Request $request)
    {
        if (!$request->user()->canApproveLeaves()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'request_ids' => 'required|array',
            'request_ids.*' => 'integer|exists:leave_requests,id',
            'comments' => 'required|string|max:1000',
        ]);

        try {
            $results = $this->leaveRequestService->bulkReject($request->request_ids, $request->user(), $request->comments);

            return response()->json([
                'message' => 'Bulk rejection completed',
                'results' => $results
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to perform bulk rejection',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function calculateWorkDays(Carbon $startDate, Carbon $endDate)
    {
        $days = 0;
        $current = $startDate->copy();

        while ($current->lte($endDate)) {
            if ($current->isWeekday()) {
                $days++;
            }
            $current->addDay();
        }

        return $days;
    }
}