<?php

namespace App\Console\Commands;

use App\Services\DeliveryCostSyncRequestService;
use Basis\Nats\Client;
use Basis\Nats\Configuration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SyncDeliveryOrderCostsFromNats extends Command
{
    protected $signature = 'nats:delivery-cost-sync';

    protected $description = 'Consume ERP delivery-cost sync requests from NATS.';

    public function handle(DeliveryCostSyncRequestService $sync): int
    {
        $subject = trim((string) config('services.nats.delivery_cost_sync_request_subject'));
        if ($subject === '') {
            $this->error('NATS_DELIVERY_COST_SYNC_REQUEST_SUBJECT belum dikonfigurasi.');

            return self::FAILURE;
        }

        try {
            $client = new Client($this->configuration());
            $client->subscribe($subject, function ($message) use ($sync) {
                try {
                    $queued = $sync->handle((string) $message->payload);
                    Log::info('NATS delivery-cost sync request processed.', ['queued' => $queued]);
                } catch (Throwable $exception) {
                    Log::warning('NATS delivery-cost sync request rejected.', [
                        'error' => $exception->getMessage(),
                    ]);
                }
            });

            $this->info("Listening for NATS delivery-cost sync requests on {$subject}.");
            while (true) {
                $client->process(1);
            }
        } catch (Throwable $exception) {
            $this->error("NATS delivery-cost sync stopped: {$exception->getMessage()}");
            Log::error('NATS delivery-cost sync stopped.', ['exception' => $exception]);

            return self::FAILURE;
        }
    }

    private function configuration(): Configuration
    {
        $url = (string) config('services.nats.url');
        $parts = parse_url($url);
        $host = $parts['host'] ?? null;
        if (! $host) {
            throw new RuntimeException('NATS_URL belum dikonfigurasi atau formatnya tidak valid.');
        }

        return new Configuration(
            host: $host,
            port: (int) ($parts['port'] ?? 4222),
            timeout: (float) config('services.nats.connect_timeout', 5),
        );
    }
}
