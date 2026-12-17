<?php

namespace Tests\Unit;

use App\Services\DeliveryCostSyncRequest;
use Basis\Nats\Message\Payload;
use InvalidArgumentException;
use Tests\TestCase;

class DeliveryCostSyncRequestTest extends TestCase
{
    public function test_rejects_invalid_json(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeliveryCostSyncRequest::fromJson('{invalid');
    }

    public function test_rejects_a_date_range_ending_before_it_starts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeliveryCostSyncRequest::fromJson(json_encode([
            'request_id' => '7f33e59a-f3b0-4cf7-9ef9-587102faa0d1',
            'source' => 'akurasi-erp',
            'requested_at' => '2026-12-17T10:00:00Z',
            'date_from' => '2026-12-17',
            'date_to' => '2026-12-01',
        ], JSON_THROW_ON_ERROR));
    }

    public function test_rejects_a_date_range_longer_than_31_days(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeliveryCostSyncRequest::fromJson(json_encode([
            'request_id' => '7f33e59a-f3b0-4cf7-9ef9-587102faa0d1',
            'source' => 'akurasi-erp',
            'requested_at' => '2026-12-17T10:00:00Z',
            'date_from' => '2026-11-01',
            'date_to' => '2026-12-17',
        ], JSON_THROW_ON_ERROR));
    }

    public function test_rejects_non_iso_requested_at(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeliveryCostSyncRequest::fromJson(json_encode([
            'request_id' => '7f33e59a-f3b0-4cf7-9ef9-587102faa0d1',
            'source' => 'akurasi-erp',
            'requested_at' => 'tomorrow',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-17',
        ], JSON_THROW_ON_ERROR));
    }

    public function test_rejects_non_string_delivery_order_numbers(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeliveryCostSyncRequest::fromJson(json_encode([
            'request_id' => '7f33e59a-f3b0-4cf7-9ef9-587102faa0d1',
            'source' => 'akurasi-erp',
            'requested_at' => '2026-12-17T10:00:00Z',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-17',
            'delivery_order_numbers' => [123],
        ], JSON_THROW_ON_ERROR));
    }

    public function test_uses_delivery_and_sales_order_lists_without_date_filter(): void
    {
        $request = DeliveryCostSyncRequest::fromJson(json_encode([
            'request_id' => '7f33e59a-f3b0-4cf7-9ef9-587102faa0d1',
            'source' => 'akurasi-erp',
            'requested_at' => '2026-12-17T10:00:00Z',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-17',
            'delivery_order_numbers' => [' DO-001 ', 'DO-001'],
            'sales_order_numbers' => ['SO-001'],
        ], JSON_THROW_ON_ERROR));

        $this->assertSame(['DO-001'], $request->deliveryOrderNumbers);
        $this->assertSame(['SO-001'], $request->salesOrderNumbers);
        $this->assertFalse($request->usesCompletedAtRange());
    }

    public function test_uses_completed_at_range_when_no_ids_requested(): void
    {
        $request = DeliveryCostSyncRequest::fromJson(json_encode([
            'request_id' => '7f33e59a-f3b0-4cf7-9ef9-587102faa0d1',
            'source' => 'akurasi-erp',
            'requested_at' => '2026-12-17T10:00:00Z',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-17',
        ], JSON_THROW_ON_ERROR));

        $this->assertTrue($request->usesCompletedAtRange());
    }

    public function test_parses_a_nats_payload_body(): void
    {
        $payload = new Payload(json_encode([
            'request_id' => '7f33e59a-f3b0-4cf7-9ef9-587102faa0d1',
            'source' => 'akurasi-erp',
            'requested_at' => '2026-12-17T10:00:00Z',
            'date_from' => '2026-12-17',
            'date_to' => '2026-12-17',
        ], JSON_THROW_ON_ERROR));

        $request = DeliveryCostSyncRequest::fromJson($payload->body);

        $this->assertSame('7f33e59a-f3b0-4cf7-9ef9-587102faa0d1', $request->requestId);
    }
}
