<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'placement' => Banner::PLACEMENT_HERO_MAIN,
            'category_id' => null,
            'coupon_id' => null,
            'title' => fake()->sentence(5),
            'alt_text' => null,
            'tab_label' => fake()->words(3, true),
            'badge_text' => fake()->randomElement(['ƯU ĐÃI HOT', 'FLASH SALE', 'FLAGSHIP 2026', 'MỚI RA MẮT']),
            'subtitle' => fake()->sentence(10),
            'image_url' => '/images/banners/hero-laptop-ai.jpg',
            'mobile_image_url' => null,
            'link_url' => '/shop?category=laptop',
            'open_in_new_tab' => false,
            'cta_text' => 'Khám phá ngay',
            'sort_order' => fake()->numberBetween(1, 20),
            'show_overlay' => true,
            'theme_preset' => 'default',
            'bg_color' => null,
            'text_color' => null,
            'is_active' => true,
            'starts_at' => null,
            'expires_at' => null,
            'display_delay_seconds' => 2,
            'popup_frequency' => 'once_per_day',
            'popup_scope' => 'home',
            'impressions_count' => 0,
            'clicks_count' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function topBar(): static
    {
        return $this->state(fn (array $attributes): array => [
            'placement' => Banner::PLACEMENT_TOP_BAR,
            'tab_label' => null,
            'theme_preset' => 'crimson',
        ]);
    }

    public function heroSide(): static
    {
        return $this->state(fn (array $attributes): array => [
            'placement' => Banner::PLACEMENT_HERO_SIDE,
            'tab_label' => null,
        ]);
    }

    public function midStrip(): static
    {
        return $this->state(fn (array $attributes): array => [
            'placement' => Banner::PLACEMENT_MID_STRIP,
            'tab_label' => null,
        ]);
    }

    public function categoryBanner(?int $categoryId = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'placement' => Banner::PLACEMENT_CATEGORY_BANNER,
            'category_id' => $categoryId,
            'tab_label' => null,
        ]);
    }

    public function brandSpotlight(): static
    {
        return $this->state(fn (array $attributes): array => [
            'placement' => Banner::PLACEMENT_BRAND_SPOTLIGHT,
            'tab_label' => null,
        ]);
    }

    public function popup(): static
    {
        return $this->state(fn (array $attributes): array => [
            'placement' => Banner::PLACEMENT_POPUP,
            'tab_label' => null,
            'display_delay_seconds' => 1,
            'popup_frequency' => 'once_per_day',
        ]);
    }

    public function floatingCorner(): static
    {
        return $this->state(fn (array $attributes): array => [
            'placement' => Banner::PLACEMENT_FLOATING_CORNER,
            'tab_label' => null,
        ]);
    }

    public function withMobileImage(string $url = '/images/banners/popup-weekend-sale.jpg'): static
    {
        return $this->state(fn (array $attributes): array => [
            'mobile_image_url' => $url,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => true,
            'starts_at' => now()->addDay(),
            'expires_at' => now()->addDays(5),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => true,
            'starts_at' => now()->subDays(5),
            'expires_at' => now()->subHour(),
        ]);
    }
}
