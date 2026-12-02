@extends('admin.layout')

@section('title', 'Tableau de bord · EDC')

@section('content')
    <h1>Tableau de bord</h1>
    <p class="muted">Vue d’ensemble des gains, paiements, comptes et catalogues EDC.</p>

    <h2 style="font-size: 1.05rem; margin: 20px 0 12px; color: #c9c6e8;">Paiements &amp; Gains de la plateforme</h2>
    <div class="grid" style="margin-bottom: 24px;">
        <a class="card" href="{{ route('admin.payments.index', ['status' => 'paye']) }}">
            <span>Gains totaux validés</span>
            <p class="stat" style="color: #8be6bf;">{{ number_format($finance['total_revenue'], 0, ',', ' ') }} F</p>
            <div class="muted" style="font-size: .82rem; margin-top: 6px;">
                Formations : {{ number_format($finance['formation_revenue'], 0, ',', ' ') }} F · Services : {{ number_format($finance['service_revenue'], 0, ',', ' ') }} F
            </div>
        </a>
        <a class="card" href="{{ route('admin.payments.index', ['status' => 'paye']) }}">
            <span>Gains du mois</span>
            <p class="stat">{{ number_format($finance['monthly_revenue'], 0, ',', ' ') }} F</p>
            <div class="muted" style="font-size: .82rem; margin-top: 6px;">{{ $finance['payments_paid'] }} paiement(s) validé(s)</div>
        </a>
        <a class="card" href="{{ route('admin.payments.index', ['status' => 'en_attente']) }}">
            <span>Paiements en attente</span>
            <p class="stat" style="color: {{ $finance['payments_pending'] > 0 ? '#facc15' : '#f3f4f6' }};">{{ $finance['payments_pending'] }}</p>
            <div class="muted" style="font-size: .82rem; margin-top: 6px;">À vérifier et valider</div>
        </a>
    </div>

    <h2 style="font-size: 1.05rem; margin: 20px 0 12px; color: #c9c6e8;">Activité &amp; Catalogues</h2>
    <div class="grid">
        @foreach ([
            'Utilisateurs' => ['users.index', $counts['users']],
            'Catégories' => ['categories.index', $counts['categories']],
            'Services' => ['services.index', $counts['services']],
            'Modules' => ['modules.index', $counts['modules']],
            'Formations' => ['formations.index', $counts['formations']],
            'Cours & Ressources' => ['courses.index', $counts['courses']],
            'Quiz' => ['quizzes.index', $counts['quizzes']],
            'Certificats délivrés' => ['quizzes.index', $counts['certificates']],
            'Demandes de services' => ['service-requests.index', $counts['service_requests']],
            'Inscriptions' => ['formation-enrollments.index', $counts['formation_enrollments']],
        ] as $label => [$routeName, $count])
            <a class="card" href="{{ route('admin.'.$routeName) }}">
                <span>{{ $label }}</span>
                <p class="stat">{{ $count }}</p>
            </a>
        @endforeach
    </div>
@endsection
