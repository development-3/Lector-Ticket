<?php

namespace App\Http\Requests\Ocr;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmarComprobanteOcrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ocr_id' => ['required', 'integer', 'exists:comprobantes_ocr,id'],
            'data' => ['required', 'array'],
            'data.comercio' => ['required', 'array'],
            'data.comercio.nombre' => ['nullable', 'string', 'max:255'],
            'data.comercio.cuit' => ['nullable', 'string', 'max:20'],
            'data.comprobante' => ['required', 'array'],
            'data.comprobante.tipo' => ['nullable', 'string', 'max:50'],
            'data.comprobante.numero' => ['nullable', 'string', 'max:100'],
            'data.comprobante.fecha' => ['nullable', 'date_format:Y-m-d'],
            'data.items' => ['required', 'array', 'min:1'],
            'data.items.*.descripcion' => ['required', 'string', 'max:255'],
            'data.items.*.cantidad' => ['required', 'numeric', 'min:0'],
            'data.items.*.precio_unitario' => ['required', 'numeric', 'min:0'],
            'data.items.*.subtotal' => ['required', 'numeric', 'min:0'],
            'data.totales' => ['required', 'array'],
            'data.totales.subtotal' => ['nullable', 'numeric', 'min:0'],
            'data.totales.total' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'ocr_id.required' => 'El identificador OCR es obligatorio.',
            'data.required' => 'Los datos corregidos son obligatorios.',
            'data.items.required' => 'Debe enviar al menos un item.',
            'data.items.min' => 'Debe enviar al menos un item.',
            'data.items.*.descripcion.required' => 'Cada item debe tener descripcion.',
            'data.totales.total.required' => 'El total del comprobante es obligatorio.',
        ];
    }
}
