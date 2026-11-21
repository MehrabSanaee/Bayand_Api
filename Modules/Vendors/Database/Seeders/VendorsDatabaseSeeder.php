<?php

namespace Modules\Vendors\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Loan\App\Models\Loan;
use Modules\Vendors\App\Models\VendorCategory;
use Modules\Vendors\App\Models\Vendors;

class VendorsDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        // ایجاد داده‌های نمونه برای جدول vendors_category
        $categories = VendorCategory::factory()->count(5)->create();

        // ایجاد داده‌های نمونه برای جدول vendors
        $vendors = Vendors::factory()->count(10)->create()->each(function ($vendor) use ($categories) {
            $vendor->category_id = $categories->random()->id;
            $vendor->save();
        });

    }
}
