<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProformaItem extends Model
{
    protected $fillable = [
        'proforma_id',
        'sekan_line_id',
        'sekan_sh_factor',
        'product_code',
        'product_name',
        'quantity',
        'unit',
        'unit_quantity',
        'unit_price',
        'discount',
        'discount1',
        'discount2',
        'discount_n',
        'discount3',
        'tax_percentage_avarez',
        'tax_percentage_tax',
        'line_total',
        'notes',
        'type',
        'number2',
        'number3',
        'weight',
    ];

    protected function casts(): array
    {
        return [
            'proforma_id' => 'integer',
            'sekan_line_id' => 'integer',
            'sekan_sh_factor' => 'float',
            'product_code' => 'integer',
            'quantity' => 'float',
            'unit_quantity' => 'decimal:0',
            'unit_price' => 'decimal:0',
            'discount' => 'decimal:0',
            'discount1' => 'decimal:0',
            'discount2' => 'decimal:0',
            'discount_n' => 'decimal:0',
            'discount3' => 'decimal:0',
            'tax_percentage_avarez' => 'decimal:0',
            'tax_percentage_tax' => 'decimal:0',
            'line_total' => 'decimal:0',
            'number2' => 'float',
            'number3' => 'float',
            'weight' => 'decimal:0',
        ];
    }

    public function proforma(): BelongsTo
    {
        return $this->belongsTo(Proforma::class);
    }
}
