<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('revenues', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date');
            $table->string('reference_number', 30)->unique();
            $table->enum('unit', ['outpatient', 'inpatient', 'pharmacy']);
            $table->string('poly_name', 100)->nullable();
            $table->enum('payment_method', ['cash', 'transfer', 'qris', 'bpjs', 'insurance']);
            $table->string('patient_name', 150)->nullable();
            $table->string('patient_number', 30)->nullable();
            $table->text('service_description');
            $table->decimal('total_amount', 12, 2);
            $table->decimal('jasmed_doctor', 12, 2)->default(0);
            $table->decimal('jasmed_nurse', 12, 2)->default(0);
            $table->decimal('operational_revenue', 12, 2)->default(0);
            $table->string('insurance_claim_number', 50)->nullable();
            $table->date('insurance_claim_date')->nullable();
            $table->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['transaction_date', 'status']);
            $table->index(['unit', 'payment_method']);
        });
    }
    public function down(): void { Schema::dropIfExists('revenues'); }
};
