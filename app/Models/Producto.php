<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    /** @use HasFactory<\Database\Factories\ProductoFactory> */
    use HasFactory;
    //Nombre de la tabla
    protected $table = 'productos';
    //Habilitar la asignacion masiva de datos
    protected $fillable = [
        'categoria_id',
        'nombre',
        'sku',
        'precio',
        'stock',
        'activo'
    ];
    //funcion para relacionar los productos con las categorias
    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }
}
