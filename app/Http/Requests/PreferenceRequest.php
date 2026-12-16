<?php

namespace App\Http\Requests;

use App\Support\Preferences;
use Illuminate\Foundation\Http\FormRequest;

class PreferenceRequest extends FormRequest
{
    private const ADMOB_UNIT = 'ca-app-pub-\d{16}\/\d{10}';

    private const AD_MANAGER_UNIT = '\/\d+(,\d+)?\/\S+';

    protected function prepareForValidation(): void
    {
        $this->merge([
            'show_ads' => $this->boolean('show_ads'),
            'redirect_app' => $this->boolean('redirect_app'),
        ]);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = [
            'show_ads' => ['boolean'],
            'redirect_app' => ['boolean'],
            'redirect_url' => ['nullable', 'required_if_accepted:redirect_app', 'url:http,https', 'max:2048'],
            'keywords' => ['nullable', 'string', 'max:1000'],
        ];

        foreach (Preferences::AD_SLOTS as $slot) {
            $rules[$slot] = ['nullable', 'string', 'regex:/^'.self::ADMOB_UNIT.'$/'];
            $rules["{$slot}2"] = ['nullable', 'string', 'max:255', 'regex:/^('.self::ADMOB_UNIT.'|'.self::AD_MANAGER_UNIT.')$/'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $messages = ['redirect_url.required_if_accepted' => 'Isi URL tujuan sebelum mengalihkan pengguna.'];

        foreach (Preferences::AD_SLOTS as $slot) {
            $messages["$slot.regex"] = 'Formatnya ca-app-pub-…/…. Kalau berisi tanda ~, itu App ID, bukan ID unit iklan.';
            $messages["{$slot}2.regex"] = 'Isi ID Ad Manager (/12345/nama-unit) atau AdMob (ca-app-pub-…/…).';
        }

        return $messages;
    }
}
