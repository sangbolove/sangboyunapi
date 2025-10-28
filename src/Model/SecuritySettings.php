<?php

namespace App\Model;

class SecuritySettings
{
    private int $threshold;

    /**
     * @var string[]
     */
    private array $whitelist;

    public function __construct(int $threshold, array $whitelist)
    {
        $this->threshold = $threshold;
        $this->whitelist = array_values($whitelist);
    }

    public function getThreshold(): int
    {
        return $this->threshold;
    }

    /**
     * @return string[]
     */
    public function getWhitelist(): array
    {
        return $this->whitelist;
    }

    public function toArray(): array
    {
        return [
            'threshold' => $this->threshold,
            'whitelist' => $this->whitelist,
        ];
    }
}
