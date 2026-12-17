<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Foundation\Http\FormRequest;

class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('contribute', $this->route('album'));

        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['bail', 'required', 'file', 'max:'.config('media.max_kilobytes'), function (string $attribute, mixed $file, Closure $fail) {
                $allowed = config('media.types')[Str::lower($file->getClientOriginalExtension())] ?? null;

                if ($allowed === null || ! in_array($file->getMimeType(), $allowed, true)) {
                    $fail('Formato no permitido. Se aceptan JPG, PNG, WEBP, HEIC, MP4, MOV y WEBM, y el contenido debe coincidir con la extensión.');
                }
            }],
            'captured_at' => ['nullable', 'date', 'before_or_equal:tomorrow'],
        ];
    }
}
