<?php

namespace App\Http\Controllers;

class ApiDocsController extends Controller
{
    public function index()
    {
        return view('docs.api');
    }
}
