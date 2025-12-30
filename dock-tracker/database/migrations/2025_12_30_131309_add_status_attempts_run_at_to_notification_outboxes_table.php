<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_outboxes', function (Blueprint $table) {
            // добавим payload_json, если его нет
            if (!Schema::hasColumn('notification_outboxes', 'payload_json')) {
                $table->json('payload_json')->nullable();
            }

            if (!Schema::hasColumn('notification_outboxes', 'status')) {
                $table->string('status')->default('pending');
            }

            if (!Schema::hasColumn('notification_outboxes', 'attempts')) {
                $table->unsignedInteger('attempts')->default(0);
            }

            if (!Schema::hasColumn('notification_outboxes', 'run_at')) {
                $table->timestamp('run_at')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('notification_outboxes', function (Blueprint $table) {
            if (Schema::hasColumn('notification_outboxes', 'run_at')) {
                $table->dropIndex(['run_at']);
                $table->dropColumn('run_at');
            }
            if (Schema::hasColumn('notification_outboxes', 'attempts')) {
                $table->dropColumn('attempts');
            }
            if (Schema::hasColumn('notification_outboxes', 'status')) {
                $table->dropColumn('status');
            }
            if (Schema::hasColumn('notification_outboxes', 'payload_json')) {
                $table->dropColumn('payload_json');
            }
        });
    }
};
