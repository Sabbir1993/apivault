<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Team;
use App\Models\Workspace;
use App\Models\Collection;
use App\Models\Environment;
use App\Models\Request as RequestModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdvancedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $team = Team::factory()->create(['owner_id' => $this->user->id]);
        $team->users()->attach($this->user, ['role' => 'admin']);
        $this->workspace = Workspace::factory()->create(['team_id' => $team->id]);
    }

    public function test_can_manage_environments_and_variables()
    {
        $response = $this->actingAs($this->user)->postJson("/api/workspaces/{$this->workspace->id}/environments", [
            'name' => 'Staging'
        ]);
        $response->assertStatus(201);
        $envId = $response->json('id');

        $response = $this->actingAs($this->user)->postJson("/api/workspaces/{$this->workspace->id}/variables", [
            'key' => 'BASE_URL',
            'value' => 'https://staging.api.com',
            'environment_id' => $envId
        ]);
        $response->assertStatus(201);

        $this->assertDatabaseHas('variables', ['key' => 'BASE_URL', 'environment_id' => $envId]);
    }

    public function test_can_import_collection()
    {
        $json = json_encode([
            'info' => ['name' => 'Imported API'],
            'item' => [
                [
                    'name' => 'Get Users',
                    'request' => [
                        'method' => 'GET',
                        'url' => 'https://api.example.com/users'
                    ]
                ]
            ]
        ]);

        $file = UploadedFile::fake()->createWithContent('collection.json', $json);

        $response = $this->actingAs($this->user)->postJson("/api/workspaces/{$this->workspace->id}/import", [
            'file' => $file
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('collections', ['name' => 'Imported API']);
        $this->assertDatabaseHas('requests', ['name' => 'Get Users']);
    }

    public function test_can_run_collection()
    {
        $collection = Collection::factory()->create(['workspace_id' => $this->workspace->id]);
        RequestModel::factory()->create(['collection_id' => $collection->id, 'url' => 'https://example.com']);

        $response = $this->actingAs($this->user)->postJson("/api/collections/{$collection->id}/runs", []);
        
        $response->assertStatus(201);
        // Queue is sync in tests, so it completes immediately
        $this->assertDatabaseHas('runs', ['collection_id' => $collection->id, 'status' => 'completed']);
    }
}
