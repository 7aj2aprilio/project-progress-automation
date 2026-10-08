<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $projects = Project::with(['information', 'assumption', 'cashflows'])
            ->latest()
            ->get();

        return view('dashboard', compact('projects'));
    }
}
