<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class Controller
{
    /**
     * A word from the address of the page. A list or anything else in its place counts as nothing.
     */
    protected function text(Request $request, string $name, int $limit = 255): string
    {
        $value = $request->input($name);

        return is_string($value) ? Str::limit(trim($value), $limit, '') : '';
    }
}
