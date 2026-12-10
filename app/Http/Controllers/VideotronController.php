<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class VideotronController extends CrudController
{
    protected string $model = \App\Models\Videotron::class;

    protected function rules(): array { return [
        'floor_id' => 'required|exists:floors,id', 'name' => 'required|string|max:120',
        'location_desc' => 'nullable|string|max:255',
        'x' => 'required|numeric', 'y' => 'required|numeric']; }
}