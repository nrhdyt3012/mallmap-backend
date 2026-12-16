<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AdContentController extends CrudController
{
    protected string $model = \App\Models\AdContent::class;

    private const YOUTUBE = '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~';

    protected function rules(): array { return [
        'title' => 'required|string|max:150', 'advertiser' => 'nullable|string|max:150',
        'duration_sec' => 'required|integer|min:1', 'video_url' => 'nullable|string|max:500',
        'is_image' => 'boolean',
        // masa kontrak (kosong = tanpa batas)
        'start_date' => 'nullable|date_format:Y-m-d', 'end_date' => 'nullable|date_format:Y-m-d']; }

    protected function validated(Request $r, bool $update = false): array
    {
        $data = parent::validated($r, $update);

        if (!empty($data['start_date']) && !empty($data['end_date']) && $data['end_date'] < $data['start_date']) {
            throw ValidationException::withMessages(['end_date' => 'Tanggal selesai kontrak sebelum tanggal mulai']);
        }
        $this->pastikanBolehDisematkan($data['video_url'] ?? '');

        return $data;
    }

    // Tolak video YouTube yang pemiliknya melarang pemutaran di situs lain.
    // Bila YouTube tidak bisa dihubungi, penyimpanan tetap diizinkan.
    private function pastikanBolehDisematkan(string $url): void
    {
        if (!preg_match(self::YOUTUBE, $url, $m)) return;

        try {
            $status = Http::timeout(5)->get('https://www.youtube.com/oembed', [
                'url' => "https://www.youtube.com/watch?v={$m[1]}", 'format' => 'json',
            ])->status();
        } catch (\Throwable) {
            return;
        }

        if (in_array($status, [401, 403, 404], true)) {
            throw ValidationException::withMessages([
                'video_url' => 'Video YouTube ini tidak bisa diputar di aplikasi (dilarang pemiliknya, privat, atau sudah dihapus).',
            ]);
        }
    }
}
