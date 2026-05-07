<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Validator;

final class SimulateDebtsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'placa' => ['required', 'string', 'regex:/^([A-Z]{3}[0-9]{4}|[A-Z]{3}[0-9][A-Z][0-9]{2})$/'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('placa')) {
            $this->merge([
                'placa' => strtoupper((string) $this->input('placa')),
            ]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $keys = array_keys($this->json()->all());
            sort($keys);

            if ($keys !== ['placa']) {
                $validator->errors()->add('payload', 'unknown_fields');
            }
        });
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        $errors = $validator->errors();

        if ($errors->has('placa')) {
            throw new HttpResponseException(response()->json([
                'error' => 'invalid_plate',
            ], 400));
        }

        if ($errors->has('payload')) {
            throw new HttpResponseException(response()->json([
                'error' => 'unknown_fields',
            ], 400));
        }

        throw new HttpResponseException(response()->json([
            'error' => 'invalid_request',
            'details' => $errors->toArray(),
        ], 400));
    }
}
