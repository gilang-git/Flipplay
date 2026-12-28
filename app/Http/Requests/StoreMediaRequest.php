<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH');

        // Judul tidak boleh duplikat, kecuali dengan media itu sendiri saat update.
        $uniqueTitle = Rule::unique('media', 'title')->ignore($this->route('medium'));

        return [
            'title' => $isPatch
                ? ['sometimes', 'required', 'string', 'max:255', $uniqueTitle]
                : ['required', 'string', 'max:255', $uniqueTitle],
            'type' => $isPatch ? 'sometimes|required|string|in:movie,series' : 'required|string|in:movie,series',
            'genre' => $isPatch ? 'sometimes|required|string|max:255' : 'required|string|max:255',
            'release_year' => $isPatch ? 'sometimes|required|integer|min:1900' : 'required|integer|min:1900',
            'description' => 'nullable|string',
            // mimes memeriksa isi file, bukan hanya ekstensinya. max dalam kilobyte (2048 = 2 MB).
            'thumbnail' => $isPatch
                ? 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:2048'
                : 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi',
            'title.unique' => 'Judul media sudah terdaftar, tidak boleh duplikat',
            'type.required' => 'Jenis media wajib diisi',
            'type.in' => 'Jenis media harus movie atau series',
            'genre.required' => 'Genre media wajib diisi',
            'release_year.required' => 'Tahun rilis wajib diisi',
            'release_year.integer' => 'Tahun rilis harus berupa angka',
            'release_year.min' => 'Tahun rilis minimal 1900',
            'title.max' => 'Judul media maksimal 255 karakter',
            'genre.max' => 'Genre maksimal 255 karakter',
            'thumbnail.image' => 'Thumbnail harus berupa gambar',
            'thumbnail.mimes' => 'Format thumbnail harus JPG, JPEG, PNG, atau WEBP',
            'thumbnail.max' => 'Ukuran thumbnail maksimal 2 MB',
        ];
    }
}
