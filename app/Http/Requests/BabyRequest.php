<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Http\FormRequest;

class BabyRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($baby = $this->route('baby')) {
            Gate::authorize('manage', $baby);
        }

        return true;
    }

    public function rules(): array
    {
        $presence = $this->route('baby') ? 'sometimes' : 'required';

        return [
            'name' => [$presence, 'required', 'string', 'max:100'],
            'birth_date' => [$presence, 'required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:tomorrow'],
            'gender' => ['nullable', 'in:female,male,other'],
        ];
    }
}
