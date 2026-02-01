<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTranslationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $translation = $this->route('translation');
        $locale = $this->input('locale', $translation?->locale);
        $key = $this->input('key', $translation?->key);

        return [
            'key' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('translations', 'key')
                    ->ignore($translation?->id)
                    ->where(fn ($query) => $query->where('locale', $locale)),
            ],
            'locale' => [
                'sometimes',
                'string',
                'max:10',
                Rule::unique('translations', 'locale')
                    ->ignore($translation?->id)
                    ->where(fn ($query) => $query->where('key', $key)),
            ],
            'value' => ['sometimes', 'string'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:50'],
        ];
    }
}
