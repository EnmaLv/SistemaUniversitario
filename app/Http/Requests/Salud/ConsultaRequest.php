<?php

namespace App\Http\Requests\Salud;

use App\Models\salud\Consulta;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Throwable;

/**
 * Paso 1: alta y edición de consultas y atenciones de enfermería/emergencia.
 */
class ConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = auth()->user();

        if (!$usuario) {
            return false;
        }

        $consulta = $this->route('consulta');

        if ($consulta instanceof Consulta && $consulta->exists) {
            return $consulta->esConsultaMedica()
                ? $usuario->puedeGestionarConsultaYReceta()
                : ($usuario->esAdminSalud() || $usuario->esEnfermeraSalud());
        }

        return $usuario->puedeGestionarConsultaYReceta() || $usuario->esEnfermeraSalud();
    }

    protected function prepareForValidation(): void
    {
        $usuario = auth()->user();

        if (!$usuario) {
            return;
        }

        if ($usuario->esDoctorSalud() && !$usuario->esAdminSalud()) {
            $this->merge([
                'medico_id'     => $usuario->per_id,
                'tipo_atencion' => Consulta::TIPO_CONSULTA,
            ]);

            return;
        }

        if ($usuario->esEnfermeraSalud() && !$usuario->esAdminSalud()) {
            $this->merge([
                'medico_id' => $usuario->per_id,
            ]);

            return;
        }

        if (!$this->filled('tipo_atencion')) {
            $consulta = $this->route('consulta');
            $tipoDefault = ($consulta instanceof Consulta && $consulta->exists)
                ? $consulta->tipoAtencion()
                : Consulta::TIPO_CONSULTA;

            $this->merge([
                'tipo_atencion' => $tipoDefault,
            ]);
        }
    }

    public function tipoAtencionSolicitado(): string
    {
        $usuario = auth()->user();

        if ($usuario && $usuario->esDoctorSalud() && !$usuario->esAdminSalud()) {
            return Consulta::TIPO_CONSULTA;
        }

        $tipo = (string) $this->input('tipo_atencion', '');

        if ($usuario && $usuario->esEnfermeraSalud() && !$usuario->esAdminSalud()) {
            return $tipo;
        }

        if ($tipo !== '') {
            return $tipo;
        }

        $consulta = $this->route('consulta');

        return $consulta instanceof Consulta && $consulta->exists
            ? $consulta->tipoAtencion()
            : Consulta::TIPO_CONSULTA;
    }

    public function rules(): array
    {
        $usuario = auth()->user();
        $tipo = $this->tipoAtencionSolicitado();

        $tiposPermitidos = match (true) {
            $usuario && $usuario->esEnfermeraSalud() && !$usuario->esAdminSalud() => Consulta::TIPOS_ENFERMERA,
            $usuario && $usuario->esDoctorSalud() && !$usuario->esAdminSalud()    => [Consulta::TIPO_CONSULTA],
            default                                                               => Consulta::TIPOS_ATENCION,
        };

        $esConsulta   = $tipo === Consulta::TIPO_CONSULTA;
        $esEmergencia = $tipo === Consulta::TIPO_EMERGENCIA;

        return [
            'tipo_atencion'          => ['required', 'string', Rule::in($tiposPermitidos)],
            'per_id'                 => ['required', 'integer', 'exists:persona,id_per'],
            'medico_id'              => ['required', 'integer', 'different:per_id', 'exists:persona,id_per'],
            'consultorio_id'         => ['required', 'integer', 'exists:consultorio,id_csr'],
            'fecha'                  => ['required', 'date', 'before_or_equal:today'],
            'motivo'                 => ['required', 'string', 'min:3', 'max:1000'],
            'motivo_emergencia'      => $esEmergencia
                ? ['required', 'string', 'min:3', 'max:2000']
                : ['nullable', 'string', 'max:2000'],
            'diagnostico'            => $esConsulta
                ? ['required', 'string', 'min:3', 'max:2000']
                : ['nullable', 'string', 'min:3', 'max:2000'],
            'observaciones'          => ['nullable', 'string', 'max:2000'],
            'motivo_registro_tardio' => ['nullable', 'string', 'max:1000'],
            'enfermedades'           => $esConsulta
                ? ['required', 'array', 'min:1', 'max:20']
                : ['nullable', 'array', 'max:20'],
            'enfermedades.*'         => ['required', 'integer', 'distinct', 'exists:enfermedad,id_efm'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('fecha') || ! $this->esRegistroTardio()) {
                return;
            }

            if (mb_strlen(trim((string) $this->input('motivo_registro_tardio'))) < 5) {
                $validator->errors()->add(
                    'motivo_registro_tardio',
                    'La fecha de atención es distinta a la fecha de registro (' . Carbon::parse($this->fechaRegistro())->format('d/m/Y') . '). Indique el motivo del registro tardío (mínimo 5 caracteres).'
                );
            }
        });
    }

    public function fechaRegistro(): string
    {
        $consulta = $this->route('consulta');

        return $consulta instanceof Consulta && $consulta->exists
            ? $consulta->fechaRegistro()
            : now()->toDateString();
    }

    public function esRegistroTardio(): bool
    {
        $fecha = $this->input('fecha');

        if (blank($fecha) || ! is_string($fecha)) {
            return false;
        }

        try {
            return Carbon::parse($fecha)->toDateString() !== $this->fechaRegistro();
        } catch (Throwable) {
            return false;
        }
    }

    public function messages(): array
    {
        return [
            'tipo_atencion.required'    => 'Debe seleccionar la modalidad de atención.',
            'tipo_atencion.in'          => 'La modalidad de atención seleccionada no está permitida para su rol.',
            'medico_id.different'       => 'El responsable no puede ser el mismo paciente.',
            'fecha.before_or_equal'     => 'La fecha de atención no puede ser futura.',
            'motivo_emergencia.required' => 'Debe indicar el motivo o fundamentación de la emergencia.',
            'motivo_emergencia.min'      => 'El motivo o fundamentación de la emergencia debe tener al menos :min caracteres.',
            'enfermedades.required'     => 'Debe seleccionar al menos una enfermedad.',
            'enfermedades.min'          => 'Debe seleccionar al menos una enfermedad.',
            'enfermedades.*.distinct'   => 'Hay enfermedades repetidas.',
            'enfermedades.*.exists'     => 'Una de las enfermedades seleccionadas no existe.',
        ];
    }

    public function attributes(): array
    {
        return [
            'tipo_atencion'          => 'modalidad de atención',
            'per_id'                 => 'paciente',
            'medico_id'              => 'médico o responsable',
            'consultorio_id'         => 'consultorio',
            'fecha'                  => 'fecha de atención',
            'motivo'                 => 'motivo',
            'motivo_emergencia'      => 'motivo o fundamentación de emergencia',
            'diagnostico'            => 'diagnóstico',
            'observaciones'          => 'observaciones',
            'motivo_registro_tardio' => 'motivo del registro tardío',
            'enfermedades'           => 'enfermedades',
        ];
    }

    /**
     * Datos de la consulta (sin enfermedades) listos para persistir.
     */
    public function datosConsulta(): array
    {
        $datos = $this->validated();
        $tipo  = $datos['tipo_atencion'];

        return [
            'paciente_per_id'            => $datos['per_id'],
            'medico_per_id'              => $datos['medico_id'],
            'csr_id'                     => $datos['consultorio_id'],
            'fecha_cme'                  => $datos['fecha'],
            'tipo_atencion_cme'          => $tipo,
            'motivo_cme'                 => $datos['motivo'],
            'motivo_emergencia_cme'      => $tipo === Consulta::TIPO_EMERGENCIA
                ? trim((string) ($datos['motivo_emergencia'] ?? ''))
                : null,
            'diagnostico_cme'            => filled($datos['diagnostico'] ?? null)
                ? $datos['diagnostico']
                : null,
            'observaciones_cme'          => $datos['observaciones'] ?? '',
            'motivo_registro_tardio_cme' => $this->esRegistroTardio()
                ? trim((string) ($datos['motivo_registro_tardio'] ?? ''))
                : null,
        ];
    }

    public function enfermedadesIds(): array
    {
        return array_map('intval', $this->validated('enfermedades') ?? []);
    }
}
