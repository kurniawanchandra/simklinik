<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('period_month')->unsigned();
            $table->year('period_year');
            $table->string('name', 100);
            $table->date('payment_date')->nullable();
            $table->enum('status', ['draft', 'processing', 'finalized', 'paid'])->default('draft');
            $table->decimal('total_gross', 14, 2)->default(0);
            $table->decimal('total_deduction', 14, 2)->default(0);
            $table->decimal('total_net', 14, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->timestamps();
            $table->unique(['period_month', 'period_year']);
            $table->index('status');
        });
    }
    public function down(): void { Schema::dropIfExists('payroll_periods'); }
};
