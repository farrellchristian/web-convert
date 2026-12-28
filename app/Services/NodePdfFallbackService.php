<?php

namespace App\Services;

use App\Exceptions\ConversionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class NodePdfFallbackService
{
    /**
     * Menggabungkan PDF 1.5+ (Object Stream / XRef Stream) via pdf-lib di Node.js.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array{bytes: string, page_count: int, file_count: int}
     */
    public function merge(array $files, string $title): array
    {
        $inputs = [];
        foreach ($files as $file) {
            $inputs[] = [
                'path' => $file->getRealPath(),
                'name' => $file->getClientOriginalName(),
            ];
        }

        $result = $this->runJob([
            'action' => 'merge',
            'title' => $title,
            'inputs' => $inputs,
        ], 'pdf');

        return [
            'bytes' => $result['bytes'],
            'page_count' => (int) ($result['meta']['page_count'] ?? 0),
            'file_count' => (int) ($result['meta']['file_count'] ?? count($files)),
        ];
    }

    /**
     * Memisahkan PDF 1.5+ (extract atau burst ZIP) via pdf-lib di Node.js.
     *
     * @return array{bytes: string, page_count: int, total_pages: int}
     */
    public function split(
        UploadedFile $file,
        string $mode,
        ?string $ranges,
        string $baseName
    ): array {
        $result = $this->runJob([
            'action' => 'split',
            'mode' => $mode,
            'ranges' => $ranges,
            'baseName' => $baseName,
            'title' => $baseName,
            'input' => [
                'path' => $file->getRealPath(),
                'name' => $file->getClientOriginalName(),
            ],
        ], $mode === 'burst' ? 'zip' : 'pdf');

        return [
            'bytes' => $result['bytes'],
            'page_count' => (int) ($result['meta']['page_count'] ?? 0),
            'total_pages' => (int) ($result['meta']['total_pages'] ?? 0),
        ];
    }

    /**
     * Memutar halaman PDF 1.5+ via pdf-lib di Node.js.
     *
     * @return array{bytes: string, page_count: int, rotated_count: int}
     */
    public function rotate(UploadedFile $file, int $angle, ?string $ranges): array
    {
        $result = $this->runJob([
            'action' => 'rotate',
            'angle' => $angle,
            'ranges' => $ranges,
            'input' => [
                'path' => $file->getRealPath(),
                'name' => $file->getClientOriginalName(),
            ],
        ], 'pdf');

        return [
            'bytes' => $result['bytes'],
            'page_count' => (int) ($result['meta']['page_count'] ?? 0),
            'rotated_count' => (int) ($result['meta']['rotated_count'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{bytes: string, meta: array<string, mixed>}
     */
    private function runJob(array $payload, string $ext): array
    {
        $scriptPath = base_path('scripts/pdf-engine.mjs');
        if (! is_file($scriptPath)) {
            Log::error('PDF fallback script missing.');
            throw new ConversionException('Layanan pemrosesan PDF sementara tidak tersedia.');
        }

        $nodeBinary = $this->resolveNodeBinary();
        $id = bin2hex(random_bytes(8));
        $jobPath = sys_get_temp_dir().DIRECTORY_SEPARATOR."wc_pdf_job_{$id}.json";
        $outputPath = sys_get_temp_dir().DIRECTORY_SEPARATOR."wc_pdf_out_{$id}.{$ext}";

        $payload['outputPath'] = $outputPath;
        file_put_contents($jobPath, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        try {
            $process = new Process([$nodeBinary, $scriptPath, $jobPath], base_path());
            $process->setTimeout(90);
            $process->run();

            if (! $process->isSuccessful()) {
                $stderr = trim($process->getErrorOutput());
                $decoded = json_decode($stderr, true);
                if (is_array($decoded) && isset($decoded['error'])) {
                    throw new ConversionException((string) $decoded['error']);
                }

                Log::warning('PDF fallback engine failed', [
                    'exit_code' => $process->getExitCode(),
                    'stderr' => $stderr,
                ]);

                throw new ConversionException('Gagal memproses file PDF. Pastikan berkas valid dan tidak terkunci password.');
            }

            if (! is_file($outputPath)) {
                throw new ConversionException('File hasil pemrosesan PDF tidak ditemukan.');
            }

            $bytes = file_get_contents($outputPath);
            if ($bytes === false || $bytes === '') {
                throw new ConversionException('Gagal membaca hasil file PDF.');
            }

            $meta = json_decode(trim($process->getOutput()), true);

            return [
                'bytes' => $bytes,
                'meta' => is_array($meta) ? $meta : [],
            ];
        } finally {
            if (is_file($jobPath)) {
                @unlink($jobPath);
            }
            if (is_file($outputPath)) {
                @unlink($outputPath);
            }
        }
    }

    private function resolveNodeBinary(): string
    {
        $envBinary = env('NODE_BINARY');
        if (is_string($envBinary) && $envBinary !== '' && is_file($envBinary)) {
            return $envBinary;
        }

        $candidates = [
            'C:\\Node Js\\node.exe',
            'C:\\Program Files\\nodejs\\node.exe',
            'C:\\Program Files (x86)\\nodejs\\node.exe',
            'C:\\laragon\\bin\\nodejs\\node.exe',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return 'node';
    }
}
