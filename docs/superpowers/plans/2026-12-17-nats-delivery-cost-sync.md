# NATS Delivery Cost Sync Relay Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Consume ERP NATS sync requests and queue one existing delivery-cost event per selected Delivery Order.

**Architecture:** A request service validates payload JSON and owns DeliveryAssignment selection. It delegates event creation to the existing outbox service so cost calculation and outbound publishing remain unchanged. An Artisan command owns NATS client lifecycle and forwards messages to request service.

**Tech Stack:** Laravel 12, PHP 8.2, PHPUnit 11, `basis-company/nats:^1.2`.

**Spec:** `docs/superpowers/specs/2026-12-17-nats-delivery-cost-sync-design.md`

## Global Constraints

- Do not alter existing cost calculation, HTTP endpoints, queue job behavior, or NATS response subject.
- Add only `basis-company/nats:^1.2` dependency.
- Select by inclusive `completed_at` only when both request ID lists are empty.
- When DO or SO list exists, ignore date range and select list matches only.
- Each outbound event includes request `request_id`; event ID remains current generated UUID.
- Invalid messages must not terminate subscriber.

## Review Focus

- Invalid JSON must create no outbox event; tested in Task 1.
- Reversed date range must create no outbox event; tested in Task 1.
- `completed_at` boundary timestamps must be included; tested in Task 2.
- Same DeliveryAssignment matched by DO and SO must queue once; tested in Task 2.
- NATS subscription errors must be logged and command continue processing later messages; tested in Task 3.

---

### Task 1: Request Validation And Outbox Correlation

**Files:**
- Create: `backend-admin/tests/Unit/DeliveryCostSyncRequestServiceTest.php`
- Modify: `backend-admin/app/Services/DeliveryOrderOutboxService.php`
- Create: `backend-admin/app/Services/DeliveryCostSyncRequestService.php`

**Interfaces:**
- Produces: `DeliveryCostSyncRequestService::handle(string $payload): int` returning queued event count.
- Produces: `DeliveryOrderOutboxService::enqueueSync(DeliveryAssignment $delivery, string $requestId): NatsOutboxEvent`.

- [ ] Write failing tests for invalid JSON and invalid date order; assert `handle()` throws `InvalidArgumentException` before creating events.
- [ ] Write failing test for `enqueueSync()` payload including supplied `request_id` while current `enqueue()` output remains unchanged.
- [ ] Run `php artisan test tests/Unit/DeliveryCostSyncRequestServiceTest.php`; expect failure because classes/method missing.
- [ ] Implement request decoding/validation and `enqueueSync()` with shared private event creation; preserve `enqueue()` behavior.
- [ ] Run focused test; expect pass.

### Task 2: Delivery Selection

**Files:**
- Modify: `backend-admin/tests/Unit/DeliveryCostSyncRequestServiceTest.php`
- Modify: `backend-admin/app/Services/DeliveryCostSyncRequestService.php`

**Interfaces:**
- Consumes: `DeliveryCostSyncRequestService::handle(string $payload): int`.
- Consumes: `DeliveryOrderOutboxService::enqueueSync(DeliveryAssignment $delivery, string $requestId): NatsOutboxEvent`.

- [ ] Write failing tests using persisted DeliveryAssignment/SalesOrder fixtures for date-only inclusive completed-at selection, ID-list date bypass, and DO/SO overlap deduplication.
- [ ] Run focused test; expect failing selection assertions.
- [ ] Implement one query selecting by IDs when supplied, otherwise inclusive completed_at boundaries, then enqueue each distinct result once.
- [ ] Run focused test; expect pass.

### Task 3: NATS Command And Configuration

**Files:**
- Modify: `backend-admin/composer.json`
- Modify: `backend-admin/composer.lock`
- Modify: `backend-admin/config/services.php`
- Modify: `backend-admin/.env.example`
- Create: `backend-admin/app/Console/Commands/SyncDeliveryOrderCostsFromNats.php`
- Create: `backend-admin/tests/Feature/SyncDeliveryOrderCostsFromNatsCommandTest.php`

**Interfaces:**
- Consumes: `DeliveryCostSyncRequestService::handle(string $payload): int`.
- Produces: command `nats:delivery-cost-sync`.

- [ ] Write failing command test for missing request subject returning failure before connection.
- [ ] Run command test; expect missing command/config behavior.
- [ ] Add package, `NATS_DELIVERY_COST_SYNC_REQUEST_SUBJECT`, and command that subscribes using `Basis\Nats\Client`; message callback logs malformed request and continues.
- [ ] Run command test; expect pass.
- [ ] Run focused unit and feature tests; expect pass.

### Task 4: Regression Verification

**Files:**
- Modify: no production files unless a failing regression test proves required correction.

- [ ] Run `composer test` from `backend-admin`; expect full suite pass.
- [ ] Run `php artisan nats:delivery-cost-sync --help`; expect command appears with no connection attempt.
- [ ] Review diff against spec; confirm existing publisher, job, controller, and calculator are unchanged.
