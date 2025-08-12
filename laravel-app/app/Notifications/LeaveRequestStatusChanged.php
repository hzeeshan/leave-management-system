<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestStatusChanged extends Notification implements ShouldQueue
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
        $message = new MailMessage();
        
        if ($this->leaveRequest->status === 'approved') {
            $message->subject('Leave Request Approved')
                   ->line('Great news! Your leave request has been approved.')
                   ->line('Leave Type: ' . $this->leaveRequest->leaveType->name)
                   ->line('Dates: ' . $this->leaveRequest->start_date->format('M j, Y') . ' - ' . $this->leaveRequest->end_date->format('M j, Y'))
                   ->line('Days: ' . $this->leaveRequest->days_requested)
                   ->when($this->leaveRequest->approval_notes, function ($message) {
                       return $message->line('Notes from manager: ' . $this->leaveRequest->approval_notes);
                   })
                   ->action('View Details', url('/leave-requests'))
                   ->line('Enjoy your time off!');
        } else {
            $message->subject('Leave Request ' . ucfirst($this->leaveRequest->status))
                   ->line('Your leave request has been ' . $this->leaveRequest->status . '.')
                   ->line('Leave Type: ' . $this->leaveRequest->leaveType->name)
                   ->line('Dates: ' . $this->leaveRequest->start_date->format('M j, Y') . ' - ' . $this->leaveRequest->end_date->format('M j, Y'))
                   ->line('Days: ' . $this->leaveRequest->days_requested)
                   ->when($this->leaveRequest->approval_notes, function ($message) {
                       return $message->line('Notes from manager: ' . $this->leaveRequest->approval_notes);
                   })
                   ->action('View Details', url('/leave-requests'));
        }

        return $message;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'leave_request_id' => $this->leaveRequest->id,
            'status' => $this->leaveRequest->status,
            'leave_type' => $this->leaveRequest->leaveType->name,
            'start_date' => $this->leaveRequest->start_date->format('Y-m-d'),
            'end_date' => $this->leaveRequest->end_date->format('Y-m-d'),
            'days_requested' => $this->leaveRequest->days_requested,
            'approval_notes' => $this->leaveRequest->approval_notes,
            'message' => 'Your leave request has been ' . $this->leaveRequest->status
        ];
    }
}