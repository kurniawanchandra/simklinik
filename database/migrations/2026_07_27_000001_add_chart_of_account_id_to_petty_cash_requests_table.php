<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('petty_cash_requests', function (Blueprint $table) {
            $table->foreignId('chart_of_account_id')->nullable()->after('category')->constrained('chart_of_accounts')->nullOnDelete();
        });
    }

    public function down(): void {
        Schema::table('petty_cash_requests', function (Blueprint $table) {
            $table->dropForeign(['chart_of_account_id']);
            $table->dropColumn('chart_of_account_id');
        });
    }
};
