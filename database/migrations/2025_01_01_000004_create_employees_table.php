<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_number', 20)->unique();
            $table->string('name', 150);
            $table->string('nik', 20)->unique();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->enum('position', ['doctor', 'nurse', 'midwife', 'pharmacist', 'admin', 'general']);
            $table->string('department', 100)->nullable();
            $table->date('join_date');
            $table->enum('employment_type', ['permanent', 'contract', 'freelance'])->default('permanent');
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('position_allowance', 12, 2)->default(0);
            $table->decimal('bpjs_kes_employee_pct', 5, 2)->default(1.00);
            $table->decimal('bpjs_kes_employer_pct', 5, 2)->default(4.00);
            $table->decimal('bpjs_tk_jht_employee_pct', 5, 2)->default(2.00);
            $table->decimal('bpjs_tk_jht_employer_pct', 5, 2)->default(3.70);
            $table->decimal('bpjs_tk_jp_employee_pct', 5, 2)->default(1.00);
            $table->decimal('bpjs_tk_jp_employer_pct', 5, 2)->default(2.00);
            $table->string('bank_name', 50)->nullable();
            $table->string('bank_account_number', 30)->nullable();
            $table->string('bank_account_name', 100)->nullable();
            $table->string('npwp', 20)->nullable();
            $table->string('bpjs_kes_number', 25)->nullable();
            $table->string('bpjs_tk_number', 25)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['position', 'is_active']);
        });
    }
    public function down(): void { Schema::dropIfExists('employees'); }
};
