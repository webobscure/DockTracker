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
    Schema::create('notification_outboxes', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id')->nullable(); // пока nullable
        $table->string('channel'); // email/telegram
        $table->string('event_type'); // eta_changed/...
        $table->json('payload_json');

        $table->string('status')->default('pending'); // pending/sent/failed
        $table->unsignedInteger('attempts')->default(0);
        $table->timestamp('run_at')->nullable()->index();

        $table->timestamps();
        $table->index(['status', 'channel']);
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_outboxes');
    }
};
