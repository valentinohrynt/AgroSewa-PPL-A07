<?php

namespace App\Models;

use App\Models\Lender;
use App\Models\RentTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'name',
        'product_code',
        'product_description',
        'price',
        'utilization',
        'product_img',
        'lender_id',
        'created_at',
        'updated_at'
    ];

    public static function getDataProducts()
    {
        $DataProducts = static::All();
        return $DataProducts;
    }

    /**
     * Attach the current rental state to product listings without relying on
     * a continuously running scheduler.
     */
    public function scopeWithCurrentRentalStatus(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->withExists([
            'rentTransactions as current_rental_exists' => static function (Builder $rentQuery) use ($today): void {
                $rentQuery
                    ->where('is_completed', 'no')
                    ->where('rent_date', '<=', $today)
                    ->where('return_date', '>=', $today);
            },
        ]);
    }

    protected function isRented(): Attribute
    {
        return Attribute::make(
            get: static function ($value, array $attributes): string {
                if (array_key_exists('current_rental_exists', $attributes)) {
                    return (bool) $attributes['current_rental_exists'] ? 'yes' : 'no';
                }

                return (string) ($value ?? 'no');
            },
        );
    }

    public static function getDataProductsbyRentTransaction($rentTransaction)
    {
        $DataProductsbyRentTransaction = static::find($rentTransaction->product_id);;
        return $DataProductsbyRentTransaction;
    }

    public static function getDataProductsbyLenderId($id)
    {
        $DataProductsbyLenderId = static::where('lender_id', $id)->get();
        return $DataProductsbyLenderId;
    }

    public static function getDataProductsbyId($id)
    {
        $DataProductsbyId = static::findOrFail($id);
        return $DataProductsbyId;
    }

    public static function postDataProducts($name, $product_description, $price, $lender_id)
    {
        $product = new static;
        $product->name = $name;
        $product->product_description = $product_description;
        $product->price = $price;
        $product->lender_id = $lender_id;
        $product->save();

        return $product;
    }
    
    public function lender()
    {
        return $this->belongsTo(Lender::class);
    }

    public static function patchDataProducts($id, $name, $product_description, $price, $lender_id, $product_img)
    {
        $product = static::find($id);
    
        $data = [
            'name' => $name,
            'price' => $price,
            'lender_id' => $lender_id,
        ];
    
        if ($product_description !== null) {
            $data['product_description'] = $product_description;
        }
        
        if ($product_img !== null) {
            $data['product_img'] = $product_img;
        }
    
        $product->update($data);
    }

    public static function patchStatusProductstoYes($id)
    {
        return static::where('id', $id)->update(['is_rented' => 'yes']);
    }

    public static function patchStatusProductstoNo($id, $utilization)
    {
        return static::where('id', $id)->update(['is_rented' => 'no', 'utilization'=> $utilization]);
    }

    public function rentTransactions()
    {
        return $this->hasMany(RentTransaction::class, 'product_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($product) {
            // A sortable unique identifier avoids duplicate sequential codes
            // when two lenders create products at the same time.
            $product->product_code ??= 'P' . Str::ulid();
        });
    }
}