<?php

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('puede agregar un producto correctamente', function () {
    // Crear una categoría para el test
    $categoria = Categoria::create([
        'nombre' => 'Tecnología Test',
        'descripcion' => 'Categoría de prueba',
        'activa' => true
    ]);

    // Datos del producto a crear
    $productData = [
        'categoria_id' => $categoria->id,
        'nombre' => 'Laptop Test',
        'sku' => 'LAP-001-TEST',
        'precio' => 999.99,
        'stock' => 5,
        'activo' => true
    ];

    // Hacer petición POST a la API
    $response = $this->postJson('/api/guardar-producto', $productData);

    // Validar la respuesta
    $response->assertStatus(200)
             ->assertJson([
                 'nombre' => 'Laptop Test',
                 'sku' => 'LAP-001-TEST',
                 'precio' => 999.99,
                 'stock' => 5,
                 'activo' => true,
                 'categoria_id' => $categoria->id
             ]);

    // Verificar que se guardó en la base de datos
    $this->assertDatabaseHas('productos', [
        'nombre' => 'Laptop Test',
        'sku' => 'LAP-001-TEST',
        'precio' => 999.99
    ]);
});

test('puede consultar todos los productos', function () {
    // Crear una categoría para los tests
    $categoria = Categoria::create([
        'nombre' => 'Electrónicos Test',
        'descripcion' => 'Categoría de prueba',
        'activa' => true
    ]);

    // Crear algunos productos de prueba
    Producto::create([
        'categoria_id' => $categoria->id,
        'nombre' => 'Smartphone Test',
        'sku' => 'SMS-001-TEST',
        'precio' => 599.99,
        'stock' => 10,
        'activo' => true
    ]);

    Producto::create([
        'categoria_id' => $categoria->id,
        'nombre' => 'Tablet Test',
        'sku' => 'TAB-001-TEST',
        'precio' => 399.99,
        'stock' => 8,
        'activo' => true
    ]);

    // Hacer petición GET a la API
    $response = $this->getJson('/api/todos-los-productos');

    // Validar la respuesta
    $response->assertStatus(200)
             ->assertJsonStructure([
                 'data' => [
                     '*' => [
                         'id',
                         'categoria_id',
                         'nombre',
                         'sku',
                         'precio',
                         'stock',
                         'activo',
                         'created_at',
                         'updated_at',
                         'categoria_count'
                     ]
                 ],
                 'current_page',
                 'per_page',
                 'total'
             ]);

    // Verificar que contiene los productos creados
    $responseData = $response->json();
    expect($responseData['total'])->toBeGreaterThanOrEqual(2);
});

test('puede eliminar un producto correctamente', function () {
    // Crear una categoría para el test
    $categoria = Categoria::create([
        'nombre' => 'Categoría Test Delete',
        'descripcion' => 'Categoría de prueba para eliminación',
        'activa' => true
    ]);

    // Crear un producto para eliminar
    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'nombre' => 'Producto a Eliminar',
        'sku' => 'DEL-001-TEST',
        'precio' => 199.99,
        'stock' => 3,
        'activo' => true
    ]);

    // Verificar que el producto existe
    $this->assertDatabaseHas('productos', [
        'id' => $producto->id,
        'nombre' => 'Producto a Eliminar'
    ]);

    // Hacer petición DELETE a la API
    $response = $this->deleteJson("/api/productos/{$producto->id}");

    // Validar la respuesta
    $response->assertStatus(200)
             ->assertJson([
                 'message' => 'Producto eliminado correctamente'
             ]);

    // Verificar que se eliminó de la base de datos
    $this->assertDatabaseMissing('productos', [
        'id' => $producto->id
    ]);
});
