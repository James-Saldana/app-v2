<?php

declare(strict_types=1);

namespace App\Framework;

use App\Exceptions\AuthorizationException;

abstract class FormRequest
{
    public function __construct(protected Request $request, protected ?Database $database = null)
    {
    }

    abstract public function rules(): array;

    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [];
    }

    public function validator(): Validator
    {
        return Validator::make($this->request->all(), $this->rules(), $this->database, $this->messages());
    }

    public function validate(): array
    {
        if (!$this->authorize()) {
            throw new AuthorizationException();
        }
        return $this->validator()->validate();
    }

    public function all(): array
    {
        return $this->request->all();
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        return $this->request->input($key, $default);
    }

    public function request(): Request
    {
        return $this->request;
    }
}
