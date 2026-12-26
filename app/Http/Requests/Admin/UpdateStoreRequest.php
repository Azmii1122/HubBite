<?php

namespace App\Http\Requests\Admin;

use App\Models\Store;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('slug')) {
            $normalized = strtolower(trim((string) $this->input('slug')));
            $this->merge([
                'slug' => $normalized !== '' ? $normalized : null,
            ]);
        }

        if ($this->has('user_id') && trim((string) $this->input('user_id')) === '') {
            $this->merge(['user_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeStore = $this->route('store');
        $storeId = $routeStore instanceof Store ? $routeStore->id : $routeStore;

        return [
            'user_id' => ['nullable', 'integer', 'exists:users,user_id'],
            'store_name' => ['required', 'string', 'max:150'],
            'slug' => [
                'nullable',
                'string',
                'max:160',
                'alpha_dash',
                Rule::unique('stores', 'slug')->ignore($storeId),
            ],
            'campus_hub' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['nullable', 'string', 'max:500'],
            'contact' => ['nullable', 'string', 'max:50'],
            'opening_time' => ['required', 'string', 'max:10'],
            'closing_time' => ['required', 'string', 'max:10'],
            'store_status' => ['required', 'string', Rule::in(['open', 'closed'])],
            'crowd_status' => ['required', 'string', Rule::in(['low', 'medium', 'high'])],
            'is_live' => ['sometimes', 'boolean'],
            'is_verified' => ['sometimes', 'boolean'],
            'allow_delivery' => ['sometimes', 'boolean'],
            'is_popular' => ['sometimes', 'boolean'],
            'distance' => ['nullable', 'string', 'max:50'],
            'delivery_time' => ['nullable', 'string', 'max:50'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'avatar_url' => ['nullable', 'url', 'max:1000'],
            'banner_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'banner_image_url' => ['nullable', 'url', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.exists' => 'Akun pemilik toko yang dipilih tidak ditemukan.',
            'store_name.required' => 'Nama toko / warung wajib diisi.',
            'store_name.max' => 'Nama toko maksimal 150 karakter.',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'slug.unique' => 'Slug toko ini sudah digunakan oleh toko lain.',
            'opening_time.required' => 'Jam buka wajib diisi.',
            'closing_time.required' => 'Jam tutup wajib diisi.',
            'store_status.required' => 'Status operasional toko wajib dipilih.',
            'store_status.in' => 'Status operasional toko harus open atau closed.',
            'crowd_status.required' => 'Status keramaian toko wajib dipilih.',
            'crowd_status.in' => 'Status keramaian toko harus low, medium, atau high.',
            'avatar.image' => 'Logo/avatar toko harus berupa file gambar.',
            'banner_image.image' => 'Banner toko harus berupa file gambar.',
        ];
    }
}
