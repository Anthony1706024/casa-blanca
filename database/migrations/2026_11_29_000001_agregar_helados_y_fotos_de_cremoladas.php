<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Subcategoria;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Helados para la carta (botón "Helados") y cremoladas con su precio y una foto distinta por sabor.
// Helados: productos directos con STOCK_INICIAL unidades cada uno, sin receta; salen en el ticket de bebidas.
// Cremoladas: se buscan solo dentro de la categoría Cremoladas (hay jugos y cócteles con nombres parecidos);
// se les pone el precio y la foto nuevos, y la que falte se crea como directa con STOCK_INICIAL unidades.
// Las fotos ya están en storage/app/public/productos (créditos en public/creditos-fotos.txt).
// Solo agrega lo que falte (por nombre). En una base sin productos (instalación nueva o pruebas) no hace nada.
return new class extends Migration
{
    private const STOCK_INICIAL = 60;

    // nombre => [precio de venta, sabores o detalle, foto]
    private const HELADOS = [
        'Paleta Frío Rico' => [6, 'Vainilla, fresa o maracuyá', '9fbef4a9-d8de-4b06-aadc-425e5286efa1'],
        'Cono Frío Rico' => [7, 'Cappuccino, vainilla, lúcuma o fresa', '19d5e442-2037-49a8-bdc0-6413605d1793'],
        'Nescafé Cappuccino' => [6, null, '8f01a214-70de-44df-b92f-72c6bbf2a3ef'],
        'Sin Parar cono' => [7, 'Edición Stranger Things', '1dfbb738-9472-4979-9027-13726df1905c'],
        'Sin Parar vaso de lúcuma' => [6, null, '9ee5ba55-2d46-4862-84f6-7ad01ece5b40'],
        'KitKat' => [6, null, 'ffb526ce-0c17-42d3-91a7-2f080a6bf416'],
        'Sublime' => [5, 'Clásico o Dúo', 'ca848c43-e28b-4933-bb5b-2c4f3249dbe7'],
        'Alaska' => [4, 'Fresa, maracuyá o piña', '84022374-b6f0-495c-94ae-5f452bd2effe'],
        'Alaska de chicha morada' => [2, null, '282f2fbb-295f-44c0-a739-cc59df927b36'],
        'Alaska de limonada' => [2, null, 'cf19441f-4ef4-4eb2-a457-5d6482926ebf'],
        'TurboMax' => [2, null, '4ddf8aec-6d38-479b-92c1-f82380c6a312'],
        'Buen Humor' => [3, 'Fresa o chocolate', '60b7d071-5b2e-451c-9063-0b467422c4d3'],
        'Danito' => [3, null, '03019257-9489-48ad-965f-0a761d26a1cc'],
        'Sándwich D\'Onofrio Mini' => [3, null, '9e6e597d-08b7-4aea-b005-957976f0e614'],
        'Sándwich D\'Onofrio grande' => [5, null, 'b62b5a2f-5e7a-4255-8603-c7aaf74c1608'],
        'Bombones' => [6, null, '23f908ca-615b-4f67-b5de-abef13364ba7'],
        'Copa D\'Onofrio' => [6, null, 'e61d568b-7992-4af6-bd06-2269b10b8702'],
        'Paleta D\'Onofrio con palito' => [4, null, '26d2afe9-dbfb-4d0d-b0aa-33f969d7849f'],
        'Aventuras Copa K-Bana' => [4, null, '679bb1fe-b65e-4d9b-985e-4c423a375a75'],
        'Crea-turas' => [2, null, '97639500-4e66-4d40-b380-b5460dd0419b'],
        'Emoticaritas' => [2, null, '345c516e-597c-4333-8192-3dc879e74dfa'],
    ];

    // nombre (como está en el sistema) => [precio de venta, foto]
    private const CREMOLADAS = [
        'Fresa con crema de coco' => [7, '8a975504-f902-4ce7-9916-e8c710622805'],
        'Piña con crema de coco' => [7, 'a54c8242-963a-47c0-a54f-116f9b0b42fc'],
        'Lúcuma' => [6, '1b8791e8-c8ee-40f3-9ab0-3a5d131a5c9b'],
        'Maracuyá' => [6, '5471694c-ee15-4c6e-8374-87f09780e4a1'],
        'Coco' => [6, '3326b6db-85c9-40a5-8e5c-1713ddbb2304'],
        'Guanábana' => [6, 'ab45d484-0f20-4c8e-a1c0-3a8745c20150'],
        'Carambola' => [6, '4174e9bb-6b6e-43f7-906e-7424fcd7cca7'],
        'Guayaba' => [6, 'a1209e8a-2b10-4cae-bc2d-52aa7f3bb36d'],
        'Dos sabores' => [7, 'c56cd692-27f7-4e44-ac53-217c6972d063'],
    ];

    public function up(): void
    {
        if (! DB::table('productos')->exists()) {
            return;
        }

        DB::transaction(function () {
            $this->agregarHelados();
            $this->actualizarCremoladas();
        });
    }

    public function down(): void
    {
        // Quita solo los helados que nunca se vendieron. Las cremoladas se quedan como están.
        Producto::whereIn('nombre', array_keys(self::HELADOS))
            ->whereHas('categoria', fn ($q) => $q->where('nombre', 'Helados'))
            ->whereDoesntHave('pedidoItems')
            ->get()
            ->each->delete();
    }

    private function agregarHelados(): void
    {
        $categoria = Categoria::firstOrCreate(['nombre' => 'Helados'], ['descripcion' => 'Helados D\'Onofrio']);
        $subcategoria = Subcategoria::firstOrCreate(
            ['nombre' => 'Helados', 'categoria_id' => $categoria->id],
            ['descripcion' => 'Helados D\'Onofrio'],
        );

        $ultimo = $this->ultimoCodigo('HEL');

        foreach (self::HELADOS as $nombre => [$precio, $detalle, $foto]) {
            if (Producto::whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])->exists()) {
                continue;
            }

            Producto::create([
                'codigo' => 'HEL'.str_pad(++$ultimo, 3, '0', STR_PAD_LEFT),
                'nombre' => $nombre,
                'descripcion' => $detalle,
                'tipo' => Producto::DIRECTO,
                'cocina' => 'bebidas',
                'destacado' => false,
                'categoria_id' => $categoria->id,
                'subcategoria_id' => $subcategoria->id,
                'stock' => self::STOCK_INICIAL,
                'precio_compra' => 0,
                'precio_venta' => $precio,
                'imagen' => "productos/{$foto}.webp",
            ]);
        }
    }

    private function actualizarCremoladas(): void
    {
        $categoria = Categoria::firstOrCreate(['nombre' => 'Cremoladas'], ['descripcion' => 'Cremoladas de frutas']);
        $subcategoria = Subcategoria::firstOrCreate(
            ['nombre' => 'Cremoladas', 'categoria_id' => $categoria->id],
            ['descripcion' => 'Cremoladas de frutas'],
        );

        $ultimo = $this->ultimoCodigo('CRE');

        foreach (self::CREMOLADAS as $nombre => [$precio, $foto]) {
            $producto = Producto::where('categoria_id', $categoria->id)
                ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])
                ->first();

            if ($producto) {
                // save() dispara el historial de precios si el precio cambia
                $producto->fill(['precio_venta' => $precio, 'imagen' => "productos/{$foto}.webp"])->save();

                continue;
            }

            Producto::create([
                'codigo' => 'CRE'.str_pad(++$ultimo, 3, '0', STR_PAD_LEFT),
                'nombre' => $nombre,
                'descripcion' => 'Cremolada de '.mb_strtolower($nombre),
                'tipo' => Producto::DIRECTO,
                'cocina' => 'bebidas',
                'destacado' => false,
                'categoria_id' => $categoria->id,
                'subcategoria_id' => $subcategoria->id,
                'stock' => self::STOCK_INICIAL,
                'precio_compra' => 0,
                'precio_venta' => $precio,
                'imagen' => "productos/{$foto}.webp",
            ]);
        }
    }

    private function ultimoCodigo(string $prefijo): int
    {
        return Producto::where('codigo', 'like', $prefijo.'%')->pluck('codigo')
            ->map(fn ($codigo) => (int) substr($codigo, strlen($prefijo)))
            ->max() ?? 0;
    }
};
