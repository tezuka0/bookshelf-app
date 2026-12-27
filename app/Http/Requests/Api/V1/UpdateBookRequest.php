<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\UpdateBookRequest as WebUpdateBookRequest;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * 公開 API の書籍更新。
 *
 * Web の UpdateBookRequest のルールと文言をそのまま使い、登録者の user_id を加える。
 */
class UpdateBookRequest extends WebUpdateBookRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        return [
            ...$rules,
            // Web 版は任意入力だが、公開 API では必須
            'isbn' => ['required', ...$rules['isbn']],
            'published_date' => ['required', ...$rules['published_date']],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'genres.*' => ['integer', 'exists:genres,id'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'isbn.required' => 'ISBNは必須です。',
            'published_date.required' => '出版日は必須です。',
            'user_id.required' => '登録者IDは必須です。',
            'user_id.integer' => '登録者IDは整数で指定してください。',
            'user_id.exists' => '指定された登録者は存在しません。',
            'genres.*.integer' => 'ジャンルIDは整数で指定してください。',
        ];
    }
}
