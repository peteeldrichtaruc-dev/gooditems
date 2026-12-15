<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    protected $fillable = ['product_id', 'product_name', 'sku', 'unit_price_cents', 'quantity', 'line_cents'];

    /** @return BelongsTo<SubOrder, $this> */
    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    /** @return HasOne<Review, $this> */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /** @return BelongsTo<Product, $this> null once the seller deleted the product */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
