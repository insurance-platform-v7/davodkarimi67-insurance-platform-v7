<?php

namespace App\Http\Controllers;

use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\Redis as PrometheusRedis;
use Throwable;

class MetricsController extends Controller
{
    public function __invoke()
    {
        try {
            $redisConfig = config('database.redis.default', []);

            $storage = new PrometheusRedis([
                'host' => $redisConfig['host'] ?? 'redis',
                'port' => (int) ($redisConfig['port'] ?? 6379),
                'password' => $redisConfig['password'] ?? null,
                'timeout' => 0.1,
                'read_timeout' => 10,
            ]);

            $registry = new CollectorRegistry($storage);

            $gauge = $registry->getOrRegisterGauge(
                'insurance_platform',
                'app_up',
                'Whether the Laravel application is responding.'
            );

            $gauge->set(1);

            $renderer = new RenderTextFormat;

            return response(
                $renderer->render($registry->getMetricFamilySamples()),
                200,
                [
                    'Content-Type' => RenderTextFormat::MIME_TYPE,
                ]
            );
        } catch (Throwable $exception) {
            report($exception);

            return response(
                '# Metrics temporarily unavailable',
                503,
                [
                    'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
                ]
            );
        }
    }
}
