<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_shift_id')->constrained();
            $table->date('date');
            $table->dateTime('check_in')->nullable();
            $table->dateTime('check_out')->nullable();
            $table->integer('late_minutes')->default(0);
            $table->decimal('late_deduction', 10, 2)->default(0);
            $table->enum('attendance_status', ['present', 'absent', 'leave', 'sick', 'holiday'])->default('present');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'date']);
            $table->unique(['employee_id', 'date', 'work_shift_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('attendance_records'); }
};
