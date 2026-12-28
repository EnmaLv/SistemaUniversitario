<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Sede;
use App\Models\CondicionAtencionPersona;
use App\Models\FamiliarComunidad;
use App\Models\Perfil;
use App\Models\Persona;
use App\Models\PersonaPnf;
use App\Models\RepresentantePersona;
use App\Support\Cuentas\Cedula;
use App\Support\Cuentas\CuentasComunidad;
use Carbon\Carbon;
use Livewire\Attributes\Validate;
use Exception;
use Illuminate\Validation\Rule;

class RegistroPersona extends Component
{

    public $isEdit = false;
    public $onlyShow = false;
    public $esSaludPsico = false;
    public $cedula;
    public $estadosVeId;
    public $municipiosId;
    public $parroquiaId;
    public $municipiosVE = [];
    public $parroquiasVE = [];

    #[Validate('required')]
    public $fecha_nacimiento;


    public $nombre;
    public $segundo_nombre;
    public $apellido;
    public $segundo_apellido;

    public $genero;
    public $telefono;
    public $email;

    public $perfilId;
    public $perfiles = [];
    public $pnfId;
    public $sedeId;
    public $semestreId;

    public $calle;
    public $sector;

    public $formHabilitado = false;
    public $showPnf = false;
    public $enabledMunicipio = false;
    public $enabledParroquia = false;

    public bool $tieneCondicion = false;
    public $tipoCondicion = '';
    public $detalleCondicion = '';
    public bool $requiereAcompanante = false;

    public $representanteParentesco = 'madre';
    public $representanteCedula = '';
    public $representanteNombres = '';
    public $representanteApellidos = '';
    public $representanteTelefono = '';
    public $representanteCorreo = '';
    public $representanteDireccion = '';

    public bool $mostrarSegundoRepresentante = false;
    public $representante2Parentesco = 'padre';
    public $representante2Cedula = '';
    public $representante2Nombres = '';
    public $representante2Apellidos = '';
    public $representante2Telefono = '';
    public $representante2Correo = '';
    public $representante2Direccion = '';

    public $cedulaTitular = '';
    public $titularPerId = null;
    public ?array $titularEncontrado = null;
    public $titularError = '';
    public $parentescoFamiliar = '';
    public $estadoAutorizacionFamiliar = null;

    protected function rules()
    {
        $permitirDocEscolar = $this->esComunidad && (empty($this->fecha_nacimiento) || $this->esMenorSinCedulaPropia);
        $minCedula = $permitirDocEscolar ? 'min:100000' : 'min:1000000';

        $reglasFecha = $this->esComunidad
            ? ['required', 'date', 'before_or_equal:today', 'after:1915-01-01']
            : ['required', 'date', 'before_or_equal:' . now()->subYears(15)->format('Y-m-d')];

        $requiereSegundoRep = $this->requiereDatosPadres
            && $this->mostrarSegundoRepresentante
            && (
                filled($this->representante2Nombres)
                || filled($this->representante2Apellidos)
                || filled($this->representante2Telefono)
                || filled($this->representante2Cedula)
            );

        $rules = [
            'cedula' => [
                'required',
                'numeric',
                $minCedula,
                'max:9999999999',
                Rule::unique('persona', 'cedula_per')
                    ->where(fn($q) => $q->where('status_id', 1)),
            ],
            'nombre' => 'required|min:3|max:50',
            'segundo_nombre' => 'nullable',
            'apellido' => 'required|min:3|max:50',
            'segundo_apellido' => 'nullable',
            'fecha_nacimiento' => $reglasFecha,
            'genero' => 'required',
            'telefono' => 'required',
            'email' => 'required|email',
            'calle' => 'required',
            'sector' => 'required',
            'estadosVeId' => 'required|numeric',
            'municipiosId' => 'required|numeric',
            'parroquiaId' => 'required|numeric',
            'sedeId' => 'required|numeric',
            'perfilId' => array_values(array_filter([
                'required',
                'integer',
                Rule::in(array_column($this->perfiles, 'id')),
                $this->esSaludPsico ? Rule::notIn(Perfil::idsProhibidosSaludPsicologia()) : null,
            ])),
            'pnfId' => $this->esEstudiante ? 'required|numeric' : 'nullable',
            'semestreId' => $this->esEstudiante ? 'required' : 'nullable',
            'tieneCondicion' => 'boolean',
            'tipoCondicion' => $this->tieneCondicion ? 'required|string|max:150' : 'nullable|string|max:150',
            'detalleCondicion' => 'nullable|string|max:1000',
            'requiereAcompanante' => 'boolean',
            'representanteParentesco' => $this->requiereDatosPadres
                ? ['required', Rule::in(array_keys(RepresentantePersona::PARENTESCOS))]
                : 'nullable',
            'representanteCedula' => 'nullable|string|max:20',
            'representanteNombres' => $this->requiereDatosPadres ? 'required|string|min:2|max:150' : 'nullable|string|max:150',
            'representanteApellidos' => $this->requiereDatosPadres ? 'required|string|min:2|max:150' : 'nullable|string|max:150',
            'representanteTelefono' => $this->requiereDatosPadres ? 'required|string|min:7|max:40' : 'nullable|string|max:40',
            'representanteCorreo' => 'nullable|email|max:190',
            'representanteDireccion' => 'nullable|string|max:255',
            'mostrarSegundoRepresentante' => 'boolean',
            'representante2Parentesco' => $requiereSegundoRep
                ? ['required', Rule::in(array_keys(RepresentantePersona::PARENTESCOS))]
                : 'nullable',
            'representante2Cedula' => 'nullable|string|max:20',
            'representante2Nombres' => $requiereSegundoRep ? 'required|string|min:2|max:150' : 'nullable|string|max:150',
            'representante2Apellidos' => $requiereSegundoRep ? 'required|string|min:2|max:150' : 'nullable|string|max:150',
            'representante2Telefono' => $requiereSegundoRep ? 'required|string|min:7|max:40' : 'nullable|string|max:40',
            'representante2Correo' => 'nullable|email|max:190',
            'representante2Direccion' => 'nullable|string|max:255',
            'titularPerId' => $this->esComunidad
                ? [
                    'required',
                    'integer',
                    'exists:persona,id_per',
                    function ($attribute, $value, $fail) {
                        if ($this->isEdit && (int) $value === (int) $this->personaId) {
                            $fail('El titular no puede ser la misma persona registrada.');
                            return;
                        }
                        $valido = DB::table('persona')
                            ->where('id_per', (int) $value)
                            ->where('status_id', 1)
                            ->whereIn('id_perfil', Persona::idsPerfilesTitularesPermitidos())
                            ->exists();
                        if (! $valido) {
                            $fail('El titular debe ser un estudiante o trabajador activo de la universidad.');
                        }
                    },
                ]
                : 'nullable',
            'parentescoFamiliar' => $this->esComunidad
                ? ['required', Rule::in(array_keys(FamiliarComunidad::PARENTESCOS))]
                : 'nullable',
        ];

        if ($this->isEdit) {
            $rules['cedula'] = $this->esComunidad
                ? 'required|numeric|min:100000|max:9999999999'
                : 'required|min:100000|numeric';
        }

        return $rules;
    }


    protected $messages = [
        'estadosVeId.required' => 'Debe seleccionar un estado',
        'cedula.min' => 'La cédula o documento debe tener el mínimo de dígitos requerido',
        'nombre.required' => 'El nombre es obligatorio',
        'apellido.required' => 'El apellido es obligatorio',
        'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no cumple con la edad permitida para el perfil',
        'fecha_nacimiento.after' => 'La fecha de nacimiento debe ser posterior a 1915',
        'genero.required' => 'El genero es obligatorio',
        'telefono.required' => 'El telefono es obligatorio',
        'email.required' => 'El email es obligatorio',
        'calle.required' => 'La calle es obligatoria',
        'sector.required' => 'El sector es obligatorio',
        'municipiosId.required' => 'Debe seleccionar un municipio',
        'parroquiaId.required' => 'Debe seleccionar una parroquia',
        'pnfId.required' => 'El PNF es obligatorio',
        'sedeId.required' => 'La Sede es obligatoria',
        'semestreId.required' => 'El Semestre es obligatorio',
        'perfilId.required' => 'Debe seleccionar un perfil',
        'perfilId.in' => 'El perfil seleccionado no es válido',
        'perfilId.not_in' => 'No está permitido registrar personas con perfil Estudiante, Docente o Administrativo en este módulo.',
        'tipoCondicion.required' => 'Debe indicar el tipo de condición o discapacidad',
        'representanteParentesco.required' => 'Debe indicar el parentesco del representante',
        'representanteNombres.required' => 'Los nombres del padre/madre o representante son obligatorios',
        'representanteApellidos.required' => 'Los apellidos del padre/madre o representante son obligatorios',
        'representanteTelefono.required' => 'El teléfono del padre/madre o representante es obligatorio',
        'representante2Nombres.required' => 'Los nombres del segundo representante son obligatorios',
        'representante2Apellidos.required' => 'Los apellidos del segundo representante son obligatorios',
        'representante2Telefono.required' => 'El teléfono del segundo representante es obligatorio',
        'titularPerId.required' => 'Debe buscar y vincular un estudiante o trabajador activo de la universidad',
        'parentescoFamiliar.required' => 'Debe seleccionar el parentesco con el titular universitario',
    ];

    public function getEsEstudianteProperty(): bool
    {
        return Perfil::esEstudiante($this->perfilId);
    }

    public function getEsComunidadProperty(): bool
    {
        $idComunidad = Perfil::idPorNombre(Perfil::COMUNIDAD);

        return $idComunidad !== null && (int) $this->perfilId === (int) $idComunidad;
    }

    public function getEsMenorDeEdadProperty(): bool
    {
        if (empty($this->fecha_nacimiento)) {
            return false;
        }

        try {
            return Carbon::parse($this->fecha_nacimiento)->age < 18;
        } catch (Exception $e) {
            return false;
        }
    }

    public function getEsMenorSinCedulaPropiaProperty(): bool
    {
        if (! $this->esComunidad || empty($this->fecha_nacimiento)) {
            return false;
        }

        try {
            return Carbon::parse($this->fecha_nacimiento)->age < 10;
        } catch (Exception $e) {
            return false;
        }
    }

    public function getRequiereDatosPadresProperty(): bool
    {
        return $this->esMenorDeEdad || $this->tieneCondicion;
    }

    public function updatedPerfilId(): void
    {
        if (! $this->esEstudiante) {
            $this->resetValidation(['pnfId', 'semestreId']);
        }

        if (! $this->esComunidad) {
            $this->resetValidation(['titularPerId', 'parentescoFamiliar', 'cedulaTitular']);
        }

        $this->resetValidation(['fecha_nacimiento', 'cedula']);
    }

    public function updatedFechaNacimiento(): void
    {
        $this->resetValidation('fecha_nacimiento');

        if (! $this->requiereDatosPadres) {
            $this->resetValidation([
                'representanteParentesco',
                'representanteNombres',
                'representanteApellidos',
                'representanteTelefono',
            ]);
        }
    }

    public function updatedTieneCondicion($value): void
    {
        if (! $value) {
            $this->tipoCondicion = '';
            $this->detalleCondicion = '';
            $this->requiereAcompanante = false;
            $this->resetValidation(['tipoCondicion', 'detalleCondicion']);

            if (! $this->requiereDatosPadres) {
                $this->resetValidation([
                    'representanteParentesco',
                    'representanteNombres',
                    'representanteApellidos',
                    'representanteTelefono',
                ]);
            }
        }
    }

    public function updatedCedulaTitular(): void
    {
        $this->titularPerId = null;
        $this->titularEncontrado = null;
        $this->titularError = '';

        $digitos = preg_replace('/\D/', '', (string) $this->cedulaTitular);
        if (strlen($digitos) >= 6) {
            $this->buscarTitular();
        }
    }

    public function buscarTitular(): void
    {
        $this->titularPerId = null;
        $this->titularEncontrado = null;
        $this->titularError = '';

        $normalizada = Cedula::normalizar($this->cedulaTitular);
        $raw = trim((string) $this->cedulaTitular);

        if (! $normalizada && $raw === '') {
            $this->titularError = 'Ingrese la cédula del estudiante o trabajador titular.';
            return;
        }

        $candidatos = array_values(array_unique(array_filter([$normalizada, $raw])));

        $titular = Persona::with(['perfil', 'sede'])
            ->whereIn('cedula_per', $candidatos)
            ->first();

        if (! $titular) {
            $this->titularError = 'No se encontró ninguna persona registrada con esa cédula.';
            return;
        }

        if ((int) $titular->status_id !== 1) {
            $this->titularError = 'La persona encontrada no se encuentra activa en el sistema.';
            return;
        }

        if (! in_array((int) $titular->id_perfil, Persona::idsPerfilesTitularesPermitidos(), true)) {
            $this->titularError = 'El titular debe tener perfil de Estudiante, Docente, Administrativo u Obrero.';
            return;
        }

        if (
            ($this->isEdit && (int) $titular->id_per === (int) $this->personaId)
            || ($this->cedula && $titular->cedula_per === trim((string) $this->cedula))
        ) {
            $this->titularError = 'El titular no puede ser la misma persona que se está registrando.';
            return;
        }

        $this->titularPerId = (int) $titular->id_per;
        $this->titularEncontrado = [
            'id_per'          => (int) $titular->id_per,
            'cedula'          => $titular->cedula_per,
            'nombre_completo' => trim($titular->nombres_per . ' ' . $titular->apellidos_per),
            'perfil'          => $titular->perfil?->nombre_perfil ?? 'Sin perfil',
            'sede'            => $titular->sede?->nombre_sed ?? 'Sin sede',
        ];
        $this->resetValidation(['titularPerId', 'cedulaTitular']);
    }

    private function cargarDatosAdmision(int $personaId): void
    {
        $condicion = CondicionAtencionPersona::where('per_id', $personaId)->first();
        if ($condicion) {
            $this->tieneCondicion = (bool) $condicion->tiene_condicion_coa;
            $this->tipoCondicion = $condicion->tipo_condicion_coa ?? '';
            $this->detalleCondicion = $condicion->detalle_condicion_coa ?? '';
            $this->requiereAcompanante = (bool) $condicion->requiere_acompanante_coa;
        }

        $representantes = RepresentantePersona::where('per_id', $personaId)
            ->orderBy('id_rpe')
            ->get();

        if ($rep1 = $representantes->get(0)) {
            $this->representanteParentesco = $rep1->parentesco_rpe ?: 'madre';
            $this->representanteCedula = $rep1->cedula_rpe ?? '';
            $this->representanteNombres = $rep1->nombres_rpe ?? '';
            $this->representanteApellidos = $rep1->apellidos_rpe ?? '';
            $this->representanteTelefono = $rep1->telefono_rpe ?? '';
            $this->representanteCorreo = $rep1->correo_rpe ?? '';
            $this->representanteDireccion = $rep1->direccion_rpe ?? '';
        }

        if ($rep2 = $representantes->get(1)) {
            $this->mostrarSegundoRepresentante = true;
            $this->representante2Parentesco = $rep2->parentesco_rpe ?: 'padre';
            $this->representante2Cedula = $rep2->cedula_rpe ?? '';
            $this->representante2Nombres = $rep2->nombres_rpe ?? '';
            $this->representante2Apellidos = $rep2->apellidos_rpe ?? '';
            $this->representante2Telefono = $rep2->telefono_rpe ?? '';
            $this->representante2Correo = $rep2->correo_rpe ?? '';
            $this->representante2Direccion = $rep2->direccion_rpe ?? '';
        }

        $vinculo = FamiliarComunidad::with(['titular.perfil', 'titular.sede'])
            ->where('familiar_per_id', $personaId)
            ->first();

        if ($vinculo) {
            $this->parentescoFamiliar = $vinculo->parentesco_fco ?? '';
            $this->estadoAutorizacionFamiliar = $vinculo->estado_autorizacion_fco;
            if ($vinculo->titular) {
                $this->titularPerId = (int) $vinculo->titular->id_per;
                $this->cedulaTitular = $vinculo->titular->cedula_per;
                $this->titularEncontrado = [
                    'id_per'          => (int) $vinculo->titular->id_per,
                    'cedula'          => $vinculo->titular->cedula_per,
                    'nombre_completo' => trim($vinculo->titular->nombres_per . ' ' . $vinculo->titular->apellidos_per),
                    'perfil'          => $vinculo->titular->perfil?->nombre_perfil ?? 'Sin perfil',
                    'sede'            => $vinculo->titular->sede?->nombre_sed ?? 'Sin sede',
                ];
            }
        }
    }

    private function cargarPerfiles(?int $perfilActual = null): void
    {
        $consulta = $this->esSaludPsico
            ? Perfil::saludPsicologia()
            : Perfil::comunidad();

        $this->perfiles = $consulta
            ->orderBy('id_perfil')
            ->get(['id_perfil', 'nombre_perfil'])
            ->map(fn ($perfil) => ['id' => (int) $perfil->id_perfil, 'nombre' => $perfil->nombre_perfil])
            ->all();

        if ($perfilActual && ! in_array($perfilActual, array_column($this->perfiles, 'id'), true)) {
            if (! $this->esSaludPsico || Perfil::esPerfilPermitidoSaludPsicologia($perfilActual)) {
                $nombre = DB::table('perfil')->where('id_perfil', $perfilActual)->value('nombre_perfil');

                if ($nombre) {
                    $this->perfiles[] = ['id' => $perfilActual, 'nombre' => $nombre];
                }
            }
        }
    }


    public function updatedCedula($value)
    {
        if (empty($value)) {
            $this->formHabilitado = false;
            return;
        }

        $persona = Persona::where('cedula_per', $value)->first();

        if ($persona) {
            if ($this->esSaludPsico && Perfil::esPerfilProhibidoSaludPsicologia($persona->id_perfil)) {
                $this->formHabilitado = false;
                $this->dispatch(
                    'alert',
                    type: 'warning',
                    title: 'Perfil restringido',
                    text: 'Esta persona está registrada como Estudiante, Docente o Administrativo. No tiene permisos para modificar o gestionar este registro desde este módulo.'
                );
                return;
            }

            if ((int) $persona->status_id === 2) {
                // Disparamos el evento con Livewire 3
                $this->dispatch('confirm-reactivate', cedula: $value);
                $this->formHabilitado = false;
                return;
            } elseif (! $this->isEdit && (int) $persona->status_id === 1) {
                $this->formHabilitado = false;
                $this->dispatch(
                    'alert',
                    type: 'info',
                    title: 'Persona ya activa',
                    text: 'La persona ya está activa en el sistema.'
                );
                return;
            }
        } else {
            $this->formHabilitado = true;
        }

        try {
            $this->validateOnly('cedula');
        } catch (Exception $e) {
            $this->formHabilitado = false;
            throw $e;
        }
    }



    public function updatedEstadosVeId($value)
    {
        $this->validateOnly('estadosVeId');

        $this->municipiosVE = DB::table('municipio')
            ->where('esd_id', $value)
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderBy('nombre_mun')
            ->get(['id_mun', 'nombre_mun']);

        $this->enabledMunicipio = ($value && $this->formHabilitado);
    }

    public function updatedMunicipiosId($value)
    {
        $this->validateOnly('municipiosId');

        $this->parroquiasVE = DB::table('parroquia')
            ->where('mun_id', $value)
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderBy('nombre_par')
            ->get(['id_par', 'nombre_par']);

        $this->enabledParroquia = ($value && $this->formHabilitado);
    }

    public function reactivarPersona($cedula)
    {
        try {
            $persona = Persona::where('cedula_per', $cedula)->first();

            if (!$persona) {
                $this->dispatch(
                    'alert',
                    type: 'error',
                    title: 'Error',
                    text: 'Persona no encontrada.'
                );
                return;
            }

            if ($this->esSaludPsico && Perfil::esPerfilProhibidoSaludPsicologia($persona->id_perfil)) {
                $this->dispatch(
                    'alert',
                    type: 'error',
                    title: 'Acción no permitida',
                    text: 'No tiene permiso para reactivar estudiantes, docentes o administrativos desde este módulo.'
                );
                return;
            }

            if ((int) $persona->status_id === 2) {
                $persona->update([
                    'status_id' => 1,
                    'updated_at' => now(),
                ]);

                // Cargamos los datos en el formulario
                $this->cedula = $persona->cedula_per;
                $this->nombre = $persona->nombres_per;
                $this->segundo_nombre = $persona->segundo_nombre_per;
                $this->apellido = $persona->apellidos_per;
                $this->segundo_apellido = $persona->segundo_apellido_per;
                $this->fecha_nacimiento = $persona->fecha_nacimiento_per;
                $this->genero = $persona->genero_per;
                $this->telefono = $persona->telefono_per;
                $this->email = $persona->correo_per;
                $this->semestreId = $persona->semestre_per;
                $this->sedeId = $persona->sed_id;
                $this->perfilId = $persona->id_perfil;
                $this->cargarPerfiles((int) $persona->id_perfil);

                $direccion = DB::table('direccion')
                    ->join('parroquia', 'direccion.par_id', '=', 'parroquia.id_par')
                    ->join('municipio', 'parroquia.mun_id', '=', 'municipio.id_mun')
                    ->where('direccion.per_id', $persona->id_per)
                    ->select('direccion.*', 'parroquia.mun_id', 'municipio.esd_id')
                    ->first();

                if ($direccion) {
                    $this->estadosVeId = $direccion->esd_id;
                    $this->municipiosId = $direccion->mun_id;
                    $this->parroquiaId = $direccion->par_id;
                    $this->calle = $direccion->calle_dir;
                    $this->sector = $direccion->sector_dir;

                    // Cargamos municipios y parroquias
                    $this->municipiosVE = DB::table('municipio')
                        ->where('esd_id', $this->estadosVeId)
                        ->where('status_id', 1)
                        ->whereNull('deleted_at')
                        ->orderBy('nombre_mun')
                        ->get(['id_mun', 'nombre_mun']);

                    $this->parroquiasVE = DB::table('parroquia')
                        ->where('mun_id', $this->municipiosId)
                        ->where('status_id', 1)
                        ->whereNull('deleted_at')
                        ->orderBy('nombre_par')
                        ->get(['id_par', 'nombre_par']);

                    $this->enabledMunicipio = true;
                    $this->enabledParroquia = true;
                }

                // Cargamos PNF
                $personaPnf = PersonaPnf::where('per_id', $persona->id_per)->first();
                if ($personaPnf) {
                    $this->pnfId = $personaPnf->prg_id;
                    $this->showPnf = true;
                }

                $this->cargarDatosAdmision((int) $persona->id_per);

                // Habilitamos el formulario
                $this->formHabilitado = false;

                // Alerta de éxito
                $this->dispatch(
                    'alert',
                    type: 'success',
                    title: 'Persona reactivada',
                    text: 'La persona ha sido reactivada correctamente. Puede editar los datos si es necesario.'
                );
            } else {
                $this->dispatch(
                    'alert',
                    type: 'info',
                    title: 'Persona ya activa',
                    text: 'La persona ya está activa en el sistema.'
                );
            }
        } catch (Exception $e) {
            $this->dispatch(
                'alert',
                type: 'error',
                title: 'Error',
                text: 'Ocurrió un error al reactivar la persona: ' . \App\Support\Seguridad\MensajeError::de($e)
            );
        }
    }


    public function create()
    {
        $data = $this->validate();

        if ($this->esSaludPsico && Perfil::esPerfilProhibidoSaludPsicologia($data['perfilId'])) {
            $this->dispatch(
                'alert',
                type: 'error',
                title: 'Acción no permitida',
                text: 'No está permitido registrar estudiantes, docentes o administrativos desde este módulo.'
            );
            return;
        }

        $persona = Persona::where('cedula_per', $data['cedula'])->first();

        if ($persona) {
            if ($this->esSaludPsico && Perfil::esPerfilProhibidoSaludPsicologia($persona->id_perfil)) {
                $this->dispatch(
                    'alert',
                    type: 'error',
                    title: 'Acción no permitida',
                    text: 'No tiene permiso para gestionar estudiantes, docentes o administrativos desde este módulo.'
                );
                return;
            }

            if ((int) $persona->status_id === 2) {
                $persona->update([
                    'status_id' => 1,
                    'nombres_per' => $data['nombre'],
                    'apellidos_per' => $data['apellido'],
                    'fecha_nacimiento_per' => $data['fecha_nacimiento'],
                    'id_perfil' => $data['perfilId'],
                    'updated_at' => now(),
                ]);

                Persona::sincronizarDatosAdmision((int) $persona->id_per, $data, (int) $data['perfilId']);
                CuentasComunidad::asegurarCuenta($persona);

                $this->dispatch(
                    'alert',
                    type: 'success',
                    title: 'Persona activada',
                    text: 'La persona estaba inactiva y ahora ha sido activada.'
                );

                return;
            } else {
                $this->dispatch(
                    'alert',
                    type: 'info',
                    title: 'Persona ya activa',
                    text: 'La persona ya está activa en el sistema.'
                );
                return;
            }
        } else {
            $finish = Persona::crearPersona($data);

            if ($finish) {
                $nueva = Persona::where('cedula_per', $data['cedula'])->first();
                if ($nueva) {
                    CuentasComunidad::asegurarCuenta($nueva);
                }

                redirect()->route('admin.configuracion.persona.index')->with('success', 'Persona registrada exitosamente.');
            } else {
                $this->dispatch(
                    'alert',
                    type: 'error',
                    title: 'Error',
                    text: 'Error al registrar la persona. Revisa los datos'
                );
            }
        }
    }

    public $personaId;
    public function update()
    {
        try {
            $data = $this->validate();

            if ($this->esSaludPsico && Perfil::esPerfilProhibidoSaludPsicologia($data['perfilId'])) {
                $this->dispatch(
                    'alert',
                    type: 'error',
                    title: 'Acción no permitida',
                    text: 'No está permitido asignar perfil de estudiante, docente o administrativo.'
                );
                return;
            }

            if ($this->esSaludPsico) {
                $personaActual = Persona::findOrFail($this->personaId);
                if (Perfil::esPerfilProhibidoSaludPsicologia($personaActual->id_perfil)) {
                    $this->dispatch(
                        'alert',
                        type: 'error',
                        title: 'Acción no permitida',
                        text: 'No tiene permiso para modificar estudiantes, docentes o administrativos.'
                    );
                    return;
                }
            }

            [$finish, $error] = Persona::actualizarPersona($data, $this->personaId);

            if ($finish) {

                redirect()->route('admin.configuracion.persona.index')->with('success', 'Persona actualizada exitosamente.');
            } else {
                $this->dispatch(
                    'alert',
                    type: 'error',
                    title: 'Error',
                    text: $error ?? 'Error al actualizar la persona. Revisa los datos'
                );
            }
        } catch (Exception $e) {
            $this->dispatch(
                'alert',
                type: 'error',
                title: 'Error',
                text: \App\Support\Seguridad\MensajeError::de($e) ?: 'Ocurrió un error al procesar la solicitud'
            );
        }
    }

    public $pnfs = [];
    public $estadosVE = [];
    public $sede = [];
    public $data = [];

    public function mount()
    {
        $this->esSaludPsico = Persona::esContextoSaludPsicologia();

        $this->pnfs = Cache::remember('catalogo.programas_activos', 600, function () {
            return DB::table('programa')
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->orderBy('nombre_prg')
                ->get(['id_prg', 'nombre_prg']);
        });

        $this->estadosVE = Cache::remember('catalogo.estados_activos', 600, function () {
            return DB::table('estado')
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->orderBy('nombre_esd')
                ->get(['id_esd', 'nombre_esd']);
        });

        $this->sede = Sede::obtenerSedesActivas();

        if ($this->isEdit) {
            $this->formHabilitado = true;
            $this->enabledMunicipio = true;
            $this->enabledParroquia = true;

            $id = request("id") ?? $this->personaId;
            $this->personaId = $id;
            $persona = Persona::where('id_per', $id)->where('status_id', 1)->first();

            if (! $persona) {
                abort(404, 'Persona no encontrada.');
            }

            if ($this->esSaludPsico && Perfil::esPerfilProhibidoSaludPsicologia($persona->id_perfil)) {
                abort(403, 'No tiene permiso para gestionar estudiantes, docentes o administrativos desde este módulo.');
            }

            $personaPnf = PersonaPnf::with('pnf')->where('per_id', $id)->first();
            $direccion = DB::table('direccion')
                ->join('parroquia', 'direccion.par_id', '=', 'parroquia.id_par')
                ->join('municipio', 'parroquia.mun_id', '=', 'municipio.id_mun')
                ->join('estado', 'municipio.esd_id', '=', 'estado.id_esd')
                ->where('direccion.per_id', $id)
                ->select('direccion.*', 'parroquia.mun_id', 'municipio.esd_id')
                ->first();

            $this->cedula = $persona->cedula_per;
            $this->perfilId = $persona->id_perfil;
            $this->cargarPerfiles((int) $persona->id_perfil);
            $this->fecha_nacimiento = $persona->fecha_nacimiento_per;
            $this->nombre = $persona->nombres_per;
            $this->segundo_nombre = $persona->segundo_nombre_per;
            $this->apellido = $persona->apellidos_per;
            $this->segundo_apellido = $persona->segundo_apellido_per;
            $this->genero = $persona->genero_per;
            $this->telefono = $persona->telefono_per;
            $this->email = $persona->correo_per;
            $this->semestreId = $persona->semestre_per;
            $this->showPnf = Perfil::esEstudiante($persona->id_perfil);
            $this->pnfId = $personaPnf?->prg_id;
            $this->sedeId = $persona->sed_id;

            $this->cargarDatosAdmision((int) $persona->id_per);

            if (!$direccion) {
                $this->enabledMunicipio = false;
                $this->enabledParroquia = false;

                $this->dispatch(
                    'alert',
                    type: 'warning',
                    title: 'Usuario sin Dirección',
                    text: 'El usuario no tiene una dirección registrada. Por favor, complete los datos de dirección.'
                );
                return;
            }
            $this->estadosVeId = $direccion->esd_id;
            $this->municipiosVE = DB::table('municipio')
                ->where('esd_id', $this->estadosVeId)
                ->orderBy('nombre_mun')
                ->get(['id_mun', 'nombre_mun']);

            $this->municipiosId = $direccion->mun_id;

            $this->parroquiasVE = DB::table('parroquia')
                ->where('mun_id', $this->municipiosId)
                ->orderBy('nombre_par')
                ->get(['id_par', 'nombre_par']);

            $this->parroquiaId = $direccion->par_id;
            $this->calle = $direccion->calle_dir;
            $this->sector = $direccion->sector_dir;
        } else {
            $this->perfilId = $this->esSaludPsico
                ? (Perfil::idPorNombre(Perfil::COMUNIDAD) ?? Perfil::idPorNombre(Perfil::OBRERO))
                : Perfil::idEstudiante();
            $this->cargarPerfiles();
        }
    }

    public function render()
    {
        return view('livewire.registro-persona');
    }
}
