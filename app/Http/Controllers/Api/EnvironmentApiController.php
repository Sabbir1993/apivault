<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Environment;
use App\Models\Workspace;
use Illuminate\Http\Request;

class EnvironmentApiController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->environments()->with('variables')->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $environment = $request->user()->environments()->create($validated);
        return response()->json($environment, 201);
    }

    public function show(Environment $environment)
    {
        $this->authorize('view', $environment);
        return $environment->load('variables');
    }

    public function update(Request $request, Environment $environment)
    {
        $this->authorize('update', $environment);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'variables' => 'nullable|array',
            'variables.*.key' => 'required|string',
            'variables.*.value' => 'nullable|string',
            'variables.*.is_secret' => 'boolean',
            'variables.*.id' => 'nullable|integer',
            // Proxy settings
            'proxy_url' => 'nullable|string|max:2048',
            'proxy_type' => 'nullable|in:http,https,socks5',
            'proxy_username' => 'nullable|string|max:255',
            'proxy_password' => 'nullable|string|max:255',
            'proxy_bypass' => 'nullable|array',
            'proxy_bypass.*' => 'string|max:255',
        ]);

        $updateFields = ['name' => $data['name']];

        // Update proxy settings if provided
        $proxyFields = ['proxy_url', 'proxy_type', 'proxy_username', 'proxy_password', 'proxy_bypass'];
        foreach ($proxyFields as $field) {
            if ($request->has($field)) {
                $updateFields[$field] = $data[$field] ?? null;
            }
        }

        $environment->update($updateFields);

        if (isset($data['variables'])) {
            foreach ($data['variables'] as $varData) {
                if (isset($varData['id'])) {
                    $variable = $environment->variables()->find($varData['id']);
                    if ($variable) {
                        $variable->update([
                            'key' => $varData['key'],
                            'value' => $varData['value'],
                            'is_secret' => $varData['is_secret'] ?? false,
                        ]);
                    }
                } else {
                    $environment->variables()->create([
                        'user_id' => $request->user()->id,
                        'key' => $varData['key'],
                        'value' => $varData['value'],
                        'is_secret' => $varData['is_secret'] ?? false,
                    ]);
                }
            }
        }

        return $environment->load('variables');
    }

    /**
     * Set (create or update) a single variable in the environment
     */
    public function setVariable(Request $request, Environment $environment)
    {
        $this->authorize('update', $environment);
        
        $data = $request->validate([
            'key' => 'required|string',
            'value' => 'nullable|string',
        ]);

        // Find existing variable or create new one
        $variable = $environment->variables()->where('key', $data['key'])->first();
        
        if ($variable) {
            $variable->update(['value' => $data['value'] ?? '']);
        } else {
            $environment->variables()->create([
                'user_id' => $request->user()->id,
                'key' => $data['key'],
                'value' => $data['value'] ?? '',
                'is_secret' => false,
            ]);
        }

        return response()->json(['success' => true, 'key' => $data['key'], 'value' => $data['value']]);
    }

    public function destroy(Environment $environment)
    {
        $this->authorize('delete', $environment);
        $environment->delete();
        return response()->noContent();
    }

    public function uploadCertificates(Request $request, Environment $environment)
    {
        $this->authorize('update', $environment);

        $request->validate([
            'tls_cert' => 'nullable|file|extensions:pem,crt,pfx,p12,key|max:2048',
            'tls_key' => 'nullable|file|extensions:pem,key|max:2048',
            'tls_ca_bundle' => 'nullable|file|extensions:pem,crt|max:2048',
            'tls_passphrase' => 'nullable|string',
            'tls_verify' => 'nullable|boolean',
        ]);

        $updateData = [];

        if ($request->has('tls_verify')) {
            $updateData['tls_verify'] = filter_var($request->input('tls_verify'), FILTER_VALIDATE_BOOLEAN);
        }

        if ($request->has('tls_passphrase')) {
            $updateData['tls_passphrase'] = $request->input('tls_passphrase');
        }

        if ($request->hasFile('tls_cert')) {
            $path = $request->file('tls_cert')->store('certificates/' . $environment->id, 'local');
            $updateData['tls_cert_path'] = $path;
        }

        if ($request->hasFile('tls_key')) {
            $path = $request->file('tls_key')->store('certificates/' . $environment->id, 'local');
            $updateData['tls_key_path'] = $path;
        }

        if ($request->hasFile('tls_ca_bundle')) {
            $path = $request->file('tls_ca_bundle')->store('certificates/' . $environment->id, 'local');
            $updateData['tls_ca_bundle_path'] = $path;
        }

        $environment->update($updateData);

        return response()->json($environment->fresh());
    }
}
