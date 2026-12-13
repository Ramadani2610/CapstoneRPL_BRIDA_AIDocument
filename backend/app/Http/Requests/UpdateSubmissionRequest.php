<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $wajibAtauSometimes = $this->expectsJson() ? 'sometimes' : 'required';

        return [
            'judul' => [$wajibAtauSometimes, 'string', 'min:3', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'opd' => [$wajibAtauSometimes, 'string', 'max:255'],
            'kategori' => ['nullable', 'string', 'max:100'],
        ];
    }
}
