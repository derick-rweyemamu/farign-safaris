<?php

namespace App\Rules;

use App\Services\RecaptchaService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Recaptcha implements ValidationRule
{
    public function __construct(protected ?string $action = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!RecaptchaService::verify($value, $this->action)) {
            $fail(__('Anti-bot security check failed. Please refresh the page and try again.'));
        }
    }
}
