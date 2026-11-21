<?php

namespace Modules\Vendors\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class VendorsLoanFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = \Modules\Vendors\App\Models\VendorsLoan::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [];
    }
}

