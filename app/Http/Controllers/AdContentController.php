<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdContentController extends CrudController {
    protected string $model = \App\Models\AdContent::class;
    protected function rules(): array { return [
        'title' => 'required|string|max:150', 'advertiser' => 'nullable|string|max:150',
        'duration_sec' => 'required|integer|min:1', 'video_url' => 'nullable|string|max:500',
        'is_image' => 'boolean']; }
}
