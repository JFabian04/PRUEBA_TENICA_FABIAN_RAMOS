<?php

namespace App\Services\File;

use App\Models\File;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FileUploadService
{
    protected FileValidationService $validationService;
    protected StorageQuotaService $quotaService;
    protected ZipAnalyzerService $zipAnalyzer;

    public function __construct(
        FileValidationService $validationService,
        StorageQuotaService $quotaService,
        ZipAnalyzerService $zipAnalyzer
    ) {
        $this->validationService = $validationService;
        $this->quotaService = $quotaService;
        $this->zipAnalyzer = $zipAnalyzer;
    }

    /**
     * Upload and store file with all validations.
     *
     * @throws \App\Exceptions\FileUploadException
     * @throws \App\Exceptions\QuotaExceededException
     * @throws \App\Exceptions\BlockedExtensionException
     * @throws \App\Exceptions\ZipValidationException
     */
    public function upload(UploadedFile $file, User $user): File
    {
        return DB::transaction(function () use ($file, $user) {
            // 1. Validar extensión del archivo principal
            $this->validationService->validateExtension($file);

            // 2. Si es ZIP, analizar contenido
            $zipContents = null;
            $isZip = $this->validationService->isZipFile($file);
            
            if ($isZip) {
                // Guardar temporalmente para analizar
                $tempPath = $file->store('temp');
                $fullTempPath = Storage::path($tempPath);
                
                try {
                    $zipContents = $this->zipAnalyzer->analyzeAndValidate($fullTempPath);
                } finally {
                    // Limpiar archivo temporal
                    Storage::delete($tempPath);
                }
            }

            // 3. Validar cuota de almacenamiento
            $this->quotaService->validateQuota($user, $file->getSize());

            // 4. Guardar archivo en storage
            $storedFileName = $this->validationService->generateStoredFileName($file);
            $storagePath = 'uploads/' . $user->id . '/' . date('Y/m');
            $filePath = $file->storeAs($storagePath, $storedFileName, 'local');

            // 5. Crear registro en base de datos
            $fileRecord = File::create([
                'user_id' => $user->id,
                'original_name' => $file->getClientOriginalName(),
                'stored_name' => $storedFileName,
                'mime_type' => $file->getMimeType(),
                'extension' => strtolower($file->getClientOriginalExtension()),
                'size_bytes' => $file->getSize(),
                'storage_path' => $filePath,
                'disk' => 'local',
                'is_zip' => $isZip,
                'zip_contents' => $zipContents,
            ]);

            return $fileRecord;
        });
    }

    /**
     * Upload multiple files.
     *
     * @param UploadedFile[] $files
     * @return array
     */
    public function uploadMultiple(array $files, User $user): array
    {
        $uploadedFiles = [];
        $errors = [];

        foreach ($files as $index => $file) {
            try {
                $uploadedFiles[] = $this->upload($file, $user);
            } catch (\Exception $e) {
                $errors[$index] = [
                    'file' => $file->getClientOriginalName(),
                    'error' => $e->getMessage(),
                ];
            }
        }

        return [
            'uploaded' => $uploadedFiles,
            'errors' => $errors,
        ];
    }

    /**
     * Delete file from storage and database.
     */
    public function delete(File $file): bool
    {
        return DB::transaction(function () use ($file) {
            // Eliminar archivo físico
            if (Storage::disk($file->disk)->exists($file->storage_path)) {
                Storage::disk($file->disk)->delete($file->storage_path);
            }

            // Eliminar registro (soft delete)
            return $file->delete();
        });
    }

    /**
     * Get download path for file.
     */
    public function getDownloadPath(File $file): string
    {
        return Storage::disk($file->disk)->path($file->storage_path);
    }
}
