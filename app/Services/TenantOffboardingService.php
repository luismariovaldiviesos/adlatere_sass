<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class TenantOffboardingService
{
    public function backup(Tenant $tenant): string
    {
        $tenantId = $tenant->id;
        $timestamp = now()->format('Y-m-d_H-i-s');
        $backupPath = "backups/tenant_{$tenantId}_{$timestamp}.zip";
        $fullBackupPath = Storage::disk('local')->path($backupPath);
        $dumpPath = Storage::disk('local')->path("backups/tenant_{$tenantId}_{$timestamp}_db.sql");

        if (!is_dir(dirname($fullBackupPath))) {
            mkdir(dirname($fullBackupPath), 0775, true);
        }

        Log::info('[OFFBOARDING] Iniciando respaldo del tenant', [
            'tenant' => $tenantId,
            'backup' => $backupPath,
        ]);

        $zip = new ZipArchive();
        if ($zip->open($fullBackupPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo crear el archivo ZIP de respaldo.');
        }

        $zipClosed = false;

        try {
            $database = $tenant->database();
            $databaseName = $database->getName();

            $zip->addFromString('manifest.json', json_encode([
                'tenant_id' => $tenantId,
                'tenant_name' => $tenant->name,
                'generated_at' => now()->toIso8601String(),
                'database' => $databaseName,
                'contents' => [
                    'files/' => 'Documentos, comprobantes, certificados, respaldos y archivos del tenant.',
                    'database/' . $databaseName . '.sql' => 'Respaldo SQL completo de la base del tenant.',
                    'central/' => 'Metadatos del tenant en la base central.',
                ],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $zip->addFromString('central/tenant.json', json_encode([
                'id' => $tenant->id,
                'name' => $tenant->name,
                'suscription_type' => $tenant->suscription_type,
                'amount' => $tenant->amount,
                'bill_date' => $tenant->bill_date,
                'status' => $tenant->status,
                'created_at' => optional($tenant->created_at)->toIso8601String(),
                'updated_at' => optional($tenant->updated_at)->toIso8601String(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $zip->addFromString('central/domains.json', json_encode(
                $tenant->domains()->get(['id', 'domain', 'created_at', 'updated_at'])->toArray(),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            ));

            $zip->addFromString('central/payment_histories.json', json_encode(
                $tenant->paymentHistories()->get()->toArray(),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            ));

            $tenantRoot = storage_path('tenant' . $tenantId);
            if (is_dir($tenantRoot)) {
                $this->addFolderToZip($zip, $tenantRoot, 'files');
            } else {
                $this->addLegacyTenantFiles($zip, $tenant, $tenantId);
            }

            $this->dumpTenantDatabase($tenant, $dumpPath);

            if (!is_file($dumpPath) || filesize($dumpPath) === 0) {
                throw new \RuntimeException('El respaldo de la base de datos quedó vacío.');
            }

            $zip->addFile($dumpPath, 'database/' . $databaseName . '.sql');
            $zipClosed = $zip->close();

            if (!$zipClosed || !is_file($fullBackupPath)) {
                throw new \RuntimeException('No se pudo finalizar el archivo ZIP de respaldo.');
            }
        } catch (Throwable $e) {
            if (!$zipClosed) {
                @$zip->close();
            }

            if (is_file($fullBackupPath)) {
                @unlink($fullBackupPath);
            }

            if (is_file($dumpPath)) {
                @unlink($dumpPath);
            }

            Log::error('[OFFBOARDING] Error generando respaldo', [
                'tenant' => $tenantId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        } finally {
            if (is_file($dumpPath)) {
                @unlink($dumpPath);
            }
        }

        Log::info('[OFFBOARDING] Respaldo generado', [
            'tenant' => $tenantId,
            'backup' => $backupPath,
            'size' => filesize($fullBackupPath),
        ]);

        return $backupPath;
    }

    public function delete(Tenant $tenant): void
    {
        $tenantId = $tenant->id;
        $database = $tenant->database();
        $databaseName = $database->getName();

        Log::info('[OFFBOARDING] Eliminando tenant', [
            'tenant' => $tenantId,
            'database' => $databaseName,
        ]);

        $tenant->delete();

        try {
            $manager = $database->manager();
            if ($manager->databaseExists($databaseName)) {
                $manager->deleteDatabase($tenant);
                Log::info('[OFFBOARDING] Base de datos eliminada manualmente', [
                    'tenant' => $tenantId,
                    'database' => $databaseName,
                ]);
            }
        } catch (Throwable $e) {
            Log::error('[OFFBOARDING] No se pudo verificar/eliminar la base de datos', [
                'tenant' => $tenantId,
                'database' => $databaseName,
                'error' => $e->getMessage(),
            ]);

            throw new \RuntimeException('El tenant se eliminó de la base central, pero no se pudo confirmar la eliminación de su base de datos: ' . $e->getMessage());
        }

        $this->deleteTenantStorage($tenantId);

        Log::info('[OFFBOARDING] Tenant eliminado', ['tenant' => $tenantId]);
    }

    private function dumpTenantDatabase(Tenant $tenant, string $dumpPath): void
    {
        $connection = config('database.connections.' . config('database.default'));
        $databaseName = $tenant->database()->getName();

        $process = new Process([
            'mysqldump',
            '--no-tablespaces',
            '--single-transaction',
            '--skip-lock-tables',
            '--routines',
            '--triggers',
            '--user=' . ($connection['username'] ?? ''),
            '--password=' . ($connection['password'] ?? ''),
            '--host=' . ($connection['host'] ?? '127.0.0.1'),
            $databaseName,
        ]);

        $process->setTimeout(600);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new \RuntimeException(
                'No se pudo respaldar la base de datos del tenant: ' .
                trim($process->getErrorOutput() ?: $process->getOutput())
            );
        }

        if (file_put_contents($dumpPath, $process->getOutput()) === false) {
            throw new \RuntimeException('No se pudo escribir el respaldo SQL del tenant.');
        }
    }

    private function addLegacyTenantFiles(ZipArchive $zip, Tenant $tenant, string $tenantId): void
    {
        $tenantDisks = config('tenancy.filesystem.disks', []);
        $suffixBase = config('tenancy.filesystem.suffix_base', 'tenant');
        $tenantSuffix = $suffixBase . $tenantId;

        foreach (array_unique(array_merge($tenantDisks, ['local', 'public'])) as $disk) {
            try {
                $diskRoot = Storage::disk($disk)->path('');
                $tenantFolder = rtrim($diskRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $tenantSuffix;

                if (is_dir($tenantFolder)) {
                    $this->addFolderToZip($zip, $tenantFolder, "files/{$disk}");
                }
            } catch (Throwable $e) {
                Log::warning('[OFFBOARDING] No se pudo agregar disco al respaldo', [
                    'tenant' => $tenantId,
                    'disk' => $disk,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private function deleteTenantStorage(string $tenantId): void
    {
        $paths = [
            storage_path('tenant' . $tenantId),
            storage_path('app/tenant' . $tenantId),
            storage_path('app/public/tenant' . $tenantId),
        ];

        foreach (array_unique($paths) as $path) {
            if (is_dir($path)) {
                Log::info('[OFFBOARDING] Eliminando carpeta del tenant', ['path' => $path]);
                File::deleteDirectory($path);
            }
        }
    }

    private function addFolderToZip(ZipArchive $zip, string $folder, string $zipFolder): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($files as $file) {
            if ($file->isFile()) {
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen(rtrim($folder, DIRECTORY_SEPARATOR)) + 1);
                $zip->addFile($filePath, $zipFolder . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $relativePath));
            }
        }
    }
}
