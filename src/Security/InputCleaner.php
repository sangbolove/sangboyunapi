<?php

declare(strict_types=1);

namespace App\Security;

class InputCleaner
{
    private HtmlPurifier $purifier;

    public function __construct(HtmlPurifier $purifier)
    {
        $this->purifier = $purifier;
    }

    public function clean(mixed $value): mixed
    {
        if (is_array($value)) {
            $cleaned = [];
            foreach ($value as $key => $item) {
                $cleaned[$key] = $this->clean($item);
            }

            return $cleaned;
        }

        if (is_string($value)) {
            return $this->purifier->sanitize(trim($value));
        }

        return $value;
    }

    public function cleanArray(array $value): array
    {
        $cleaned = $this->clean($value);

        return is_array($cleaned) ? $cleaned : $value;
    }
}
