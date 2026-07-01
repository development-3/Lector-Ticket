<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ComprobanteOcr extends Model
{
    protected $table = 'comprobantes_ocr';

    protected $fillable = [
        'estado',
        'provider',
        'imagen_path',
        'nombre_original',
        'mime',
        'size',
        'comercio_nombre',
        'comercio_cuit',
        'comercio_direccion',
        'comprobante_tipo',
        'comprobante_numero',
        'comprobante_fecha',
        'subtotal',
        'impuestos',
        'descuentos',
        'total',
        'confianza',
        'texto_extraido',
        'datos_detectados',
        'warnings',
        'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'comprobante_fecha' => 'date:Y-m-d',
            'subtotal' => 'decimal:2',
            'impuestos' => 'decimal:2',
            'descuentos' => 'decimal:2',
            'total' => 'decimal:2',
            'confianza' => 'decimal:2',
            'datos_detectados' => 'array',
            'warnings' => 'array',
            'raw_response' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ComprobanteOcrItem::class);
    }
}
