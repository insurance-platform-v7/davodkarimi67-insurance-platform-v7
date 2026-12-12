<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Services\Formula\FormulaService;
use App\Domain\Formula\FormulaEngine;
use App\Services\Quote\PremiumCalculator;
use Illuminate\Support\Facades\Config;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class PremiumCalculatorNonFiniteTest extends TestCase
{
    public function test_it_rejects_infinite_premium(): void
    {
        Config::set('features.formula_engine_v2', false);

        $service = Mockery::mock(FormulaService::class);
        $service->shouldReceive('calculateForProduct')->once()->andReturn(INF);

        $calculator = new PremiumCalculator(
            $service,
            Mockery::mock(FormulaEngine::class)
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid premium calculated.');

        $calculator->calculateForInput(
            Mockery::mock(CompanyProduct::class),
            []
        );
    }

    public function test_it_rejects_nan_premium(): void
    {
        Config::set('features.formula_engine_v2', false);

        $service = Mockery::mock(FormulaService::class);
        $service->shouldReceive('calculateForProduct')->once()->andReturn(NAN);

        $calculator = new PremiumCalculator(
            $service,
            Mockery::mock(FormulaEngine::class)
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid premium calculated.');

        $calculator->calculateForInput(
            Mockery::mock(CompanyProduct::class),
            []
        );
    }
}