<?php

namespace App\Providers;

use App\Domain\CompanyProduct\CompanyProductRepository;
use App\Domain\CompanyProduct\EloquentCompanyProductRepository;
use App\Domain\Payment\EloquentPaymentRepository;
use App\Domain\Payment\PaymentRepository;
use App\Domain\Policy\EloquentPolicyRepository;
use App\Domain\Policy\PolicyRepository;
use App\Policies\TenantPolicy;
use App\Repositories\Customer\CustomerRepository;
use App\Repositories\Quote\QuoteRepository;
use App\Services\Audit\AuditService;
use App\Services\Issuance\Contracts\IssuanceProviderInterface;
use App\Services\Issuance\IssuanceService;
use App\Services\Issuance\Providers\InternalIssuanceProvider;
use App\Services\Payment\Contracts\PaymentGatewayInterface;
use App\Services\Payment\Gateways\FakePaymentGateway;
use App\Services\Payment\Gateways\ZarinpalPaymentGateway;
use App\Services\Payment\PaymentService;
use App\Services\Policy\PolicyService;
use App\Services\Policy\PolicyWorkflowService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Prometheus\Storage\Adapter;
use Prometheus\Storage\Redis as PrometheusRedis;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerIssuance();
        $this->registerPaymentGateway();
        $this->registerRepositories();
        $this->registerServices();
        $this->registerImportServices();
        $this->registerPrometheusStorage();
    }

    private function registerIssuance(): void
    {
        $this->app->bind(
            IssuanceProviderInterface::class,
            InternalIssuanceProvider::class
        );
    }

    private function registerPaymentGateway(): void
    {
        $this->app->bind(
            PaymentGatewayInterface::class,
            function () {
                $configuredGateway = config(
                    'services.payment_gateway',
                    'fake'
                );

                $gateway = is_string($configuredGateway)
                    ? strtolower($configuredGateway)
                    : 'fake';

                return match ($gateway) {
                    'fake' => app(FakePaymentGateway::class),
                    'zarinpal' => app(ZarinpalPaymentGateway::class),
                    default => throw new InvalidArgumentException(
                        'Unsupported payment gateway: '.$gateway
                    ),
                };
            }
        );
    }

    private function registerRepositories(): void
    {
        $this->app->bind(
            CompanyProductRepository::class,
            EloquentCompanyProductRepository::class
        );

        $this->app->bind(
            PolicyRepository::class,
            EloquentPolicyRepository::class
        );

        $this->app->bind(
            PaymentRepository::class,
            EloquentPaymentRepository::class
        );

        $this->app->bind(CustomerRepository::class);
        $this->app->bind(QuoteRepository::class);
    }

    private function registerServices(): void
    {
        $this->app->singleton(AuditService::class);
        $this->app->singleton(PolicyWorkflowService::class);
        $this->app->singleton(PolicyService::class);
        $this->app->singleton(PaymentService::class);
        $this->app->singleton(IssuanceService::class);
    }

    private function registerImportServices(): void
    {
        $this->app->bind(
            \App\Services\Import\Contracts\ImportReader::class,
            \App\Services\Import\Readers\CustomerImportReader::class
        );

        $this->app->bind(
            \App\Services\Import\Contracts\ImportValidator::class,
            \App\Services\Import\Validators\CustomerImportValidator::class
        );

        $this->app->bind(
            \App\Services\Import\Contracts\ImportTransformer::class,
            \App\Services\Import\Transformers\CustomerImportTransformer::class
        );

        $this->app->bind(
            \App\Services\Import\Contracts\ImportHandler::class,
            \App\Services\Import\Handlers\CustomerImportHandler::class
        );
    }

    private function registerPrometheusStorage(): void
    {
        $this->app->singleton(Adapter::class, function () {
            $redisConfig = config('database.redis.default', []);
            $redisConfig = is_array($redisConfig) ? $redisConfig : [];

            return new PrometheusRedis([
                'host' => $redisConfig['host'] ?? 'redis',
                'port' => filter_var(
                    $redisConfig['port'] ?? 6379,
                    FILTER_VALIDATE_INT
                ) ?: 6379,
                'password' => $redisConfig['password'] ?? null,
                'timeout' => 0.1,
                'read_timeout' => 10,
            ]);
        });
    }

    public function boot(): void
    {
        RateLimiter::for('auth', function (Request $request): Limit {
            $ip = (string) $request->ip();
            $tenantId = $request->header('X-Tenant-ID');

            $tenantKey = is_string($tenantId)
                ? $tenantId
                : '';

            $key = hash('sha256', $ip.'|'.$tenantKey);

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('api', function (Request $request): Limit {
            $userId = $request->user()?->getAuthIdentifier();

            if (is_string($userId) && $userId !== '') {
                $key = 'user:'.$userId;
            } else {
                $key = 'ip:'.(string) $request->ip();
            }

            return Limit::perMinute(100)->by($key);
        });

        Gate::define(
            'access-tenant',
            [TenantPolicy::class, 'access']
        );

        Log::info('observability_ready', [
            'grafana' => true,
            'prometheus' => true,
            'sentry' => true,
        ]);
    }
}
