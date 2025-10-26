<?php

declare(strict_types=1);

namespace App\Tests;

use App\Greeter;
use PHPUnit\Framework\TestCase;

final class GreeterTest extends TestCase
{
    public function testItGreetsByName(): void
    {
        $greeter = new Greeter();

        self::assertSame('Hello, Alice!', $greeter->greet('Alice'));
    }

    public function testItTrimsWhitespaceFromNames(): void
    {
        $greeter = new Greeter('Hi');

        self::assertSame('Hi, Bob!', $greeter->greet('  Bob  '));
    }

    public function testItUsesFallbackWhenNameIsEmpty(): void
    {
        $greeter = new Greeter('Welcome');

        self::assertSame('Welcome, World!', $greeter->greet(''));
    }
}
