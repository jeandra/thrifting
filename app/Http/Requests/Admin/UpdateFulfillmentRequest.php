<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFulfillmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['process', 'pack', 'ship', 'deliver'])],
            'carrier' => ['required_if:action,ship', 'nullable', 'string', 'max:60'],
            'tracking_number' => ['required_if:action,ship', 'nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9-]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'carrier.required_if' => 'Isi nama kurir sebelum menandai pesanan dikirim.',
            'tracking_number.required_if' => 'Isi nomor resi sebelum menandai pesanan dikirim.',
            'tracking_number.regex' => 'Nomor resi hanya boleh berisi huruf, angka, dan tanda hubung.',
        ];
    }
}
