<?php

namespace App\Http\Controllers;

use App\Models\Call;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
public function index()
{
    // Cálculos básicos usando agregados directos en DB en lugar de cargar todas las llamadas en memoria.
    // Esto evita `Call::all()` y suma/contar en PHP.
    $totalCalls = Call::count();
    $inboundCount = Call::where('direction', 'inbound')->count();
    $outboundCount = Call::where('direction', 'outbound')->count();

    $totalDuration = Call::sum('duration');
    $totalCost = Call::sum('cost');
    $averageDuration = $totalCalls > 0 ? $totalDuration / $totalCalls : 0;

    // Status breakdown calculado con consultas individuales, pero sigue siendo mucho mejor
    // que obtener todas las filas y luego filtrar en PHP.
    $statusBreakdown = [
        ['status' => 'completed', 'count' => Call::where('status', 'completed')->count(), 'color' => '#22c55e'],
        ['status' => 'missed', 'count' => Call::where('status', 'missed')->count(), 'color' => '#ef4444'],
        ['status' => 'voicemail', 'count' => Call::where('status', 'voicemail')->count(), 'color' => '#f59e0b'],
        ['status' => 'failed', 'count' => Call::where('status', 'failed')->count(), 'color' => '#6b7280'],
        ['status' => 'busy', 'count' => Call::where('status', 'busy')->count(), 'color' => '#8b5cf6'],
    ];

    $directionBreakdown = [
        ['direction' => 'inbound', 'count' => $inboundCount],
        ['direction' => 'outbound', 'count' => $outboundCount],
    ];

    // Estadísticas de agentes con `withCount`, `withAvg` y `withSum`.
    // Esto evita la lógica actual de recorrer todos los agentes y hacer varias consultas por cada uno.
    $agentStats = User::withCount([
            'calls',
            'calls as completed' => fn ($query) => $query->where('status', 'completed'),
            'calls as missed' => fn ($query) => $query->where('status', 'missed'),
        ])
        ->withAvg('calls as avg_duration', 'duration')
        ->withSum('calls as total_cost', 'cost')
        ->get(['id', 'name'])
        ->map(function ($agent) {
            return [
                'name' => $agent->name,
                'total_calls' => $agent->calls_count,
                'completed' => $agent->completed,
                'missed' => $agent->missed,
                'avg_duration' => round($agent->avg_duration ?? 0, 2),
                'total_cost' => round($agent->total_cost ?? 0, 4),
            ];
        });

    // Carga todas las llamadas del periodo una sola vez y agrupa en memoria.
    // Esto sustituye las 30 consultas separadas de `whereDate` y el bucle posterior.
    $periodStart = Carbon::now()->subDays(29)->startOfDay();
    $periodCalls = Call::where('started_at', '>=', $periodStart)
        ->get(['started_at', 'cost']);

    $dailyGroups = $periodCalls->groupBy(fn ($call) => $call->started_at?->format('Y-m-d') ?: '');

    $dailyVolume = [];
    for ($i = 29; $i >= 0; $i--) {
        $date = Carbon::now()->subDays($i)->format('Y-m-d');
        $dayCalls = $dailyGroups->get($date, collect());

        $dailyVolume[] = [
            'date' => $date,
            'calls' => $dayCalls->count(),
            'cost' => round($dayCalls->sum(fn ($call) => (float) $call->cost), 2),
        ];
    }

    // Distribución horaria calculada a partir de la misma colección cargada una sola vez.
    // Esto elimina el ciclo actual que hace `Call::all()` 24 veces.
    $hourGroups = $periodCalls->groupBy(fn ($call) => $call->started_at?->hour);

    $hourlyDistribution = [];
    for ($h = 0; $h < 24; $h++) {
        $hourCalls = $hourGroups->get($h, collect());

        $hourlyDistribution[] = [
            'hour' => sprintf('%02d:00', $h),
            'calls' => $hourCalls->count(),
        ];
    }

    // Últimas llamadas con eager loading de agente para evitar N+1.
    $recentCalls = Call::with('agent')->latest()->limit(10)->get()->map(function ($call) {
        $call->agent_name = $call->agent?->name ?? 'Unknown';
        $call->tags = $call->tags ?? [];
        return $call;
    });

    return Inertia::render('Dashboard', [
        'totalCalls' => $totalCalls,
        'inboundCount' => $inboundCount,
        'outboundCount' => $outboundCount,
        'averageDuration' => round($averageDuration, 2),
        'totalCost' => round($totalCost, 2),
        'statusBreakdown' => $statusBreakdown,
        'directionBreakdown' => $directionBreakdown,
        'agentStats' => $agentStats,
        'dailyVolume' => $dailyVolume,
        'hourlyDistribution' => $hourlyDistribution,
        'recentCalls' => $recentCalls,
    ]);
}
}