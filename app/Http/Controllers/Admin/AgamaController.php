<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;

class AgamaController extends ReferenceController
{
    public function index(Request $request, string $table = 'agama')
    {
        return parent::index($request, 'agama');
    }

    public function store(Request $request, string $table = 'agama')
    {
        return parent::store($request, 'agama');
    }

    public function update(Request $request, string $table, $id = null)
    {
        if ($id === null) {
            $id = $table;
            $table = 'agama';
        }
        return parent::update($request, $table, $id);
    }

    public function destroy(string $table, $id = null)
    {
        if ($id === null) {
            $id = $table;
            $table = 'agama';
        }
        return parent::destroy($table, $id);
    }
}
