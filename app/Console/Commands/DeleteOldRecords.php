<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

class DeleteOldRecords extends Command
{
    protected $signature = 'records:delete
                            {model : Nombre del modelo (ej: Post) o clase completa (App\Models\Post)}';

    protected $description = 'Elimina los registros con más de 24 horas de antigüedad';

    public function handle(): int
    {
        $class = $this->resolveModel($this->argument('model'));

        if (! $class) {
            $this->error('No existe el modelo.');
            return self::FAILURE;
        }

        $deleted = $class::query()
            ->where('created_at', '<', now()->subDay())
            ->delete();

        $this->info("{$class}: {$deleted} registros eliminados.");

        return self::SUCCESS;
    }

    private function resolveModel(string $name): ?string
    {
        $candidates = [$name, "App\\Models\\{$name}", "App\\{$name}"];

        foreach ($candidates as $candidate) {
            if (class_exists($candidate) && is_subclass_of($candidate, Model::class)) {
                return $candidate;
            }
        }

        return null;
    }
}
