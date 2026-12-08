<?php

namespace Tests\Unit;

use App\Services\PackagingCalculatorService;
use ReflectionMethod;
use Tests\TestCase;

class PackagingCalculatorLayoutTest extends TestCase
{
    private function invokeLayout(string $method, array $arguments): array
    {
        $reflection = new ReflectionMethod(PackagingCalculatorService::class, $method);
        $reflection->setAccessible(true);

        return $reflection->invokeArgs(new PackagingCalculatorService, $arguments);
    }

    public function test_bottom_support_is_vertical_and_matches_block_feet_quantity(): void
    {
        $included = $this->invokeLayout('calculateBottomSupportLayout', [
            2300, 4, 1,
        ]);
        $excluded = $this->invokeLayout('calculateBottomSupportLayout', [
            2300, 4, 0,
        ]);

        $this->assertSame('Vertikal', $included['direction']);
        $this->assertSame(4, $included['qty']);
        $this->assertSame(2300, $included['length']);
        $this->assertSame(0, $excluded['qty']);
    }

    public function test_bottom_cover_quantity_uses_only_the_configured_cover_gap(): void
    {
        $withoutGap = $this->invokeLayout('calculateBottomCoverLayout', [
            0, 'Horizontal', 300, 940, 1000, 0, 150,
            1, 'Papan Setengah', false, 60,
        ]);
        $withGap = $this->invokeLayout('calculateBottomCoverLayout', [
            0, 'Horizontal', 300, 940, 1000, 20, 150,
            1, 'Papan Setengah', false, 60,
        ]);

        $this->assertSame(6, $withoutGap['qty']);
        $this->assertSame(5, $withGap['qty']);
        $this->assertSame(0, $withoutGap['celah_efektif']);
        $this->assertSame(20, $withGap['celah_efektif']);
    }
}
