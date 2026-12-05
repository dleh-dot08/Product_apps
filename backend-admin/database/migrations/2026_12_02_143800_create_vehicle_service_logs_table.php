<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_service_logs', function (Blueprint $table) {
            $table->id();
            $table->date('recorded_date')->index();
            $table->unsignedBigInteger('external_vehicle_id')->nullable();
            $table->string('asset_number', 50)->nullable();
            $table->string('license_plate', 50)->index();
            $table->string('vehicle_name', 150)->nullable();
            $table->string('vehicle_type', 50)->nullable();
            $table->string('brand', 80)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('year', 20)->nullable();
            $table->string('company_name', 150)->nullable();
            $table->string('department', 150)->nullable();
            $table->string('status', 50)->default('Ready');
            $table->boolean('is_under_service')->default(false);
            $table->timestamps();

            $table->unique(['recorded_date', 'license_plate'], 'vsl_date_plate_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_service_logs');
    }
};
