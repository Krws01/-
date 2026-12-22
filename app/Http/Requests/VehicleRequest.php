<?php

namespace App\Http\Requests;

use App\Models\Vehicle;
use App\Support\Phone;
use App\Support\PlateNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // الصلاحيات في الـ routes
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'plate_number'     => PlateNormalizer::display($this->input('plate_number')),
            'plate_normalized' => PlateNormalizer::normalize($this->input('plate_number')),
            'driver_phone'     => Phone::normalize($this->input('driver_phone')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('vehicle')?->id;

        return [
            'plate_number'     => ['required', 'string', 'max:30'],
            'plate_normalized' => ['required', 'min:2', Rule::unique('vehicles', 'plate_normalized')->ignore($id)],
            'vehicle_type'     => ['required', Rule::in(array_keys(Vehicle::TYPES))],
            'driver_name'      => ['nullable', 'string', 'max:100'],
            'driver_phone'     => ['nullable', 'regex:/^\d{7,15}$/'],
            'organization'     => ['nullable', 'string', 'max:150'],
            'permit_category'  => ['required', Rule::in(array_keys(Vehicle::CATEGORIES))],
            'note_level'       => ['required', Rule::in(array_keys(Vehicle::NOTE_LEVELS))],
            'special_notes'    => ['nullable', 'string', 'max:1000'],
            'valid_until'      => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'plate_number.required'     => 'رقم اللوحة مطلوب.',
            'plate_normalized.required' => 'رقم اللوحة غير صالح.',
            'plate_normalized.min'      => 'رقم اللوحة قصير جداً.',
            'plate_normalized.unique'   => 'هذه اللوحة مسجّلة مسبقاً.',
            'driver_phone.regex'        => 'رقم الجوال غير صحيح.',
            'vehicle_type.in'           => 'نوع المركبة غير صحيح.',
            'permit_category.in'        => 'تصنيف الدخول غير صحيح.',
            'note_level.in'             => 'مستوى الملاحظة غير صحيح.',
            'valid_until.date'          => 'تاريخ الصلاحية غير صحيح.',
            'special_notes.max'         => 'الملاحظات طويلة (الحد 1000 حرف).',
        ];
    }

    /** الحقول التي تُحفظ فعلاً (بدون plate_normalized: يحسبه الموديل). */
    public function vehicleData(): array
    {
        return collect($this->validated())->except('plate_normalized')->all();
    }
}
