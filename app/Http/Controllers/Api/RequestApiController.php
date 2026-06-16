<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Request as RequestModel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RequestApiController extends Controller
{
    public function index(Collection $collection)
    {
        return $collection->requests;
    }

    public function store(Request $request, Collection $collection)
    {
        $this->authorize('update', $collection);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('requests')->where(function ($query) use ($collection) {
                    return $query->where('collection_id', $collection->id)
                    ->whereNull('deleted_at');
                }),
            ],
            'method' => 'required|string',
            'collection_id' => 'required|exists:collections,id',
            'url' => 'nullable|string',
        ]);

        $req = $collection->requests()->create(array_merge($validated, [
            'user_id' => $request->user()->id
        ]));

        return response()->json($req, 201);
    }

    public function show(Collection $collection, RequestModel $requestModel)
    {
        $this->authorize('view', $collection);
        return $requestModel;
    }

    public function update(Request $request, Collection $collection, RequestModel $requestModel)
    {
        $this->authorize('update', $collection);

        $targetCollectionId = $request->input('collection_id', $collection->id);
        
        if ($targetCollectionId != $collection->id) {
            $targetCollection = Collection::findOrFail($targetCollectionId);
            $this->authorize('update', $targetCollection);
        }

        $validated = $request->validate([
            'collection_id' => 'sometimes|exists:collections,id',
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('requests')->where(function ($query) use ($targetCollectionId) {
                    return $query->where('collection_id', $targetCollectionId)
                    ->whereNull('deleted_at');
                })->ignore($requestModel->id),
            ],
            'method' => 'sometimes|required|string',
            'url' => 'nullable|string',
            'headers' => 'nullable|array',
            'params' => 'nullable|array',
            'body_type' => 'nullable|string',
            'body' => 'nullable',
        ]);

        $data = $request->all();
        
        // Handle body serialization if it's an array (e.g. form-data)
        if (isset($data['body'])) {
            // Don't json_encode - the model will handle it via array casting
            // Just ensure it's an array if it's a JSON string
            if (is_string($data['body'])) {
                $decoded = json_decode($data['body'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $data['body'] = $decoded;
                }
            }
        }

        $requestModel->update($data);

        // Attach updater metadata so the broadcast payload can identify who saved
        $requestModel->updated_by    = auth()->id();
        $requestModel->updater_name  = auth()->user()->name ?? 'Unknown';

        \App\Events\RequestUpdated::dispatch($requestModel);
        return $requestModel;
    }

    public function destroy(Collection $collection, RequestModel $requestModel)
    {
        // Only the owner can delete their own request
        $this->authorize('delete', $requestModel);
        $requestModel->delete();
        return response()->noContent();
    }

    public function duplicate(Request $request, Collection $collection, RequestModel $requestModel)
    {
        $this->authorize('update', $collection);

        $newRequest = $requestModel->replicate();
        
        // Remove existing " - Copy" or " - Copy (X)" suffix from the end
        $baseName = preg_replace('/ - Copy(?: \(\d+\))?$/', '', $requestModel->name);
        
        $newName = $baseName . ' - Copy';
        $counter = 1;
        
        while (RequestModel::where('collection_id', $collection->id)->where('name', $newName)->exists()) {
            $newName = $baseName . ' - Copy (' . $counter . ')';
            $counter++;
        }
        
        $newRequest->name = $newName;
        $newRequest->user_id = $request->user()->id;
        $newRequest->saved_responses = null; // Prevent sample response data from cloning
        $newRequest->save();
        
        return response()->json($newRequest, 201);
    }

    public function saveResponse(Request $request, Collection $collection, RequestModel $requestModel)
    {
        $this->authorize('update', $collection);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'status_code' => 'required|integer',
            'duration_ms' => 'required|numeric',
            'size_bytes' => 'required|numeric',
            'response_body' => 'nullable',
            'response_headers' => 'nullable|array',
        ]);

        $savedResponses = $requestModel->saved_responses ?? [];
        
        $newResponse = array_merge($validated, [
            'id' => \Illuminate\Support\Str::uuid()->toString(),
            'created_at' => now()->toIso8601String(),
        ]);

        $savedResponses[] = $newResponse;

        $requestModel->update(['saved_responses' => $savedResponses]);

        return response()->json($newResponse, 201);
    }

    public function deleteResponse(Request $request, Collection $collection, RequestModel $requestModel, string $responseId)
    {
        $this->authorize('update', $collection);

        $savedResponses = $requestModel->saved_responses ?? [];
        
        $updatedResponses = array_filter($savedResponses, function ($res) use ($responseId) {
            return ($res['id'] ?? '') !== $responseId;
        });

        $requestModel->update(['saved_responses' => array_values($updatedResponses)]);

        return response()->noContent();
    }
}
