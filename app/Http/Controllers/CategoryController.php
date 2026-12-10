<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CategoryController extends CrudController {
    protected string $model = \App\Models\Category::class;
    protected function rules(): array { return ['name' => 'required|string|max:80']; }
}
