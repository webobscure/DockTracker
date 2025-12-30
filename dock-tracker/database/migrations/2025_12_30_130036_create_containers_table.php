<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('containers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shipment_id');
            $table->index('shipment_id');
            $table->string('code')->unique();
            $table->string('type')->nullable();

            $table->date('etd')->nullable();
            $table->date('eta')->nullable();
            $table->string('eta_raw')->nullable();

            $table->string('status')->default('planned');
            $table->string('last_source')->nullable();
            $table->timestamp('last_synced_at')->nullable();

            $table->timestamps();
            $table->index(['shipment_id', 'status']);
            $table->index(['eta']);
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('containers');
    }
};
