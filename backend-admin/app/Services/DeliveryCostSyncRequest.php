<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

readonly class DeliveryCostSyncRequest
{
    private function __construct(
        public string $requestId,
        public string $source,
        public ?CarbonImmutable $requestedAt,
        public CarbonImmutable $dateFrom,
        public CarbonImmutable $dateTo,
        public array $deliveryOrderNumbers,
        public array $salesOrderNumbers,
    ) {}

    public static function fromJson(string $payload): self
    {
        try {
            $data = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new InvalidArgumentException('Payload sync NATS harus JSON valid.', 0, $exception);
        }

        if (! is_array($data)) {
            throw new InvalidArgumentException('Payload sync NATS harus berupa object JSON.');
        }

        $requestId = self::requiredString($data, 'request_id');
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $requestId)) {
            throw new InvalidArgumentException('request_id harus UUID valid.');
        }

        $dateFrom = self::date($data, 'date_from');
        $dateTo = self::date($data, 'date_to');
        if ($dateFrom->gt($dateTo)) {
            throw new InvalidArgumentException('date_from tidak boleh setelah date_to.');
        }
        if ($dateFrom->diffInDays($dateTo) > 30) {
            throw new InvalidArgumentException('Rentang tanggal maksimal 31 hari.');
        }

        return new self(
            $requestId,
            self::requiredString($data, 'source'),
            array_key_exists('requested_at', $data) ? self::timestamp($data, 'requested_at') : null,
            $dateFrom,
            $dateTo,
            self::stringList($data, 'delivery_order_numbers'),
            self::stringList($data, 'sales_order_numbers'),
        );
    }

    public function usesCompletedAtRange(): bool
    {
        return $this->deliveryOrderNumbers === [] && $this->salesOrderNumbers === [];
    }

    private static function requiredString(array $data, string $key): string
    {
        if (! isset($data[$key]) || ! is_string($data[$key])) {
            throw new InvalidArgumentException("{$key} wajib berupa string.");
        }

        $value = trim($data[$key]);
        if ($value === '') {
            throw new InvalidArgumentException("{$key} wajib diisi.");
        }

        return $value;
    }

    private static function timestamp(array $data, string $key): CarbonImmutable
    {
        $value = self::requiredString($data, $key);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $value)) {
            throw new InvalidArgumentException("{$key} harus timestamp ISO-8601 valid.");
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable $exception) {
            throw new InvalidArgumentException("{$key} harus timestamp ISO-8601 valid.", 0, $exception);
        }
    }

    private static function date(array $data, string $key): CarbonImmutable
    {
        $value = self::requiredString($data, $key);
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        if (! $date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException("{$key} harus tanggal Y-m-d valid.");
        }

        return $date;
    }

    private static function stringList(array $data, string $key): array
    {
        if (! array_key_exists($key, $data)) {
            return [];
        }
        if (! is_array($data[$key])) {
            throw new InvalidArgumentException("{$key} harus array.");
        }

        foreach ($data[$key] as $value) {
            if (! is_string($value)) {
                throw new InvalidArgumentException("{$key} harus berisi string.");
            }
        }

        $values = array_map(fn (string $value) => trim($value), $data[$key]);
        if (in_array('', $values, true)) {
            throw new InvalidArgumentException("{$key} tidak boleh berisi nilai kosong.");
        }

        return array_values(array_unique($values));
    }
}
