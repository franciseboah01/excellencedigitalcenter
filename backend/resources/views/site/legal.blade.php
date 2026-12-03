@extends('site.layout')

@section('title', $pageTitle.' · Excellence Digital Center')

@section('content')
    <section class="section">
        <div class="container" style="max-width: 860px;">
            <div class="card" style="padding: 32px;">
                <h1 style="margin-top:0;color:var(--deep);">{{ $pageTitle }}</h1>
                <p class="muted" style="font-size:.9rem;">Dernière mise à jour : {{ date('d/m/Y') }}</p>

                @if ($page === 'mentions-legales')
                    <h3>Éditeur de la plateforme</h3>
                    <p>
                        <strong>Excellence Digital Center (EDC)</strong><br>
                        @if (! empty($contact['address'])) Adresse : {{ $contact['address'] }}<br> @endif
                        @if (! empty($contact['phone'])) Téléphone : {{ $contact['phone'] }}<br> @endif
                        @if (! empty($contact['email'])) E-mail : {{ $contact['email'] }} @endif
                    </p>
                    <h3>Hébergement</h3>
                    <p>La plateforme web et l’API EDC sont hébergées sur l’infrastructure Alwaysdata.</p>
                    <h3>Propriété intellectuelle</h3>
                    <p>Tous les contenus pédagogiques, textes, visuels, logos et certificats émis par EDC sont protégés par le droit d’auteur. Toute reproduction non autorisée est interdite.</p>
                @elseif ($page === 'cgu')
                    <h3>1. Objet</h3>
                    <p>Les présentes Conditions Générales d’Utilisation régissent l’accès et l’utilisation du site web et de l’application mobile Excellence Digital Center (EDC).</p>
                    <h3>2. Comptes utilisateurs</h3>
                    <p>L’utilisateur s’engage à fournir des informations exactes lors de son inscription et à préserver la confidentialité de ses identifiants de connexion.</p>
                    <h3>3. Formations, paiements et certificats</h3>
                    <p>L’accès aux cours, quiz et visioconférences d’une formation est ouvert après validation de l’inscription et confirmation d’un premier paiement. La délivrance du certificat officiel requiert la réussite du quiz et le règlement intégral de la formation.</p>
                    <h3>4. Comportement</h3>
                    <p>Tout partage non autorisé des ressources pédagogiques ou comportement abusif peut entraîner la suspension du compte.</p>
                @else
                    <h3>1. Données collectées</h3>
                    <p>Dans le cadre de l’utilisation de l’application mobile et du site EDC, nous collectons uniquement les données nécessaires à la fourniture de nos services : nom, adresse e-mail, numéro de téléphone (facultatif), demandes de services (et pièces jointes fournies volontairement), inscriptions aux formations, preuves de paiement et jeton de notification push (Firebase Cloud Messaging).</p>
                    <h3>2. Utilisation des données</h3>
                    <p>Vos données sont utilisées exclusivement pour gérer votre compte, valider vos paiements, vous donner accès aux cours, quiz, visioconférences et certificats, et vous envoyer les notifications liées à votre suivi.</p>
                    <h3>3. Partage et sécurité</h3>
                    <p>EDC ne vend ni ne loue jamais vos données personnelles à des tiers. Les mots de passe sont chiffrés et les échanges sont sécurisés par HTTPS.</p>
                    <h3>4. Conservation et suppression de compte</h3>
                    <p>
                        Vous pouvez demander à tout moment l’accès, la rectification ou la suppression de vos données personnelles en nous contactant
                        @if (! empty($contact['email']))
                            à l’adresse <strong>{{ $contact['email'] }}</strong>
                        @else
                            via la page <a href="{{ route('site.contact') }}">Contact</a>
                        @endif.
                    </p>
                @endif
            </div>
        </div>
    </section>
@endsection
