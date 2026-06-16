<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use App\Models\Collection;
use App\Models\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollectionExportTest extends TestCase
{
    use RefreshDatabase;

    public function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
    }

    public function test_export_handles_array_body_casts()
    {
        $user = User::factory()->create();
        $team = \App\Models\Team::factory()->create(['owner_id' => $user->id]);
        $workspace = Workspace::factory()->create(['team_id' => $team->id]);
        
        $collection = Collection::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'name' => 'Export Test Collection'
        ]);

        // Create a request with form-data body which is cast to array in model
        $formDataBody = [
            ['key' => 'foo', 'value' => 'bar', 'type' => 'text', 'enabled' => true]
        ];

        Request::factory()->create([
            'collection_id' => $collection->id,
            'user_id' => $user->id,
            'name' => 'Form Data Request',
            'method' => 'POST',
            'body_type' => 'form-data',
            'body' => $formDataBody // Eloquent casts this to JSON string in DB, but array in model
        ]);

        $response = $this->actingAs($user)
            ->getJson("http://localhost/api/collections/{$collection->id}/export");

        $response->assertStatus(200);
        
        $content = $response->streamedContent();
        $json = json_decode($content, true);
        
        $this->assertEquals('Export Test Collection', $json['info']['name']);
        $this->assertCount(1, $json['item']);
        $this->assertEquals('Form Data Request', $json['item'][0]['name']);
    }
}
