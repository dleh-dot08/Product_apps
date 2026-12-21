<?php

namespace Tests\Unit;

use App\Models\DeliveryAssignment;
use App\Models\Expedition;
use App\Services\LogisticsReportService;
use App\Models\NatsOutboxEvent;
use App\Services\DeliveryCostSyncRequestService;
use App\Services\DeliveryOrderOutboxService;
use App\Services\NatsPublisher;
use Illuminate\Database\Schema\Blueprint;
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
            $table->string('driver_id')->nullable();
            $table->string('vehicle_id')->nullable();
            $table->string('do_easy')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('full_name');
        });
        Schema::create('vehicles', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('plate_number');
            $table->string('name');
        });
        Schema::create('expeditions', function (Blueprint $table) {
            $table->id();
            $table->string('do_easy')->nullable();
            $table->string('reference_number')->nullable();
            $table->string('expedition_number')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('vendor_name')->nullable();
            $table->string('service_type')->nullable();
            $table->date('shipping_date')->nullable();
            $table->date('estimated_arrival_date')->nullable();
            $table->timestamp('actual_arrival_date')->nullable();
            $table->decimal('cost_amount', 14, 2)->default(0);
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_selects_completed_deliveries_inclusive_of_date_boundaries(): void
    {
        $this->delivery('1', 'SO-001', 'DO-001', '2026-12-01 00:00:00');
        $this->delivery('2', 'SO-002', 'DO-002', '2026-12-17 23:59:59');
        $this->delivery('3', 'SO-003', 'DO-003', '2026-11-30 23:59:59');

        $publisher = new RecordingPublisher;
        $queued = (new DeliveryCostSyncRequestService(new RecordingOutbox, $publisher, $this->report()))->handle($this->payload());

        $this->assertSame(2, $queued['published_count']);
        $this->assertCount(2, $publisher->published);
    }

    public function test_ids_bypass_dates_and_do_so_matches_queue_once(): void
    {
        $this->delivery('1', 'SO-001', 'DO-001', '2025-01-01 12:00:00');
        $this->delivery('2', 'SO-002', 'DO-002', '2026-12-10 12:00:00');

        $publisher = new RecordingPublisher;
        $queued = (new DeliveryCostSyncRequestService(new RecordingOutbox, $publisher, $this->report()))->handle($this->payload([
            'delivery_order_numbers' => ['DO-001'],
            'sales_order_numbers' => ['SO-001'],
        ]));

        $this->assertSame(1, $queued['published_count']);
        $this->assertCount(1, $publisher->published);
    }

    public function test_continues_when_one_delivery_cannot_be_queued(): void
    {
        $this->delivery('1', 'SO-001', 'DO-001', '2026-12-10 12:00:00');
        $this->delivery('2', 'SO-002', 'DO-002', '2026-12-11 12:00:00');
        $publisher = new RecordingPublisher;
        $queued = (new DeliveryCostSyncRequestService(new RecordingOutbox, $publisher, $this->report()))->handle($this->payload());

        $this->assertSame(2, $queued['published_count']);
        $this->assertCount(2, $publisher->published);
    }

    public function test_publishes_an_expedition_when_delivery_assignment_is_not_synced(): void
    {
        Schema::getConnection()->table('expeditions')->insert([
            'do_easy' => 'AI-DO-263404',
            'reference_number' => 'AI-PP-263175',
            'expedition_number' => 'EXP-20261217-010',
            'tracking_number' => '274890',
            'vendor_name' => 'EXPRESS JAYA GROUP',
            'service_type' => 'Cargo Laut',
            'cost_amount' => 5219998,
            'status' => 'delivered',
            'created_at' => '2026-12-17 10:39:21',
            'updated_at' => '2026-12-17 10:39:21',
        ]);

        $publisher = new RecordingPublisher;
        $report = \Mockery::mock(LogisticsReportService::class);
        $report->shouldReceive('getLogisticsReport')->once()->andReturn([
            'rows' => collect([[
                'ref_no' => 'AI-PP-263175',
                'item_value' => 7500000,
                'internal_cost' => 10000,
                'expedition_cost' => 5219998,
                'packaging_cost' => 15000,
                'total_logistics_cost' => 5244998,
                'status' => 'Terkirim',
            ]]),
        ]);
        $result = (new DeliveryCostSyncRequestService(new RecordingOutbox, $publisher, $report))->handle($this->payload([
            'delivery_order_numbers' => ['AI-DO-263404'],
        ]));

        $this->assertSame(1, $result['published_count']);
        $this->assertSame([], $result['not_found_delivery_order_numbers']);
        $payload = json_decode($publisher->published[0]['payload'], true);
        $this->assertSame('AI-DO-263404', $payload['data']['no_do']);
        $this->assertSame('AI-PP-263175', $payload['data']['so_number']);
        $this->assertSame(7500000, $payload['data']['item_value']);
        $this->assertSame(10000, $payload['data']['internal_cost']);
        $this->assertEquals(5219998.0, $payload['data']['expedition_cost']);
        $this->assertSame(15000, $payload['data']['packaging_cost']);
        $this->assertSame(5244998, $payload['data']['total_logistics_cost']);
        $this->assertSame('7f33e59a-f3b0-4cf7-9ef9-587102faa0d1', $payload['request_id']);
        $this->assertSame('expedition', $payload['data']['delivery_method']);
        $this->assertSame('EXP-20261217-010', $payload['data']['expeditions'][0]['expedition_number']);
        $this->assertSame('274890', $payload['data']['expeditions'][0]['tracking_number']);
    }

    public function test_publishes_each_unique_do_found_by_do_or_so(): void
    {
        foreach (['AI-DO-1', 'AI-DO-2'] as $do) {
            Schema::getConnection()->table('expeditions')->insert([
                'do_easy' => $do, 'reference_number' => 'SO-1', 'cost_amount' => 100,
                'status' => 'delivered', 'created_at' => '2026-12-17 10:00:00', 'updated_at' => '2026-12-17 10:00:00',
            ]);
        }
        $publisher = new RecordingPublisher;
        $report = \Mockery::mock(LogisticsReportService::class);
        $report->shouldReceive('getLogisticsReport')->twice()->andReturn(['rows' => collect([[
            'ref_no' => 'SO-1', 'item_value' => 0, 'internal_cost' => 0, 'expedition_cost' => 200,
            'packaging_cost' => 0, 'total_logistics_cost' => 200, 'status' => 'Terkirim',
        ]])]);

        $payload = $this->payload([
            'delivery_order_numbers' => ['AI-DO-1'],
            'sales_order_numbers' => ['SO-1'],
        ]);
        $payload = json_encode(array_diff_key(json_decode($payload, true), ['requested_at' => true]), JSON_THROW_ON_ERROR);
        $result = (new DeliveryCostSyncRequestService(new RecordingOutbox, $publisher, $report))->handle($payload);

        $this->assertSame(2, $result['published_count']);
        $this->assertSame([], $result['not_found_delivery_order_numbers']);
        $this->assertCount(2, $publisher->published);
    }

    public function test_uses_report_costs_for_a_delivery_assignment_matched_by_so(): void
    {
        $this->delivery('1', 'SO-1', 'DO-1', '2026-12-10 12:00:00');
        $publisher = new RecordingPublisher;
        $report = \Mockery::mock(LogisticsReportService::class);
        $report->shouldReceive('getLogisticsReport')->once()->andReturn(['rows' => collect([[
            'ref_no' => 'SO-1', 'item_value' => 500, 'internal_cost' => 20, 'expedition_cost' => 30,
            'packaging_cost' => 40, 'total_logistics_cost' => 90, 'status' => 'Terkirim',
        ]])]);

        (new DeliveryCostSyncRequestService(new RecordingOutbox, $publisher, $report))->handle($this->payload([
            'sales_order_numbers' => ['SO-1'],
        ]));

        $payload = json_decode($publisher->published[0]['payload'], true);
        $this->assertSame(500, $payload['data']['item_value']);
        $this->assertSame(20, $payload['data']['internal_cost']);
        $this->assertSame(30, $payload['data']['expedition_cost']);
        $this->assertSame(40, $payload['data']['packaging_cost']);
        $this->assertSame(90, $payload['data']['total_logistics_cost']);
        $this->assertSame('7f33e59a-f3b0-4cf7-9ef9-587102faa0d1', $payload['request_id']);
        $this->assertSame('Agus', $payload['data']['driver']);
        $this->assertSame('B 1234 ABC', $payload['data']['vehicle_plate']);
        $this->assertSame('Mitsubishi Fuso', $payload['data']['vehicle_name']);
        $this->assertSame('internal', $payload['data']['delivery_method']);
        $this->assertSame([], $payload['data']['expeditions']);
    }

    private function delivery(string $id, string $soNumber, string $doNumber, string $completedAt): void
    {
        $salesOrderId = "sales-{$id}";
        $driverId = "driver-{$id}";
        $vehicleId = "vehicle-{$id}";
        Schema::getConnection()->table('sales_orders')->insert([
            'id' => $salesOrderId,
            'so_number' => $soNumber,
        ]);
        Schema::getConnection()->table('delivery_assignments')->insert([
            'id' => $id,
            'sales_order_id' => $salesOrderId,
            'driver_id' => $driverId,
            'vehicle_id' => $vehicleId,
            'do_easy' => $doNumber,
            'completed_at' => $completedAt,
            'created_at' => $completedAt,
            'updated_at' => $completedAt,
        ]);
        Schema::getConnection()->table('users')->insert(['id' => $driverId, 'full_name' => $id === '1' ? 'Agus' : 'Budi']);
        Schema::getConnection()->table('vehicles')->insert([
            'id' => $vehicleId,
            'plate_number' => $id === '1' ? 'B 1234 ABC' : 'B 5678 DEF',
            'name' => $id === '1' ? 'Mitsubishi Fuso' : 'Isuzu Elf',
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

    private function report(): LogisticsReportService
    {
        $report = \Mockery::mock(LogisticsReportService::class);
        $report->shouldReceive('getLogisticsReport')->zeroOrMoreTimes()->andReturn(['rows' => collect([
            ['ref_no' => 'SO-001', 'item_value' => 0, 'internal_cost' => 0, 'expedition_cost' => 0, 'packaging_cost' => 0, 'total_logistics_cost' => 0, 'status' => 'Terkirim'],
            ['ref_no' => 'SO-002', 'item_value' => 0, 'internal_cost' => 0, 'expedition_cost' => 0, 'packaging_cost' => 0, 'total_logistics_cost' => 0, 'status' => 'Terkirim'],
        ])]);

        return $report;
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
