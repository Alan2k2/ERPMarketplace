<?php

declare(strict_types=1);

namespace Nubicus\PlatformCore\Infrastructure\Persistence;

use Illuminate\Support\Facades\DB;
use Nubicus\PlatformCore\Domain\Contracts\TransactionManager;

final class EloquentTransactionManager implements TransactionManager
{
    public function run(callable $callback): mixed
    {
        return DB::transaction($callback);
    }
}
