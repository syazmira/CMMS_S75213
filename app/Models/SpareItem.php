<?php

namespace App\Models;

use Database\Factories\SpareItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'description', 'stock_unit', 'quantity', 'reorder_level'])]
class SpareItem extends Model
{
    /** @use HasFactory<SpareItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'reorder_level' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<SpareMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(SpareMovement::class);
    }

    public function isLowStock(): bool
    {
        return bccomp((string) $this->quantity, (string) $this->reorder_level, 2) <= 0;
    }

    public function isOutOfStock(): bool
    {
        return bccomp((string) $this->quantity, '0', 2) <= 0;
    }
}
