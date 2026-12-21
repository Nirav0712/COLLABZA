<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Server-side input validation helper.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $rules Pipe-delimited rules: required|email|min:6|max:100|in:a,b|numeric
     */
    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $ruleList = array_filter(explode('|', $ruleString));

            foreach ($ruleList as $rule) {
                if (isset($this->errors[$field])) {
                    break;
                }

                $parts = explode(':', $rule, 2);
                $name = $parts[0];
                $param = $parts[1] ?? null;

                $this->applyRule($field, $value, $name, $param, $data);
            }
        }

        return $this->errors === [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    /**
     * @param array<string, mixed> $allData
     */
    private function applyRule(string $field, $value, string $rule, ?string $param, array $allData): void
    {
        $label = ucwords(str_replace('_', ' ', $field));
        $str = is_scalar($value) ? trim((string) $value) : '';

        if ($rule === 'required') {
            if ($str === '' && !is_array($value)) {
                $this->addError($field, "{$label} is required.");
            }
            return;
        }

        // Skip optional checks when empty
        if ($str === '') {
            return;
        }

        switch ($rule) {
            case 'email':
                if (filter_var($str, FILTER_VALIDATE_EMAIL) === false) {
                    $this->addError($field, "{$label} must be a valid email address.");
                }
                break;

            case 'min':
                $min = (int) $param;
                if (mb_strlen($str) < $min) {
                    $this->addError($field, "{$label} must be at least {$min} characters.");
                }
                break;

            case 'max':
                $max = (int) $param;
                if (mb_strlen($str) > $max) {
                    $this->addError($field, "{$label} must not exceed {$max} characters.");
                }
                break;

            case 'numeric':
                if (!is_numeric($str)) {
                    $this->addError($field, "{$label} must be a valid number.");
                }
                break;

            case 'integer':
                if (filter_var($str, FILTER_VALIDATE_INT) === false) {
                    $this->addError($field, "{$label} must be an integer.");
                }
                break;

            case 'url':
                if (Sanitizer::safeUrl($str) === null) {
                    $this->addError($field, "{$label} must be a valid URL.");
                }
                break;

            case 'in':
                $allowed = explode(',', (string) $param);
                if (!in_array($str, $allowed, true)) {
                    $this->addError($field, "{$label} contains an invalid selection.");
                }
                break;

            case 'matches':
                $other = is_scalar($allData[$param] ?? null) ? trim((string) $allData[$param]) : '';
                if ($str !== $other) {
                    $otherLabel = ucwords(str_replace('_', ' ', (string) $param));
                    $this->addError($field, "{$label} must match {$otherLabel}.");
                }
                break;

            case 'alpha_dash':
                if (!preg_match('/^[a-zA-Z0-9_-]+$/', $str)) {
                    $this->addError($field, "{$label} may only contain letters, numbers, dashes, and underscores.");
                }
                break;

            case 'mobile':
                if (Sanitizer::normalizeMobile($str) === null) {
                    $this->addError($field, "{$label} must be a valid 10 to 15 digit mobile number.");
                }
                break;

            case 'password_strength':
                if (!preg_match('/[A-Za-z]/', $str) || !preg_match('/\d/', $str)) {
                    $this->addError($field, "{$label} must include at least one letter and one number.");
                }
                break;
        }
    }
}
