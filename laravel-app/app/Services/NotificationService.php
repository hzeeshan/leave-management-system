<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function notifyLeaveRequestSubmitted(LeaveRequest $leaveRequest)
    {
        try {
            // Get managers who can approve this request
            $approvers = $this->getApprovers($leaveRequest->user);

            foreach ($approvers as $approver) {
                // Here you would send email notification
                Log::info('Leave request submitted notification', [
                    'request_id' => $leaveRequest->id,
                    'employee' => $leaveRequest->user->name,
                    'approver' => $approver->name,
                    'type' => $leaveRequest->type,
                    'dates' => $leaveRequest->start_date . ' to ' . $leaveRequest->end_date
                ]);
                
                // Email notification (configured via MAIL_* environment variables)
                // For production, uncomment and implement:
                // Mail::to($approver->email)->send(new LeaveRequestSubmitted($leaveRequest));
            }
        } catch (\Exception $e) {
            Log::error('Failed to send leave request submission notification', [
                'error' => $e->getMessage(),
                'request_id' => $leaveRequest->id
            ]);
        }
    }

    public function notifyLeaveRequestApproved(LeaveRequest $leaveRequest)
    {
        try {
            Log::info('Leave request approved notification', [
                'request_id' => $leaveRequest->id,
                'employee' => $leaveRequest->user->name,
                'approver' => $leaveRequest->approver->name,
                'type' => $leaveRequest->type,
            ]);

            // Email notification (configured via MAIL_* environment variables)
            // For production, uncomment and implement:
            // Mail::to($leaveRequest->user->email)->send(new LeaveRequestApproved($leaveRequest));
        } catch (\Exception $e) {
            Log::error('Failed to send leave request approval notification', [
                'error' => $e->getMessage(),
                'request_id' => $leaveRequest->id
            ]);
        }
    }

    public function notifyLeaveRequestRejected(LeaveRequest $leaveRequest)
    {
        try {
            Log::info('Leave request rejected notification', [
                'request_id' => $leaveRequest->id,
                'employee' => $leaveRequest->user->name,
                'approver' => $leaveRequest->approver->name,
                'type' => $leaveRequest->type,
                'reason' => $leaveRequest->comments
            ]);

            // Email notification (configured via MAIL_* environment variables)
            // For production, uncomment and implement:
            // Mail::to($leaveRequest->user->email)->send(new LeaveRequestRejected($leaveRequest));
        } catch (\Exception $e) {
            Log::error('Failed to send leave request rejection notification', [
                'error' => $e->getMessage(),
                'request_id' => $leaveRequest->id
            ]);
        }
    }

    private function getApprovers(User $user): array
    {
        $approvers = [];

        // Add direct manager
        if ($user->manager) {
            $approvers[] = $user->manager;
        }

        // Add department moderators
        if ($user->department) {
            $departmentModerators = User::where('department_id', $user->department_id)
                ->where('role', 'moderator')
                ->get();
            
            foreach ($departmentModerators as $moderator) {
                $approvers[] = $moderator;
            }
        }

        // Add admins
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $approvers[] = $admin;
        }

        // Remove duplicates and the user themselves
        $approvers = collect($approvers)->unique('id')->reject(function ($approver) use ($user) {
            return $approver->id === $user->id;
        })->values()->all();

        return $approvers;
    }
}