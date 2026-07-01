<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ocr\AnalizarComprobanteOcrRequest;
use App\Http\Requests\Ocr\ConfirmarComprobanteOcrRequest;
use App\Models\ComprobanteOcr;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ComprobanteOcrController extends Controller
{
    public function analizar(AnalizarComprobanteOcrRequest $request): JsonResponse
    {
        $path = $request->file('imagen')->store('comprobantes_ocr', 'local');
        $data = $this->mockData();
        $warnings = [
            [
                'code' => 'mock_response',
                'message' => 'Respuesta simulada para desarrollo. No proviene de OCR real.',
            ],
        ];

        $comprobanteOcr = DB::transaction(function () use ($request, $path, $data, $warnings): ComprobanteOcr {
            $comprobanteOcr = ComprobanteOcr::create([
                ...$this->headerAttributesFromData($data),
                'estado' => 'procesado',
                'provider' => 'mock',
                'imagen_path' => $path,
                'nombre_original' => $request->file('imagen')->getClientOriginalName(),
                'mime' => $request->file('imagen')->getMimeType(),
                'size' => $request->file('imagen')->getSize(),
                'datos_detectados' => $data,
                'warnings' => $warnings,
                'raw_response' => [
                    'provider' => 'mock',
                    'data' => $data,
                    'warnings' => $warnings,
                ],
            ]);

            $this->replaceItems($comprobanteOcr, $data['items'] ?? []);

            return $comprobanteOcr->load('items');
        });

        return response()->json($this->responsePayload($comprobanteOcr));
    }

    public function confirmar(ConfirmarComprobanteOcrRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $comprobanteOcr = ComprobanteOcr::query()->findOrFail($validated['ocr_id']);
        $data = $validated['data'];

        $comprobanteOcr = DB::transaction(function () use ($comprobanteOcr, $data): ComprobanteOcr {
            $comprobanteOcr->update([
                ...$this->headerAttributesFromData($data),
                'estado' => 'confirmado',
                'datos_detectados' => $data,
            ]);

            $this->replaceItems($comprobanteOcr, $data['items'] ?? []);

            return $comprobanteOcr->load('items');
        });

        return response()->json([
            'ok' => true,
            'ocr_id' => $comprobanteOcr->id,
            'estado' => $comprobanteOcr->estado,
            'message' => 'Comprobante confirmado y guardado.',
            'data' => $this->dataFromModel($comprobanteOcr),
        ]);
    }

    public function mostrar(ComprobanteOcr $comprobanteOcr): JsonResponse
    {
        return response()->json($this->responsePayload($comprobanteOcr->load('items')));
    }

    private function mockData(): array
    {
        return [
            'comercio' => [
                'nombre' => 'Supermercado Centro',
                'cuit' => '30-12345678-9',
                'direccion' => 'Av. Principal 123',
            ],
            'comprobante' => [
                'tipo' => 'Factura B',
                'numero' => '0004-00129384',
                'fecha' => now()->toDateString(),
            ],
            'items' => [
                [
                    'codigo' => null,
                    'descripcion' => 'Pan lactal',
                    'cantidad' => 1,
                    'precio_unitario' => 1850,
                    'descuento' => 0,
                    'subtotal' => 1850,
                    'confianza' => 0.96,
                ],
                [
                    'codigo' => null,
                    'descripcion' => 'Leche entera',
                    'cantidad' => 2,
                    'precio_unitario' => 1200,
                    'descuento' => 0,
                    'subtotal' => 2400,
                    'confianza' => 0.94,
                ],
                [
                    'codigo' => null,
                    'descripcion' => 'Cafe molido',
                    'cantidad' => 1,
                    'precio_unitario' => 4200,
                    'descuento' => 0,
                    'subtotal' => 4200,
                    'confianza' => 0.91,
                ],
            ],
            'totales' => [
                'subtotal' => 8450,
                'impuestos' => null,
                'descuentos' => 0,
                'total' => 8450,
            ],
            'confianza' => 0.93,
            'observaciones' => [
                'Datos de ejemplo para validar el flujo frontend-backend.',
            ],
        ];
    }

    private function responsePayload(ComprobanteOcr $comprobanteOcr): array
    {
        return [
            'ok' => true,
            'ocr_id' => $comprobanteOcr->id,
            'provider' => $comprobanteOcr->provider,
            'estado' => $comprobanteOcr->estado,
            'archivo' => [
                'path' => $comprobanteOcr->imagen_path,
                'nombre_original' => $comprobanteOcr->nombre_original,
                'mime' => $comprobanteOcr->mime,
                'size' => $comprobanteOcr->size,
            ],
            'data' => $this->dataFromModel($comprobanteOcr),
            'warnings' => $comprobanteOcr->warnings ?? [],
        ];
    }

    private function dataFromModel(ComprobanteOcr $comprobanteOcr): array
    {
        return [
            'comercio' => [
                'nombre' => $comprobanteOcr->comercio_nombre,
                'cuit' => $comprobanteOcr->comercio_cuit,
                'direccion' => $comprobanteOcr->comercio_direccion,
            ],
            'comprobante' => [
                'tipo' => $comprobanteOcr->comprobante_tipo,
                'numero' => $comprobanteOcr->comprobante_numero,
                'fecha' => optional($comprobanteOcr->comprobante_fecha)->format('Y-m-d'),
            ],
            'items' => $comprobanteOcr->items->map(fn ($item): array => [
                'codigo' => $item->codigo,
                'descripcion' => $item->descripcion,
                'cantidad' => (float) $item->cantidad,
                'precio_unitario' => (float) $item->precio_unitario,
                'descuento' => $item->descuento === null ? null : (float) $item->descuento,
                'subtotal' => (float) $item->subtotal,
                'confianza' => $item->confianza === null ? null : (float) $item->confianza,
            ])->values()->all(),
            'totales' => [
                'subtotal' => $comprobanteOcr->subtotal === null ? null : (float) $comprobanteOcr->subtotal,
                'impuestos' => $comprobanteOcr->impuestos === null ? null : (float) $comprobanteOcr->impuestos,
                'descuentos' => $comprobanteOcr->descuentos === null ? null : (float) $comprobanteOcr->descuentos,
                'total' => $comprobanteOcr->total === null ? null : (float) $comprobanteOcr->total,
            ],
            'confianza' => $comprobanteOcr->confianza === null ? null : (float) $comprobanteOcr->confianza,
            'observaciones' => $comprobanteOcr->datos_detectados['observaciones'] ?? [],
        ];
    }

    private function headerAttributesFromData(array $data): array
    {
        return [
            'comercio_nombre' => $data['comercio']['nombre'] ?? null,
            'comercio_cuit' => $data['comercio']['cuit'] ?? null,
            'comercio_direccion' => $data['comercio']['direccion'] ?? null,
            'comprobante_tipo' => $data['comprobante']['tipo'] ?? null,
            'comprobante_numero' => $data['comprobante']['numero'] ?? null,
            'comprobante_fecha' => $data['comprobante']['fecha'] ?? null,
            'subtotal' => $data['totales']['subtotal'] ?? null,
            'impuestos' => $data['totales']['impuestos'] ?? null,
            'descuentos' => $data['totales']['descuentos'] ?? null,
            'total' => $data['totales']['total'] ?? null,
            'confianza' => $data['confianza'] ?? null,
        ];
    }

    private function replaceItems(ComprobanteOcr $comprobanteOcr, array $items): void
    {
        $comprobanteOcr->items()->delete();

        foreach ($items as $item) {
            $comprobanteOcr->items()->create([
                'codigo' => $item['codigo'] ?? null,
                'descripcion' => $item['descripcion'],
                'cantidad' => $item['cantidad'] ?? 0,
                'precio_unitario' => $item['precio_unitario'] ?? 0,
                'descuento' => $item['descuento'] ?? null,
                'subtotal' => $item['subtotal'] ?? 0,
                'confianza' => $item['confianza'] ?? null,
            ]);
        }
    }
}
