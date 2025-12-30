<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\NotificationOutbox;
use Illuminate\Support\Facades\Log;

class OutboxSend extends Command
{
    protected $signature = 'outbox:send {--limit=50}';
    protected $description = 'Send pending notifications from outbox (now: log only)';

    public function handle(): int
    {
        $limit = (int)$this->option('limit');

        $items = NotificationOutbox::where('status', 'pending')
            ->where(function ($q) {
                $q->whereNull('run_at')->orWhere('run_at', '<=', now());
            })
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($items as $item) {
            try {
                // пока просто лог
                Log::info('OUTBOX_SEND', [
                    'id' => $item->id,
                    'channel' => $item->channel,
                    'event_type' => $item->event_type,
                    'payload' => $item->payload_json,
                ]);

                $item->status = 'sent';
                $item->attempts += 1;
                $item->save();
            } catch (\Throwable $e) {
                $item->status = 'failed';
                $item->attempts += 1;
                $item->save();

                Log::error('OUTBOX_FAILED', [
                    'id' => $item->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Processed: {$items->count()}");
        return self::SUCCESS;
    }
}
