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
        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedTinyInteger('expected_lifetime_years')->nullable()->after('purchase_date');
            $table->date('retires_on')->nullable()->after('expected_lifetime_years')->index();
        });

        Schema::table('maintenances', function (Blueprint $table) {
            $table->string('type')->default('preventive')->after('technician_id')->index();
            $table->string('result')->nullable()->after('completed_at');
            $table->decimal('cost', 10, 2)->nullable()->after('result');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenances', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'result', 'cost']);
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->dropIndex(['retires_on']);
            $table->dropColumn(['expected_lifetime_years', 'retires_on']);
        });
    }
};
