<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('settings.index', [
            'categories' => Category::with('parent')->withCount(['ingredients', 'products'])->orderBy('name')->get(),
        ]);
    }
}
