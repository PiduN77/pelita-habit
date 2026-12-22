<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    protected function year(Request $request, int $current): int
    {
        $year = $request->integer('year', $current);

        return $year >= 2000 && $year <= $current ? $year : $current;
    }
}
