@php
    $clasesEstado = [
        'activo'     => 'border-red-200 bg-red-50 text-red-800 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-300',
        'devuelto'   => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
        'vencido'    => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300',
        'sancionado' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
        'repuesto'   => 'border-gray-200 bg-gray-100 text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    ];

    $iconosEstado = [
        'activo' => 'fa-clock',
        'devuelto' => 'fa-check-circle',
        'vencido' => 'fa-exclamation-circle',
        'sancionado' => 'fa-ban',
        'repuesto' => 'fa-tools',
    ];
@endphp
<span class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[10px] font-black uppercase tracking-wide {{ $clasesEstado[$estado] ?? 'border-gray-200 bg-gray-100 text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
    <i class="fas {{ $iconosEstado[$estado] ?? 'fa-circle' }} text-[9px]"></i>
    {{ \App\Models\Deporte\PrestamoDeportivo::etiquetaEstado($estado) }}
</span>
