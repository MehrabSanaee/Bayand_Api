<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\CPG\App\Models\BayandFactors;

class BayandFactorsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Sample data for testing
        BayandFactors::create([
            'user_id' => 1, // Replace with actual user ID
            'vendor_id' => 1, // Replace with actual vendor ID
            'factor_amount' => 500000,
            'factor_num' => 'FAC-001',
            'loan_amount' => 500000,
            'about' => 'فاکتور نمونه برای تست',
            'settlement_status' => 0,
            'pay_status' => 0,
        ]);

        BayandFactors::create([
            'user_id' => 1, // Replace with actual user ID
            'vendor_id' => 1, // Replace with actual vendor ID
            'factor_amount' => 750000,
            'factor_num' => 'FAC-002',
            'loan_amount' => 750000,
            'about' => 'فاکتور نمونه دوم برای تست',
            'settlement_status' => 0,
            'pay_status' => 0,
        ]);
    }
} 