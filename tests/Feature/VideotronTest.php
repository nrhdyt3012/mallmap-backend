<?php

namespace Tests\Feature;

use App\Models\{AdContent, AdSchedule, Floor, Site, User, Videotron};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VideotronTest extends TestCase
{
    use RefreshDatabase;

    private function site(string $name): Site
    {
        return Site::create(['name' => $name, 'lat' => -7.3, 'lng' => 112.7]);
    }

    private function payload(array $extra): array
    {
        return $extra + ['name' => 'VT', 'location_desc' => 'Parkiran timur', 'x' => 950, 'y' => 230];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_videotron_can_exist_without_floor(): void
    {
        $site = $this->site('A');

        $this->postJson('/api/admin/videotrons', $this->payload(['site_id' => $site->id, 'floor_id' => null]))
            ->assertCreated()->assertJsonPath('floor_id', null)->assertJsonPath('site_id', $site->id);
    }

    public function test_floor_must_belong_to_site(): void
    {
        $a = $this->site('A');
        $floorB = Floor::create(['site_id' => $this->site('B')->id, 'level' => 1, 'name' => 'Lantai 1']);

        $this->postJson('/api/admin/videotrons', $this->payload(['site_id' => $a->id, 'floor_id' => $floorB->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('floor_id');
    }

    public function test_old_client_sending_only_floor_still_works(): void
    {
        $site = $this->site('A');
        $floor = Floor::create(['site_id' => $site->id, 'level' => 1, 'name' => 'Lantai 1']);

        $this->postJson('/api/admin/videotrons', $this->payload(['floor_id' => $floor->id]))
            ->assertCreated()->assertJsonPath('site_id', $site->id);
    }

    public function test_deleting_floor_keeps_videotron_and_schedule(): void
    {
        $site = $this->site('A');
        $floor = Floor::create(['site_id' => $site->id, 'level' => -2, 'name' => 'LG']);
        $vt = Videotron::create($this->payload(['site_id' => $site->id, 'floor_id' => $floor->id]));
        $ad = AdContent::create(['title' => 'Iklan']);
        AdSchedule::create(['videotron_id' => $vt->id, 'ad_content_id' => $ad->id, 'start_at' => '08:00', 'end_at' => '09:00']);

        $this->deleteJson("/api/admin/floors/{$floor->id}")->assertOk();

        $this->assertNull($vt->fresh()->floor_id);
        $this->assertDatabaseCount('ad_schedules', 1);
    }
}
