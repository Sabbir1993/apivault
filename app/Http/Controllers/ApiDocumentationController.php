<?php

namespace App\Http\Controllers;

use App\Models\ApiDocumentation;
use App\Models\Collection;
use App\Models\Request as ApiRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiDocumentationController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, $workspaceId, Collection $collection)
    {
        // Decode JSON strings from FormData if present
        if ($request->has('content') && is_string($request->input('content'))) {
            $request->merge(['content' => json_decode($request->input('content'), true)]);
        }
        if ($request->has('request_ids') && is_string($request->input('request_ids'))) {
            $request->merge(['request_ids' => json_decode($request->input('request_ids'), true)]);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'request_ids' => 'sometimes|array',
            'request_ids.*' => 'exists:requests,id',
            'content' => 'nullable|array',
        ]);

        // Note: Image files are validated individually in processImageUploads()

        // Check if user has permission to edit collection (implementation depends on your policy)
        if ($collection->workspace_id != $workspaceId) {
             abort(403);
        }

        $uuid = Str::uuid();
        
        // Process content blocks, handle image uploads, and snapshot request data
        $content = $validated['content'] ?? [];
        if (!empty($content)) {
            $content = $this->processImageUploads($request, $content, $uuid);
            $content = $this->snapshotRequestData($content);
        }

        $doc = ApiDocumentation::create([
            'uuid' => $uuid,
            'collection_id' => $collection->id,
            'user_id' => auth()->id(),
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'request_ids' => $validated['request_ids'] ?? [],
            'content' => $content,
            'settings' => [], // Future use
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Documentation published successfully.',
            'url' => route('documentation.show', ['uuid' => $doc->uuid]),
            'uuid' => $doc->uuid,
            'content' => $content // Return updated content with image URLs
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show($uuid)
    {
        $documentation = ApiDocumentation::where('uuid', $uuid)->where('is_active', true)->firstOrFail();
        
        // Collect IDs from legacy selection
        $requestIds = $documentation->request_ids ?? [];

        // Collect IDs from Blocks
        if (!empty($documentation->content) && is_array($documentation->content)) {
            $blockIds = [];
            foreach ($documentation->content as $block) {
                if (!empty($block['requestId'])) $blockIds[] = $block['requestId'];
                elseif (!empty($block['request_id'])) $blockIds[] = $block['request_id'];
            }
            $requestIds = array_unique(array_merge($requestIds, $blockIds));
        }

        if (empty($requestIds)) {
             // Fallback: If absolutely no IDs defined (legacy implicit root?), fetch root collection requests.
             // This maintains behavior for empty legacy docs.
             $query = ApiRequest::where('collection_id', $documentation->collection_id)->with(['collection']);
        } else {
             $query = ApiRequest::with(['collection'])->whereIn('id', $requestIds);
        }
        
        $allRequests = $query->get();
        // Manually build associative array and keeping it as ARRAY to ensure keys are preserved
        $requests = [];
        foreach ($allRequests as $req) {
            $requests[$req->id] = $req;
        }
        
        // Group by Folder Name (or 'Root') for Sidebar
        $groupedRequests = $allRequests->groupBy(function($req) use ($documentation) {
            // If the request belongs directly to the documented collection, it's root.
            /* 
               Logic Adjustment: 
               If the request is in a sub-folder, $req->collection points to that folder.
               If the request is in the root, $req->collection points to the root collection.
               We want to group by the IMMEDIATE parent name. 
            */
             if ($req->collection_id == $documentation->collection_id) {
                return 'Root';
            }
            return $req->collection ? $req->collection->name : 'Root';
        });
        
        // Fetch Flows - extract IDs from blocks
        $flowIds = [];
        if (!empty($documentation->content) && is_array($documentation->content)) {
            foreach ($documentation->content as $block) {
                if (!empty($block['flowId'])) $flowIds[] = $block['flowId'];
                elseif (!empty($block['flow_id'])) $flowIds[] = $block['flow_id'];
            }
        }
        
        if (!empty($flowIds)) {
            $flows = \App\Models\Flow::whereIn('id', $flowIds)->get()->keyBy('id');
        } else {
            // Fallback: fetch all flows from the collection
            $flows = \App\Models\Flow::where('collection_id', $documentation->collection_id)->get()->keyBy('id');
        }
        
        // Extract request IDs from flow nodes
        foreach ($flows as $flow) {
            if (!empty($flow->flow_data['drawflow']['Home']['data'])) {
                foreach ($flow->flow_data['drawflow']['Home']['data'] as $node) {
                    if (!empty($node['data']['request_id'])) {
                        $requestIds[] = $node['data']['request_id'];
                    }
                }
            }
        }
        
        // Remove duplicates and re-fetch requests with all IDs
        $requestIds = array_unique($requestIds);
        
        if (!empty($requestIds)) {
            $query = ApiRequest::with(['collection'])->whereIn('id', $requestIds);
        }
        
        $allRequests = $query->get();
        // Manually build associative array and keeping it as ARRAY to ensure keys are preserved
        $requests = [];
        foreach ($allRequests as $req) {
            $requests[$req->id] = $req;
        }
        
        return view('documentation.show', compact('documentation', 'requests', 'groupedRequests', 'flows'));
    }

    /**
     * Snapshot request data for storage in documentation.
     */
    private function snapshotRequestData(array $content)
    {
        foreach ($content as &$block) {
            if (isset($block['type']) && $block['type'] === 'request' && !empty($block['requestId'])) {
                $req = ApiRequest::find($block['requestId']);
                if ($req) {
                    // Filter enabled items for headers and params
                    $headers = collect($req->headers ?? [])->filter(function($h) {
                        return !isset($h['enabled']) || $h['enabled'] == true || $h['enabled'] === 'true' || $h['enabled'] === 1;
                    })->values()->toArray();

                    $params = collect($req->params ?? [])->filter(function($p) {
                        return !isset($p['enabled']) || $p['enabled'] == true || $p['enabled'] === 'true' || $p['enabled'] === 1;
                    })->values()->toArray();

                    // Format body based on type
                    $body = $req->body;
                    if ($req->body_type === 'form-data') {
                        $formData = [];
                        foreach (collect($req->body ?? []) as $item) {
                            $isEnabled = !isset($item['enabled']) || $item['enabled'] == true || $item['enabled'] === 'true' || $item['enabled'] === 1;
                            if ($isEnabled && !empty($item['key'])) {
                                $formData[$item['key']] = $item['value'] ?? '';
                            }
                        }
                        $body = $formData;
                    } elseif ($req->body_type === 'x-www-form-urlencoded') {
                        $body = collect($req->body ?? [])->filter(function($p) {
                            return !isset($p['enabled']) || $p['enabled'] == true || $p['enabled'] === 'true' || $p['enabled'] === 1;
                        })->values()->toArray();
                    }

                    $block['requestData'] = [
                        'id' => $req->id,
                        'name' => $req->name,
                        'method' => $req->method,
                        'url' => $req->url,
                        'description' => $req->description,
                        'headers' => $headers,
                        'params' => $params,
                        'body_type' => $req->body_type,
                        'body' => $body,
                        'saved_responses' => $req->saved_responses ?? []
                    ];
                }
            }
        }
        return $content;
    }

    /**
     * Display a listing of the resource.
     */
    public function index($workspaceId, Collection $collection)
    {
        if ($collection->workspace_id != $workspaceId) {
             abort(403);
        }

        $docs = ApiDocumentation::where('collection_id', $collection->id)
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($doc) {
                return [
                    'id' => $doc->id,
                    'uuid' => $doc->uuid,
                    'title' => $doc->title,
                    'description' => Str::limit($doc->description, 50),
                    'created_at' => $doc->created_at->diffForHumans(),
                    'url' => route('documentation.show', ['uuid' => $doc->uuid]),
                    'request_ids' => $doc->request_ids ?? [],
                    'content' => $doc->content,
                    'request_count' => count($doc->request_ids ?? []),
                ];
            });

        return response()->json($docs);
    }
    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $workspaceId, Collection $collection, $uuid)
    {
        if ($collection->workspace_id != $workspaceId) {
             abort(403);
        }

        $doc = ApiDocumentation::where('uuid', $uuid)->where('collection_id', $collection->id)->firstOrFail();

        // Decode JSON strings from FormData if present
        if ($request->has('content') && is_string($request->input('content'))) {
            $request->merge(['content' => json_decode($request->input('content'), true)]);
        }
        if ($request->has('request_ids') && is_string($request->input('request_ids'))) {
            $request->merge(['request_ids' => json_decode($request->input('request_ids'), true)]);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'request_ids' => 'sometimes|array',
            'request_ids.*' => 'exists:requests,id',
            'content' => 'nullable|array',
        ]);

        // Note: Image files are validated individually in processImageUploads()

        // Process content blocks, handle image uploads, and snapshot request data
        $content = $validated['content'] ?? [];
        $oldContent = $doc->content ?? [];
        
        if (!empty($content)) {
            $content = $this->processImageUploads($request, $content, $uuid, $oldContent);
            $content = $this->snapshotRequestData($content);
        }

        $doc->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'request_ids' => $validated['request_ids'] ?? [],
            'content' => $content,
        ]);

        return response()->json([
            'message' => 'Documentation updated successfully.',
            'url' => route('documentation.show', ['uuid' => $doc->uuid]),
            'content' => $content // Return updated content with image URLs
        ]);
    }

    /**
     * Duplicate the specified resource.
     */
    public function duplicate(Request $request, $workspaceId, Collection $collection, $uuid)
    {
        if ($collection->workspace_id != $workspaceId) {
             abort(403);
        }

        $doc = ApiDocumentation::where('uuid', $uuid)->where('collection_id', $collection->id)->firstOrFail();

        $newDoc = $doc->replicate();
        $newDoc->uuid = Str::uuid();
        $newDoc->title = $doc->title . ' (Copy)';
        $newDoc->save();

        return response()->json([
            'message' => 'Documentation duplicated successfully.',
            'doc' => $newDoc
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($workspaceId, Collection $collection, $uuid)
    {
        if ($collection->workspace_id != $workspaceId) {
             abort(403);
        }

        $doc = ApiDocumentation::where('uuid', $uuid)->where('collection_id', $collection->id)->firstOrFail();
        
        // Clean up uploaded images
        $this->cleanupDocumentationImages($uuid);
        
        $doc->delete();

        return response()->json(['message' => 'Documentation deleted successfully.']);
    }

    private function processImageUploads(Request $request, array $content, string $uuid, array $oldContent = [])
    {
        foreach ($content as $index => &$block) {
            // Only process image blocks
            if (isset($block['type']) && $block['type'] === 'image') {
                $blockId = $block['id'] ?? null;
                
                // Check if there's a file upload for this block
                // Try both array notation and dot notation for FormData compatibility
                $file = null;
                if ($blockId && $request->hasFile("image_files.{$blockId}")) {
                    $file = $request->file("image_files.{$blockId}");
                } elseif ($blockId && $request->has("image_files") && is_array($request->file('image_files')) && isset($request->file('image_files')[$blockId])) {
                    $file = $request->file('image_files')[$blockId];
                }
                
                if ($file && $file->isValid()) {
                    // Create directory if it doesn't exist
                    $uploadPath = public_path("uploads/documentation/{$uuid}");
                    if (!file_exists($uploadPath)) {
                        mkdir($uploadPath, 0755, true);
                    }
                    
                    // Generate unique filename
                    $filename = time() . '_' . $blockId . '.' . $file->getClientOriginalExtension();
                    
                    // Move file to destination
                    $file->move($uploadPath, $filename);
                    
                    // Update block with the public URL
                    $block['url'] = "/uploads/documentation/{$uuid}/{$filename}";
                    
                    // Clean up old file if it exists and was uploaded (not a URL)
                    if (!empty($oldContent)) {
                        foreach ($oldContent as $oldBlock) {
                            if (isset($oldBlock['id']) && $oldBlock['id'] == $blockId && 
                                isset($oldBlock['url']) && strpos($oldBlock['url'], '/uploads/documentation/') === 0) {
                                $oldFilePath = public_path($oldBlock['url']);
                                if (file_exists($oldFilePath)) {
                                    @unlink($oldFilePath);
                                }
                            }
                        }
                    }
                }
            }
        }
        
        return $content;
    }

    /**
     * Clean up all uploaded images for a documentation
     */
    private function cleanupDocumentationImages(string $uuid)
    {
        $uploadPath = public_path("uploads/documentation/{$uuid}");
        
        if (file_exists($uploadPath) && is_dir($uploadPath)) {
            // Delete all files in the directory
            $files = glob($uploadPath . '/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
            // Remove the directory
            @rmdir($uploadPath);
        }
    }
}
