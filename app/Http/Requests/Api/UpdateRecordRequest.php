<?php

namespace App\Http\Requests\Api;

use App\Models\OneToManyPost;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('record');

        if (! $record instanceof OneToManyPost) {
            return false;
        }

        Gate::authorize('update', $record);

        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'body' => ['sometimes', 'required', 'string', 'max:5000'],
            'attachment' => [
                'sometimes',
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }
}
