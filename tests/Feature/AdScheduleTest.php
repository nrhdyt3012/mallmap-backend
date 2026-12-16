<?php

namespace Tests\Feature;

use App\Models\{AdContent, AdSchedule, Site, User, Videotron};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdScheduleTest extends TestCase
{
    use RefreshDatabase;

    private Videotron $vt;
    private AdContent $ad;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->vt = $this->videotron();
        $this->ad = AdContent::create(['title' => 'Iklan']);
    }

    private function videotron(): Videotron
    {
        $site = Site::create(['name' => 'A', 'lat' => -7.3, 'lng' => 112.7]);

        return Videotron::create(['site_id' => $site->id, 'name' => 'VT', 'x' => 950, 'y' => 230]);
    }

    private function block(string $start, string $end, string $days = '1234567', array $item = []): array
    {
        return [
            'videotron_id' => $this->vt->id, 'start_at' => $start, 'end_at' => $end, 'days' => $days,
            'items' => [$item + ['ad_content_id' => $this->ad->id, 'start_date' => '', 'end_date' => '', 'daily_target' => 0]],
            'old_ids' => [],
        ];
    }

    public function test_days_are_saved_and_contract_lives_on_content(): void
    {
        $this->postJson('/api/admin/ad-schedules/block', $this->block('08:00', '12:00', '12345'))->assertOk();
        $this->putJson("/api/admin/ad-contents/{$this->ad->id}", [
            'title' => 'Iklan', 'advertiser' => '', 'duration_sec' => 15, 'video_url' => '', 'is_image' => false,
            'start_date' => '2026-12-01', 'end_date' => '2026-12-31',
        ])->assertOk();

        $this->getJson('/api/data')->assertJsonPath('ad_schedules.0.days', '12345')
            ->assertJsonPath('ad_contents.0.start_date', '2026-12-01')
            ->assertJsonMissingPath('ad_schedules.0.daily_target')
            ->assertJsonPath('videotrons.0.orientation', 'landscape')
            ->assertJsonPath('videotrons.0.open_at', '');
    }

    public function test_same_hours_on_other_days_do_not_conflict(): void
    {
        $this->postJson('/api/admin/ad-schedules/block', $this->block('08:00', '12:00', '12345'))->assertOk();
        $this->postJson('/api/admin/ad-schedules/block', $this->block('08:00', '12:00', '67'))->assertOk();
        $this->postJson('/api/admin/ad-schedules/block', $this->block('11:00', '13:00', '5'))->assertUnprocessable();
    }

    public function test_overnight_block_belongs_to_its_start_day(): void
    {
        $this->postJson('/api/admin/ad-schedules/block', $this->block('22:00', '02:00', '7'))->assertOk();
        // Minggu malam berlanjut ke Senin dini hari
        $this->postJson('/api/admin/ad-schedules/block', $this->block('01:00', '03:00', '1'))->assertUnprocessable();
        $this->postJson('/api/admin/ad-schedules/block', $this->block('01:00', '03:00', '2'))->assertOk();
    }

    public function test_old_client_sending_ad_ids_still_works(): void
    {
        $this->postJson('/api/admin/ad-schedules/block', [
            'videotron_id' => $this->vt->id, 'start_at' => '08:00', 'end_at' => '09:00', 'ad_ids' => [$this->ad->id],
        ])->assertOk();
        $this->assertSame('1234567', AdSchedule::first()->days);
    }

    public function test_copy_schedule_never_overwrites(): void
    {
        $other = $this->videotron();
        $this->postJson('/api/admin/ad-schedules/block', $this->block('08:00', '12:00'))->assertOk();
        $body = ['from_videotron_id' => $this->vt->id, 'to_videotron_id' => $other->id];

        $this->postJson('/api/admin/ad-schedules/copy', $body)->assertOk();
        $this->postJson('/api/admin/ad-schedules/copy', $body)->assertUnprocessable();
        $this->assertSame(1, AdSchedule::where('videotron_id', $other->id)->count());
    }

    public function test_screen_specs_are_saved(): void
    {
        $this->putJson("/api/admin/videotrons/{$this->vt->id}", [
            'site_id' => $this->vt->site_id, 'floor_id' => null, 'name' => 'VT', 'location_desc' => 'Lobi', 'x' => 950, 'y' => 230,
            'screen_size' => '4 x 3 m', 'orientation' => 'portrait', 'resolution' => '1080x1920', 'aspect_ratio' => '9:16',
            'open_at' => '10:00', 'close_at' => '22:00',
        ])->assertOk()->assertJsonPath('orientation', 'portrait')->assertJsonPath('close_at', '22:00');
    }
}
