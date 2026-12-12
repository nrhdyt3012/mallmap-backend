<?php
namespace App\Http\Controllers;

use App\Models\{Event, Site};
use Illuminate\Support\Facades\DB;

class SiteController extends CrudController
{
    protected string $model = Site::class;

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:150',
            'type' => 'string|max:30',
            'address' => 'nullable|string|max:255',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ];
    }

    // Event yang hanya berlangsung di tempat ini ikut terhapus; event di beberapa tempat tetap ada.
    public function destroy($id)
    {
        $site = Site::findOrFail($id);

        DB::transaction(function () use ($site) {
            Event::whereHas('sites', fn ($q) => $q->whereKey($site->id))
                ->whereDoesntHave('sites', fn ($q) => $q->whereKeyNot($site->id))
                ->delete();
            $site->delete();
        });

        return ['ok' => true];
    }
}
