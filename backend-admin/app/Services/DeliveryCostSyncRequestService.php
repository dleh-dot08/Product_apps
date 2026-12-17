<?php

namespace App\Services;

use App\Models\DeliveryAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

class DeliveryCostSyncRequestService
{
    public function __construct(private DeliveryOrderOutboxService $outbox) {}

    public function handle(string $payload): int
    {
        $request = DeliveryCostSyncRequest::fromJson($payload);
        $queued = 0;

        $this->deliveriesFor($request)->each(function (DeliveryAssignment $delivery) use ($request, &$queued) {
            try {
                $this->outbox->enqueueSync($delivery, $request->requestId);
                $queued++;
            } catch (Throwable $exception) {
                Log::warning('NATS delivery-cost sync delivery skipped.', [
                    'delivery_order_id' => $delivery->id,
                    'request_id' => $request->requestId,
                    'exception' => $exception,
                ]);
            }
        });

        return $queued;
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
