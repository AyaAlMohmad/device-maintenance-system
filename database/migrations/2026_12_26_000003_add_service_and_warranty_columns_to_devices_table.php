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
            $table->date('in_service_date')->nullable()->after('purchase_date');
            $table->date('warranty_expires_on')->nullable()->index();
            $table->string('warranty_info')->nullable();
            $table->string('location')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropIndex(['warranty_expires_on']);
            $table->dropColumn(['in_service_date', 'warranty_expires_on', 'warranty_info', 'location']);
        });
    }
};
