<?php

namespace App\Models;

use App\Enums\MenuStatus;
use Database\Factories\MenuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property int $price
 * @property string $category
 * @property int $stock
 * @property MenuStatus $status
 * @property bool $is_available
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'description', 'price', 'category', 'stock', 'status', 'is_available'])]
class Menu extends Model
{
    /** @use HasFactory<MenuFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'status' => MenuStatus::class,
            'is_available' => 'boolean',
        ];
    }

    /**
     * Get order items referencing this menu.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Determine whether the menu should be visible and orderable in the siswa catalog.
     */
    public function isOrderable(): bool
    {
        return in_array($this->status, [MenuStatus::Available, MenuStatus::PreOrder], true);
    }

    /**
     * Determine whether the menu is marked as pre-order.
     */
    public function isPreOrder(): bool
    {
        return $this->status === MenuStatus::PreOrder;
    }

    /**
     * Format the menu price in Indonesian Rupiah.
     */
    public function formattedPrice(): string
    {
        return 'Rp '.number_format($this->price, 0, ',', '.');
    }
}
