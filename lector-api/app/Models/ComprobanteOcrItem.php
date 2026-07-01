<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComprobanteOcrItem extends Model
{
    protected $table = 'comprobantes_ocr_items';

    protected $fillable = [
        'codigo',
        'descripcion',
        'cantidad',
        'precio_unitario',
        'descuento',
        'subtotal',
        'confianza',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:3',
            'precio_unitario' => 'decimal:2',
            'descuento' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'confianza' => 'decimal:2',
        ];
    }

    public function comprobanteOcr(): BelongsTo
    {
        return $this->belongsTo(ComprobanteOcr::class);
    }
}
