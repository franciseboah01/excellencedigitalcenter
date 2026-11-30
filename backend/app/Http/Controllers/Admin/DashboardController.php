<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\Module;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'counts' => [
                'users' => User::count(),
                'categories' => Category::count(),
                'services' => Service::count(),
                'modules' => Module::count(),
                'formations' => Formation::count(),
                'service_requests' => ServiceRequest::count(),
                'formation_enrollments' => FormationEnrollment::count(),
            ],
        ]);
    }
}
