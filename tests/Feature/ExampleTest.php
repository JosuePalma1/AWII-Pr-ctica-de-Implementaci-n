<?php

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the application returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

test('puede crear una categoria correctamente', function () {
    // Datos de la categoría a crear
    $categoriaData = [
        'nombre' => 'Deportes',
        'descripcion' => 'Productos deportivos y fitness',
        'activa' => true
    ];

    // Hacer petición POST a la API
    $response = $this->postJson('/api/guardar-categoria', $categoriaData);

    // Validar la respuesta
    $response->assertStatus(200)
             ->assertJson([
                 'nombre' => 'Deportes',
                 'descripcion' => 'Productos deportivos y fitness',
                 'activa' => true
             ]);

    // Verificar que se guardó en la base de datos
    $this->assertDatabaseHas('categorias', [
        'nombre' => 'Deportes',
        'descripcion' => 'Productos deportivos y fitness',
        'activa' => true
    ]);
});

test('puede consultar todos los productos de una categoria', function () {
    // Crear una categoría para el test
    $categoria = Categoria::create([
        'nombre' => 'Hogar',
        'descripcion' => 'Productos para el hogar',
        'activa' => true
    ]);

    // Crear otra categoría para verificar que no se mezclen los productos
    $otraCategoria = Categoria::create([
        'nombre' => 'Jardín',
        'descripcion' => 'Productos de jardinería',
        'activa' => true
    ]);

    // Crear productos para la primera categoría
    Producto::create([
        'categoria_id' => $categoria->id,
        'nombre' => 'Mesa de Comedor',
        'sku' => 'MESA-001',
        'precio' => 299.99,
        'stock' => 5,
        'activo' => true
    ]);

    Producto::create([
        'categoria_id' => $categoria->id,
        'nombre' => 'Silla Ergonómica',
        'sku' => 'SILLA-001',
        'precio' => 149.99,
        'stock' => 12,
        'activo' => true
    ]);

    // Crear un producto para la otra categoría (no debería aparecer en los resultados)
    Producto::create([
        'categoria_id' => $otraCategoria->id,
        'nombre' => 'Regadera Automática',
        'sku' => 'REG-001',
        'precio' => 89.99,
        'stock' => 8,
        'activo' => true
    ]);

    // Hacer petición GET para obtener productos de la primera categoría
    $response = $this->getJson("/api/categorias/{$categoria->id}/productos");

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
                         'updated_at'
                     ]
                 ],
                 'current_page',
                 'per_page',
                 'total'
             ]);

    // Verificar que solo devuelve productos de la categoría específica
    $responseData = $response->json();
    expect($responseData['total'])->toBe(2);
    
    // Verificar que todos los productos pertenecen a la categoría correcta
    foreach ($responseData['data'] as $producto) {
        expect($producto['categoria_id'])->toBe($categoria->id);
    }
    
    // Verificar que contiene los productos específicos de la categoría
    $nombresProductos = collect($responseData['data'])->pluck('nombre')->toArray();
    expect($nombresProductos)->toContain('Mesa de Comedor');
    expect($nombresProductos)->toContain('Silla Ergonómica');
    expect($nombresProductos)->not->toContain('Regadera Automática');
});
