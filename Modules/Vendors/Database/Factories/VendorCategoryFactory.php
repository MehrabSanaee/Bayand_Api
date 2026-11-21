<?php

namespace Modules\Vendors\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Vendors\App\Models\VendorCategory;

class VendorCategoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = VendorCategory::class;

    /**
     * Define the model's default state.
     */
    public function definition()
    {
        return [
            'name' => $this->faker->word(),
            'pic' => $this->faker->imageUrl(),
            'status' => $this->faker->randomElement([0, 1]),
        ];
    }
}

