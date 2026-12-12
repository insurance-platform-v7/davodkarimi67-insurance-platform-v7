<?php

declare(strict_types=1);

namespace App\Contracts\Migration;

use Illuminate\Database\Eloquent\Model;

interface MigrationRecordHandler
{
    public function handle(Model $record): void;
}