<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsedDeviceQcReport extends Model
{
    use HasFactory;

    public const RESULT_PASSED = 'passed';

    public const RESULT_PASSED_WITH_NOTES = 'passed_with_notes';

    public const RESULT_FAILED = 'failed';

    /**
     * 8 hạng mục kiểm định kỹ thuật tiêu chuẩn tại D&D Store.
     *
     * @var array<string, string>
     */
    public const CHECKLIST_LABELS = [
        'screen' => 'Màn hình & cảm ứng (không ám ố, không điểm chết)',
        'biometrics' => 'Face ID / Touch ID & cảm biến',
        'cameras' => 'Camera trước / sau & lấy nét quang học',
        'audio' => 'Loa trong, loa ngoài & micro đàm thoại',
        'connectivity' => 'Wi-Fi, Bluetooth, 5G & khe SIM',
        'charging_battery' => 'Cổng sạc, sạc nhanh & độ chai pin thực tế',
        'buttons_frame' => 'Phím vật lý, rung & khung viền ngoại hình',
        'original_parts' => 'Mainboard zin nguyên bản, không dính iCloud/MDM',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'used_device_unit_id',
        'inspector_id',
        'checklist',
        'overall_result',
        'summary_note',
        'inspected_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'inspected_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<UsedDeviceUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(UsedDeviceUnit::class, 'used_device_unit_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function passedCount(): int
    {
        $checklist = is_array($this->checklist) ? $this->checklist : [];

        return collect($checklist)->filter(fn ($val): bool => (bool) $val)->count();
    }

    public function totalChecks(): int
    {
        return count(self::CHECKLIST_LABELS);
    }

    public function resultLabel(): string
    {
        return match ($this->overall_result) {
            self::RESULT_PASSED => 'Đạt chuẩn 100%',
            self::RESULT_PASSED_WITH_NOTES => 'Đạt (có lưu ý)',
            self::RESULT_FAILED => 'Không đạt QC',
            default => (string) $this->overall_result,
        };
    }
}
