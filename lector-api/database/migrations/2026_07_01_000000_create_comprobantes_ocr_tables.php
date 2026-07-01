<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprobantes_ocr', function (Blueprint $table): void {
            $table->id();
            $table->string('estado', 30)->default('pendiente')->index();
            $table->string('provider', 50)->default('mock');
            $table->string('imagen_path');
            $table->string('nombre_original')->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('comercio_nombre')->nullable();
            $table->string('comercio_cuit', 30)->nullable();
            $table->string('comercio_direccion')->nullable();
            $table->string('comprobante_tipo', 80)->nullable();
            $table->string('comprobante_numero', 120)->nullable();
            $table->date('comprobante_fecha')->nullable();
            $table->decimal('subtotal', 12, 2)->nullable();
            $table->decimal('impuestos', 12, 2)->nullable();
            $table->decimal('descuentos', 12, 2)->nullable();
            $table->decimal('total', 12, 2)->nullable();
            $table->decimal('confianza', 5, 2)->nullable();
            $table->longText('texto_extraido')->nullable();
            $table->json('datos_detectados')->nullable();
            $table->json('warnings')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });

        Schema::create('comprobantes_ocr_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comprobante_ocr_id')
                ->constrained('comprobantes_ocr')
                ->cascadeOnDelete();
            $table->string('codigo')->nullable();
            $table->string('descripcion');
            $table->decimal('cantidad', 12, 3)->default(0);
            $table->decimal('precio_unitario', 12, 2)->default(0);
            $table->decimal('descuento', 12, 2)->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('confianza', 5, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobantes_ocr_items');
        Schema::dropIfExists('comprobantes_ocr');
    }
};
