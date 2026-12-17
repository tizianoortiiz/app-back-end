<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Http\FormRequest;

class AlbumRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($album = $this->route('album')) {
            Gate::authorize('update', $album);
        } else {
            Gate::authorize('manage', $this->route('baby'));
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'title' => [$this->route('album') ? 'sometimes' : 'required', 'required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
