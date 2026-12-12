<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CustomerImportRequest;
use App\Services\Import\ImportWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class CustomerImportController extends Controller
{
    public function __construct(
        private readonly ImportWorkflow $workflow,
    ) {
    }

    public function store(CustomerImportRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $storedPath = $file?->store('imports/customers', 'local');

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException(
                'The import file could not be stored.'
            );
        }

        try {
            $absolutePath = Storage::disk('local')->path($storedPath);
            $report = $this->workflow->run($absolutePath);

            return response()
                ->json([
                    'data' => [
                        'total' => $report->total,
                        'succeeded' => $report->succeeded,
                        'failed' => $report->failed,
                        'errors' => $report->errors,
                    ],
                ])
                ->header('X-API-Version', 'v1');
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => 'The import file is invalid or has an unsupported format.',
            ], 422)->header('X-API-Version', 'v1');
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json([
                'message' => 'The import file could not be processed.',
            ], 422)->header('X-API-Version', 'v1');
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'The import could not be completed.',
            ], 500)->header('X-API-Version', 'v1');
        } finally {
            Storage::disk('local')->delete($storedPath);
        }
    }
}
