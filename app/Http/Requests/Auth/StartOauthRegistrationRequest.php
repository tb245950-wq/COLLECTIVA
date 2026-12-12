<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class StartOauthRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['privacy_consent' => ['accepted'], 'terms_consent' => ['accepted']];
    }
}
