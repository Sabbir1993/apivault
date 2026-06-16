<?php

namespace App\Services;

use App\Models\Collection;
use App\Models\Request;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class PostmanImportService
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
        if (isset($postmanReq['url'])) {
            if (is_array($postmanReq['url'])) {
                $url = $postmanReq['url']['raw'] ?? '';
            } else {
                $url = $postmanReq['url'];
            }
        }

        if (empty($url)) {
            return;
        }

        // Description handling - can be string or object with 'content' key
        $description = $postmanReq['description'] ?? null;
        if (is_array($description)) {
            $description = $description['content'] ?? json_encode($description);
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
                $rawBody = $postmanReq['body']['raw'] ?? '';
                // Store raw body as string, not array
                $body = $rawBody;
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
            } elseif ($mode === 'urlencoded') {
                $bodyType = 'x-www-form-urlencoded';
                $formData = [];
                if (isset($postmanReq['body']['urlencoded']) && is_array($postmanReq['body']['urlencoded'])) {
                    foreach ($postmanReq['body']['urlencoded'] as $f) {
                        $formData[] = [
                            'key' => $f['key'] ?? '',
                            'value' => $f['value'] ?? '',
                            'type' => $f['type'] ?? 'text', // Capture type if present, though usually text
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
            'description' => $description,
            'headers' => $headers,
            'params' => [], // Default empty params
            'body_type' => $bodyType,
            'body' => $body,
            'order' => $order,
        ]);
    }
}
