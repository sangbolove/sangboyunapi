<?php

declare(strict_types=1);

namespace App\Http\Middleware;

final class ForceHttpsDecision
{
    private bool $forceHttps;
    private bool $shouldWarn;
    private string $warningMessage;

    public function __construct(bool $forceHttps, bool $shouldWarn = false, string $warningMessage = '')
    {
        $this->forceHttps = $forceHttps;
        $this->shouldWarn = $shouldWarn;
        $this->warningMessage = $warningMessage;
    }

    public function shouldForceHttps(): bool
    {
        return $this->forceHttps;
    }

    public function shouldWarn(): bool
    {
        return $this->shouldWarn;
    }

    public function getWarningMessage(): string
    {
        return $this->warningMessage;
    }
}
