<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Workspace;
use App\Services\CollectionService;
use App\Services\PostmanImportService;
use Illuminate\Http\Request;

class CollectionImportExportController extends Controller
{
    protected $collectionService;
    protected $importService;

    public function __construct(CollectionService $collectionService, PostmanImportService $importService)
    {
        $this->collectionService = $collectionService;
        $this->importService = $importService;
    }

    public function import(Request $request, Workspace $workspace)
    {
         $this->authorize('update', $workspace);

        $request->validate([
            'file' => 'required|file|mimes:json,txt',
        ]);

        $file = $request->file('file');
        $content = file_get_contents($file->getRealPath());
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return response()->json(['message' => 'Invalid JSON file'], 422);
        }

        // Basic check for Postman collection format
        if (!isset($data['info']) || !isset($data['item'])) {
            return response()->json(['message' => 'Not a valid Postman Collection (v2.1.0)'], 422);
        }

        try {
            $collection = $this->importService->import($data, $workspace, $request->user()->id);
            return response()->json([
                'message' => 'Collection imported successfully',
                'collection' => $collection
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Import failed: ' . $e->getMessage()], 500);
        }
    }

    public function importChunk(Request $request, Workspace $workspace)
    {
        $this->authorize('update', $workspace);

        $request->validate([
            'file' => 'required|file',
            'upload_uuid' => 'required|string',
            'chunk_index' => 'required|integer',
            'total_chunks' => 'required|integer',
        ]);

        $uuid = $request->input('upload_uuid');
        $index = $request->input('chunk_index');
        $total = $request->input('total_chunks');
        $file = $request->file('file');

        $tempDir = storage_path('app/tmp/imports/' . $uuid);
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $chunkPath = $tempDir . '/' . $index . '.part';
        file_put_contents($chunkPath, file_get_contents($file->getRealPath()));

        // If this is the last chunk, assemble the file
        if ($index == $total - 1) {
            $finalContent = '';
            for ($i = 0; $i < $total; $i++) {
                $partPath = $tempDir . '/' . $i . '.part';
                if (file_exists($partPath)) {
                    $finalContent .= file_get_contents($partPath);
                    unlink($partPath); // Clean up part
                }
            }
            rmdir($tempDir); // Clean up directory

            $data = json_decode($finalContent, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json(['message' => 'Invalid JSON assembled from chunks.'], 422);
            }

            if (!isset($data['info']) || !isset($data['item'])) {
                return response()->json(['message' => 'Not a valid Postman Collection (v2.1.0)'], 422);
            }

            try {
                $collection = $this->importService->import($data, $workspace, $request->user()->id);
                return response()->json([
                    'message' => 'Collection imported successfully via chunks',
                    'collection' => $collection
                ]);
            } catch (\Exception $e) {
                return response()->json(['message' => 'Import failed: ' . $e->getMessage()], 500);
            }
        }

        return response()->json(['message' => "Chunk $index uploaded successfully"]);
    }
    
    public function export(Collection $collection)
    {
        $data = $this->collectionService->export($collection);
        
        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT);
        }, $collection->name . '.postman_collection.json');
    }
}
