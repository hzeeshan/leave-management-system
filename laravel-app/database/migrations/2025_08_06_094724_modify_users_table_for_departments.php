<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Update role enum to match our new structure
            $table->enum('role', ['employee', 'moderator', 'admin'])->default('employee')->change();
            
            // Add department_id and manager_id
            $table->foreignId('department_id')->nullable()->constrained('departments')->onDelete('set null')->after('role');
            $table->foreignId('manager_id')->nullable()->constrained('users')->onDelete('set null')->after('department_id');
            
            // Remove old columns we don't need
            $table->dropColumn(['department', 'position', 'hire_date', 'annual_leave_balance', 'sick_leave_balance', 'is_active']);
            
            $table->index(['department_id', 'manager_id', 'role']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['manager_id']);
            $table->dropIndex(['department_id', 'manager_id', 'role']);
            $table->dropColumn(['department_id', 'manager_id']);
            
            // Restore old columns
            $table->string('department')->nullable();
            $table->string('position')->nullable();
            $table->date('hire_date')->nullable();
            $table->integer('annual_leave_balance')->default(25);
            $table->integer('sick_leave_balance')->default(10);
            $table->boolean('is_active')->default(true);
            
            $table->enum('role', ['employee', 'manager', 'admin'])->default('employee')->change();
        });
    }
};
