<?php

namespace Database\Factories;

use App\Enums\MenuStatus;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'price' => fake()->numberBetween(3000, 25000),
            'category' => fake()->randomElement(['makanan', 'minuman', 'snack']),
            'stock' => 10,
            'status' => MenuStatus::Available,
            'is_available' => true,
        ];
    }

    /**
     * Indicate that the menu item is sold out.
     */
    public function soldOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
            'status' => MenuStatus::SoldOut,
            'is_available' => false,
        ]);
    }

    /**
     * Indicate that the menu item is unavailable (alias of soldOut).
     */
    public function unavailable(): static
    {
        return $this->soldOut();
    }

    /**
     * Indicate that the menu item is pre-order.
     */
    public function preOrder(int $stock = 10): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => $stock,
            'status' => MenuStatus::PreOrder,
            'is_available' => true,
        ]);
    }
}
