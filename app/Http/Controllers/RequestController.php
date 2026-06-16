<?php

namespace App\Http\Controllers;

use App\Models\Request as RequestModel;
use Illuminate\Http\Request;

class RequestController extends Controller
{
    public function show(RequestModel $requestModel = null)
    {
        // This might be loaded via AJAX in the single-page-like feel of the workspace,
        // but if we want deep linking, we handle it here.
        // For now, the workspace view handles the main layout.
        return redirect()->route('workspaces.show', ['workspace' => $requestModel->collection->workspace_id]);
    }
}
