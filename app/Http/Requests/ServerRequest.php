<?php

namespace App\Http\Requests;

use App\Support\Country;
use App\Support\OvpnConfig;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ServerRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:64', function (string $attribute, mixed $value, Closure $fail) {
                if (blank($this->input('flag')) && Country::codeFor($value) === null) {
                    $fail('Negara ini tidak ada di daftar, jadi benderanya tidak bisa dipilih otomatis. Pilih dari daftar atau isi kolom Bendera.');
                }
            }],
            'flag' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail) {
                $isUrl = preg_match('~^https?://~i', $value) && filter_var($value, FILTER_VALIDATE_URL);
                // Anything else is the name of an image bundled in the app, such as "russia".
                if (! $isUrl && ! preg_match('/^[a-z0-9_-]+$/i', $value)) {
                    $fail('Bendera harus berupa URL gambar yang diawali http, atau nama bendera bawaan aplikasi (contoh: russia).');
                }
            }],
            'status' => ['required', 'integer', 'in:0,1'],
            // Not called "password": Laravel drops that field from the form after a failed validation.
            'vpn_username' => ['nullable', 'string', 'max:255'],
            'vpn_password' => ['nullable', 'string', 'max:255'],
            'config_udp' => ['nullable', 'required_without:config_tcp', 'string', $this->configRule('udp')],
            'config_tcp' => ['nullable', 'string', $this->configRule('tcp')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['config_udp.required_without' => 'Isi minimal satu config, UDP atau TCP.'];
    }

    /** @return array<string, mixed> */
    public function serverData(): array
    {
        $data = $this->validated();

        return [
            'name' => $data['name'],
            'country' => $data['country'],
            'flag' => $data['flag'] ?? Country::flagUrl(Country::codeFor($data['country'])),
            'status' => $data['status'],
            'username' => $data['vpn_username'] ?? null,
            'password' => $data['vpn_password'] ?? null,
            'config_udp' => $data['config_udp'] ?? null,
            'config_tcp' => $data['config_tcp'] ?? null,
        ];
    }

    private function configRule(string $expected): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($expected) {
            $config = OvpnConfig::parse($value);

            if ($config === null) {
                $fail('Config ini tidak punya baris "remote", jadi aplikasi tidak tahu harus terhubung ke mana.');
            } elseif ($config->protocol !== null && $config->protocol !== $expected) {
                $fail('Isi config ini memakai '.strtoupper($config->protocol).', tetapi ditaruh di kolom '.strtoupper($expected).'.');
            }
        };
    }
}
