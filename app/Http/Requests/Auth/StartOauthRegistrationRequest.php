<?php

namespace App\Http\Requests\Auth;

use App\Support\RegistrationLaunchGate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartOauthRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $documents = app(RegistrationLaunchGate::class);
        abort_unless($documents->accountCreationAllowed(), 404);

        return [
            'privacy_consent' => ['accepted'],
            'terms_consent' => ['accepted'],
            'privacy_version' => ['required', Rule::in([$documents->policyVersion()])],
            'privacy_hash' => ['required', Rule::in([$documents->policyHash()])],
            'terms_version' => ['required', Rule::in([$documents->termsVersion()])],
            'terms_hash' => ['required', Rule::in([$documents->termsHash()])],
        ];
    }
}
