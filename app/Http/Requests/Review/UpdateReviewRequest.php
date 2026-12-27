<?php

namespace App\Http\Requests\Review;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isBuyer();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Rating bintang (1-5) wajib diisi.',
            'rating.integer' => 'Rating harus berupa angka bulat antara 1 sampai 5.',
            'rating.between' => 'Rating harus antara 1 sampai 5 bintang.',
            'comment.max' => 'Komentar ulasan maksimal 1000 karakter.',
        ];
    }
}
