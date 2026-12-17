<?php

namespace Tests\Feature;

use Tests\TestCase;

class SyncDeliveryOrderCostsFromNatsCommandTest extends TestCase
{
    public function test_fails_without_a_request_subject_before_connecting_to_nats(): void
    {
        config(['services.nats.delivery_cost_sync_request_subject' => null]);

        $this->artisan('nats:delivery-cost-sync')
            ->expectsOutput('NATS_DELIVERY_COST_SYNC_REQUEST_SUBJECT belum dikonfigurasi.')
            ->assertExitCode(1);
    }

    public function test_requires_a_response_subject_before_connecting_to_nats(): void
    {
        config([
            'services.nats.delivery_cost_sync_request_subject' => 'production.delivery-order.cost.sync.request',
            'services.nats.delivery_cost_sync_response_subject' => null,
        ]);

        $this->artisan('nats:delivery-cost-sync')
            ->expectsOutput('NATS_DELIVERY_COST_SYNC_RESPONSE_SUBJECT belum dikonfigurasi.')
            ->assertExitCode(1);
    }
}
