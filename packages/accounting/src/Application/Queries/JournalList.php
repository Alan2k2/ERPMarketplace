<?php

declare(strict_types=1);

namespace Nubicus\Accounting\Application\Queries;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Nubicus\PlatformCore\Domain\ValueObjects\ReadScope;

interface JournalList
{
    public function page(ReadScope $scope, int $size): CursorPaginator;
}
