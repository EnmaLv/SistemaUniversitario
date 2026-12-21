<?php

namespace App\Models\salud;

use App\Models\Becas\Lapso;
use App\Models\Usuario;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class InformePsicologico extends Model
{
    use HasFactory, RegistraAutoria, SoftDeletes;

    protected $table = 'informe_psicologico';

    protected $primaryKey = 'id_ips';

    protected $fillable = [
        'codigo_ips',
        'paciente_use_id',
        'psicologo_use_id',
        'cps_id',
        'ocp_id',
        'laa_id',
        'tipo_informe_ips',
        'solicitado_por_ips',
        'motivo_referencia_ips',
        'resumen_emitible_ips',
        'recomendaciones_ips',
        'estado_ips',
        'enviado_bienestar_ips',
        'correo_destino_ips',
        'enviado_correo_en_ips',
        'status_id',
        'created_id',
        'updated_id',
    ];

    protected $casts = [
        'enviado_bienestar_ips' => 'boolean',
        'enviado_correo_en_ips' => 'datetime',
    ];

    public function paciente()
    {
        return $this->belongsTo(Usuario::class, 'paciente_use_id', 'id_use');
    }

    public function psicologo()
    {
        return $this->belongsTo(Usuario::class, 'psicologo_use_id', 'id_use');
    }

    public function cita()
    {
        return $this->belongsTo(Cita::class, 'cps_id', 'id_cps');
    }

    public function orientacionCambioPnf()
    {
        return $this->belongsTo(OrientacionCambioPnf::class, 'ocp_id', 'id_ocp');
    }

    public function lapso()
    {
        return $this->belongsTo(Lapso::class, 'laa_id', 'id_laa');
    }

    public static function generarCodigo(): string
    {
        $anio = now()->format('Y');
        $prefix = "IPS-{$anio}-";

        $ultimo = static::withTrashed()
            ->where('codigo_ips', 'like', $prefix . '%')
            ->orderByDesc('id_ips')
            ->value('codigo_ips');

        $secuencia = 1;
        if ($ultimo && preg_match('/-(\d+)$/', $ultimo, $matches)) {
            $secuencia = ((int) $matches[1]) + 1;
        }

        return sprintf('%s%04d', $prefix, $secuencia);
    }

    /**
     * Extrae únicamente el Motivo de Consulta y las Intervenciones / Resumen de Sesión
     * autorizados de una cita, sin volcar observaciones clínicas ni diagnósticos.
     */
    public static function extraerReferenciaSeguraCita(int $cpsId): array
    {
        $cita = Cita::find($cpsId);
        if (! $cita) {
            return [
                'motivo_consulta' => '',
                'resumen_sesion' => '',
            ];
        }

        $cita = Cita::desencriptarItem($cita);
        $campos = DB::table('cita_nota_evolucion as cne')
            ->join('campo_nota_evolucion as cam', 'cam.id_cne', '=', 'cne.cne_id')
            ->where('cne.cps_id', $cpsId)
            ->where('cne.status_id', 1)
            ->whereNull('cne.deleted_at')
            ->whereIn(DB::raw('LOWER(cam.titulo_cne)'), [
                'motivo de consulta',
                'intervenciones / resumen de sesión',
                'intervenciones / resumen de sesion',
            ])
            ->select('cam.titulo_cne', 'cne.contenido_cno')
            ->get();

        $motivo = '';
        $resumen = '';

        foreach ($campos as $campo) {
            $titulo = mb_strtolower(trim((string) $campo->titulo_cne), 'UTF-8');
            $rawVal = (string) ($campo->contenido_cno ?? '');
            if ($rawVal !== '') {
                try {
                    $rawVal = \Illuminate\Support\Facades\Crypt::decryptString($rawVal);
                } catch (\Throwable $e) {
                    // Contenido en texto plano
                }
            }
            $valor = trim($rawVal);
            if ($valor === '') {
                continue;
            }
            if ($titulo === 'motivo de consulta') {
                $motivo = $valor;
            } elseif (str_starts_with($titulo, 'intervenciones')) {
                $resumen = $valor;
            }
        }

        if ($motivo === '' && ! empty($cita->motivo_cps)) {
            $motivo = trim((string) $cita->motivo_cps);
        }

        if ($resumen === '' && is_string($cita->notas_cps) && str_starts_with(trim($cita->notas_cps), '{')) {
            $json = json_decode($cita->notas_cps, true);
            if (is_array($json)) {
                $resumen = trim((string) ($json['intervenciones'] ?? ''));
                if ($motivo === '') {
                    $motivo = trim((string) ($json['motivo_consulta'] ?? ''));
                }
            }
        }

        return [
            'motivo_consulta' => $motivo,
            'resumen_sesion' => $resumen,
        ];
    }
}
