<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductQuestion>
 */
class ProductQuestionFactory extends Factory
{
    protected $model = ProductQuestion::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'user_id' => User::factory(),
            'guest_name' => null,
            'guest_phone' => null,
            'category' => fake()->randomElement(ProductQuestion::categoryKeys()),
            'question' => 'Sản phẩm này còn màu đen tại cửa hàng và có hỗ trợ trả góp 0% không ạ?',
            'answer' => null,
            'answered_by' => null,
            'answered_at' => null,
            'is_pinned' => false,
            'status' => ProductQuestion::STATUS_PUBLISHED,
        ];
    }

    public function byGuest(?string $name = null, ?string $phone = null): static
    {
        return $this->state(fn (): array => [
            'user_id' => null,
            'guest_name' => $name ?? 'Nguyễn Văn Khách',
            'guest_phone' => $phone ?? '0912345678',
        ]);
    }

    public function answered(?User $staff = null, ?string $answer = null): static
    {
        return $this->state(fn (): array => [
            'answer' => $answer ?? 'Dạ sản phẩm hiện đang còn hàng sẵn tại cửa hàng và có hỗ trợ trả góp 0% qua thẻ tín dụng ạ.',
            'answered_by' => $staff?->id ?? User::factory(),
            'answered_at' => now(),
            'status' => ProductQuestion::STATUS_PUBLISHED,
        ]);
    }

    public function pinned(): static
    {
        return $this->state(fn (): array => [
            'is_pinned' => true,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => ProductQuestion::STATUS_PENDING,
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn (): array => [
            'status' => ProductQuestion::STATUS_HIDDEN,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => ProductQuestion::STATUS_PUBLISHED,
        ]);
    }
}
