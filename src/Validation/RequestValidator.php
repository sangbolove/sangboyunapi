<?php

declare(strict_types=1);

namespace App\Validation;

class RequestValidator
{
    /**
     * @var array<string, array<int, string>>
     */
    private array $errors = [];

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     * @param array<string, string> $messages
     */
    public function validate(array $data, array $rules, array $messages = []): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $rulesList = is_array($fieldRules) ? $fieldRules : explode('|', (string) $fieldRules);

            foreach ($rulesList as $rule) {
                $rule = trim((string) $rule);
                if ($rule === '') {
                    continue;
                }

                [$ruleName, $parameters] = $this->parseRule($rule);
                $message = $messages[$field . '.' . $ruleName] ?? null;

                $this->applyRule($field, $value, $ruleName, $parameters, $message);
            }
        }

        return $this->passes();
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function fails(): bool
    {
        return ! $this->passes();
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    private function applyRule(string $field, mixed $value, string $rule, array $parameters, ?string $customMessage = null): void
    {
        $message = $customMessage ?? $this->defaultMessage($field, $rule, $parameters);

        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && $value === [])) {
                    $this->addError($field, $message);
                }
                break;

            case 'string':
                if ($value !== null && ! is_string($value)) {
                    $this->addError($field, $message);
                }
                break;

            case 'email':
                if ($value !== null && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                    $this->addError($field, $message);
                }
                break;

            case 'boolean':
                if ($value !== null && ! in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false'], true)) {
                    $this->addError($field, $message);
                }
                break;

            case 'min':
                $min = (int) ($parameters[0] ?? 0);
                if (is_numeric($value)) {
                    if ((float) $value < $min) {
                        $this->addError($field, $message);
                    }
                    break;
                }

                if (is_string($value) && mb_strlen($value) < $min) {
                    $this->addError($field, $message);
                }
                break;

            case 'max':
                $max = (int) ($parameters[0] ?? PHP_INT_MAX);
                if (is_numeric($value)) {
                    if ((float) $value > $max) {
                        $this->addError($field, $message);
                    }
                    break;
                }

                if (is_string($value) && mb_strlen($value) > $max) {
                    $this->addError($field, $message);
                }
                break;

            default:
                throw new \InvalidArgumentException(sprintf('Validation rule "%s" is not supported.', $rule));
        }
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    private function defaultMessage(string $field, string $rule, array $parameters): string
    {
        return match ($rule) {
            'required' => sprintf('The %s field is required.', $field),
            'string' => sprintf('The %s field must be a string.', $field),
            'email' => sprintf('The %s field must be a valid email address.', $field),
            'boolean' => sprintf('The %s field must be true or false.', $field),
            'min' => sprintf('The %s field must be at least %s.', $field, $parameters[0] ?? ''),
            'max' => sprintf('The %s field may not be greater than %s.', $field, $parameters[0] ?? ''),
            default => sprintf('The %s field has an invalid value.', $field),
        };
    }

    /**
     * @return array{0: string, 1: array<int, string>}
     */
    private function parseRule(string $rule): array
    {
        $segments = explode(':', $rule, 2);
        $name = strtolower(trim($segments[0]));
        $parameters = isset($segments[1]) ? array_map('trim', explode(',', $segments[1])) : [];

        return [$name, $parameters];
    }
}
