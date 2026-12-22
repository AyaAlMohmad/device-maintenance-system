<?php

namespace App\Http\Requests;

use App\Enums\FaultStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFaultStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('updateStatus', $this->route('fault'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Closing a fault requires explaining what was done or why it cannot be repaired.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(FaultStatus::class)],
            'resolution_notes' => [
                Rule::requiredIf(fn (): bool => FaultStatus::tryFrom((string) $this->input('status'))?->isOpen() === false),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }
}
