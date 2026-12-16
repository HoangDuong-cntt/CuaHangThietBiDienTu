<?php

namespace App\Http\Requests;

use App\Models\TradeInRequest;
use App\Services\TradeInSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StoreTradeInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $settings = app(TradeInSettings::class);
        $profileKeys = array_keys($settings->conditionProfiles());
        $validOptions = $settings->validOptionKeysByQuestion();

        return [
            'trade_in_device_id' => ['nullable', 'integer', 'exists:trade_in_devices,id'],
            'custom_device_name' => ['nullable', 'string', 'max:180', 'required_without:trade_in_device_id'],
            'device_profile' => ['nullable', Rule::in($profileKeys)],
            'customer_device_id' => Schema::hasTable('devices')
                ? ['nullable', 'integer', 'exists:devices,id']
                : ['nullable', 'integer'],
            'device_serial_imei' => ['nullable', 'string', 'max:80'],
            'condition' => ['required', 'array'],
            'condition.power' => ['required', Rule::in($validOptions['power'] ?? ['perfect'])],
            'condition.screen' => ['required', Rule::in($validOptions['screen'] ?? ['perfect'])],
            'condition.body' => ['required', Rule::in($validOptions['body'] ?? ['perfect'])],
            'condition.accessories' => ['required', Rule::in($validOptions['accessories'] ?? ['device_only'])],
            'condition.no_lock' => ['required', 'accepted'],
            'trade_mode' => ['required', Rule::in([TradeInRequest::MODE_UPGRADE, TradeInRequest::MODE_SELL_ONLY])],
            'target_product_id' => ['nullable', 'integer', 'exists:products,id'],
            'target_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^(0[3|5|7|8|9])[0-9]{8}$/'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'appointment_date' => ['nullable', 'date', 'after_or_equal:today'],
            'appointment_slot' => ['nullable', 'string', Rule::in(array_keys($settings->appointmentSlots()))],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:4'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'custom_device_name.required_without' => 'Vui lòng chọn thiết bị cũ trong bảng giá hoặc nhập tên thiết bị của bạn.',
            'condition.no_lock.accepted' => 'Thiết bị cần không dính khóa iCloud / Google / Samsung / MDM để đủ điều kiện thu mua.',
            'customer_name.required' => 'Vui lòng nhập họ tên liên hệ.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại liên hệ.',
            'customer_phone.regex' => 'Số điện thoại không hợp lệ (cần đúng 10 số đầu 03, 05, 07, 08, 09).',
            'appointment_date.after_or_equal' => 'Ngày hẹn thẩm định phải từ hôm nay trở đi.',
            'photos.max' => 'Chỉ được tải lên tối đa 4 ảnh chụp thiết bị.',
            'photos.*.image' => 'Tệp tải lên phải là hình ảnh hợp lệ (JPG, PNG, WEBP).',
            'photos.*.max' => 'Mỗi ảnh không được vượt quá 4MB.',
        ];
    }
}
