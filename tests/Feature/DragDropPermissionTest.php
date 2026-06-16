<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use App\Models\Collection;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DragDropPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
    }

    public function test_owner_can_move_folder()
    {
        $owner = User::factory()->create();
        $team = Team::factory()->create(['owner_id' => $owner->id]);
        $workspace = Workspace::factory()->create(['team_id' => $team->id]);
        
        $parent1 = Collection::factory()->create(['workspace_id' => $workspace->id, 'user_id' => $owner->id, 'name' => 'P1']);
        $parent2 = Collection::factory()->create(['workspace_id' => $workspace->id, 'user_id' => $owner->id, 'name' => 'P2']);
        $folder = Collection::factory()->create(['workspace_id' => $workspace->id, 'user_id' => $owner->id, 'parent_id' => $parent1->id, 'name' => 'My Folder']);

        $response = $this->actingAs($owner)
            ->putJson("http://localhost/api/workspaces/{$workspace->id}/collections/{$folder->id}", [
                'parent_id' => $parent2->id,
                'name' => $folder->name
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('collections', ['id' => $folder->id, 'parent_id' => $parent2->id]);
    }

    public function test_editor_can_move_folder()
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        
        $team = Team::factory()->create(['owner_id' => $owner->id]);
        $team->users()->attach($editor->id, ['role' => 'editor']);
        
        $workspace = Workspace::factory()->create(['team_id' => $team->id]);
        
        $parent1 = Collection::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'name' => 'Parent 1'
        ]);
        
        $parent2 = Collection::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'name' => 'Parent 2'
        ]);

        $folder = Collection::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'parent_id' => $parent1->id,
            'name' => 'Folder to Move'
        ]);

        // Attempt to move folder from Parent 1 to Parent 2 as Editor
        $response = $this->actingAs($editor)
            ->putJson("http://localhost/api/workspaces/{$workspace->id}/collections/{$folder->id}", [
                'parent_id' => $parent2->id,
                'name' => $folder->name
            ]);

        $response->assertStatus(200);
        
        $this->assertDatabaseHas('collections', [
            'id' => $folder->id,
            'parent_id' => $parent2->id
        ]);
    }
}
