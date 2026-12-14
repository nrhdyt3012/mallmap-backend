<?php

namespace App\Http\Controllers;

use App\Models\{Floor, Videotron};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VideotronController extends CrudController
{
    protected string $model = Videotron::class;

    protected function rules(): array { return [
        'site_id' => 'required|exists:sites,id',
        'floor_id' => 'nullable|exists:floors,id', // kosong = di luar lantai (parkiran, fasad, dll.)
        'name' => 'required|string|max:120',
        'location_desc' => 'nullable|string|max:255',
        'x' => 'required|numeric', 'y' => 'required|numeric',
        // spesifikasi layar dan jam operasional (kosong = 24 jam)
        'screen_size' => 'nullable|string|max:40',
        'orientation' => 'nullable|in:landscape,portrait',
        'resolution' => 'nullable|string|max:20',
        'aspect_ratio' => 'nullable|string|max:10',
        'open_at' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
        'close_at' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/']]; }

    protected function validated(Request $r, bool $update = false): array
    {
        // aplikasi versi lama hanya mengirim floor_id: tempatnya diambil dari lantai
        if (!$update && !$r->filled('site_id') && $r->filled('floor_id')) {
            $r->merge(['site_id' => Floor::whereKey($r->input('floor_id'))->value('site_id')]);
        }

        $data = parent::validated($r, $update);

        $current = $update ? Videotron::findOrFail($r->route('videotron')) : null;
        $siteId = $data['site_id'] ?? $current?->site_id;
        $floorId = array_key_exists('floor_id', $data) ? $data['floor_id'] : $current?->floor_id;

        if ($floorId && Floor::whereKey($floorId)->where('site_id', $siteId)->doesntExist()) {
            throw ValidationException::withMessages(['floor_id' => 'Lantai bukan bagian dari tempat yang dipilih.']);
        }

        return $data;
    }
}
