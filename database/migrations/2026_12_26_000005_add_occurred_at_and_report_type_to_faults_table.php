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
        Schema::table('faults', function (Blueprint $table) {
            $table->timestamp('occurred_at')->nullable()->after('description');
            $table->string('report_type')->default('breakdown')->after('fault_type_id')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('faults', function (Blueprint $table) {
            $table->dropIndex(['report_type']);
            $table->dropColumn(['occurred_at', 'report_type']);
        });
    }
};
