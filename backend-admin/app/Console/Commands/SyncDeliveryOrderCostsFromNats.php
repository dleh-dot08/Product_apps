<?php

namespace App\Console\Commands;

use App\Services\DeliveryCostSyncRequestService;
use App\Services\NatsPublisher;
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

    public function handle(DeliveryCostSyncRequestService $sync, NatsPublisher $publisher): int
    {
        $subject = trim((string) config('services.nats.delivery_cost_sync_request_subject'));
        if ($subject === '') {
            $this->error('NATS_DELIVERY_COST_SYNC_REQUEST_SUBJECT belum dikonfigurasi.');

            return self::FAILURE;
        }

        try {
            $client = new Client($this->configuration());
            $client->subscribe($subject, function ($message) use ($sync, $publisher) {
                try {
                    $result = $sync->handle((string) $message->payload);
                    $request = json_decode((string) $message->payload, true, 512, JSON_THROW_ON_ERROR);
                    $publisher->publish($this->responseSubject(), json_encode([
                        'request_id' => $request['request_id'],
                        'source' => 'driver-app',
                        'status' => 'completed',
                        ...$result,
                        'finished_at' => now()->toIso8601String(),
                    ], JSON_THROW_ON_ERROR));
                    Log::info('NATS delivery-cost sync request processed.', [
                        'request_id' => $request['request_id'],
                        ...$result,
                    ]);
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

    private function responseSubject(): string
    {
        $subject = trim((string) config('services.nats.delivery_cost_sync_response_subject'));
        if ($subject === '') {
            throw new RuntimeException('NATS_DELIVERY_COST_SYNC_RESPONSE_SUBJECT belum dikonfigurasi.');
        }

        return $subject;
    }
}
