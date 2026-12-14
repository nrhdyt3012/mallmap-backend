<?php

namespace Tests\Feature;

use App\Models\{Category, Event, Floor, Site, User, Venue};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function site(string $name = 'A'): Site
    {
        return Site::create(['name' => $name, 'lat' => -7.3, 'lng' => 112.7]);
    }

    private function venue(Site $site): Venue
    {
        $floor = Floor::create(['site_id' => $site->id, 'level' => 1, 'name' => 'Lantai 1']);
        $category = Category::firstOrCreate(['name' => 'Retail']);

        return Venue::create(['floor_id' => $floor->id, 'category_id' => $category->id, 'name' => 'Toko']);
    }

    /** Sama persis dengan yang dikirim aplikasi. */
    private function payload(array $venueIds, array $siteIds): array
    {
        return [
            'id' => 0, 'venue_id' => $venueIds[0] ?? 0, 'venue_ids' => $venueIds, 'site_ids' => $siteIds,
            'title' => 'Konser', 'description' => '', 'start_at' => '2026-12-20 00:00', 'end_at' => '2026-12-20 23:59',
        ];
    }

    public function test_site_level_event_without_venue(): void
    {
        $site = $this->site();

        $this->postJson('/api/admin/events', $this->payload([], [$site->id]))->assertCreated()
            ->assertJsonPath('venue_id', 0)->assertJsonPath('venue_ids', [])->assertJsonPath('site_ids', [$site->id]);

        $this->getJson('/api/data')->assertOk()->assertJsonPath('events.0.site_ids', [$site->id])
            ->assertJsonPath('events.0.start_at', '2026-12-20 00:00');
    }

    public function test_many_venues_keep_their_order(): void
    {
        $a = $this->site('A');
        $b = $this->site('B');
        $v1 = $this->venue($a);
        $v2 = $this->venue($b);

        $id = $this->postJson('/api/admin/events', $this->payload([$v2->id, $v1->id], [$a->id, $b->id]))
            ->assertCreated()->assertJsonPath('venue_id', $v2->id)->assertJsonPath('venue_ids', [$v2->id, $v1->id])->json('id');

        $this->putJson("/api/admin/events/$id", $this->payload([], [$a->id]))->assertOk()
            ->assertJsonPath('venue_ids', [])->assertJsonPath('site_ids', [$a->id]);
    }

    public function test_site_is_required_and_venue_must_be_inside_it(): void
    {
        $a = $this->site('A');
        $venueB = $this->venue($this->site('B'));

        $this->postJson('/api/admin/events', $this->payload([], []))->assertJsonValidationErrors('site_ids');
        $this->postJson('/api/admin/events', $this->payload([$venueB->id], [$a->id]))->assertJsonValidationErrors('venue_ids');
    }

    public function test_deleting_venue_keeps_event_at_site(): void
    {
        $site = $this->site();
        $venue = $this->venue($site);
        $this->postJson('/api/admin/events', $this->payload([$venue->id], [$site->id]))->assertCreated();

        $this->deleteJson("/api/admin/venues/{$venue->id}")->assertOk();

        $this->getJson('/api/data')->assertJsonPath('events.0.venue_id', 0)->assertJsonPath('events.0.site_ids', [$site->id]);
    }

    public function test_deleting_site_removes_only_its_own_events(): void
    {
        $a = $this->site('A');
        $b = $this->site('B');
        $this->postJson('/api/admin/events', $this->payload([], [$a->id]))->assertCreated();
        $both = $this->postJson('/api/admin/events', $this->payload([], [$a->id, $b->id]))->json('id');

        $this->deleteJson("/api/admin/sites/{$a->id}")->assertOk();

        $this->assertSame([$both], Event::pluck('id')->all());
    }
}
