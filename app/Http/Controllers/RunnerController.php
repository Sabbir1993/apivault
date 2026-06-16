<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Workspace;
use Illuminate\Http\Request;

class RunnerController extends Controller
{
    public function index(Workspace $workspace, Collection $collection)
    {
        return view('workspaces.runner.index', compact('workspace', 'collection'));
    }

    public function indexRequest(Workspace $workspace, Collection $collection, \App\Models\Request $requestModel)
    {
        return view('workspaces.runner.index', compact('workspace', 'collection', 'requestModel'));
    }
}
