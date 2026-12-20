<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * authorize()・attributes()・messages() は StoreGenreRequest のものをそのまま使う。
 */
class UpdateGenreRequest extends StoreGenreRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * 編集中のジャンル自身は、ジャンル名の重複チェックから外す。
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('genres', 'name')->ignore($this->route('genre')),
            ],
        ];
    }
}
