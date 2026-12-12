<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

final class CustomerImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app()->bound('tenant');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:40960',
                'extensions:csv,xls,xlsx,json,xml',
            ],
        ];
    }
}
