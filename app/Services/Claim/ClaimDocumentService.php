<?php

namespace App\Services\Claim;

use App\Models\Claim;
use App\Models\ClaimDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\Mime\MimeTypes;

class ClaimDocumentService
{
    private const EXECUTABLE_EXTENSIONS = [
        'php', 'phtml', 'phar', 'exe', 'dll', 'com', 'bat', 'cmd', 'sh',
        'ps1', 'msi', 'scr', 'vbs', 'js', 'mjs', 'cjs', 'cgi', 'pl', 'py',
        'rb', 'asp', 'aspx', 'jsp', 'jar', 'html', 'htm', 'svg',
    ];

    public function upload(
        Claim $claim,
        UploadedFile $file,
        string $type = 'attachment'
    ): ClaimDocument {
        Validator::make(['file' => $file], [
            'file' => ['required', 'file'],
        ])->validate();

        $extension = strtolower($file->getClientOriginalExtension());
        $detectedMime = $file->getMimeType();
        $allowedMimes = $extension !== ''
            ? MimeTypes::getDefault()->getMimeTypes($extension)
            : [];

        if (
            $extension === ''
            || in_array($extension, self::EXECUTABLE_EXTENSIONS, true)
            || ! is_string($detectedMime)
            || $detectedMime === ''
            || ! in_array($detectedMime, $allowedMimes, true)
        ) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded file extension or MIME type is not allowed.',
            ]);
        }

        $size = $file->getSize();
        $maxBytes = $this->maxUploadBytes();

        if (! is_int($size) || $size <= 0 || $size > $maxBytes) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded file exceeds the configured upload size limit or is empty.',
            ]);
        }

        $path = $file->store('claims', 'local');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The claim document could not be stored.');
        }

        $originalName = str_replace('\\', '/', $file->getClientOriginalName());

        return ClaimDocument::create([
            'claim_id' => $claim->id,
            'type' => $type,
            'file_name' => basename($originalName),
            'path' => $path,
            'meta' => [],
        ]);
    }

    private function maxUploadBytes(): int
    {
        $limits = [];

        foreach ([ini_get('upload_max_filesize'), ini_get('post_max_size')] as $value) {
            if (! is_string($value) || trim($value) === '') {
                continue;
            }

            $value = trim($value);
            if ($value === '0' || $value === '-1') {
                continue;
            }

            if (! preg_match('/^(\d+(?:\.\d+)?)\s*([KMG]?)B?$/i', $value, $matches)) {
                continue;
            }

            $multiplier = match (strtoupper($matches[2])) {
                'K' => 1024,
                'M' => 1024 ** 2,
                'G' => 1024 ** 3,
                default => 1,
            };
            $bytes = (int) ((float) $matches[1] * $multiplier);

            if ($bytes > 0) {
                $limits[] = $bytes;
            }
        }

        if ($limits === []) {
            throw new RuntimeException('A finite PHP upload size limit must be configured.');
        }

        return min($limits);
    }
}