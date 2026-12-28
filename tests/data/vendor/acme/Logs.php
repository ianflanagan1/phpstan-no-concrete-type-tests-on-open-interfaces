<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoConcreteTypeTestsOnOpenInterfaces\Tests\data\Vendor;

interface Logs
{
    public function log(): void;
}
