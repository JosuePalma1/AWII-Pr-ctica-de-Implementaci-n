<?php

namespace Tests\Unit;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoriaModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_puede_crear_una_categoria_correctamente()
    {
        // Datos de la categoría
        $categoriaData = [
            'nombre' => 'Electrónicos',
            'descripcion' => 'Productos electrónicos y tecnológicos',
            'activa' => true
        ];

        // Crear la categoría
        $categoria = Categoria::create($categoriaData);

        // Verificar que se creó correctamente
        $this->assertInstanceOf(Categoria::class, $categoria);
        $this->assertEquals('Electrónicos', $categoria->nombre);
        $this->assertEquals('Productos electrónicos y tecnológicos', $categoria->descripcion);
        $this->assertTrue($categoria->activa);
        $this->assertNotNull($categoria->id);

        // Verificar que existe en la base de datos
        $this->assertDatabaseHas('categorias', [
            'nombre' => 'Electrónicos',
            'descripcion' => 'Productos electrónicos y tecnológicos',
            'activa' => true
        ]);
    }

    public function test_categoria_tiene_relacion_con_productos()
    {
        // Crear una categoría
        $categoria = Categoria::create([
            'nombre' => 'Hogar y Jardín',
            'descripcion' => 'Productos para el hogar y jardín',
            'activa' => true
        ]);

        // Crear algunos productos para esta categoría
        $producto1 = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Aspiradora',
            'sku' => 'ASP-001',
            'precio' => 199.99,
            'stock' => 15,
            'activo' => true
        ]);

        $producto2 = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Cortadora de Césped',
            'sku' => 'CORT-001',
            'precio' => 299.99,
            'stock' => 8,
            'activo' => true
        ]);

        // Verificar la relación
        $this->assertCount(2, $categoria->productos);
        $this->assertEquals('Aspiradora', $categoria->productos->first()->nombre);
        $this->assertEquals('Cortadora de Césped', $categoria->productos->last()->nombre);

        // Verificar que los productos pertenecen a la categoría correcta
        $this->assertEquals($categoria->id, $producto1->categoria_id);
        $this->assertEquals($categoria->id, $producto2->categoria_id);
    }

    public function test_puede_consultar_todos_los_productos_de_una_categoria()
    {
        // Crear una categoría principal
        $categoria = Categoria::create([
            'nombre' => 'Deportes',
            'descripcion' => 'Artículos deportivos y fitness',
            'activa' => true
        ]);

        // Crear otra categoría para verificar que no se mezclen los productos
        $otraCategoria = Categoria::create([
            'nombre' => 'Música',
            'descripcion' => 'Instrumentos y equipos musicales',
            'activa' => true
        ]);

        // Crear productos para la primera categoría
        Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Pelota de Fútbol',
            'sku' => 'FUT-001',
            'precio' => 25.99,
            'stock' => 50,
            'activo' => true
        ]);

        Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Raqueta de Tenis',
            'sku' => 'TEN-001',
            'precio' => 89.99,
            'stock' => 20,
            'activo' => true
        ]);

        Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Mancuernas 5kg',
            'sku' => 'MAN-5KG',
            'precio' => 35.50,
            'stock' => 30,
            'activo' => true
        ]);

        // Crear un producto para la otra categoría (no debería aparecer en los resultados)
        Producto::create([
            'categoria_id' => $otraCategoria->id,
            'nombre' => 'Guitarra Eléctrica',
            'sku' => 'GUI-001',
            'precio' => 450.00,
            'stock' => 5,
            'activo' => true
        ]);

        // Consultar todos los productos de la categoría deportes
        $productosDeportes = $categoria->productos;

        // Verificaciones
        $this->assertCount(3, $productosDeportes);

        // Verificar que todos los productos pertenecen a la categoría correcta
        foreach ($productosDeportes as $producto) {
            $this->assertEquals($categoria->id, $producto->categoria_id);
        }

        // Verificar nombres específicos de productos
        $nombresProductos = $productosDeportes->pluck('nombre')->toArray();
        $this->assertContains('Pelota de Fútbol', $nombresProductos);
        $this->assertContains('Raqueta de Tenis', $nombresProductos);
        $this->assertContains('Mancuernas 5kg', $nombresProductos);
        $this->assertNotContains('Guitarra Eléctrica', $nombresProductos);

        // Verificar que se pueden obtener productos ordenados por precio
        $productosOrdenadosPorPrecio = $categoria->productos()->orderBy('precio', 'asc')->get();
        $this->assertEquals('Pelota de Fútbol', $productosOrdenadosPorPrecio->first()->nombre);
        $this->assertEquals('Raqueta de Tenis', $productosOrdenadosPorPrecio->last()->nombre);

        // Verificar que se pueden obtener solo productos activos
        $productosActivos = $categoria->productos()->where('activo', true)->get();
        $this->assertCount(3, $productosActivos);
    }

    public function test_categoria_puede_tener_productos_activos_e_inactivos()
    {
        // Crear una categoría
        $categoria = Categoria::create([
            'nombre' => 'Libros',
            'descripcion' => 'Libros y material de lectura',
            'activa' => true
        ]);

        // Crear productos activos e inactivos
        Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Libro Activo',
            'sku' => 'LIB-ACT-001',
            'precio' => 15.99,
            'stock' => 100,
            'activo' => true
        ]);

        Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Libro Inactivo',
            'sku' => 'LIB-INA-001',
            'precio' => 12.99,
            'stock' => 0,
            'activo' => false
        ]);

        // Consultar todos los productos
        $todosLosProductos = $categoria->productos;
        $this->assertCount(2, $todosLosProductos);

        // Consultar solo productos activos
        $productosActivos = $categoria->productos()->where('activo', true)->get();
        $this->assertCount(1, $productosActivos);
        $this->assertEquals('Libro Activo', $productosActivos->first()->nombre);

        // Consultar solo productos inactivos
        $productosInactivos = $categoria->productos()->where('activo', false)->get();
        $this->assertCount(1, $productosInactivos);
        $this->assertEquals('Libro Inactivo', $productosInactivos->first()->nombre);
    }

    public function test_categoria_puede_estar_activa_o_inactiva()
    {
        // Crear categoría activa
        $categoriaActiva = Categoria::create([
            'nombre' => 'Categoría Activa',
            'descripcion' => 'Una categoría que está activa',
            'activa' => true
        ]);

        // Crear categoría inactiva
        $categoriaInactiva = Categoria::create([
            'nombre' => 'Categoría Inactiva',
            'descripcion' => 'Una categoría que está inactiva',
            'activa' => false
        ]);

        // Verificar estados
        $this->assertTrue($categoriaActiva->activa);
        $this->assertFalse($categoriaInactiva->activa);

        // Verificar consultas por estado
        $categoriasActivas = Categoria::where('activa', true)->get();
        $categoriasInactivas = Categoria::where('activa', false)->get();

        $this->assertTrue($categoriasActivas->contains($categoriaActiva));
        $this->assertTrue($categoriasInactivas->contains($categoriaInactiva));
    }
}
