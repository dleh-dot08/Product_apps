<?php

namespace Tests\Unit;

use App\Services\NatsPublisher;
use ReflectionMethod;
use Tests\TestCase;

class NatsPublisherTest extends TestCase
{
    public function test_accepts_the_standard_nats_pong_response(): void
    {
        $method = new ReflectionMethod(NatsPublisher::class, 'isPublishConfirmed');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke(new NatsPublisher, "PONG\r\n"));
    }

    public function test_rejects_non_confirmation_responses(): void
    {
        $method = new ReflectionMethod(NatsPublisher::class, 'isPublishConfirmed');
        $method->setAccessible(true);

        $this->assertFalse($method->invoke(new NatsPublisher, "-ERR 'Authorization Violation'\r\n"));
    }
}
