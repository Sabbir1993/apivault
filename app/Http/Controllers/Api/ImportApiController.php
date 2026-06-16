<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use App\Services\PostmanImportService;
use Illuminate\Http\Request;

class ImportApiController extends Controller
{
    protected PostmanImportService $importService;

    public function __construct(PostmanImportService $importService)
    {
        $this->importService = $importService;
    }

    public function importCollection(Request $request, Workspace $workspace)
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
}
