<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department_id',
        'manager_id',
        'google_id',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'role' => 'string',
    ];

    protected $appends = ['can_approve_leaves'];

    /**
     * Get the department that the user belongs to
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the manager of this user
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * Get all subordinates (employees managed by this user)
     */
    public function subordinates(): HasMany
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    /**
     * Get all leave requests submitted by this user
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Get all leave requests approved by this user
     */
    public function approvedRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'approved_by');
    }

    /**
     * Get departments managed by this user
     */
    public function managedDepartments(): HasMany
    {
        return $this->hasMany(Department::class, 'manager_id');
    }

    /**
     * Check if user is an admin
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if user is a moderator
     */
    public function isModerator(): bool
    {
        return $this->role === 'moderator';
    }

    /**
     * Check if user is an employee
     */
    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    /**
     * Check if user can approve leave requests
     */
    public function canApproveLeaves(): bool
    {
        return in_array($this->role, ['moderator', 'admin']);
    }

    /**
     * Get the can_approve_leaves attribute for JSON serialization
     */
    public function getCanApproveLeavesAttribute(): bool
    {
        return $this->canApproveLeaves();
    }

    /**
     * Check if user can manage a specific user's leaves
     */
    public function canManageUser(User $user): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isModerator() && $this->department_id === $user->department_id) {
            return true;
        }

        return $this->id === $user->manager_id;
    }

    /**
     * Get leave balance for current year
     */
    public function getLeaveBalance(string $leaveType): int
    {
        $usedDays = $this->leaveRequests()
            ->where('type', $leaveType)
            ->where('status', 'approved')
            ->whereYear('start_date', now()->year)
            ->sum('days_count');

        $maxDays = match($leaveType) {
            'vacation' => 25,
            'sick' => 10,
            'personal' => 5,
            default => 0
        };

        return max(0, $maxDays - $usedDays);
    }
}