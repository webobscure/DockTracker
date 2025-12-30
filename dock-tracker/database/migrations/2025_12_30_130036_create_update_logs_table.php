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
    Schema::create('update_logs', function (Blueprint $table) {
        $table->id();
        $table->string('entity_type'); // container/shipment/...
        $table->unsignedBigInteger('entity_id');
        $table->string('source'); // manual/import/api
        $table->json('diff_json');
        $table->json('meta_json')->nullable();
        $table->timestamp('created_at')->useCurrent();

        $table->index(['entity_type', 'entity_id']);
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('update_logs');
    }
};
