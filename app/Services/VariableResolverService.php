<?php

namespace App\Services;

use App\Models\Request;
use App\Models\Environment;
use App\Models\Variable;
use Illuminate\Support\Collection;

class VariableResolverService
{
    /**
     * Resolve variables in a string or array of strings.
     * Priority: Request > Collection > Environment > Workspace
     */
    public function resolve(mixed $content, Request $request, ?Environment $environment = null): mixed
    {
        if (is_array($content)) {
            foreach ($content as $key => $value) {
                $content[$key] = $this->resolve($value, $request, $environment);
            }
            return $content;
        }

        if (!is_string($content)) {
            return $content;
        }

        // Find all {{variable}} occurrences
        preg_match_all('/\{\{(.+?)\}\}/', $content, $matches);

        if (empty($matches[1])) {
            return $content;
        }

        $variables = $this->getAggregatedVariables($request, $environment);
        
        \Illuminate\Support\Facades\Log::info('Variable Resolution Debug:', [
            'content_before' => $content,
            'matches' => $matches[1],
            'available_variables' => $variables,
            'environment_id' => $environment ? $environment->id : 'null'
        ]);

        foreach ($matches[1] as $index => $varName) {
            $varName = trim($varName);
            if (isset($variables[$varName])) {
                $content = str_replace($matches[0][$index], $variables[$varName], $content);
            }
        }

        return $content;
    }

    public function getAggregatedVariables(Request $request, ?Environment $environment = null): array
    {
        // 1. Workspace Variables (Lowest Priority)
        $workspaceVars = Variable::where('workspace_id', $request->collection->workspace_id)
            ->pluck('value', 'key')
            ->toArray();

        // 2. User Global Variables
        $userVars = [];
        // Use the request's owner or current user if available
        $userId = auth()->id();
        if ($userId) {
            $userVars = Variable::where('user_id', $userId)
                ->whereNull('environment_id')
                ->whereNull('workspace_id')
                ->whereNull('collection_id')
                ->whereNull('request_id')
                ->pluck('value', 'key')
                ->toArray();
        }

        // 3. Environment Variables
        $envVars = [];
        if ($environment) {
            $envVars = $environment->variables()->pluck('value', 'key')->toArray();
        }

        // 4. Collection Variables
        $collectionVars = Variable::where('collection_id', $request->collection_id)
            ->pluck('value', 'key')
            ->toArray();

        // 5. Request Variables (Highest Priority)
        $requestVars = Variable::where('request_id', $request->id)
            ->pluck('value', 'key')
            ->toArray();

        return array_merge($workspaceVars, $userVars, $envVars, $collectionVars, $requestVars);
    }
}
