<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class CrudController extends Controller
{
    protected string $model;
    protected array $with = [];

    abstract protected function rules(): array;

    protected function validated(Request $r, bool $update = false): array
    {
        $rules = $this->rules();
        if ($update) {
            $rules = array_map(fn ($v) => str_replace('required', 'sometimes|required', $v), $rules);
        }
        return $r->validate($rules);
    }

    public function index(Request $r) { return $this->model::with($this->with)->get(); }
    public function show($id) { return $this->model::with($this->with)->findOrFail($id); }
    public function store(Request $r) {
        return response()->json($this->model::create($this->validated($r))->load($this->with), 201);
    }
    public function update(Request $r, $id) {
        $m = $this->model::findOrFail($id);
        $m->update($this->validated($r, true));
        return $m->load($this->with);
    }
    public function destroy($id) {
        $this->model::findOrFail($id)->delete();
        return ['ok' => true];
    }
}