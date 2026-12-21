<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class EmailRegistrationRequest extends FormRequest
{
    /**
     * The API client signature already authorizes the app. The user is not signed in yet.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        $email = $this->input('email');
        $name = $this->input('name');

        if (is_string($email)) {
            $merge['email'] = strtolower(trim($email));
        }

        if (is_string($name)) {
            $merge['name'] = trim($name);
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'device_name' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'The email is required.',
            'email.email' => 'The email must be a valid email address.',
            'name.required' => 'The name is required.',
        ];
    }
}
