<?php

namespace App\Http\Requests\Ocr;

use Illuminate\Foundation\Http\FormRequest;

class AnalizarComprobanteOcrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'imagen' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'imagen.required' => 'La imagen del comprobante es obligatoria.',
            'imagen.file' => 'El comprobante debe enviarse como archivo.',
            'imagen.image' => 'El archivo debe ser una imagen valida.',
            'imagen.mimes' => 'La imagen debe ser jpg, jpeg, png o webp.',
            'imagen.max' => 'La imagen no debe superar los 5 MB.',
        ];
    }
}
