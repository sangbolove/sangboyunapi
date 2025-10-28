<?php

declare(strict_types=1);

namespace App\Application\Services;

use DateTimeImmutable;

class GreetingService
{
    public function greet(string $name = 'Slim'): array
    {
        return [
            'status' => 'success',
            'framework' => 'Slim 4',
            'message' => sprintf('Welcome to the %s 4 skeleton!', $name),
            'generated_at' => (new DateTimeImmutable())->format(DateTimeImmutable::ATOM),
        ];
    }
}
