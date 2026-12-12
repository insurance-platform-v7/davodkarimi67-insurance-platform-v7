<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Policy;
use App\Services\Issuance\IssuanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class IssuanceController extends Controller
{
    public function __construct(
        private readonly IssuanceService $issuanceService
    ) {}

    public function issue(int $policyId): JsonResponse
    {
        $policy = Policy::query()->findOrFail($policyId);

        Gate::authorize('access-tenant', $policy);

        return response()->json(
            $this->issuanceService->issue($policyId)
        )->header(
            'X-API-Version',
            'v1'
        );
    }
}
