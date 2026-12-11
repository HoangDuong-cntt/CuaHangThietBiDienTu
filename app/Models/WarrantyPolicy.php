<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class WarrantyPolicy extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'product_id',
        'coverage_scope',
        'exclusions',
        'replacement_terms',
        'process',
        'estimated_processing_time',
        'receiving_branches',
        'extended_plans',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'extended_plans' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsToMany<Branch, $this>
     */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class);
    }
}
