<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreEnquiryRequest extends FormRequest
{
    /**
     * Enquiries are sent by guests, so anyone may submit one.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Pull the contact details out of the form fields. The site's forms label them
     * differently (for example "Phone" on the contact page and "Mobile" on the
     * professionals page), so each detail is read from the first label present.
     */
    protected function prepareForValidation(): void
    {
        $fields = $this->input('fields');
        $fields = is_array($fields) ? $fields : [];

        $first = function (array $keys) use ($fields): ?string {
            foreach ($keys as $key) {
                if (is_string($fields[$key] ?? null) && trim($fields[$key]) !== '') {
                    return trim($fields[$key]);
                }
            }

            return null;
        };

        $this->merge([
            'contact' => [
                'name' => $first(['Name']),
                'phone' => $first(['Phone', 'Mobile']),
                'email' => $first(['Email']),
                'city' => $first(['City']),
            ],
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:120'],
            'page' => ['nullable', 'string', 'max:255'],
            'fields' => ['required', 'array', 'max:30'],
            'fields.*' => ['nullable', 'string', 'max:2000'],
            'contact.name' => ['required', 'string', 'max:80'],
            'contact.phone' => ['required', 'string', 'regex:/^\+?[0-9 \-()]{7,20}$/'],
            'contact.email' => ['nullable', 'email', 'max:100'],
            'contact.city' => ['nullable', 'string', 'max:60'],
        ];
    }

    /**
     * Reject overly long field labels, which no form on the site produces.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach (array_keys((array) $this->input('fields')) as $key) {
                    if (mb_strlen((string) $key) > 60) {
                        $validator->errors()->add('fields', 'One of the form fields has an invalid name.');

                        return;
                    }
                }
            },
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'contact.name' => 'name',
            'contact.phone' => 'phone number',
            'contact.email' => 'email',
            'contact.city' => 'city',
        ];
    }
}
