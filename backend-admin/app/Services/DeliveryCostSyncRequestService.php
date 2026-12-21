<?php

namespace App\Services;

use App\Models\DeliveryAssignment;
use App\Models\Expedition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Throwable;

class DeliveryCostSyncRequestService
{
    public function __construct(
        private DeliveryOrderOutboxService $outbox,
        private NatsPublisher $publisher,
        private ?LogisticsReportService $logisticsReport = null,
    ) {}

    public function handle(string $payload): array
    {
        $request = DeliveryCostSyncRequest::fromJson($payload);
        $published = 0;
        $notFound = [];

        $deliveries = $this->deliveriesFor($request)->get();
        if ($request->deliveryOrderNumbers !== [] || $request->salesOrderNumbers !== []) {
            $found = $deliveries->pluck('do_easy')->filter()->all();
            $expeditions = Expedition::query()
                ->where(function (Builder $query) use ($request, $found) {
                    if ($request->deliveryOrderNumbers !== []) {
                        $query->whereIn('do_easy', array_values(array_diff($request->deliveryOrderNumbers, $found)));
                    }
                    if ($request->salesOrderNumbers !== []) {
                        $method = $request->deliveryOrderNumbers === [] ? 'whereIn' : 'orWhereIn';
                        $query->{$method}('reference_number', $request->salesOrderNumbers);
                    }
                })
                ->get()
                ->filter(fn (Expedition $expedition) => $expedition->do_easy)
                ->unique('do_easy')
                ->keyBy('do_easy');

            foreach ($expeditions as $expedition) {
                $this->publishExpedition($expedition, $request);
                $published++;
            }

            $notFound = array_values(array_diff($request->deliveryOrderNumbers, array_merge($found, $expeditions->keys()->all())));
        }

        $deliveries->each(function (DeliveryAssignment $delivery) use ($request, &$published) {
            try {
                $this->publishDelivery($delivery, $request);
                $published++;
            } catch (Throwable $exception) {
                Log::warning('NATS delivery-cost sync delivery skipped.', [
                    'delivery_order_id' => $delivery->id,
                    'request_id' => $request->requestId,
                    'exception' => $exception,
                ]);
            }
        });

        return ['published_count' => $published, 'not_found_delivery_order_numbers' => $notFound];
    }

    private function publishExpedition(Expedition $expedition, DeliveryCostSyncRequest $request): void
    {
        $row = $this->reportRow($expedition->reference_number, $request);
        $updatedAt = $expedition->updated_at->utc()->toIso8601String();
        $payload = [
            'event_id' => "delivery-cost:{$expedition->do_easy}:{$updatedAt}",
            'event' => 'delivery_order.cost.updated',
            'version' => 1,
            'source' => 'driver-app',
            'request_id' => $request->requestId,
            'occurred_at' => $updatedAt,
            'data' => [
                'no_do' => $expedition->do_easy,
                'delivery_order_id' => (string) $expedition->id,
                'so_number' => $expedition->reference_number,
                'status' => ($row['status'] ?? '') === 'Terkirim' ? 'completed' : ($row['status'] ?? $expedition->status),
                'item_value' => (float) ($row['item_value'] ?? 0),
                'internal_cost' => (float) ($row['internal_cost'] ?? 0),
                'expedition_cost' => (float) ($row['expedition_cost'] ?? $expedition->cost_amount),
                'packaging_cost' => (float) ($row['packaging_cost'] ?? 0),
                'total_logistics_cost' => (float) ($row['total_logistics_cost'] ?? $expedition->cost_amount),
                'currency' => 'IDR',
                'driver' => null,
                'vehicle_plate' => null,
                'vehicle_name' => null,
            ],
        ];

        $this->publisher->publish((string) config('services.nats.production_subject'), json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function publishDelivery(DeliveryAssignment $delivery, DeliveryCostSyncRequest $request): void
    {
        $delivery->loadMissing(['salesOrder', 'driver', 'vehicle']);
        $row = $this->reportRow($delivery->salesOrder?->so_number, $request);
        $updatedAt = $delivery->updated_at->utc()->toIso8601String();
        $payload = [
            'event_id' => "delivery-cost:{$delivery->do_easy}:{$updatedAt}",
            'event' => 'delivery_order.cost.updated',
            'version' => 1,
            'source' => 'driver-app',
            'request_id' => $request->requestId,
            'occurred_at' => $updatedAt,
            'data' => [
                'no_do' => $delivery->do_easy,
                'delivery_order_id' => (string) $delivery->id,
                'so_number' => $delivery->salesOrder?->so_number,
                'status' => ($row['status'] ?? '') === 'Terkirim' ? 'completed' : ($row['status'] ?? $delivery->status),
                'item_value' => (float) ($row['item_value'] ?? 0),
                'internal_cost' => (float) ($row['internal_cost'] ?? 0),
                'expedition_cost' => (float) ($row['expedition_cost'] ?? 0),
                'packaging_cost' => (float) ($row['packaging_cost'] ?? 0),
                'total_logistics_cost' => (float) ($row['total_logistics_cost'] ?? 0),
                'currency' => 'IDR',
                'driver' => $delivery->driver?->full_name,
                'vehicle_plate' => $delivery->vehicle?->plate_number,
                'vehicle_name' => $delivery->vehicle?->name,
            ],
        ];

        $this->publisher->publish((string) config('services.nats.production_subject'), json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function reportRow(?string $referenceNumber, DeliveryCostSyncRequest $request): array
    {
        if (! $referenceNumber) {
            return [];
        }

        $report = ($this->logisticsReport ?? app(LogisticsReportService::class))->getLogisticsReport([
            'start_date' => Carbon::instance($request->dateFrom),
            'end_date' => Carbon::instance($request->dateTo),
        ]);

        return collect($report['rows'] ?? [])->firstWhere('ref_no', $referenceNumber) ?? [];
    }

    private function deliveriesFor(DeliveryCostSyncRequest $request): Builder
    {
        $query = DeliveryAssignment::query();

        if ($request->usesCompletedAtRange()) {
            return $query->whereBetween('completed_at', [
                $request->dateFrom->startOfDay(),
                $request->dateTo->endOfDay(),
            ]);
        }

        return $query->where(function (Builder $query) use ($request) {
            if ($request->deliveryOrderNumbers !== []) {
                $query->whereIn('do_easy', $request->deliveryOrderNumbers);
            }
            if ($request->salesOrderNumbers !== []) {
                $method = $request->deliveryOrderNumbers === [] ? 'whereHas' : 'orWhereHas';
                $query->{$method}('salesOrder', fn (Builder $salesOrders) => $salesOrders->whereIn('so_number', $request->salesOrderNumbers));
            }
        });
    }
}
