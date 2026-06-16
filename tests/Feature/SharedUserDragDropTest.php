<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\CollectionPermission;
use App\Models\Request as RequestModel;
use App\Models\Team;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedUserDragDropTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_user_with_edit_permission_can_move_request()
    {
        // 1. Setup Owner and Workspace
        $owner = User::factory()->create();
        $team = Team::factory()->create();
        $team->users()->attach($owner, ['role' => 'owner']);
        $workspace = Workspace::factory()->create(['team_id' => $team->id]);

        // 2. Setup Collections
        $sourceCol = Collection::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'name' => 'Source'
        ]);
        $targetCol = Collection::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'name' => 'Target'
        ]);

        // 3. Setup Request in Source
        $request = RequestModel::factory()->create([
            'collection_id' => $sourceCol->id,
            'user_id' => $owner->id,
            'name' => 'Test Request'
        ]);

        // 4. Setup Shared User (Editor)
        $editor = User::factory()->create();
        // Editor is NOT in the team
        
        // Grant Edit Permission on BOTH collections
        CollectionPermission::create([
            'collection_id' => $sourceCol->id,
            'user_id' => $editor->id,
            'permission' => 'edit'
        ]);
        CollectionPermission::create([
            'collection_id' => $targetCol->id,
            'user_id' => $editor->id,
            'permission' => 'edit'
        ]);

        // 5. Attempt Move
        $this->withoutExceptionHandling();
        $response = $this->actingAs($editor)->putJson(
            route('api.collections.requests.update', [
                'collection' => $sourceCol->id,
                'requestModel' => $request->id
            ]),
            ['collection_id' => $targetCol->id]
        );

        // 6. Assert
        $response->assertStatus(200);
        $this->assertEquals($targetCol->id, $request->fresh()->collection_id);
    }

    public function test_shared_user_with_view_permission_cannot_move_request()
    {
        // 1. Setup Owner and Workspace
        $owner = User::factory()->create();
        $team = Team::factory()->create();
        $team->users()->attach($owner, ['role' => 'owner']);
        $workspace = Workspace::factory()->create(['team_id' => $team->id]);

        // 2. Setup Collections
        $sourceCol = Collection::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id
        ]);
        $targetCol = Collection::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id
        ]);

        $request = RequestModel::factory()->create([
            'collection_id' => $sourceCol->id,
            'user_id' => $owner->id
        ]);

        // 3. Setup Shared User (Viewer)
        $viewer = User::factory()->create();
        
        // Grant View Permission
        CollectionPermission::create([
            'collection_id' => $sourceCol->id,
            'user_id' => $viewer->id,
            'permission' => 'view'
        ]);
        CollectionPermission::create([
            'collection_id' => $targetCol->id,
            'user_id' => $viewer->id,
            'permission' => 'edit' // Target is edit, but source is view
        ]);

        // 4. Attempt Move
        $response = $this->actingAs($viewer)->putJson(
            "/api/collections/{$sourceCol->id}/requests/{$request->id}",
            ['collection_id' => $targetCol->id]
        );

        // 5. Assert
        $response->assertStatus(403);
    }
}
