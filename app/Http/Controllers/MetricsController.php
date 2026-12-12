<?php

namespace App\Http\Controllers;

use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\Adapter;
use Throwable;
use Symfony\Component\HttpFoundation\Response;

class MetricsController extends Controller
{
    public function __construct(
        private readonly Adapter $storage
    ) {
    }

    public function __invoke(): Response
    {
        try {
            $registry = new CollectorRegistry($this->storage);

            $gauge = $registry->getOrRegisterGauge(
                'insurance_platform',
                'app_up',
                'Whether the Laravel application is responding.'
            );

            $gauge->set(1);

            $renderer = new RenderTextFormat();

            return response(
                $renderer->render($registry->getMetricFamilySamples()),
                Response::HTTP_OK,
                [
                    'Content-Type' => RenderTextFormat::MIME_TYPE,
                ]
            );
        } catch (Throwable $exception) {
            report($exception);

            return response(
                '# Metrics temporarily unavailable',
                Response::HTTP_SERVICE_UNAVAILABLE,
                [
                    'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
                ]
            );
        }
    }
}
