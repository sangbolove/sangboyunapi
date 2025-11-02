<?php

namespace PHPUnit\Framework;

abstract class TestCase
{
    private int $assertions = 0;

    protected function assertTrue($condition, string $message = ''): void
    {
        if (!$condition) {
            throw new AssertionFailedError($message !== '' ? $message : 'Failed asserting that condition is true.');
        }
        $this->assertions++;
    }

    protected function assertFalse($condition, string $message = ''): void
    {
        if ($condition) {
            throw new AssertionFailedError($message !== '' ? $message : 'Failed asserting that condition is false.');
        }
        $this->assertions++;
    }

    protected function assertEquals($expected, $actual, string $message = ''): void
    {
        if ($expected != $actual) {
            $default = sprintf('Failed asserting that %s matches expected %s.', var_export($actual, true), var_export($expected, true));
            throw new AssertionFailedError($message !== '' ? $message : $default);
        }
        $this->assertions++;
    }

    protected function assertSame($expected, $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $default = sprintf('Failed asserting that %s is identical to expected %s.', var_export($actual, true), var_export($expected, true));
            throw new AssertionFailedError($message !== '' ? $message : $default);
        }
        $this->assertions++;
    }

    protected function assertCount(int $expectedCount, $haystack, string $message = ''): void
    {
        $count = is_countable($haystack) ? count($haystack) : 0;
        if ($count !== $expectedCount) {
            $default = sprintf('Failed asserting that actual size %d matches expected %d.', $count, $expectedCount);
            throw new AssertionFailedError($message !== '' ? $message : $default);
        }
        $this->assertions++;
    }

    protected function assertNotEmpty($value, string $message = ''): void
    {
        if (empty($value)) {
            throw new AssertionFailedError($message !== '' ? $message : 'Failed asserting that value is not empty.');
        }
        $this->assertions++;
    }

    public function getAssertionCount(): int
    {
        return $this->assertions;
    }

    public function setUp(): void
    {
        // Override when needed.
    }

    public function tearDown(): void
    {
        // Override when needed.
    }
}
