@extends('admin.layout')

@section('title', 'Tableau de bord · EDC')

@section('content')
    <h1>Tableau de bord</h1>
    <p class="muted">Vue d’ensemble des comptes et des catalogues EDC.</p>
    <div class="grid">
        @foreach ([
            'Utilisateurs' => ['users.index', $counts['users']],
            'Catégories' => ['categories.index', $counts['categories']],
            'Services' => ['services.index', $counts['services']],
            'Modules' => ['modules.index', $counts['modules']],
            'Formations' => ['formations.index', $counts['formations']],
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
