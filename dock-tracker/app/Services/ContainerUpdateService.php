<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\Container;
use App\Models\UpdateLog;
use App\Models\NotificationOutbox;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ContainerUpdateService
{
    /**
     * applyUpdate:
     * - idempotent: если нет реальных изменений — не пишет лог/аутбокс
     * - eta_raw: всегда обновляем, даже если eta не меняется
     * - delta_days: считаем для eta/etd
     */
    public function applyUpdate(array $payload, string $source = 'api', array $meta = []): array
    {
        $source = $source ?: 'api';

        // Нормализация
        $containerCode = trim($payload['container_code'] ?? '');
        if ($containerCode === '') {
            throw new \InvalidArgumentException('container_code is required');
        }

        $shipmentNumber = isset($payload['shipment_number']) ? trim($payload['shipment_number']) : null;

        $incoming = [
            'etd' => $this->toDateOrNull($payload['etd'] ?? null),
            'eta' => $this->toDateOrNull($payload['eta'] ?? null),
            'eta_raw' => isset($payload['eta_raw']) ? trim((string)$payload['eta_raw']) : null,
            'status' => isset($payload['status']) ? trim((string)$payload['status']) : null,
        ];

        return DB::transaction(function () use ($shipmentNumber, $containerCode, $incoming, $source, $meta) {

            // 1) Shipment (минимально: если shipment_number не пришел — создадим "UNASSIGNED")
            $shipment = $this->resolveShipment($shipmentNumber);

            // 2) Container: upsert по code
            $container = Container::where('code', $containerCode)->lockForUpdate()->first();
            if (!$container) {
                $container = new Container([
                    'shipment_id' => $shipment->id,
                    'code' => $containerCode,
                    'status' => 'planned',
                ]);
            } else {
                // если пришёл shipment_number и контейнер был привязан к другому — можно решать бизнес-правило
                // пока: если shipment отличается, перепривяжем к найденному shipment
                if ($container->shipment_id !== $shipment->id) {
                    $container->shipment_id = $shipment->id;
                }
            }

            $old = [
                'etd' => optional($container->etd)->toDateString(),
                'eta' => optional($container->eta)->toDateString(),
                'eta_raw' => $container->eta_raw,
                'status' => $container->status,
            ];

            // 3) Применение изменений
            $changes = [];

            // eta_raw — всегда пишем если пришло (даже если совпадает, но это не "изменение" для диффа)
            if ($incoming['eta_raw'] !== null) {
                $container->eta_raw = $incoming['eta_raw'];
            }

            // ETD/ETA/STATUS — считаем дифф
            $this->applyFieldWithDelta($container, $changes, 'etd', $old['etd'], $incoming['etd']);
            $this->applyFieldWithDelta($container, $changes, 'eta', $old['eta'], $incoming['eta']);

            if ($incoming['status'] !== null && $incoming['status'] !== '' && $incoming['status'] !== $old['status']) {
                $changes[] = [
                    'field' => 'status',
                    'old' => $old['status'],
                    'new' => $incoming['status'],
                ];
                $container->status = $incoming['status'];
            }

            // Если изменилось вообще что-то (кроме eta_raw) — логируем.
            $hasMeaningfulChanges = count($changes) > 0;

            // Даже если meaningful нет, но eta_raw обновился — сохраняем контейнер (чтобы не терять raw)
            $rawChanged = ($incoming['eta_raw'] !== null && $incoming['eta_raw'] !== $old['eta_raw']);

            if (!$hasMeaningfulChanges && !$rawChanged) {
                return [
                    'container_id' => $container->id,
                    'changed' => false,
                    'message' => 'No changes',
                ];
            }

            $container->last_source = $source;
            $container->last_synced_at = now();
            $container->save();

            // 4) UpdateLog (пишем только meaningful, чтобы история была чистой)
            if ($hasMeaningfulChanges) {
                $diff = [
                    'entity' => 'container',
                    'entityId' => $container->id,
                    'changes' => $changes,
                    'computed' => $this->computeFlags($changes),
                ];

                UpdateLog::create([
                    'entity_type' => 'container',
                    'entity_id' => $container->id,
                    'source' => $source,
                    'diff_json' => $diff,
                    'meta_json' => $meta ?: null,
                ]);

                // 5) Планируем уведомления в outbox
                $this->planNotifications($container, $diff);
            }

            return [
                'container_id' => $container->id,
                'changed' => true,
                'meaningful_changed' => $hasMeaningfulChanges,
                'raw_changed' => $rawChanged,
                'applied' => [
                    'shipment_id' => $container->shipment_id,
                    'code' => $container->code,
                    'etd' => optional($container->etd)->toDateString(),
                    'eta' => optional($container->eta)->toDateString(),
                    'status' => $container->status,
                    'eta_raw' => $container->eta_raw,
                ],
                'changes' => $changes,
            ];
        });
    }

    private function resolveShipment(?string $shipmentNumber): Shipment
    {
        $num = $shipmentNumber ?: 'UNASSIGNED';
        return Shipment::firstOrCreate(
            ['number' => $num],
            ['status' => 'draft']
        );
    }

    private function toDateOrNull($value): ?string
    {
        if ($value === null || $value === '') return null;
        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function applyFieldWithDelta(Container $container, array &$changes, string $field, ?string $old, ?string $new): void
    {
        if ($new === null) return; // если не прислали — не трогаем

        if ($old !== $new) {
            $delta = null;
            if ($old && $new) {
                $delta = Carbon::parse($old)->diffInDays(Carbon::parse($new), false);
            }
            $changes[] = [
                'field' => $field,
                'old' => $old,
                'new' => $new,
                'delta_days' => $delta,
            ];
            $container->{$field} = $new;
        }
    }

    private function computeFlags(array $changes): array
    {
        $critical = false;
        $reason = null;

        foreach ($changes as $ch) {
            if (($ch['field'] ?? null) === 'eta' && isset($ch['delta_days']) && $ch['delta_days'] !== null) {
                if (abs((int)$ch['delta_days']) >= 2) {
                    $critical = true;
                    $reason = 'eta_shift_ge_2_days';
                }
            }
        }

        return [
            'is_critical' => $critical,
            'reason' => $reason,
        ];
    }

    private function planNotifications(Container $container, array $diff): void
    {
        // На сегодня — максимально просто:
        // - если ETA сдвиг >= 2 дня -> кладём уведомление в outbox
        $critical = (bool)($diff['computed']['is_critical'] ?? false);
        if (!$critical) return;

        NotificationOutbox::create([
            'user_id' => null, // позже привяжем к manager_id
            'channel' => 'log',
            'event_type' => 'eta_changed',
            'payload_json' => [
                'container_id' => $container->id,
                'code' => $container->code,
                'diff' => $diff,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'run_at' => now(),
        ]);
    }
}

