<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\CourseResource;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $totalRevenue = (int) FormationPayment::query()
            ->successful()
            ->sum('amount');

        $monthlyRevenue = (int) FormationPayment::query()
            ->successful()
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('amount');

        $formationRevenue = (int) FormationPayment::query()
            ->successful()
            ->whereNotNull('formation_enrollment_id')
            ->sum('amount');

        $serviceRevenue = (int) FormationPayment::query()
            ->successful()
            ->whereNotNull('service_request_id')
            ->sum('amount');

        return view('admin.dashboard', [
            'finance' => [
                'total_revenue' => $totalRevenue,
                'monthly_revenue' => $monthlyRevenue,
                'formation_revenue' => $formationRevenue,
                'service_revenue' => $serviceRevenue,
                'payments_paid' => FormationPayment::query()->successful()->count(),
                'payments_pending' => FormationPayment::query()
                    ->where('status', FormationPayment::STATUS_PENDING)
                    ->count(),
            ],
            'counts' => [
                'users' => User::count(),
                'categories' => Category::count(),
                'services' => Service::count(),
                'modules' => Module::count(),
                'formations' => Formation::count(),
                'courses' => CourseResource::count(),
                'quizzes' => Quiz::count(),
                'certificates' => Certificate::count(),
                'service_requests' => ServiceRequest::count(),
                'formation_enrollments' => FormationEnrollment::count(),
            ],
        ]);
    }
}
