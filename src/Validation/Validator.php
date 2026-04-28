<?php

declare(strict_types=1);

namespace Phantom\Validation;

class Validator
{
    private array $errors = [];

    public function validate(array $data, array $rules): ValidationResult
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $value    = $data[$field] ?? null;
            $ruleList = explode('|', $ruleString);

            foreach ($ruleList as $rule) {
                [$ruleName, $param] = $this->parseRule($rule);
                $this->applyRule($field, $value, $ruleName, $param, $data);
            }
        }

        return new ValidationResult($this->errors);
    }

    private function parseRule(string $rule): array
    {
        if (str_contains($rule, ':')) {
            [$name, $param] = explode(':', $rule, 2);
            return [$name, $param];
        }
        return [$rule, null];
    }

    private function applyRule(string $field, mixed $value, string $rule, ?string $param, array $data): void
    {
        switch ($rule) {
            case 'required':
                if ($value === null || $value === '') {
                    $this->addError($field, "The field [{$field}] is required.");
                }
                break;

            case 'string':
                if ($value !== null && !is_string($value)) {
                    $this->addError($field, "The field [{$field}] must be a string.");
                }
                break;

            case 'int':
            case 'integer':
                if ($value !== null && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->addError($field, "The field [{$field}] must be an integer.");
                }
                break;

            case 'numeric':
                if ($value !== null && !is_numeric($value)) {
                    $this->addError($field, "The field [{$field}] must be numeric.");
                }
                break;

            case 'email':
                if ($value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "The field [{$field}] must be a valid email address.");
                }
                break;

            case 'url':
                if ($value !== null && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->addError($field, "The field [{$field}] must be a valid URL.");
                }
                break;

            case 'min':
                if ($value !== null) {
                    $len = is_string($value) ? strlen($value) : (int) $value;
                    if ($len < (int) $param) {
                        $this->addError($field, "The field [{$field}] must be at least {$param}.");
                    }
                }
                break;

            case 'max':
                if ($value !== null) {
                    $len = is_string($value) ? strlen($value) : (int) $value;
                    if ($len > (int) $param) {
                        $this->addError($field, "The field [{$field}] must not exceed {$param}.");
                    }
                }
                break;

            case 'min_length':
                if ($value !== null && strlen((string) $value) < (int) $param) {
                    $this->addError($field, "The field [{$field}] must have at least {$param} characters.");
                }
                break;

            case 'max_length':
                if ($value !== null && strlen((string) $value) > (int) $param) {
                    $this->addError($field, "The field [{$field}] must not exceed {$param} characters.");
                }
                break;

            case 'boolean':
            case 'bool':
                if ($value !== null && !in_array($value, [true, false, 0, 1, '0', '1'], true)) {
                    $this->addError($field, "The field [{$field}] must be boolean.");
                }
                break;

            case 'in':
                $allowed = explode(',', $param ?? '');
                if ($value !== null && !in_array((string) $value, $allowed, true)) {
                    $this->addError($field, "The field [{$field}] must be one of: {$param}.");
                }
                break;

            case 'confirmed':
                $confirmField = $field . '_confirmation';
                if ($value !== ($data[$confirmField] ?? null)) {
                    $this->addError($field, "The field [{$field}] confirmation does not match.");
                }
                break;

            case 'regex':
                if ($value !== null && !preg_match($param, (string) $value)) {
                    $this->addError($field, "The field [{$field}] format is invalid.");
                }
                break;

            case 'nullable':
                // Allows null — no action needed
                break;

            default:
                // Unknown rule — silently ignore or throw in strict mode
                break;
        }
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }
}
