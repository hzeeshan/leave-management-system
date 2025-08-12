<?php

namespace App\Http\Controllers;

use App\Models\LeaveType;
use Illuminate\Http\Request;

class LeaveTypeController extends Controller
{
    public function index()
    {
        $leaveTypes = LeaveType::active()->orderBy('name')->get();
        return response()->json($leaveTypes);
    }

    public function store(Request $request)
    {
        $this->authorize('create', LeaveType::class);

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:10|unique:leave_types',
            'description' => 'nullable|string|max:1000',
            'max_days_per_year' => 'required|integer|min:1|max:365',
            'requires_approval' => 'boolean',
            'color' => 'required|string|regex:/^#[a-fA-F0-9]{6}$/',
        ]);

        $leaveType = LeaveType::create($request->all());

        return response()->json([
            'message' => 'Leave type created successfully',
            'leave_type' => $leaveType
        ], 201);
    }

    public function show(LeaveType $leaveType)
    {
        return response()->json($leaveType);
    }

    public function update(Request $request, LeaveType $leaveType)
    {
        $this->authorize('update', $leaveType);

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:10|unique:leave_types,code,' . $leaveType->id,
            'description' => 'nullable|string|max:1000',
            'max_days_per_year' => 'required|integer|min:1|max:365',
            'requires_approval' => 'boolean',
            'is_active' => 'boolean',
            'color' => 'required|string|regex:/^#[a-fA-F0-9]{6}$/',
        ]);

        $leaveType->update($request->all());

        return response()->json([
            'message' => 'Leave type updated successfully',
            'leave_type' => $leaveType
        ]);
    }

    public function destroy(LeaveType $leaveType)
    {
        $this->authorize('delete', $leaveType);

        if ($leaveType->leaveRequests()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete leave type with existing leave requests'
            ], 400);
        }

        $leaveType->delete();

        return response()->json([
            'message' => 'Leave type deleted successfully'
        ]);
    }
}