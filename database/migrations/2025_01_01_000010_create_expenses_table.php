<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date');
            $table->string('reference_number', 30)->unique();
            $table->enum('expense_category', ['medicine', 'bmhp', 'operational', 'maintenance', 'salary', 'other']);
            $table->string('vendor_name', 150)->nullable();
            $table->text('description');
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['cash', 'transfer', 'petty_cash']);
            $table->string('receipt_number', 50)->nullable();
            $table->foreignId('chart_of_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['transaction_date', 'status']);
            $table->index('expense_category');
        });
    }
    public function down(): void { Schema::dropIfExists('expenses'); }
};
