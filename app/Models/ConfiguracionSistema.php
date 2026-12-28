<?php

namespace App\Models;

use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class ConfiguracionSistema extends Model
{
    use RegistraAutoria;
    use SoftDeletes;

    protected $table = 'configuracion_sistema';

    protected $primaryKey = 'id_csi';
    protected $fillable = ['clave_csi', 'valor_csi'];

    protected static function booted(): void
    {
        static::saved(fn (self $item) => Cache::forget("config_sistema.{$item->clave_csi}"));
        static::deleted(fn (self $item) => Cache::forget("config_sistema.{$item->clave_csi}"));
        static::restored(fn (self $item) => Cache::forget("config_sistema.{$item->clave_csi}"));
    }

    public static function getParametro(string $clave)
    {
        return Cache::remember("config_sistema.{$clave}", 600, function () use ($clave) {
            return self::where('clave_csi', $clave)->first();
        });
    }

    public static function checkMasterKey(string $candidate): bool
    {
        $row = self::getParametro('master_key_use');
        if (!$row) return false;
        return Hash::check($candidate, $row->valor_csi);
    }

    public static function updateMasterKey(string $newKey): void
    {
        $hash = Hash::make($newKey);
        self::updateOrCreate(['clave_csi' => 'master_key_use'], ['valor_csi' => $hash]);
        Cache::forget('config_sistema.master_key_use');
    }
}
