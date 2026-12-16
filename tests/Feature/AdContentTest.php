<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function ad(array $extra): array
    {
        return $extra + ['title' => 'Iklan', 'duration_sec' => 15, 'video_url' => 'https://contoh.com/a.mp4'];
    }

    public function test_youtube_video_that_forbids_embedding_is_rejected(): void
    {
        Http::fake(['*' => Http::response('Unauthorized', 401)]);

        $this->postJson('/api/admin/ad-contents', $this->ad(['video_url' => 'https://youtu.be/abcdefghijk']))
            ->assertJsonValidationErrors('video_url');
    }

    public function test_allowed_youtube_and_plain_files_are_saved(): void
    {
        Http::fake(['*' => Http::response(['title' => 'ok'], 200)]);

        $this->postJson('/api/admin/ad-contents', $this->ad(['video_url' => 'https://youtu.be/abcdefghijk']))->assertCreated();
        $this->postJson('/api/admin/ad-contents', $this->ad([]))->assertCreated();
        Http::assertSentCount(1);
    }

    public function test_contract_end_cannot_precede_start(): void
    {
        $this->postJson('/api/admin/ad-contents', $this->ad(['start_date' => '2026-12-31', 'end_date' => '2026-12-01']))
            ->assertJsonValidationErrors('end_date');
    }
}
