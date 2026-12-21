<?php

declare(strict_types=1);

namespace App\Framework;

use App\Exceptions\ValidationException;

final class Validator
{
    private array $errors = [];
    private bool $validated = false;

    public function __construct(private array $data, private array $rules, private ?Database $database = null, private array $messages = [])
    {
    }

    public static function make(array $data, array $rules, ?Database $database = null, array $messages = []): self
    {
        return new self($data, $rules, $database, $messages);
    }

    public function passes(): bool
    {
        $this->validated = false;
        $this->errors = [];
        foreach ($this->rules as $field => $rules) {
            $rules = is_string($rules) ? explode('|', $rules) : $rules;
            $value = array_key_exists($field, $this->data) ? $this->data[$field] : null;
            $required = in_array('required', $rules, true);
            if (!$required && ($value === null || $value === '')) {
                continue;
            }

            foreach ($rules as $rule) {
                $segments = explode(':', (string) $rule, 2);
                $name = strtolower($segments[0]);
                $parameters = isset($segments[1]) ? explode(',', $segments[1]) : [];
                switch ($name) {
                    case 'required':
                        if ($value === null || $value === '' || $value === []) {
                            $this->addError($field, 'required');
                        }
                        break;
                    case 'nullable':
                    case 'sometimes':
                        break;
                    case 'string':
                        if (!is_string($value)) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'array':
                        if (!is_array($value)) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'integer':
                        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'numeric':
                        if (!is_numeric($value)) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'boolean':
                        if (!in_array($value, [true, false, 0, 1, '0', '1'], true)) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'email':
                        if (!is_string($value) || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'url':
                        if (!is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'accepted':
                        if (!in_array($value, [true, 1, '1', 'yes', 'on'], true)) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'confirmed':
                        $confirmation = $field . '_confirmation';
                        if (!array_key_exists($confirmation, $this->data) || $value !== $this->data[$confirmation]) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'same':
                        if (!isset($parameters[0]) || !array_key_exists($parameters[0], $this->data) || $value !== $this->data[$parameters[0]]) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'different':
                        if (!isset($parameters[0]) || !array_key_exists($parameters[0], $this->data) || $value === $this->data[$parameters[0]]) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'in':
                        if (!in_array($value, $parameters, true)) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'min':
                        if (isset($parameters[0]) && $this->size($value) < (float) $parameters[0]) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'max':
                        if (isset($parameters[0]) && $this->size($value) > (float) $parameters[0]) {
                            $this->addError($field, $name);
                        }
                        break;
                    case 'unique':
                        $this->validateUnique($field, $value, $parameters);
                        break;
                    default:
                        $this->addError($field, $name);
                }
            }
        }
        $this->validated = true;
        return $this->errors === [];
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    public function validate(): array
    {
        if (!$this->passes()) {
            throw new ValidationException($this->errors);
        }

        $validated = [];
        foreach (array_keys($this->rules) as $field) {
            if (array_key_exists($field, $this->data)) {
                $validated[$field] = $this->data[$field];
            }
        }
        return $validated;
    }

    public function errors(): array
    {
        if (!$this->validated) {
            $this->passes();
        }
        return $this->errors;
    }

    public function first(string $field): ?string
    {
        $errors = $this->errors();
        return isset($errors[$field][0]) ? (string) $errors[$field][0] : null;
    }

    private function validateUnique(string $field, mixed $value, array $parameters): void
    {
        if ($this->database === null || !isset($parameters[0], $parameters[1])) {
            $this->addError($field, 'unique');
            return;
        }
        $table = $parameters[0];
        $column = $parameters[1];
        $ignore = $parameters[2] ?? null;
        $sql = 'SELECT COUNT(*) AS aggregate FROM ' . $this->database->quoteIdentifier($table) . ' WHERE ' . $this->database->quoteIdentifier($column) . ' = ?';
        $bindings = [$value];
        if ($ignore !== null && $ignore !== '') {
            $sql .= ' AND `id` != ?';
            $bindings[] = $ignore;
        }
        $row = $this->database->fetch($sql, $bindings);
        if ((int) ($row['aggregate'] ?? 0) > 0) {
            $this->addError($field, 'unique');
        }
    }

    private function size(mixed $value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }
        if (is_array($value)) {
            return count($value);
        }
        $value = (string) $value;
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    }

    private function addError(string $field, string $rule): void
    {
        $label = ucfirst(str_replace('_', ' ', $field));
        $message = $this->messages[$field . '.' . $rule] ?? $this->messages[$field] ?? $label . ' failed ' . $rule . ' validation.';
        $this->errors[$field][] = $message;
    }
}
