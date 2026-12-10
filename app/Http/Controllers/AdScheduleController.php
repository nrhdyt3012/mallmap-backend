<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdScheduleController extends Controller
{
    private const JAM = '/^([01]\d|2[0-3]):[0-5]\d$/';

    // Simpan satu blok jam tayang: menggantikan blok lama (old_ids) dengan playlist ad_ids (berurutan)
    public function saveBlock(Request $r)
    {
        $d = $r->validate([
            'videotron_id' => 'required|exists:videotrons,id',
            'start_at' => ['required', 'regex:' . self::JAM],
            'end_at' => ['required', 'regex:' . self::JAM, 'different:start_at'],
            'ad_ids' => 'required|array|min:1',
            'ad_ids.*' => 'exists:ad_contents,id',
            'old_ids' => 'array',
            'old_ids.*' => 'integer',
        ]);
        $old = $d['old_ids'] ?? [];
        abort_if($this->bentrok($d['videotron_id'], $d['start_at'], $d['end_at'], $old), 422, 'Jadwal bentrok');

        \Illuminate\Support\Facades\DB::transaction(function () use ($d, $old) {
            \App\Models\AdSchedule::whereIn('id', $old)->where('videotron_id', $d['videotron_id'])->delete();
            foreach (array_values($d['ad_ids']) as $i => $adId) {
                \App\Models\AdSchedule::create([
                    'videotron_id' => $d['videotron_id'], 'ad_content_id' => $adId,
                    'start_at' => $d['start_at'], 'end_at' => $d['end_at'], 'play_order' => $i + 1,
                ]);
            }
        });
        return ['ok' => true];
    }

    public function deleteBlock(Request $r)
    {
        $ids = $r->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        \App\Models\AdSchedule::whereIn('id', $ids)->delete();
        return ['ok' => true];
    }

    // rentang jam harian dalam menit; blok yang melewati tengah malam dipecah dua
    private function ranges(string $s, string $e): array
    {
        $a = $this->menit($s);
        $b = $this->menit($e);
        return $a < $b ? [[$a, $b]] : [[$a, 1440], [0, $b]];
    }

    private function menit(string $t): int
    {
        [$h, $m] = explode(':', $t);
        return (int) $h * 60 + (int) $m;
    }

    private function bentrok(int $vt, string $s, string $e, array $abaikan): bool
    {
        $mine = $this->ranges($s, $e);
        $rows = \App\Models\AdSchedule::where('videotron_id', $vt)->whereNotIn('id', $abaikan)->get();
        foreach ($rows as $row) {
            foreach ($this->ranges($row->start_at, $row->end_at) as [$c, $d]) {
                foreach ($mine as [$a, $b]) {
                    if ($a < $d && $c < $b) return true;
                }
            }
        }
        return false;
    }
}
