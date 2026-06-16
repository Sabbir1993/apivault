<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CollectionImportTest extends TestCase
{
    use RefreshDatabase;

    public function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
    }

    public function test_import_skips_requests_without_url()
    {
        $user = User::factory()->create();
        $team = \App\Models\Team::factory()->create(['owner_id' => $user->id]);
        $workspace = Workspace::factory()->create(['team_id' => $team->id]);

        $collectionData = [
            'info' => [
                'name' => 'Test Collection',
                'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json'
            ],
            'item' => [
                [
                    'name' => 'Valid Request',
                    'request' => [
                        'method' => 'GET',
                        'url' => 'https://example.com'
                    ]
                ],
                [
                    'name' => 'Empty URL String',
                    'request' => [
                        'method' => 'GET',
                        'url' => ''
                    ]
                ],
                [
                    'name' => 'Missing URL Field',
                    'request' => [
                        'method' => 'GET'
                        // url is missing
                    ]
                ]
            ]
        ];

        $fileContent = json_encode($collectionData);
        $file = UploadedFile::fake()->createWithContent('collection.json', $fileContent);

        $response = $this->actingAs($user)
            ->postJson("http://localhost/api/workspaces/{$workspace->id}/import", [
                'file' => $file
            ]);


        $response->assertStatus(200);

        $this->assertDatabaseHas('requests', [
            'name' => 'Valid Request'
        ]);

        $this->assertDatabaseMissing('requests', [
            'name' => 'Empty URL String'
        ]);

        $this->assertDatabaseMissing('requests', [
            'name' => 'Missing URL Field'
        ]);
    }
}
