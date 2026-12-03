@extends('site.layout')

@section('title', 'Suppression de compte · Excellence Digital Center')

@section('content')
    <section class="section">
        <div class="container" style="max-width: 780px;">
            <span class="eyebrow">Protection des données</span>
            <h1>Demander la suppression de votre compte EDC</h1>
            <p class="lead">
                Vous pouvez supprimer votre compte Excellence Digital Center (EDC) à tout moment, directement depuis l’application mobile ou par demande adressée à notre support.
            </p>

            <div class="card" style="padding: 24px; margin-top: 24px;">
                <h2 style="margin-top: 0;">1. Suppression immédiate depuis l’application mobile</h2>
                <ol style="line-height: 1.7; padding-left: 20px;">
                    <li>Ouvrez l’application mobile <strong>EDC</strong> et connectez-vous.</li>
                    <li>Rendez-vous dans l’onglet <strong>Profil</strong>.</li>
                    <li>Sélectionnez <strong>Supprimer mon compte</strong> et confirmez avec votre mot de passe.</li>
                </ol>
            </div>

            <div class="card" style="padding: 24px; margin-top: 20px;">
                <h2 style="margin-top: 0;">2. Suppression par e-mail (si vous n’avez plus accès à l’application)</h2>
                <p>
                    Envoyez un e-mail depuis l’adresse associée à votre compte à :
                    <strong>{{ $contact['email'] ?: 'contact@excellencedc.com' }}</strong>
                    avec l’objet <em>« Demande de suppression de compte EDC »</em>.
                    Votre demande est traitée sous 7 jours ouvrés maximum.
                </p>
            </div>

            <div class="card" style="padding: 24px; margin-top: 20px;">
                <h2 style="margin-top: 0;">3. Données supprimées et données conservées</h2>
                <ul style="line-height: 1.7; padding-left: 20px;">
                    <li><strong>Supprimées ou anonymisées immédiatement :</strong> nom, adresse e-mail, numéro de téléphone, jetons d’accès, jetons de notifications push, messages directs, notifications et pièces jointes personnelles.</li>
                    <li><strong>Conservées de façon anonyme (obligation comptable et légale) :</strong> historique des transactions financières et inscriptions aux formations, sans aucune donnée permettant de vous identifier personnellement.</li>
                </ul>
            </div>
        </div>
    </section>
@endsection
