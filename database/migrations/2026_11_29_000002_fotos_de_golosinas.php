<?php

use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;

// Fotos para las golosinas (agregadas sin foto en 2026_11_22_000007_agregar_golosinas).
// Solo se pone a las que siguen sin foto dentro de la categoría Golosinas: nunca pisa una que subió el admin.
// Las fotos ya están en storage/app/public/productos (créditos en public/creditos-fotos.txt).
return new class extends Migration
{
    // nombre => foto
    private const FOTOS = [
        'Galleta Soda' => '439d8375-a0ea-4d26-bdf0-6507fea6efd0',
        'Galleta Picaras' => 'a5349141-0bda-45e8-b894-845aca6f05c3',
        'Galleta Nik' => '76e1e43b-f08c-43a8-af64-6baecbbbf3f2',
        'Galleta Glacitas' => '0a080807-26d8-4c0e-963c-da429b4ff422',
        'Galleta Casino' => '79f6658b-676b-438c-b3c9-19934a80c817',
        'Galleta Gretel' => 'a934251c-e47d-4feb-901b-66a7375cc79f',
        'Galleta Ritz' => '522c7911-bc86-4192-ab7b-9f05fe1760b8',
        'Chupetín' => 'c49327e4-d224-4c85-bddf-884b5dfc7ddc',
        'Frugos' => '60c29098-6b9e-45ce-a9a9-fc84fd588ed3',
        'Chocolate Sublime' => '5c0de2d7-606c-41c4-b6d0-60801f337e5d',
        'Sublime Sonrisas grande' => 'e48ff099-6f74-4e35-bb56-7b8abc98783e',
        'Chocolate Triángulo D\'Onofrio' => '51a13057-a972-4dee-97c1-50b135e1fd68',
    ];

    public function up(): void
    {
        foreach (self::FOTOS as $nombre => $foto) {
            Producto::whereHas('categoria', fn ($q) => $q->where('nombre', 'Golosinas'))
                ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])
                ->where(fn ($q) => $q->whereNull('imagen')->orWhere('imagen', ''))
                ->update(['imagen' => "productos/{$foto}.webp"]);
        }
    }

    public function down(): void
    {
        // Las fotos se quedan: quitarlas no devuelve nada útil
    }
};
