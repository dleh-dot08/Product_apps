<?php

namespace Tests\Unit;

use App\Models\DeliveryAssignment;
use App\Models\NatsOutboxEvent;
use App\Services\DeliveryCostSyncRequestService;
use App\Services\DeliveryOrderOutboxService;
use App\Services\NatsPublisher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DeliveryCostSyncRequestServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('sales_orders', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('so_number');
        });
        Schema::create('delivery_assignments', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('sales_order_id');
            $table->string('do_easy')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function test_selects_completed_deliveries_inclusive_of_date_boundaries(): void
    {
        $this->delivery('1', 'SO-001', 'DO-001', '2026-12-01 00:00:00');
        $this->delivery('2', 'SO-002', 'DO-002', '2026-12-17 23:59:59');
        $this->delivery('3', 'SO-003', 'DO-003', '2026-11-30 23:59:59');

        $outbox = new RecordingOutbox;
        $queued = (new DeliveryCostSyncRequestService($outbox, new RecordingPublisher))->handle($this->payload());

        $this->assertSame(2, $queued['published_count']);
        $this->assertSame(['1', '2'], $outbox->deliveryIds);
    }

    public function test_ids_bypass_dates_and_do_so_matches_queue_once(): void
    {
        $this->delivery('1', 'SO-001', 'DO-001', '2025-01-01 12:00:00');
        $this->delivery('2', 'SO-002', 'DO-002', '2026-12-10 12:00:00');

        $outbox = new RecordingOutbox;
        $queued = (new DeliveryCostSyncRequestService($outbox, new RecordingPublisher))->handle($this->payload([
            'delivery_order_numbers' => ['DO-001'],
            'sales_order_numbers' => ['SO-001'],
        ]));

        $this->assertSame(1, $queued['published_count']);
        $this->assertSame(['1'], $outbox->deliveryIds);
        $this->assertSame(['7f33e59a-f3b0-4cf7-9ef9-587102faa0d1'], $outbox->requestIds);
    }

    public function test_continues_when_one_delivery_cannot_be_queued(): void
    {
        $this->delivery('1', 'SO-001', 'DO-001', '2026-12-10 12:00:00');
        $this->delivery('2', 'SO-002', 'DO-002', '2026-12-11 12:00:00');
        Log::spy();

        $outbox = new RecordingOutbox(['1']);
        $queued = (new DeliveryCostSyncRequestService($outbox, new RecordingPublisher))->handle($this->payload());

        $this->assertSame(1, $queued['published_count']);
        $this->assertSame(['2'], $outbox->deliveryIds);
        Log::shouldHaveReceived('warning')->once();
    }

    private function delivery(string $id, string $soNumber, string $doNumber, string $completedAt): void
    {
        $salesOrderId = "sales-{$id}";
        Schema::getConnection()->table('sales_orders')->insert([
            'id' => $salesOrderId,
            'so_number' => $soNumber,
        ]);
        Schema::getConnection()->table('delivery_assignments')->insert([
            'id' => $id,
            'sales_order_id' => $salesOrderId,
            'do_easy' => $doNumber,
            'completed_at' => $completedAt,
            'created_at' => $completedAt,
            'updated_at' => $completedAt,
        ]);
    }

    private function payload(array $extra = []): string
    {
        return json_encode(array_merge([
            'request_id' => '7f33e59a-f3b0-4cf7-9ef9-587102faa0d1',
            'source' => 'akurasi-erp',
            'requested_at' => '2026-12-17T10:00:00Z',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-17',
        ], $extra), JSON_THROW_ON_ERROR);
    }
}

class RecordingOutbox extends DeliveryOrderOutboxService
{
    public array $deliveryIds = [];

    public array $requestIds = [];

    public function __construct(private array $failedDeliveryIds = []) {}

    public function enqueueSync(DeliveryAssignment $delivery, string $requestId, bool $dispatch = true): NatsOutboxEvent
    {
        if (in_array($delivery->id, $this->failedDeliveryIds, true)) {
            throw new \RuntimeException('Outbox unavailable.');
        }

        $this->deliveryIds[] = $delivery->id;
        $this->requestIds[] = $requestId;

        $event = new NatsOutboxEvent;
        $event->subject = 'production.delivery-order.cost';
        $event->payload = ['request_id' => $requestId];

        return $event;
    }
}

class RecordingPublisher extends NatsPublisher
{
    public array $published = [];

    public function publish(string $subject, string $payload): void
    {
        $this->published[] = compact('subject', 'payload');
    }
}
