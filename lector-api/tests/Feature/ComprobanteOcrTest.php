<?php

namespace Tests\Feature;

use App\Models\ComprobanteOcr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComprobanteOcrTest extends TestCase
{
    use RefreshDatabase;

    public function test_analiza_una_imagen_y_devuelve_respuesta_mock(): void
    {
        Storage::fake('local');

        $response = $this->postJson('/api/comprobantes/ocr', [
            'imagen' => UploadedFile::fake()->image('ticket.jpg', 600, 900),
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('provider', 'mock')
            ->assertJsonPath('estado', 'procesado')
            ->assertJsonStructure([
                'ocr_id',
                'archivo' => ['path', 'nombre_original', 'mime', 'size'],
                'data' => [
                    'comercio',
                    'comprobante',
                    'items',
                    'totales',
                    'confianza',
                    'observaciones',
                ],
                'warnings',
            ]);

        Storage::disk('local')->assertExists($response->json('archivo.path'));

        $this->assertDatabaseHas('comprobantes_ocr', [
            'id' => $response->json('ocr_id'),
            'estado' => 'procesado',
            'provider' => 'mock',
            'comercio_nombre' => 'Supermercado Centro',
        ]);

        $this->assertDatabaseHas('comprobantes_ocr_items', [
            'comprobante_ocr_id' => $response->json('ocr_id'),
            'descripcion' => 'Pan lactal',
        ]);
    }

    public function test_rechaza_archivos_que_no_son_imagen(): void
    {
        $response = $this->postJson('/api/comprobantes/ocr', [
            'imagen' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['imagen']);
    }

    public function test_confirma_datos_corregidos_en_modo_mock(): void
    {
        Storage::fake('local');

        $analisis = $this->postJson('/api/comprobantes/ocr', [
            'imagen' => UploadedFile::fake()->image('ticket.jpg', 600, 900),
        ]);

        $payload = [
            'ocr_id' => $analisis->json('ocr_id'),
            'data' => [
                'comercio' => [
                    'nombre' => 'Comercio Corregido',
                    'cuit' => '30-12345678-9',
                ],
                'comprobante' => [
                    'tipo' => 'Factura B',
                    'numero' => '0004-00129384',
                    'fecha' => '2026-07-01',
                ],
                'items' => [
                    [
                        'descripcion' => 'Pan lactal',
                        'cantidad' => 1,
                        'precio_unitario' => 1850,
                        'subtotal' => 1850,
                    ],
                ],
                'totales' => [
                    'subtotal' => 1850,
                    'total' => 1850,
                ],
            ],
        ];

        $response = $this->postJson('/api/comprobantes/ocr/confirmar', $payload);

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('ocr_id', $analisis->json('ocr_id'))
            ->assertJsonPath('estado', 'confirmado')
            ->assertJsonPath('data.comercio.nombre', 'Comercio Corregido');

        $this->assertDatabaseHas('comprobantes_ocr', [
            'id' => $analisis->json('ocr_id'),
            'estado' => 'confirmado',
            'comercio_nombre' => 'Comercio Corregido',
        ]);
    }

    public function test_consulta_un_comprobante_ocr_guardado(): void
    {
        $comprobanteOcr = ComprobanteOcr::create([
            'estado' => 'procesado',
            'provider' => 'mock',
            'imagen_path' => 'comprobantes_ocr/test.jpg',
            'comercio_nombre' => 'Comercio de prueba',
            'comprobante_numero' => '0001-00000001',
            'total' => 1000,
            'datos_detectados' => [
                'observaciones' => [],
            ],
            'warnings' => [],
        ]);

        $comprobanteOcr->items()->create([
            'descripcion' => 'Item de prueba',
            'cantidad' => 1,
            'precio_unitario' => 1000,
            'subtotal' => 1000,
        ]);

        $response = $this->getJson("/api/comprobantes/ocr/{$comprobanteOcr->id}");

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('ocr_id', $comprobanteOcr->id)
            ->assertJsonPath('data.comercio.nombre', 'Comercio de prueba');
    }
}
