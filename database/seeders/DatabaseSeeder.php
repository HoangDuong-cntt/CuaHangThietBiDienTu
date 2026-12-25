<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            UserSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            ProductSeeder::class,
            WarrantyPolicySeeder::class,
            CouponSeeder::class,
            BannerSeeder::class,
            HomepageMarketingSeeder::class,
            MarketingVideoSeeder::class,
            TechNewsSeeder::class,
            TradeInDeviceSeeder::class,
            ReviewSeeder::class,
        ]);
    }
}
