<?php

namespace App\Models;

use App\Traits\ConvierteAMayusculas;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class Pnf extends Model
{
    use ConvierteAMayusculas;
    use RegistraAutoria;
    use SoftDeletes;

    protected $table = 'programa';
    protected $primaryKey = 'id_prg';
    protected $fillable = [
        'codigo_prg',
        'nombre_prg',
        'correo_coordinacion_prg',
        'status_id'
    ];

    protected $mayusculas = [
        'nombre_prg'
    ];

    public function personaPnf()
    {
        return $this->hasMany(PersonaPnf::class, 'prg_id', 'id_prg');
    }

    public static function getPnfs(Request $request)
    {
        $paginacion = 10;

        $query = self::query();
        if ($request->filled('buscar')) {
            $buscar = '%' . mb_strtolower(trim((string) $request->buscar)) . '%';
            $query->where(function ($q) use ($buscar) {
                $q->whereRaw('LOWER(nombre_prg) LIKE ?', [$buscar])
                    ->orWhereRaw("LOWER(COALESCE(correo_coordinacion_prg, '')) LIKE ?", [$buscar]);
            });
        }

        $estatus = $request->input('status_id', 1);
        $query->where('status_id', (int)$estatus);

        return $query->orderBy('id_prg', 'desc')->paginate($paginacion)->withQueryString();
    }

    public static function createPnf(Request $request, array $data = [])
    {
        $nombreNormalizado = mb_strtolower(trim((string) $request->nombre));
        $pnf = Pnf::whereRaw('LOWER(nombre_prg) = ?', [$nombreNormalizado])->first();
        if ($pnf) {
            return redirect()->route('admin.maestros.pnf.index')->with('error', 'El PNF ya existe. Intente con otro nombre.');
        }

        $correo = $request->filled('correo_coordinacion_prg')
            ? mb_strtolower(trim((string) $request->input('correo_coordinacion_prg')))
            : null;

        return Pnf::create([
            'codigo_prg'              => self::generarCodigo($request->nombre),
            'nombre_prg'              => $request->nombre,
            'correo_coordinacion_prg' => $correo,
            'status_id'               => self::STATUS_ACTIVO,
        ]);
    }

    public static function updatePnf(Request $request, array $data = [])
    {
        $nombreNormalizado = mb_strtolower(trim((string) $request->nombre));
        $pnf = Pnf::whereRaw('LOWER(nombre_prg) = ?', [$nombreNormalizado])->first();

        if ($pnf && (int) $pnf->id_prg !== (int) $request->id) {
            return redirect()->route('admin.maestros.pnf.edit', $pnf->id_prg)->with('error', 'El PNF ya existe. Intente con otro nombre.');
        }

        $correo = $request->filled('correo_coordinacion_prg')
            ? mb_strtolower(trim((string) $request->input('correo_coordinacion_prg')))
            : null;

        return Pnf::where('id_prg', $request->id)->update([
            'nombre_prg'              => mb_strtoupper(trim((string) $request->nombre)),
            'correo_coordinacion_prg' => $correo,
            'status_id'               => $request->status_id,
        ]);
    }

    public static function activarPnf($id)
    {
        $pnf = Pnf::where('id_prg', $id)->first();

        if (!$pnf) {
            return false;
        }
        $pnf->alternarStatus();

        return true;
    }

    public static function generarCodigo(string $nombre): string
    {
        $base = 'PNF-' . Str::upper(Str::limit(Str::slug(Str::ascii($nombre), ''), 20, ''));
        $codigo = $base;
        $n = 1;

        while (self::withTrashed()->where('codigo_prg', $codigo)->exists()) {
            $codigo = $base . '-' . ++$n;
        }

        return $codigo;
    }
}
