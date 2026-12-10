<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class FloorController extends CrudController {
    protected string $model = \App\Models\Floor::class;
    protected function rules(): array { return [
        'site_id' => 'required|exists:sites,id', 'level' => 'required|integer',
        'name' => 'required|string|max:50', 'plan_url' => 'nullable|string|max:500']; }
}
