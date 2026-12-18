<?php

namespace App\Mail;

use App\Models\salud\InformePsicologico;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InformePsicologicoMail extends Mailable
{
    use Queueable, SerializesModels;

    public InformePsicologico $informe;

    protected string $pdfContent;

    public function __construct(InformePsicologico $informe, string $pdfContent)
    {
        $this->informe = $informe;
        $this->pdfContent = $pdfContent;
    }

    public function build(): self
    {
        $pacientePersona = optional($this->informe->paciente)->persona;
        $nombrePaciente = $pacientePersona
            ? trim(($pacientePersona->nombres_per ?? '') . ' ' . ($pacientePersona->apellidos_per ?? ''))
            : 'Estudiante';

        return $this->subject("Informe Psicológico Emitible {$this->informe->codigo_ips} - {$nombrePaciente}")
            ->view('emails.informe_psicologico', [
                'informe' => $this->informe,
                'nombrePaciente' => $nombrePaciente,
            ])
            ->attachData($this->pdfContent, "Informe_Psicologico_{$this->informe->codigo_ips}.pdf", [
                'mime' => 'application/pdf',
            ]);
    }
}
