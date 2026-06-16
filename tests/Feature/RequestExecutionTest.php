<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Team;
use App\Models\Workspace;
use App\Models\Collection;
use App\Models\Request as RequestModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestExecutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_execute_request()
    {
        // Setup
        $user = User::factory()->create();
        $team = Team::create(['name' => 'Test Team', 'slug' => 'test', 'owner_id' => $user->id]);
        $team->users()->attach($user, ['role' => 'owner']);
        $workspace = Workspace::create(['team_id' => $team->id, 'name' => 'WS', 'visibility' => 'team']);
        $collection = Collection::create(['workspace_id' => $workspace->id, 'name' => 'Col']);
        $request = RequestModel::create([
            'collection_id' => $collection->id,
            'user_id' => $user->id,
            'name' => 'Test Req',
            'method' => 'GET',
            'url' => 'https://jsonplaceholder.typicode.com/todos/1',
        ]);

        // Act
        $response = $this->actingAs($user)->postJson("/api/execute/{$request->id}", $request->toArray());

        // Assert
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status_code',
            'response_body',
            'duration_ms'
        ]);
        $this->assertEquals(200, $response->json('status_code'));
    }
}
