<?php

namespace App\Http\Controllers;

use App\Exceptions\ConversionException;
use App\Services\ImageConverterService;
use App\Services\ImageToPdfService;
use App\Services\PdfMergerService;
use App\Services\PdfToolsService;
use App\Support\ToolCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConverterController extends Controller
{
    public function __construct(
        private readonly ImageConverterService $imageConverter,
        private readonly ImageToPdfService $imageToPdf,
        private readonly PdfMergerService $pdfMerger,
        private readonly PdfToolsService $pdfTools
    ) {
    }

    public function index(): View
    {
        return view('home', [
            'groups' => ToolCatalog::grouped(),
            'totalTools' => count(ToolCatalog::all()),
            'staticMode' => (bool) config('app.static_export', false),
        ]);
    }

    public function show(string $slug): View
    {
        $tool = ToolCatalog::find($slug);
        abort_if($tool === null, 404);

        $categories = ToolCatalog::categories();
        $category = $categories[$tool['category']];
        $staticMode = (bool) config('app.static_export', false);
        $formats = $this->imageConverter->supportedOutputFormats();

        if ($staticMode) {
            $formats = array_intersect_key($formats, array_flip(['jpg', 'png', 'webp', 'bmp']));
        }

        return view('tool', [
            'tool' => $tool,
            'category' => $category,
            'relatedTools' => ToolCatalog::related($slug, 4),
            'formats' => $formats,
            'staticMode' => $staticMode,
        ]);
    }

    public function convertImages(Request $request): Response|JsonResponse
    {
        $supportedKeys = array_keys($this->imageConverter->supportedOutputFormats());

        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif', 'max:20480'],
            'format' => ['required', 'string', Rule::in($supportedKeys)],
            'quality' => ['nullable', 'integer', 'min:10', 'max:100'],
            'max_width' => ['nullable', 'integer', 'min:16', 'max:8000'],
            'max_height' => ['nullable', 'integer', 'min:16', 'max:8000'],
            'keep_aspect_ratio' => ['nullable', 'boolean'],
            'bg_color' => ['nullable', 'regex:/^#?([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/'],
            'rotate' => ['nullable', 'integer', Rule::in([0, 90, 180, 270])],
            'flip_h' => ['nullable', 'boolean'],
            'flip_v' => ['nullable', 'boolean'],
            'crop_x' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'crop_y' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'crop_w' => ['nullable', 'numeric', 'min:0.01', 'max:1'],
            'crop_h' => ['nullable', 'numeric', 'min:0.01', 'max:1'],
        ], [
            'files.required' => 'Pilih minimal 1 file gambar terlebih dahulu.',
            'files.max' => 'Maksimal 20 file gambar dalam satu kali proses.',
            'files.*.mimes' => 'Format gambar harus JPG, PNG, WebP, GIF, BMP, atau AVIF.',
            'files.*.max' => 'Ukuran setiap file gambar maksimal 20 MB.',
            'format.in' => 'Format tujuan yang dipilih tidak didukung.',
        ]);

        $crop = null;
        if (
            isset($validated['crop_x'], $validated['crop_y'], $validated['crop_w'], $validated['crop_h'])
        ) {
            $crop = [
                'x' => (float) $validated['crop_x'],
                'y' => (float) $validated['crop_y'],
                'w' => (float) $validated['crop_w'],
                'h' => (float) $validated['crop_h'],
            ];
        }

        try {
            $result = $this->imageConverter->convertMany(
                files: $request->file('files', []),
                targetFormat: $validated['format'],
                quality: (int) ($validated['quality'] ?? 85),
                maxWidth: isset($validated['max_width']) ? (int) $validated['max_width'] : null,
                maxHeight: isset($validated['max_height']) ? (int) $validated['max_height'] : null,
                keepAspectRatio: $request->boolean('keep_aspect_ratio', true),
                bgColor: $validated['bg_color'] ?? '#FFFFFF',
                rotate: (int) ($validated['rotate'] ?? 0),
                flipH: $request->boolean('flip_h', false),
                flipV: $request->boolean('flip_v', false),
                crop: $crop,
            );
        } catch (ConversionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response($result['bytes'], 200, [
            'Content-Type' => $result['mime'],
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
            'Content-Length' => (string) $result['output_size'],
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Output-Filename' => $result['filename'],
            'X-Converted-Count' => (string) $result['count'],
            'X-Original-Size' => (string) $result['original_size'],
            'X-Output-Size' => (string) $result['output_size'],
            'X-Output-Width' => (string) $result['width'],
            'X-Output-Height' => (string) $result['height'],
        ]);
    }

    public function imagesToPdf(Request $request): Response|JsonResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:30'],
            'files.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif', 'max:20480'],
            'page_size' => ['required', 'string', Rule::in(['a4', 'letter', 'legal', 'f4', 'fit'])],
            'orientation' => ['required', 'string', Rule::in(['auto', 'p', 'l'])],
            'margin' => ['required', 'string', Rule::in(['none', 'small', 'normal'])],
            'quality' => ['nullable', 'integer', 'min:60', 'max:100'],
            'output_name' => ['nullable', 'string', 'max:80'],
        ], [
            'files.required' => 'Pilih minimal 1 file gambar untuk dijadikan PDF.',
            'files.max' => 'Maksimal 30 gambar per PDF.',
            'files.*.mimes' => 'Format gambar harus JPG, PNG, WebP, GIF, BMP, atau AVIF.',
            'files.*.max' => 'Ukuran setiap gambar maksimal 20 MB.',
        ]);

        try {
            $result = $this->imageToPdf->convert(
                files: $request->file('files', []),
                pageSize: $validated['page_size'],
                orientation: $validated['orientation'],
                marginMode: $validated['margin'],
                quality: (int) ($validated['quality'] ?? 88),
                outputName: $validated['output_name'] ?? null,
            );
        } catch (ConversionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response($result['bytes'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
            'Content-Length' => (string) $result['output_size'],
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Output-Filename' => $result['filename'],
            'X-Page-Count' => (string) $result['page_count'],
            'X-Original-Size' => (string) $result['original_size'],
            'X-Output-Size' => (string) $result['output_size'],
        ]);
    }

    public function mergePdfs(Request $request): Response|JsonResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:2', 'max:20'],
            'files.*' => ['required', 'file', 'mimes:pdf', 'max:25600'],
            'output_name' => ['nullable', 'string', 'max:80'],
        ], [
            'files.required' => 'Pilih minimal 2 file PDF untuk digabungkan.',
            'files.min' => 'Pilih minimal 2 file PDF untuk digabungkan.',
            'files.max' => 'Maksimal 20 file PDF dalam satu kali penggabungan.',
            'files.*.mimes' => 'Semua file yang diunggah harus berformat PDF.',
            'files.*.max' => 'Ukuran setiap file PDF maksimal 25 MB.',
        ]);

        try {
            $result = $this->pdfMerger->merge(
                files: $request->file('files', []),
                outputName: $validated['output_name'] ?? null,
            );
        } catch (ConversionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response($result['bytes'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
            'Content-Length' => (string) $result['output_size'],
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Output-Filename' => $result['filename'],
            'X-Page-Count' => (string) $result['page_count'],
            'X-Converted-Count' => (string) $result['file_count'],
            'X-Original-Size' => (string) $result['original_size'],
            'X-Output-Size' => (string) $result['output_size'],
        ]);
    }

    public function splitPdf(Request $request): Response|JsonResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'size:1'],
            'files.*' => ['required', 'file', 'mimes:pdf', 'max:25600'],
            'mode' => ['required', 'string', Rule::in(['extract', 'burst'])],
            'ranges' => ['nullable', 'string', 'max:120'],
            'output_name' => ['nullable', 'string', 'max:80'],
        ], [
            'files.required' => 'Pilih 1 file PDF terlebih dahulu.',
            'files.size' => 'Split PDF memproses 1 file PDF dalam satu kali proses.',
            'files.*.mimes' => 'File yang diunggah harus berformat PDF.',
            'files.*.max' => 'Ukuran file PDF maksimal 25 MB.',
        ]);

        try {
            $result = $this->pdfTools->split(
                file: $request->file('files')[0],
                mode: $validated['mode'],
                ranges: $validated['ranges'] ?? null,
                outputName: $validated['output_name'] ?? null,
            );
        } catch (ConversionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response($result['bytes'], 200, [
            'Content-Type' => $result['mime'],
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
            'Content-Length' => (string) $result['output_size'],
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Output-Filename' => $result['filename'],
            'X-Page-Count' => (string) $result['page_count'],
            'X-Total-Pages' => (string) $result['total_pages'],
            'X-Original-Size' => (string) $result['original_size'],
            'X-Output-Size' => (string) $result['output_size'],
        ]);
    }

    public function rotatePdf(Request $request): Response|JsonResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'size:1'],
            'files.*' => ['required', 'file', 'mimes:pdf', 'max:25600'],
            'angle' => ['required', 'integer', Rule::in([90, 180, 270])],
            'ranges' => ['nullable', 'string', 'max:120'],
            'output_name' => ['nullable', 'string', 'max:80'],
        ], [
            'files.required' => 'Pilih 1 file PDF terlebih dahulu.',
            'files.size' => 'Rotate PDF memproses 1 file PDF dalam satu kali proses.',
            'files.*.mimes' => 'File yang diunggah harus berformat PDF.',
            'files.*.max' => 'Ukuran file PDF maksimal 25 MB.',
            'angle.in' => 'Sudut putar harus 90°, 180°, atau 270°.',
        ]);

        try {
            $result = $this->pdfTools->rotate(
                file: $request->file('files')[0],
                angle: (int) $validated['angle'],
                ranges: $validated['ranges'] ?? null,
                outputName: $validated['output_name'] ?? null,
            );
        } catch (ConversionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response($result['bytes'], 200, [
            'Content-Type' => $result['mime'],
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
            'Content-Length' => (string) $result['output_size'],
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Output-Filename' => $result['filename'],
            'X-Page-Count' => (string) $result['page_count'],
            'X-Rotated-Count' => (string) $result['rotated_count'],
            'X-Original-Size' => (string) $result['original_size'],
            'X-Output-Size' => (string) $result['output_size'],
        ]);
    }
}
