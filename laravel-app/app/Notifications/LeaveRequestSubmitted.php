<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public LeaveRequest $leaveRequest
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('New Leave Request Submitted')
                    ->line('A new leave request has been submitted and requires your approval.')
                    ->line('Employee: ' . $this->leaveRequest->user->name)
                    ->line('Leave Type: ' . $this->leaveRequest->leaveType->name)
                    ->line('Dates: ' . $this->leaveRequest->start_date->format('M j, Y') . ' - ' . $this->leaveRequest->end_date->format('M j, Y'))
                    ->line('Days Requested: ' . $this->leaveRequest->days_requested)
                    ->when($this->leaveRequest->reason, function ($message) {
                        return $message->line('Reason: ' . $this->leaveRequest->reason);
                    })
                    ->action('Review Request', url('/pending-approvals'))
                    ->line('Please review and approve or reject this request.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'leave_request_id' => $this->leaveRequest->id,
            'employee_name' => $this->leaveRequest->user->name,
            'leave_type' => $this->leaveRequest->leaveType->name,
            'start_date' => $this->leaveRequest->start_date->format('Y-m-d'),
            'end_date' => $this->leaveRequest->end_date->format('Y-m-d'),
            'days_requested' => $this->leaveRequest->days_requested,
            'message' => 'New leave request submitted by ' . $this->leaveRequest->user->name
        ];
    }
}