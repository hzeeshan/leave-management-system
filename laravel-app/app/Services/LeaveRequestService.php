<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveRequestService
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function createLeaveRequest(array $data, User $user): LeaveRequest
    {
        return DB::transaction(function () use ($data, $user) {
            $leaveRequest = LeaveRequest::create([
                'user_id' => $user->id,
                'leave_type_id' => $data['leave_type_id'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'reason' => $data['reason'] ?? null,
            ]);

            $this->notificationService->notifyLeaveRequestSubmitted($leaveRequest);

            return $leaveRequest->load(['user', 'approver', 'leaveType']);
        });
    }

    public function approveRequest(LeaveRequest $leaveRequest, User $approver, ?string $comments = null): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $approver, $comments) {
            $leaveRequest->update([
                'status' => 'approved',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'approval_notes' => $comments,
            ]);

            $this->notificationService->notifyLeaveRequestApproved($leaveRequest);

            return $leaveRequest->load(['user', 'approver']);
        });
    }

    public function rejectRequest(LeaveRequest $leaveRequest, User $approver, string $comments): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $approver, $comments) {
            $leaveRequest->update([
                'status' => 'rejected',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'approval_notes' => $comments,
            ]);

            $this->notificationService->notifyLeaveRequestRejected($leaveRequest);

            return $leaveRequest->load(['user', 'approver']);
        });
    }

    public function validateLeaveRequest(array $data, User $user): array
    {
        $errors = [];
        
        $startDate = Carbon::parse($data['start_date']);
        $endDate = Carbon::parse($data['end_date']);
        $daysRequested = $this->calculateWorkDays($startDate, $endDate);

        // Note: Leave balance validation can be implemented here
        // Check user's available balance against leave_type_id
        
        // Check for overlapping requests
        $overlappingRequests = LeaveRequest::where('user_id', $user->id)
            ->where('status', '!=', 'rejected')
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('start_date', [$startDate, $endDate])
                      ->orWhereBetween('end_date', [$startDate, $endDate])
                      ->orWhere(function ($q) use ($startDate, $endDate) {
                          $q->where('start_date', '<=', $startDate)
                            ->where('end_date', '>=', $endDate);
                      });
            })
            ->exists();

        if ($overlappingRequests) {
            $errors[] = 'You already have a leave request for the selected dates.';
        }

        // Date validation - uncomment for production use
        // if ($startDate < now()->startOfDay()) {
        //     $errors[] = 'Leave start date cannot be in the past.';
        // }

        // Check for weekend-only requests
        if ($daysRequested === 0) {
            $errors[] = 'Leave request must include at least one working day.';
        }

        return $errors;
    }

    public function getLeaveStatistics(User $user, int $year = null): array
    {
        $year = $year ?? now()->year;

        $stats = [];
        $types = ['vacation', 'sick', 'personal'];
        $maxDays = ['vacation' => 25, 'sick' => 10, 'personal' => 5];

        foreach ($types as $type) {
            $used = $user->leaveRequests()
                ->where('type', $type)
                ->where('status', 'approved')
                ->whereYear('start_date', $year)
                ->sum('days_count');

            $stats[$type] = [
                'used' => $used,
                'available' => $maxDays[$type],
                'remaining' => max(0, $maxDays[$type] - $used)
            ];
        }

        return $stats;
    }

    public function getPendingRequestsForApprover(User $approver): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = LeaveRequest::with(['user'])
            ->where('status', 'pending');

        // If not admin, filter by department or managed users
        if (!$approver->isAdmin()) {
            $query->whereHas('user', function ($q) use ($approver) {
                $q->where('department_id', $approver->department_id)
                  ->orWhere('manager_id', $approver->id);
            });
        }

        return $query->orderBy('created_at', 'asc')->paginate(15);
    }

    public function calculateWorkDays(Carbon $startDate, Carbon $endDate): int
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

    public function bulkApprove(array $requestIds, User $approver, ?string $comments = null): array
    {
        $results = [];

        foreach ($requestIds as $requestId) {
            try {
                $leaveRequest = LeaveRequest::findOrFail($requestId);
                
                if ($leaveRequest->isPending()) {
                    $this->approveRequest($leaveRequest, $approver, $comments);
                    $results['approved'][] = $requestId;
                } else {
                    $results['skipped'][] = $requestId;
                }
            } catch (\Exception $e) {
                $results['failed'][] = ['id' => $requestId, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    public function bulkReject(array $requestIds, User $approver, string $comments): array
    {
        $results = [];

        foreach ($requestIds as $requestId) {
            try {
                $leaveRequest = LeaveRequest::findOrFail($requestId);
                
                if ($leaveRequest->isPending()) {
                    $this->rejectRequest($leaveRequest, $approver, $comments);
                    $results['rejected'][] = $requestId;
                } else {
                    $results['skipped'][] = $requestId;
                }
            } catch (\Exception $e) {
                $results['failed'][] = ['id' => $requestId, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }
}