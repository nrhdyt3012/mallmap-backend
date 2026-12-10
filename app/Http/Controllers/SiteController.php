<?php
namespace App\Http\Controllers;

use App\Models\Site;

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
}