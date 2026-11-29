<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Tạo thêm vài tài khoản khách hàng để dữ liệu review phong phú
        $customersData = [
            [
                'name' => 'Trần Thị Mai',
                'email' => 'tranmai@gmail.com',
                'phone' => '0912345678',
            ],
            [
                'name' => 'Lê Hoàng Long',
                'email' => 'hoanglong.le@gmail.com',
                'phone' => '0987654321',
            ],
            [
                'name' => 'Phạm Quốc Bảo',
                'email' => 'quocbao.tech@gmail.com',
                'phone' => '0933221100',
            ],
        ];

        $users = [];
        // Lấy khách hàng mặc định nếu có
        $defaultCustomer = User::where('email', 'customer@smarttech.vn')->first();
        if ($defaultCustomer) {
            $users[] = $defaultCustomer;
        }

        foreach ($customersData as $data) {
            $users[] = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'password' => Hash::make('password123'),
                    'role' => 'customer',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        // 2. Lấy danh sách sản phẩm và biến thể
        $products = Product::with('variants')->has('variants')->limit(5)->get();
        if ($products->isEmpty()) {
            return;
        }

        $sampleReviews = [
            [
                'rating' => 5,
                'comment' => 'Máy dùng cực kỳ mượt mà, màn hình 120Hz siêu nét. Thiết kế cao cấp, cầm đầm tay. Đóng gói 3 lớp xốp khí rất cẩn thận, giao hàng chỉ mất 1 ngày rưỡi!',
                'images' => [
                    'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=600&auto=format&fit=crop&q=80',
                    'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=600&auto=format&fit=crop&q=80',
                ],
                'status' => 'approved',
                'admin_reply' => 'D&D trân trọng cảm ơn bạn đã tin tưởng và đánh giá 5 sao! Chúc bạn có những phút giây trải nghiệm công nghệ tuyệt vời cùng sản phẩm nhé!',
            ],
            [
                'rating' => 5,
                'comment' => 'Hàng chính hãng chuẩn 100%, nguyên seal, bảo hành điện tử kích hoạt ngay sau khi nhận. Pin trâu on-screen liên tục được hơn 8 tiếng. Rất hài lòng!',
                'images' => [
                    'https://images.unsplash.com/photo-1580910051074-3eb694886505?w=600&auto=format&fit=crop&q=80',
                ],
                'status' => 'approved',
                'admin_reply' => null,
            ],
            [
                'rating' => 4,
                'comment' => 'Sản phẩm tốt đúng như mô tả, phụ kiện đầy đủ. Trừ 1 sao vì shipper giao hàng hơi muộn vào buổi tối, nhưng anh giao hàng thái độ nhiệt tình nên vẫn đánh giá tốt.',
                'images' => null,
                'status' => 'approved',
                'admin_reply' => 'D&D chân thành xin lỗi quý khách vì sự bất tiện về khung giờ giao hàng. Shop đã làm việc lại với đối tác vận chuyển để đảm bảo thời gian giao hàng thuận tiện nhất cho bạn trong các đơn hàng tới!',
            ],
            [
                'rating' => 5,
                'comment' => 'Âm thanh hay, mic thu âm trong trẻo. Dùng họp online và giải trí nghe nhạc rất sướng. Nhân viên tư vấn nhiệt tình, hướng dẫn kết nối chi tiết.',
                'images' => null,
                'status' => 'pending', // Chờ duyệt để admin test
                'admin_reply' => null,
            ],
            [
                'rating' => 3,
                'comment' => 'Tạm ổn trong tầm giá. Màu sắc bên ngoài hơi đậm hơn so với ảnh chụp trên web một chút, nhưng máy hoạt động bình thường.',
                'images' => null,
                'status' => 'approved',
                'admin_reply' => 'Cảm ơn đóng góp ý kiến của quý khách! Do điều kiện ánh sáng chụp studio chuyên nghiệp nên màu sắc có thể có chút sai lệch nhẹ. Shop sẽ bổ sung thêm ảnh thực tế ngoài trời để khách hàng dễ hình dung hơn ạ.',
            ],
        ];

        $reviewIndex = 0;

        foreach ($products as $product) {
            $variant = $product->variants->first();
            if (! $variant) {
                continue;
            }

            foreach ($users as $userIndex => $user) {
                // Tạo một đơn hàng completed mẫu cho user này
                $orderCode = 'ORD-'.strtoupper(Str::random(8));

                $order = Order::updateOrCreate(
                    [
                        'order_code' => $orderCode,
                    ],
                    [
                        'user_id' => $user->id,
                        'receiver_name' => $user->name,
                        'receiver_phone' => $user->phone ?? '0901234567',
                        'shipping_address' => 'Số 88 Đường Lý Thường Kiệt, Quận 10, TP. Hồ Chí Minh',
                        'subtotal' => $variant->price,
                        'discount_amount' => 0,
                        'shipping_fee' => 30000,
                        'total_amount' => $variant->price + 30000,
                        'status' => 'completed',
                        'payment_method' => 'cod',
                        'payment_status' => 'paid',
                        'delivered_at' => now()->subDays(rand(2, 10)),
                        'created_at' => now()->subDays(rand(10, 30)),
                    ]
                );

                $orderItem = OrderItem::updateOrCreate(
                    [
                        'order_id' => $order->id,
                        'product_variant_id' => $variant->id,
                    ],
                    [
                        'product_name' => $product->name,
                        'variant_info' => trim(($variant->ram ? $variant->ram.' - ' : '').($variant->storage ?? '').' '.($variant->color_name ?? '')),
                        'quantity' => 1,
                        'unit_price' => $variant->price,
                        'total_price' => $variant->price,
                        'warranty_expires_at' => now()->addYear(),
                    ]
                );

                OrderStatusHistory::updateOrCreate(
                    [
                        'order_id' => $order->id,
                        'status' => 'completed',
                    ],
                    [
                        'description' => 'Đơn hàng đã được giao thành công và hoàn tất.',
                        'changed_by' => null,
                    ]
                );

                // Gán đánh giá cho order item này (nếu chưa có)
                $template = $sampleReviews[$reviewIndex % count($sampleReviews)];
                $reviewIndex++;

                Review::updateOrCreate(
                    [
                        'order_item_id' => $orderItem->id,
                    ],
                    [
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'rating' => $template['rating'],
                        'comment' => $template['comment'],
                        'images' => $template['images'],
                        'admin_reply' => $template['admin_reply'],
                        'status' => $template['status'],
                        'created_at' => now()->subDays(rand(1, 7)),
                    ]
                );
            }
        }
    }
}
