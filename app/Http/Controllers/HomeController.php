<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        return $request->user()->hasRole('admin', 'control')
            ? redirect()->route('board')
            : redirect()->route('field');
    }
}
