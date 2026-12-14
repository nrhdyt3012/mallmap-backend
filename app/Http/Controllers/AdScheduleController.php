<?php

namespace App\Http\Controllers;

use App\Models\AdSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdScheduleController extends Controller
{
    private const JAM = '/^([01]\d|2[0-3]):[0-5]\d$/';
    private const HARI = '/^(?=.)1?2?3?4?5?6?7?$/';
    private const MINGGU = 7 * 1440;

    // Simpan satu blok jam tayang: menggantikan blok lama (old_ids) dengan playlist items (berurutan)
    public function saveBlock(Request $r)
    {
        // klien lama hanya mengirim ad_ids
        if (!$r->has('items') && is_array($r->input('ad_ids'))) {
            $r->merge(['items' => array_map(fn ($id) => ['ad_content_id' => $id], $r->input('ad_ids'))]);
        }

        $d = $r->validate([
            'videotron_id' => 'required|exists:videotrons,id',
            'start_at' => ['required', 'regex:' . self::JAM],
            'end_at' => ['required', 'regex:' . self::JAM, 'different:start_at'],
            'days' => ['nullable', 'regex:' . self::HARI],
            'items' => 'required|array|min:1',
            'items.*.ad_content_id' => 'required|integer|exists:ad_contents,id',
            'items.*.start_date' => 'nullable|date_format:Y-m-d',
            'items.*.end_date' => 'nullable|date_format:Y-m-d',
            'items.*.daily_target' => 'nullable|integer|min:0|max:100000',
            'old_ids' => 'array',
            'old_ids.*' => 'integer',
        ]);
        foreach ($d['items'] as $item) {
            abort_if(
                !empty($item['start_date']) && !empty($item['end_date']) && $item['end_date'] < $item['start_date'],
                422, 'Tanggal selesai kontrak sebelum tanggal mulai'
            );
        }

        $days = ($d['days'] ?? '') ?: '1234567';
        $old = $d['old_ids'] ?? [];
        abort_if($this->bentrok($d['videotron_id'], $d['start_at'], $d['end_at'], $days, $old), 422, 'Jadwal bentrok');

        DB::transaction(function () use ($d, $days, $old) {
            AdSchedule::whereIn('id', $old)->where('videotron_id', $d['videotron_id'])->delete();
            foreach (array_values($d['items']) as $i => $item) {
                AdSchedule::create([
                    'videotron_id' => $d['videotron_id'], 'ad_content_id' => $item['ad_content_id'],
                    'start_at' => $d['start_at'], 'end_at' => $d['end_at'], 'play_order' => $i + 1,
                    'days' => $days,
                    'start_date' => $item['start_date'] ?? '', 'end_date' => $item['end_date'] ?? '',
                    'daily_target' => $item['daily_target'] ?? 0,
                ]);
            }
        });

        return ['ok' => true];
    }

    public function deleteBlock(Request $r)
    {
        $ids = $r->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        AdSchedule::whereIn('id', $ids)->delete();

        return ['ok' => true];
    }

    // Salin semua blok satu videotron ke videotron lain. Jadwal tujuan tidak pernah ditimpa.
    public function copy(Request $r)
    {
        $d = $r->validate([
            'from_videotron_id' => 'required|exists:videotrons,id',
            'to_videotron_id' => 'required|exists:videotrons,id|different:from_videotron_id',
        ]);

        $rows = AdSchedule::where('videotron_id', $d['from_videotron_id'])->orderBy('id')->get();
        abort_if($rows->isEmpty(), 422, 'Belum ada jadwal untuk disalin');
        foreach ($rows as $row) {
            abort_if(
                $this->bentrok($d['to_videotron_id'], $row->start_at, $row->end_at, $row->days, []),
                422, 'Jadwal bentrok dengan blok di videotron tujuan'
            );
        }

        DB::transaction(function () use ($rows, $d) {
            foreach ($rows as $row) {
                $new = $row->replicate();
                $new->videotron_id = $d['to_videotron_id'];
                $new->save();
            }
        });

        return ['ok' => true];
    }

    // rentang menit dalam satu minggu; blok yang melewati tengah malam ikut hari mulainya
    private function ranges(string $start, string $end, string $days): array
    {
        $a = $this->menit($start);
        $b = $end === '23:59' ? 1440 : $this->menit($end); // 23:59 = sampai akhir hari
        $length = $b > $a ? $b - $a : 1440 - $a + $b;

        $out = [];
        foreach (str_split($days) as $day) {
            $from = ((int) $day - 1) * 1440 + $a;
            $to = $from + $length;
            if ($to > self::MINGGU) {
                $out[] = [$from, self::MINGGU];
                $out[] = [0, $to - self::MINGGU];
            } else {
                $out[] = [$from, $to];
            }
        }

        return $out;
    }

    private function menit(string $t): int
    {
        [$h, $m] = explode(':', $t);
        return (int) $h * 60 + (int) $m;
    }

    private function bentrok(int $vt, string $s, string $e, string $days, array $abaikan): bool
    {
        $mine = $this->ranges($s, $e, $days);
        $rows = AdSchedule::where('videotron_id', $vt)->whereNotIn('id', $abaikan)->get();
        foreach ($rows as $row) {
            foreach ($this->ranges($row->start_at, $row->end_at, $row->days) as [$c, $d]) {
                foreach ($mine as [$a, $b]) {
                    if ($a < $d && $c < $b) return true;
                }
            }
        }
        return false;
    }
}
