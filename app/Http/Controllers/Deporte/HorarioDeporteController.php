<?php

namespace App\Http\Controllers\Deporte;

use App\Http\Controllers\Controller;
use App\Models\Deporte\DeporteCalendario;
use App\Models\Deporte\DeporteEspacio;
use App\Support\Deportes\ServicioEventos;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class HorarioDeporteController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.deportes.maestros.horarios.index', $this->agenda($request, true));
    }

    public function exportarPdf(Request $request)
    {
        $datos = $this->agenda($request);

        $pdf = Pdf::loadView('admin.deportes.maestros.horarios.pdf', $datos);
        \App\Services\FormatoDocumentoService::prepararPdf($pdf, 'deportes_horarios');

        return $pdf->stream('agenda_deportes_' . $datos['lunes']->format('Y-m-d') . '.pdf');
    }

    private function agenda(Request $request, bool $paginar = false): array
    {
        try {
            $lunes = Carbon::parse($request->query('semana') ?: now())->startOfWeek(Carbon::MONDAY)->startOfDay();
        } catch (\Throwable $e) {
            $lunes = Carbon::now()->startOfWeek(Carbon::MONDAY)->startOfDay();
        }

        $domingo = $lunes->copy()->addDays(6);
        $espacioId = $request->integer('epd_id') ?: null;

        $eventos = ServicioEventos::listar($lunes, $domingo, null, false)
            ->when($espacioId, fn ($lista) => $lista->filter(fn ($evento) => (int) ($evento->bloque->detalleDeporte?->epd_id ?? $evento->bloque->epd_id) === $espacioId))
            ->values();

        $espacios = DeporteEspacio::query()
            ->with('sede:id_sed,nombre_sed')
            ->where('status_id', 1)
            ->orderBy('sed_id')
            ->orderBy('nombre_epd')
            ->get(['id_epd', 'nombre_epd', 'ubicacion_epd', 'sed_id']);

        $espaciosConEventos = $eventos->map(fn ($evento) => $evento->bloque->detalleDeporte?->espacioDeportivo ?? $evento->bloque->espacio)
            ->filter()
            ->unique('id_epd');

        $filas = $espacios
            ->concat($espaciosConEventos->reject(fn ($espacio) => $espacios->contains('id_epd', $espacio->id_epd)))
            ->when($espacioId, fn ($lista) => $lista->filter(fn ($espacio) => (int) $espacio->id_epd === $espacioId))
            ->sortBy([
                fn ($espacio) => $espacio->sede?->nombre_sed ?? '',
                fn ($espacio) => $espacio->nombre_epd,
            ])
            ->values();

        $dias = [];

        for ($i = 0; $i < 7; $i++) {
            $fecha = $lunes->copy()->addDays($i);
            $dias[] = [
                'fecha'  => $fecha,
                'clave'  => $fecha->toDateString(),
                'nombre' => DeporteCalendario::DIAS_LEGIBLES[DeporteCalendario::diaDeFecha($fecha)],
                'hoy'    => $fecha->isToday(),
            ];
        }

        $celdas = $eventos->groupBy(fn ($evento) => ($evento->bloque->detalleDeporte?->epd_id ?? $evento->bloque->epd_id) . '|' . $evento->fecha->toDateString());
        $eventosPorDia = $eventos->groupBy(fn ($evento) => $evento->fecha->toDateString())
            ->map(fn ($lista) => $lista->sortBy('inicio')->values());
        $espaciosConActividadIds = $eventos
            ->map(fn ($evento) => (int) ($evento->bloque->detalleDeporte?->epd_id ?? $evento->bloque->epd_id))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $variasSedes = $espacios->pluck('sed_id')->filter()->unique()->count() > 1;

        return [
            'lunes'                   => $lunes,
            'domingo'                 => $domingo,
            'dias'                    => $dias,
            'filas'                   => $filas,
            'celdas'                  => $celdas,
            'eventos'                 => $eventos,
            'eventosPorDia'           => $eventosPorDia,
            'espaciosConActividadIds' => $espaciosConActividadIds,
            'variasSedes'             => $variasSedes,
            'espacios'                => $espacios,
            'espacioId'               => $espacioId,
        ];

        if ($paginar) {
            $pagina = max(1, (int) $request->query('page', 1));
            $porPagina = 10;

            $paginador = new LengthAwarePaginator(
                $filas->forPage($pagina, $porPagina)->values(),
                $filas->count(),
                $porPagina,
                $pagina,
                ['path' => $request->url(), 'query' => $request->query()]
            );

            $idsPagina = $paginador->getCollection()->pluck('id_epd')->all();
            $resultado['filas'] = $paginador;
            $resultado['eventosMovil'] = $eventos->filter(
                fn ($evento) => in_array((int) $evento->bloque->epd_id, $idsPagina, true)
            )->values();
        } else {
            $resultado['eventosMovil'] = $eventos;
        }

        return $resultado;
    }
}
