<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\UserAddress;
use App\Services\ProvinceOpenApiService;
use App\Services\VietnamAddressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VietnamAddressServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Storage::fake('local');
        $this->fakeProvinceOpenApi();
    }

    /**
     * Giả lập phản hồi từ provinces.open-api.vn cho các test đơn vị.
     */
    private function fakeProvinceOpenApi(): void
    {
        Http::fake([
            'https://provinces.open-api.vn/api/v2/p/' => Http::response([
                ['code' => 66, 'name' => 'Tỉnh Đắk Lắk', 'codename' => 'dak_lak'],
                ['code' => 56, 'name' => 'Tỉnh Khánh Hòa', 'codename' => 'khanh_hoa'],
                ['code' => 75, 'name' => 'Tỉnh Đồng Nai', 'codename' => 'dong_nai'],
            ], 200),
            'https://provinces.open-api.vn/api/v2/p/66?depth=2' => Http::response([
                'code' => 66,
                'name' => 'Tỉnh Đắk Lắk',
                'wards' => [
                    ['code' => 24400, 'name' => 'Xã M’Drắk'],
                    ['code' => 24401, 'name' => 'Xã Cư Prao'],
                    ['code' => 24402, 'name' => 'Xã Ea Riêng'],
                    ['code' => 24403, 'name' => 'Xã Krông Á'],
                ],
            ], 200),
            'https://provinces.open-api.vn/api/v2/p/56?depth=2' => Http::response([
                'code' => 56,
                'name' => 'Tỉnh Khánh Hòa',
                'wards' => [
                    ['code' => 22300, 'name' => 'Phường Bắc Nha Trang'],
                    ['code' => 22301, 'name' => 'Phường Tây Nha Trang'],
                    ['code' => 22302, 'name' => 'Phường Nam Nha Trang'],
                    ['code' => 22303, 'name' => 'Phường Nha Trang'],
                    ['code' => 22304, 'name' => 'Phường Cam Ranh'],
                    ['code' => 22305, 'name' => 'Phường Cam Linh'],
                ],
            ], 200),
            'https://provinces.open-api.vn/api/v2/p/75?depth=2' => Http::response([
                'code' => 75,
                'name' => 'Tỉnh Đồng Nai',
                'wards' => [
                    ['code' => 25900, 'name' => 'Phường Thủ Dầu Một'],
                ],
            ], 200),
            'https://provinces.open-api.vn/api/v2/w/from-legacy/*' => function (Request $request) {
                $legacyCode = (int) ($request['legacy_code'] ?? 0);
                $legacyName = mb_strtolower((string) ($request['legacy_name'] ?? ''));

                if ($legacyCode === 24415 || str_contains($legacyName, 'krông jing') || str_contains($legacyName, 'm\'đrắk') || str_contains($legacyName, 'ea lai')) {
                    return Http::response([
                        [
                            'source_code' => $legacyCode ?: 24415,
                            'ward' => [
                                'code' => 24400,
                                'name' => 'Xã M’Drắk',
                                'province_code' => 66,
                            ],
                        ],
                    ], 200);
                }

                if ($legacyCode === 22324 || str_contains($legacyName, 'vĩnh phước') || str_contains($legacyName, 'vĩnh thọ')) {
                    return Http::response([
                        [
                            'source_code' => $legacyCode ?: 22324,
                            'ward' => [
                                'code' => 22300,
                                'name' => 'Phường Bắc Nha Trang',
                                'province_code' => 56,
                            ],
                        ],
                    ], 200);
                }

                if ($legacyCode === 25901 || str_contains($legacyName, 'phú cường')) {
                    return Http::response([
                        [
                            'source_code' => $legacyCode ?: 25901,
                            'ward' => [
                                'code' => 25900,
                                'name' => 'Phường Thủ Dầu Một',
                                'province_code' => 75,
                            ],
                        ],
                    ], 200);
                }

                return Http::response([], 200);
            },
        ]);
    }

    /**
     * Kiểm tra các tỉnh thành chuẩn 34 tỉnh giữ nguyên 100%.
     */
    public function test_normalize_to_34_with_official_provinces(): void
    {
        $this->assertSame('Thành phố Hà Nội', VietnamAddressService::normalizeTo34('Thành phố Hà Nội'));
        $this->assertSame('Thành phố Hồ Chí Minh', VietnamAddressService::normalizeTo34('Thành phố Hồ Chí Minh'));
        $this->assertSame('Thành phố Đà Nẵng', VietnamAddressService::normalizeTo34('Thành phố Đà Nẵng'));
        $this->assertSame('Tỉnh Đắk Lắk', VietnamAddressService::normalizeTo34('Tỉnh Đắk Lắk'));
        $this->assertSame('Tỉnh Khánh Hòa', VietnamAddressService::normalizeTo34('Tỉnh Khánh Hòa'));
        $this->assertSame('Tỉnh Đồng Nai', VietnamAddressService::normalizeTo34('Tỉnh Đồng Nai'));
        $this->assertSame('Thành phố Cần Thơ', VietnamAddressService::normalizeTo34('Thành phố Cần Thơ'));
        $this->assertSame('Thành phố Hải Phòng', VietnamAddressService::normalizeTo34('Thành phố Hải Phòng'));
    }

    /**
     * Kiểm tra quy đổi không dấu, chữ hoa/thường và có tiền tố khác nhau cho 34 tỉnh chuẩn.
     */
    public function test_normalize_to_34_with_non_accented_and_prefix_variations(): void
    {
        $this->assertSame('Tỉnh Đắk Lắk', VietnamAddressService::normalizeTo34('dak lak'));
        $this->assertSame('Tỉnh Đắk Lắk', VietnamAddressService::normalizeTo34('tinh dak lak'));
        $this->assertSame('Thành phố Hồ Chí Minh', VietnamAddressService::normalizeTo34('tp ho chi minh'));
        $this->assertSame('Thành phố Hà Nội', VietnamAddressService::normalizeTo34('ha noi'));
        $this->assertSame('Thành phố Đà Nẵng', VietnamAddressService::normalizeTo34('thanh pho da nang'));
    }

    /**
     * Kiểm tra quy đổi xã/phường cũ sang mới thông qua Province Open API (from-legacy).
     */
    public function test_resolve_ward_mergers_via_open_api(): void
    {
        $this->assertSame('Xã M’Drắk', VietnamAddressService::resolveWardTo34('Tỉnh Đắk Lắk', 'Xã Krông Jing'));
        $this->assertSame('Xã M’Drắk', VietnamAddressService::resolveWardTo34('Tỉnh Đắk Lắk', 'Thị trấn M\'Đrắk', null, 24415));
        $this->assertSame('Xã M’Drắk', VietnamAddressService::resolveWardTo34('Tỉnh Đắk Lắk', 'Xã Ea Lai'));

        $this->assertSame('Phường Bắc Nha Trang', VietnamAddressService::resolveWardTo34('Tỉnh Khánh Hòa', 'Phường Vĩnh Phước'));
        $this->assertSame('Phường Bắc Nha Trang', VietnamAddressService::resolveWardTo34('Tỉnh Khánh Hòa', 'Phường Vĩnh Thọ', null, 22324));
    }

    /**
     * Kiểm tra xã vẫn còn tồn tại trong 34 tỉnh thì giữ nguyên tên chính thức.
     */
    public function test_resolve_ward_preserves_valid_34_province_wards(): void
    {
        $this->assertSame('Xã Cư Prao', VietnamAddressService::resolveWardTo34('Tỉnh Đắk Lắk', 'Xã Cư Prao'));
        $this->assertSame('Xã Ea Riêng', VietnamAddressService::resolveWardTo34('Tỉnh Đắk Lắk', 'Xã Ea Riêng'));
        $this->assertSame('Xã Krông Á', VietnamAddressService::resolveWardTo34('Tỉnh Đắk Lắk', 'Xã Krông Á'));

        $this->assertSame('Phường Cam Ranh', VietnamAddressService::resolveWardTo34('Tỉnh Khánh Hòa', 'Phường Cam Ranh'));
        $this->assertSame('Phường Cam Linh', VietnamAddressService::resolveWardTo34('Tỉnh Khánh Hòa', 'Phường Cam Linh'));
    }

    /**
     * Kiểm tra cơ chế lưu snapshot xuống ổ đĩa và tự động fallback khi cache bị xóa & API lỗi.
     */
    public function test_province_open_api_falls_back_to_local_snapshot_when_offline(): void
    {
        // Lần 1: Gọi thành công -> lưu cache + snapshot JSON
        $provinces = ProvinceOpenApiService::getProvinces34();
        $this->assertNotEmpty($provinces);
        Storage::disk('local')->assertExists('locations/province_open_api.v2.provinces.json');

        // Xóa cache và giả lập API bị lỗi 500
        Cache::flush();
        Http::fake([
            'https://provinces.open-api.vn/*' => Http::response([], 500),
        ]);

        // Lần 2: Phải đọc lại được từ snapshot trên ổ đĩa
        $fromSnapshot = ProvinceOpenApiService::getProvinces34();
        $this->assertSame($provinces, $fromSnapshot);
    }

    /**
     * Kiểm tra khi API tạm thời lỗi và chưa có snapshot vẫn fallback an toàn không crash.
     */
    public function test_resolve_ward_falls_back_gracefully_when_open_api_fails(): void
    {
        Cache::flush();
        Http::swap(new Factory);
        Http::fake([
            'https://provinces.open-api.vn/*' => Http::response([], 500),
        ]);

        $this->assertSame([], ProvinceOpenApiService::getProvinces34());
        $this->assertSame('Xã Krông Jing', VietnamAddressService::resolveWardTo34('Tỉnh Đắk Lắk', 'Xã Krông Jing'));
        $this->assertSame('Tỉnh Đắk Lắk', VietnamAddressService::normalizeTo34('tinh dak lak'));
    }

    /**
     * Kiểm tra chuyển đổi địa chỉ đầy đủ 4 cấp sang chuẩn 34 tỉnh (2 cấp: Tỉnh -> Xã).
     */
    public function test_convert_63_to_34_eliminates_district_and_maps_wards(): void
    {
        $res1 = VietnamAddressService::convert63To34('Tỉnh Đắk Lắk', 'Huyện M\'Đrắk', 'Xã Krông Jing', 'Thôn 4');
        $this->assertTrue($res1['converted']['is_changed']);
        $this->assertSame('Tỉnh Đắk Lắk', $res1['converted']['province']);
        $this->assertSame('Xã M’Drắk', $res1['converted']['ward']);
        $this->assertSame('Thôn 4, Xã M’Drắk, Tỉnh Đắk Lắk', $res1['converted']['full_address']);

        $res2 = VietnamAddressService::convert63To34('Tỉnh Khánh Hòa', 'TP. Nha Trang', 'Phường Vĩnh Phước', '42/17 Nguyễn Đình Chiểu');
        $this->assertTrue($res2['converted']['is_changed']);
        $this->assertSame('Tỉnh Khánh Hòa', $res2['converted']['province']);
        $this->assertSame('Phường Bắc Nha Trang', $res2['converted']['ward']);
        $this->assertSame('42/17 Nguyễn Đình Chiểu, Phường Bắc Nha Trang, Tỉnh Khánh Hòa', $res2['converted']['full_address']);

        $res3 = VietnamAddressService::convert63To34('Tỉnh Bình Dương', 'Thành phố Thủ Dầu Một', 'Phường Phú Cường', 'Số 10');
        $this->assertTrue($res3['converted']['is_changed']);
        $this->assertSame('Tỉnh Đồng Nai', $res3['converted']['province']);
    }

    /**
     * Kiểm tra địa chỉ đã chuẩn 34 tỉnh thì trả về is_changed = false.
     */
    public function test_convert_63_to_34_identifies_already_standardized_addresses(): void
    {
        $res = VietnamAddressService::convert63To34('Tỉnh Đắk Lắk', 'Tỉnh Đắk Lắk', 'Xã M’Drắk', 'Thôn 4');
        $this->assertFalse($res['converted']['is_changed']);
        $this->assertSame('Địa chỉ đã hoàn toàn phù hợp với chuẩn 34 tỉnh thành thống nhất.', $res['converted']['note']);
    }

    /**
     * Kiểm tra original.full_address không bị nhân đôi tên tỉnh khi district trùng province.
     */
    public function test_convert_63_to_34_deduplicates_province_in_original_full_address(): void
    {
        $res = VietnamAddressService::convert63To34('Tỉnh Khánh Hòa', 'Tỉnh Khánh Hòa', 'Phường Vĩnh Phước', '42/17 Nguyễn Đình Chiểu');
        $this->assertSame('42/17 Nguyễn Đình Chiểu, Phường Vĩnh Phước, Tỉnh Khánh Hòa', $res['original']['full_address']);
    }

    /**
     * Kiểm tra quét và loại bỏ trùng lặp địa chỉ vị trí khi chuẩn hóa sổ địa chỉ.
     */
    public function test_deduplicate_and_normalize_user_addresses(): void
    {
        $user = User::factory()->create();

        UserAddress::create([
            'user_id' => $user->id,
            'receiver_name' => 'Võ Chí Danh',
            'receiver_phone' => '0352978418',
            'province' => 'Tỉnh Đăk Lăk',
            'district' => 'Huyện M\'Đrắk',
            'ward' => 'Xã Krông Jing',
            'street_address' => 'Thôn 4',
            'is_default' => true,
        ]);

        UserAddress::create([
            'user_id' => $user->id,
            'receiver_name' => 'Võ Chí Danh',
            'receiver_phone' => '0352978418',
            'province' => 'Đắk Lắk',
            'district' => 'M\'Đrắk',
            'ward' => 'Thị trấn M\'Đrắk',
            'street_address' => 'Thôn 4',
            'is_default' => false,
        ]);

        UserAddress::create([
            'user_id' => $user->id,
            'receiver_name' => 'Võ Chí Danh',
            'receiver_phone' => '0352978418',
            'province' => 'Khánh Hòa',
            'district' => 'Nha Trang',
            'ward' => 'Phường Vĩnh Phước',
            'street_address' => '42/17 Nguyễn Đình Chiểu',
            'is_default' => false,
        ]);

        $this->assertSame(3, $user->addresses()->count());

        $result = VietnamAddressService::deduplicateAndNormalizeUserAddresses($user);

        $this->assertSame(1, $result['duplicates_removed']);
        $this->assertSame(2, $user->addresses()->count());

        $dakLakAddr = $user->addresses()->where('province', 'Tỉnh Đắk Lắk')->first();
        $this->assertNotNull($dakLakAddr);
        $this->assertSame('Xã M’Drắk', $dakLakAddr->ward);
        $this->assertTrue($dakLakAddr->is_default);

        $khanhHoaAddr = $user->addresses()->where('province', 'Tỉnh Khánh Hòa')->first();
        $this->assertNotNull($khanhHoaAddr);
        $this->assertSame('Phường Bắc Nha Trang', $khanhHoaAddr->ward);
    }
}
