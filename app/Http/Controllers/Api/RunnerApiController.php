<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Run;
use App\Jobs\RunCollectionJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RunnerApiController extends Controller
{
    public function index(Collection $collection)
    {
        return $collection->runs()->with('items')->latest()->take(10)->get();
    }

    public function store(Request $request, Collection $collection)
    {
        $validated = $request->validate([
            'environment_id' => 'nullable|exists:environments,id',
        ]);

        $run = Run::create([
            'collection_id' => $collection->id,
            'user_id' => $request->user()->id,
            'environment_id' => $validated['environment_id'] ?? null,
            'status' => 'pending',
        ]);

        RunCollectionJob::dispatch($run);

        return response()->json($run, 201);
    }

    public function show(Collection $collection, Run $run)
    {
        return $run->load('items.request');
    }

    public function runnerData(Collection $collection)
    {
        // Recursively load requests or fetch all requests if they are flat-ish.
        // For now, assuming we want all requests in the collection.
        // We need to respect the folder structure/order.
        // Simplified: Fetch all requests ordered by 'order' (assuming global order or handled by frontend).
        // Best approach for runner: Flatten the hierarchy.
        
        $requests = $collection->requests()->orderBy('order')->get();
        
        return response()->json([
            'collection' => $collection,
            'requests' => $requests,
            'environments' => \App\Models\Environment::where('user_id', Auth::user()->id)->with('variables')->get()
        ]);
    }

    public function runnerDataForRequest(Collection $collection, \App\Models\Request $requestModel)
    {
        return response()->json([
            'collection' => $collection,
            'requests' => [$requestModel], // Wrap single request in array
            'environments' => \App\Models\Environment::where('user_id', Auth::user()->id)->with('variables')->get()
        ]);
    }

    public function storeReport(Request $request) 
    {
        $validated = $request->validate([
            'collection_id' => 'required|exists:collections,id',
            'environment_id' => 'nullable|exists:environments,id',
            'request_id' => 'nullable|exists:requests,id',
            'duration' => 'required|numeric',
            'total_requests' => 'required|integer',
            'success_count' => 'required|integer',
            'failure_count' => 'required|integer',
            'avg_latency' => 'required|numeric',
            'tps' => 'required|numeric',
            'config' => 'required|array'
        ]);

        $run = Run::create([
            'collection_id' => $validated['collection_id'],
            'environment_id' => $validated['environment_id'] ?? null,
            'user_id' => $request->user()->id,
            'status' => 'completed',
            'started_at' => now()->subMillis($validated['duration']),
            'completed_at' => now(),
            'stats' => $validated
        ]);

        return response()->json($run, 201);
    }
}
