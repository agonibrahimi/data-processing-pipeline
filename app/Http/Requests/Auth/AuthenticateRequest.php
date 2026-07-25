<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class AuthenticateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The "login" field accepts either an email address or a username.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * The database column the given login value should be matched against.
     */
    public function loginField(): string
    {
        return filter_var($this->input('login'), FILTER_VALIDATE_EMAIL) !== false
            ? 'email'
            : 'username';
    }
}
