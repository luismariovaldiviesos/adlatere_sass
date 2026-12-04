<?php

namespace App\Services;

use App\Models\Juicio;
use Illuminate\Http\UploadedFile;

class JuicioStorageService
{
    public const DISK = 'public';

    public function base($juicio): string
    {
        $id = $juicio instanceof Juicio ? $juicio->getKey() : $juicio;

        return 'juicios/' . $id;
    }

    public function documentos($juicio): string
    {
        return $this->base($juicio) . '/documentos';
    }

    public function actividades($juicio, string $subcarpeta = ''): string
    {
        $ruta = $this->base($juicio) . '/actividades';

        return $subcarpeta !== '' ? $ruta . '/' . trim($subcarpeta, '/') : $ruta;
    }

    public function audiencias($juicio): string
    {
        return $this->base($juicio) . '/audiencias';
    }

    public function finanzas($juicio): string
    {
        return $this->base($juicio) . '/finanzas';
    }

    public function tareas($juicio): string
    {
        return $this->base($juicio) . '/tareas';
    }

    public function consultas($consultaId): string
    {
        return 'consultas/' . $consultaId . '/comprobantes';
    }

    public function store(UploadedFile $archivo, $juicio, string $subcarpeta): string
    {
        return $archivo->store($this->base($juicio) . '/' . trim($subcarpeta, '/'), self::DISK);
    }
}
