<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Insumo;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Recibo;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $usuarios = User::count();
        $productos = Producto::count();
        $insumos = Insumo::count();
        $insumosBajos = Insumo::whereColumn('stock', '<=', 'stock_minimo')->count();
        $ventasHoy = Recibo::whereDate('created_at', today())->sum('total');
        $pedidosPendientes = Pedido::where('estado', Pedido::PENDIENTE)->count();

        // Total cobrado de cada día en que se usó el sistema, el más reciente primero
        $ventasPorDia = Recibo::selectRaw('DATE(created_at) as dia, COUNT(*) as cantidad, SUM(total) as total')
            ->groupByRaw('DATE(created_at)')
            ->orderByDesc('dia')
            ->get();

        return view('admin.dashboard', compact('usuarios', 'productos', 'insumos', 'insumosBajos', 'ventasHoy', 'pedidosPendientes', 'ventasPorDia'));
    }
}
