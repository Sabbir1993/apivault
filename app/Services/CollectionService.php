<?php

namespace App\Services;

use App\Models\Collection;
use App\Models\Request;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class CollectionService
{
    public function import(array $data, Workspace $workspace, int $userId): Collection
    {
        return DB::transaction(function () use ($data, $workspace, $userId) {
            $info = $data['info'] ?? [];
            $name = $info['name'] ?? 'Imported Collection';
            
            $collection = Collection::create([
                'workspace_id' => $workspace->id,
                'user_id' => $userId,
                'name' => $name,
                'description' => $info['description'] ?? null,
            ]);

            if (isset($data['item']) && is_array($data['item'])) {
                $this->importItems($data['item'], $collection, $workspace->id, $userId);
            }

            return $collection;
        });
    }

    protected function importItems(array $items, Collection $parentCollection, int $workspaceId, int $userId)
    {
        foreach ($items as $index => $item) {
            if (isset($item['item'])) {
                // It's a folder (nested collection)
                $subCollection = Collection::create([
                    'workspace_id' => $workspaceId,
                    'user_id' => $userId,
                    'parent_id' => $parentCollection->id,
                    'name' => $item['name'] ?? 'New Folder',
                    'description' => $item['description'] ?? null,
                    'order' => $index,
                ]);
                $this->importItems($item['item'], $subCollection, $workspaceId, $userId);
            } elseif (isset($item['request'])) {
                // It's a request
                $this->importRequest($item, $parentCollection, $userId, $index);
            }
        }
    }

    protected function importRequest(array $item, Collection $collection, int $userId, int $order)
    {
        $postmanReq = $item['request'];
        
        // URL handling
        $url = '';
        if (is_array($postmanReq['url'])) {
            $url = $postmanReq['url']['raw'] ?? '';
        } else {
            $url = $postmanReq['url'] ?? '';
        }

        // Headers handling
        $headers = [];
        if (isset($postmanReq['header']) && is_array($postmanReq['header'])) {
            foreach ($postmanReq['header'] as $h) {
                $headers[] = [
                    'key' => $h['key'] ?? '',
                    'value' => $h['value'] ?? '',
                    'enabled' => !($h['disabled'] ?? false),
                ];
            }
        }

        // Body handling
        $bodyType = 'none';
        $body = null;
        if (isset($postmanReq['body'])) {
            $mode = $postmanReq['body']['mode'] ?? 'none';
            if ($mode === 'raw') {
                $bodyType = 'json'; // Default to JSON for raw if it looks like it
                $body = $postmanReq['body']['raw'] ?? '';
            } elseif ($mode === 'formdata') {
                $bodyType = 'form-data';
                $formData = [];
                if (isset($postmanReq['body']['formdata']) && is_array($postmanReq['body']['formdata'])) {
                    foreach ($postmanReq['body']['formdata'] as $f) {
                        $formData[] = [
                            'key' => $f['key'] ?? '',
                            'value' => $f['value'] ?? '',
                            'type' => $f['type'] ?? 'text',
                            'enabled' => !($f['disabled'] ?? false),
                        ];
                    }
                }
                $body = $formData;
            }
        }

        Request::create([
            'collection_id' => $collection->id,
            'user_id' => $userId,
            'name' => $item['name'] ?? 'New Request',
            'method' => $postmanReq['method'] ?? 'GET',
            'url' => $url,
            'description' => $postmanReq['description'] ?? null,
            'headers' => $headers,
            'body_type' => $bodyType,
            'body' => is_array($body) ? json_encode($body) : $body,
            'order' => $order,
        ]);
    }

    public function export(Collection $collection)
    {
        return [
            'info' => [
                'name' => $collection->name,
                'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json'
            ],
            'item' => $this->exportItems($collection)
        ];
    }

    protected function exportItems($parent)
    {
        $items = [];

        // Sub-collections
        foreach ($parent->children as $child) {
            $items[] = [
                'name' => $child->name,
                'item' => $this->exportItems($child)
            ];
        }

        // Requests
        foreach ($parent->requests as $req) {
            $urlRaw = $req->url;
            $urlParts = parse_url($urlRaw);
            
            $host = isset($urlParts['host']) ? explode('.', $urlParts['host']) : [];
            $path = isset($urlParts['path']) ? explode('/', trim($urlParts['path'], '/')) : [];

            // Fix: If no host is detected but path exists (e.g. {{base_url}}/api/...), 
            // treat the first path segment as the host if it looks like a variable or domain.
            if (empty($host) && !empty($path)) {
                // Simple heuristic: if it doesn't start with http/https, assume the first segment is the host/base
                if (!isset($urlParts['scheme'])) {
                    $host = [array_shift($path)];
                }
            }

            $urlObj = [
                'raw' => $urlRaw,
                'host' => $host,
                'path' => $path,
                'query' => is_array($req->params) 
                    ? (isset($req->params[0]['key']) ? $req->params : collect($req->params)->map(fn($v, $k) => ['key' => $k, 'value' => $v, 'enabled' => true])->values()->all())
                    : []
            ];

            if (isset($urlParts['scheme'])) {
                $urlObj['protocol'] = $urlParts['scheme'];
            }

            $body = [];
            if ($req->body_type === 'json') {
                $body = [
                    'mode' => 'raw',
                    'raw' => $req->body
                ];
            } elseif ($req->body_type === 'form-data') {
                $formData = is_array($req->body) ? $req->body : (json_decode($req->body, true) ?? []);
                
                // If it's the old object format, convert to list
                if (!empty($formData) && !isset($formData[0])) {
                    $formData = collect($formData)->map(fn($v, $k) => ['key' => $k, 'value' => $v, 'enabled' => true, 'type' => 'text'])->values()->all();
                }

                // Convert 'json' type to 'text' for export compatibility
                $formData = array_map(function($item) {
                    if (isset($item['type']) && $item['type'] === 'json') {
                        $item['type'] = 'text';
                    }
                    return $item;
                }, $formData);

                // Ensure it's an array of objects for Postman
                $body = [
                    'mode' => 'formdata',
                    'formdata' => $formData
                ];
            } else {
                $body = ['mode' => 'none'];
            }

            $items[] = [
                'name' => $req->name,
                'request' => [
                    'method' => $req->method,
                    'header' => is_array($req->headers)
                        ? (isset($req->headers[0]['key']) ? $req->headers : collect($req->headers)->map(fn($v, $k) => ['key' => $k, 'value' => $v, 'enabled' => true])->values()->all())
                        : [],
                    'url' => $urlObj,
                    'auth' => $req->auth_type && $req->auth_type !== 'none' ? [
                        'type' => $req->auth_type,
                        $req->auth_type => collect($req->auth_data)->map(fn($v, $k) => ['key' => $k, 'value' => $v, 'type' => 'string'])->values()->all()
                    ] : null,
                    'body' => $body
                ]
            ];
        }

        return $items;
    }
}
