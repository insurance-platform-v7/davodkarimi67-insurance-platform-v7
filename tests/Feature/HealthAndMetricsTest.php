<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Mockery;
use Tests\TestCase;
use Prometheus\Storage\Adapter;
use Prometheus\Storage\InMemory;

class HealthAndMetricsTest extends TestCase
{
    public function test_api_liveness_endpoint_returns_ok(): void
    {
        $this->getJson('/api/health/live')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_web_liveness_endpoint_returns_ok(): void
    {
        $this->getJson('/health/live')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_readiness_returns_ready_when_dependencies_work(): void
    {
        $connection = Mockery::mock();
        $connection->shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andReturn([(object) ['?column?' => 1]]);

        DB::shouldReceive('connection')
            ->once()
            ->andReturn($connection);

        $redis = Mockery::mock();
        $redis->shouldReceive('ping')
            ->once()
            ->andReturn('PONG');

        Redis::shouldReceive('connection')
            ->once()
            ->andReturn($redis);

        $this->getJson('/api/health/ready')
            ->assertOk()
            ->assertExactJson(['status' => 'ready']);
    }

    public function test_readiness_returns_unavailable_when_database_fails(): void
    {
        DB::shouldReceive('connection')
            ->once()
            ->andThrow(new \RuntimeException('Database unavailable'));

        $this->getJson('/api/health/ready')
            ->assertServiceUnavailable()
            ->assertExactJson(['status' => 'unavailable']);
    }
    public function test_metrics_endpoint_returns_prometheus_metrics(): void
    {
        $this->app->instance(Adapter::class, new InMemory());

        $this->get('/metrics')
            ->assertOk()
            ->assertSee('insurance_platform_app_up 1');
    }
}
