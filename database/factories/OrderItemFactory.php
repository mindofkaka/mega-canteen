<?php

namespace Database\Factories;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'menu_id' => Menu::factory(),
            'menu_name' => fake()->words(2, true),
            'unit_price' => 15000,
            'quantity' => 1,
            'subtotal' => 15000,
            'is_pre_order' => false,
        ];
    }

    /**
     * Indicate that the item was ordered as a pre-order.
     */
    public function preOrder(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_pre_order' => true,
        ]);
    }
}
