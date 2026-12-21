<?php

namespace Tests\Unit;

use App\Services\DeliveryCostSyncRequest;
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

    public function test_rejects_a_date_range_longer_than_32_days(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeliveryCostSyncRequest::fromJson(json_encode([
            'request_id' => '7f33e59a-f3b0-4cf7-9ef9-587102faa0d1',
            'source' => 'akurasi-erp',
            'requested_at' => '2026-12-17T10:00:00Z',
            'date_from' => '2026-11-01',
            'date_to' => '2026-12-03',
        ], JSON_THROW_ON_ERROR));
    }

    public function test_accepts_a_32_day_date_range(): void
    {
        $request = DeliveryCostSyncRequest::fromJson(json_encode([
            'request_id' => '7f33e59a-f3b0-4cf7-9ef9-587102faa0d1',
            'source' => 'akurasi-erp',
            'date_from' => '2026-11-01',
            'date_to' => '2026-12-02',
        ], JSON_THROW_ON_ERROR));

        $this->assertSame('2026-12-02', $request->dateTo->toDateString());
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

    public function test_accepts_erp_payload_without_requested_at(): void
    {
        $request = DeliveryCostSyncRequest::fromJson(json_encode([
            'request_id' => '7f33e59a-f3b0-4cf7-9ef9-587102faa0d1',
            'source' => 'akurasi-erp-manual-test',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-17',
            'delivery_order_numbers' => ['AI-DO-263404'],
            'sales_order_numbers' => ['AI-PP-263175'],
        ], JSON_THROW_ON_ERROR));

        $this->assertNull($request->requestedAt);
    }

}
