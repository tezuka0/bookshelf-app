<?php

namespace App\Http\Requests;

use App\Models\ReadingPlan;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReadingPlanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // 入力チェックより先に 403 を返すため、ここで ReadingPlanPolicy の update を確認する
        return $this->user()->can('update', $this->route('reading_plan'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'target_date' => [
                'bail',
                'required',
                'date',
                'after_or_equal:today',
                // 更新すると進行中になるため、同じ書籍の進行中の計画がほかにないかを確認する
                function (string $attribute, mixed $value, Closure $fail): void {
                    $readingPlan = $this->route('reading_plan');

                    $isDuplicated = ReadingPlan::inProgress()
                        ->where('user_id', $readingPlan->user_id)
                        ->where('book_id', $readingPlan->book_id)
                        ->whereKeyNot($readingPlan->id)
                        ->exists();

                    if ($isDuplicated) {
                        $fail('この書籍は既に進行中の読書計画が存在します。');
                    }
                },
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_date.required' => '期日は必須です。',
            'target_date.date' => '期日は有効な日付形式で入力してください。',
            'target_date.after_or_equal' => '期日は今日以降の日付を指定してください。',
        ];
    }
}
