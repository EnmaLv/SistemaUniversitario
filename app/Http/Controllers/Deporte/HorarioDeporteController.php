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
        $datos = $this->agenda($request, false);

        return Pdf::loadView('admin.deportes.maestros.horarios.pdf', $datos)
            ->setPaper('a4', 'landscape')
            ->stream('agenda_deportes_' . $datos['lunes']->format('Y-m-d') . '.pdf');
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
            ->when($espacioId, fn ($lista) => $lista->filter(fn ($evento) => (int) $evento->bloque->epd_id === $espacioId))
            ->values();

        $consultaEspacios = DeporteEspacio::query()
            ->with('sede')
            ->when($paginar, fn ($consulta) => $consulta->todasLasSedes())
            ->where('status_id', 1)
            ->orderBy('nombre_epd');

        $espacios = $consultaEspacios
            ->get(['id_epd', 'nombre_epd', 'ubicacion_epd', 'sed_id'])
            ->unique('id_epd')
            ->values();

        $idsEspaciosConEventos = $eventos->pluck('bloque.epd_id')->filter()->unique()->values();
        $espaciosConEventos = $idsEspaciosConEventos->isEmpty()
            ? collect()
            : DeporteEspacio::query()
                ->when($paginar, fn ($consulta) => $consulta->todasLasSedes())
                ->with('sede')
                ->whereIn('id_epd', $idsEspaciosConEventos)
                ->get(['id_epd', 'nombre_epd', 'ubicacion_epd', 'sed_id']);

        $filas = $espacios
            ->concat($espaciosConEventos->reject(fn ($espacio) => $espacios->contains('id_epd', $espacio->id_epd)))
            ->when($espacioId, fn ($lista) => $lista->filter(fn ($espacio) => (int) $espacio->id_epd === $espacioId))
            ->unique('id_epd')
            ->sortBy(fn ($espacio) => mb_strtolower(trim($espacio->nombre_epd . ' ' . ($espacio->sede?->nombre_sed ?? ''))))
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

        $celdas = $eventos->groupBy(fn ($evento) => $evento->bloque->epd_id . '|' . $evento->fecha->toDateString());

        $resultado = [
            'lunes'     => $lunes,
            'domingo'   => $domingo,
            'dias'      => $dias,
            'filas'     => $filas,
            'celdas'    => $celdas,
            'eventos'   => $eventos,
            'espacios'  => $espacios,
            'espacioId' => $espacioId,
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
