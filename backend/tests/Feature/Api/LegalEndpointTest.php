<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_legal_endpoint_returns_terms_version_cgu_and_privacy(): void
    {
        $response = $this->getJson('/api/v1/legal');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'terms_version',
                    'updated_at',
                    'cgu' => [
                        'title',
                        'highlights',
                        'sections' => [
                            ['heading', 'body'],
                        ],
                    ],
                    'privacy' => [
                        'title',
                        'highlights',
                        'sections' => [
                            ['heading', 'body'],
                        ],
                    ],
                ],
            ]);

        $data = $response->json('data');
        $this->assertNotEmpty($data['terms_version']);
        $this->assertNotEmpty($data['cgu']['sections']);
        $this->assertNotEmpty($data['privacy']['sections']);
    }
}
