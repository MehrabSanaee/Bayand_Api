<?php

namespace Modules\Vendors\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Vendors\App\Models\VendorCategory;

class VendorsFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = \Modules\Vendors\App\Models\Vendors::class;

    /**
     * Define the model's default state.
     */
    public function definition()
    {
        return [
            'name' => $this->faker->company(),
            'type' => $this->faker->randomElement(['online', 'offline']),
            'category_id' => VendorCategory::factory(),
            'information' => $this->faker->paragraph(),
            'representative_name' => $this->faker->name(),
            'representative_degree' => $this->faker->jobTitle(),
            'representative_phone' => $this->faker->phoneNumber(),
            'email' => $this->faker->unique()->safeEmail(),
            'address' => $this->faker->address(),
            'phone' => $this->faker->phoneNumber(),
            'website' => $this->faker->url(),
            'logo' => $this->faker->imageUrl(),
            'banner' => $this->faker->imageUrl(),
            'credit_limit' => $this->faker->numberBetween(1000, 100000),
            'off_percentage' => $this->faker->numberBetween(0, 100),
            'status' => $this->faker->randomElement([0, 1]),
        ];
    }
}

