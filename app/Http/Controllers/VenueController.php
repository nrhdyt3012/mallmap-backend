<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class VenueController extends CrudController {
    protected string $model = \App\Models\Venue::class;
    protected function rules(): array { return [
        'floor_id' => 'required|exists:floors,id', 'category_id' => 'required|exists:categories,id',
        'name' => 'required|string|max:150', 'description' => 'nullable|string',
        'x' => 'required|numeric|between:-1,1', 'y' => 'required|numeric|between:-1,1']; }
}