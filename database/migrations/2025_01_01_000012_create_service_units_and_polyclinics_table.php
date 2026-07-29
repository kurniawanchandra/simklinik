<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('service_units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->decimal('jasmed_doctor_pct', 5, 2)->default(0.00);
            $table->decimal('jasmed_nurse_pct', 5, 2)->default(0.00);
            $table->decimal('operational_pct', 5, 2)->default(100.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('polyclinics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_unit_id')->constrained('service_units')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Add foreign keys / fields to revenues table if needed
        Schema::table('revenues', function (Blueprint $table) {
            $table->foreignId('service_unit_id')->nullable()->after('unit')->constrained('service_units')->nullOnDelete();
            $table->foreignId('polyclinic_id')->nullable()->after('poly_name')->constrained('polyclinics')->nullOnDelete();
        });
    }

    public function down(): void {
        Schema::table('revenues', function (Blueprint $table) {
            $table->dropForeign(['service_unit_id']);
            $table->dropForeign(['polyclinic_id']);
            $table->dropColumn(['service_unit_id', 'polyclinic_id']);
        });
        Schema::dropIfExists('polyclinics');
        Schema::dropIfExists('service_units');
    }
};
