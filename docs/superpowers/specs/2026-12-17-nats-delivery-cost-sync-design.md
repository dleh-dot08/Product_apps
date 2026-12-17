# NATS Delivery Cost Sync Relay Design

## Intent

ERP `akurasi-erp` needs delivery-cost snapshots on demand through NATS. Backend consumes sync requests and emits existing delivery-cost events, one event per matched Delivery Order.

## Goals

- Consume `production.delivery-order.cost.sync.request`.
- Validate request ID, source, timestamp, ISO date range, and optional DO/SO lists.
- Select Delivery Assignments by `completed_at` when no DO or SO list exists.
- When either list exists, select matching DO/SO without applying date limits.
- Reuse existing `DeliveryOrderCostService::resolve()` calculation.
- Emit response events to existing `production.delivery-order.cost` through existing outbox and queued publisher.
- Include request `request_id` in each response event for ERP correlation.
- Deduplicate a Delivery Order selected through both DO and SO lists.

## Non-Goals

- Change existing HTTP publish/recalculate endpoints.
- Change cost calculation queries, fields, or business rules.
- Replace existing raw-TCP `NatsPublisher`.
- Add historical replay, persistence, or deduplication across separate ERP requests.
- Publish a response for unmatched requested DO/SO values.

## Constraints

- PHP 8.2 and Laravel 12.
- Add only `basis-company/nats:^1.2`; it supports PHP >=8.1.
- Invalid payloads log `request_id` when readable, then skip without stopping subscriber.
- A valid request with no matched delivery orders emits no events and logs result.
- Existing NATS response subject remains `NATS_PRODUCTION_SUBJECT` / `production.delivery-order.cost`.
- Relay runs as a supervised long-running Artisan command.

## Approaches

1. Raw TCP subscriber beside `NatsPublisher`: no dependency, but duplicates protocol parsing, reconnect, and subscription lifecycle.
2. `basis-company/nats` client subscriber: adds one PHP dependency, provides subscription and reconnect handling. Selected.
3. HTTP webhook relay: does not consume required NATS subject.

## Architecture

Add NATS request-subject configuration and an Artisan command. Command creates a `Basis\Nats\Client`, subscribes to configured request subject, and sends each payload to a focused sync service.

Sync service parses and validates JSON, builds one DeliveryAssignment query, and passes each distinct assignment to a small outbox method. That method reuses existing cost resolver, creates same outbox event shape used today plus `request_id`, then dispatches existing `PublishNatsOutboxEvent`. Existing queue job and `NatsPublisher` publish response unchanged to configured production subject.

## Request Contract

```json
{
  "request_id": "uuid",
  "source": "akurasi-erp",
  "requested_at": "2026-12-17T10:00:00Z",
  "date_from": "2026-12-01",
  "date_to": "2026-12-17",
  "delivery_order_numbers": ["DO-001", "DO-002"],
  "sales_order_numbers": ["SO-001"]
}
```

- `request_id`, `source`, `requested_at`, `date_from`, and `date_to` required.
- `request_id` must be UUID.
- `requested_at` must be ISO-8601 timestamp.
- Dates must be `Y-m-d`; `date_from` must not be after `date_to`.
- DO/SO lists optional arrays of non-empty strings.
- Both lists empty: select `completed_at` inclusively from start of `date_from` through end of `date_to`.
- Either list non-empty: select only matching `DeliveryAssignment.do_easy` and/or related `SalesOrder.so_number`; ignore date range.

## Response Contract

Each selected Delivery Order creates one queued event on `production.delivery-order.cost`.

```json
{
  "event_id": "uuid",
  "event": "delivery_order.cost.updated",
  "version": 1,
  "source": "driver-app",
  "request_id": "request UUID",
  "occurred_at": "2026-12-17T10:05:00Z",
  "data": {
    "no_do": "DO-001",
    "delivery_order_id": "123",
    "so_number": "SO-001",
    "status": "completed",
    "item_value": 0,
    "internal_cost": 10000,
    "expedition_cost": 40000,
    "packaging_cost": 15000,
    "total_logistics_cost": 65000,
    "currency": "IDR"
  }
}
```

`event_id` remains newly generated UUID, matching current outbox behavior. `source` continues `config('app.name', 'product-apps')`; deployment must set application name to `driver-app` if exact response value is required.

## Operational Notes

Deploy a process supervisor entry for `php artisan nats:delivery-cost-sync`. Restart worker after deploy or config changes. Standard NATS core subscriptions are at-most-once; ERP must retry requests when it requires delivery assurance.
