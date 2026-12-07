<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;

class LegalController extends Controller
{
    public function index(): JsonResponse
    {
        $contact = AppSetting::contactSettings();
        $contactEmail = trim((string) ($contact['email'] ?? ''));
        $contactNote = $contactEmail !== ''
            ? "à l’adresse {$contactEmail}"
            : 'via la page Contact de la plateforme';

        return response()->json([
            'data' => [
                'terms_version' => (string) config('security.terms_version', '2026-12'),
                'updated_at' => now()->format('d/m/Y'),
                'cgu' => [
                    'title' => 'Conditions Générales d’Utilisation (CGU)',
                    'highlights' => [
                        'Votre compte EDC est personnel : fournissez des informations exactes et gardez votre mot de passe confidentiel.',
                        'L’accès aux cours, quiz et visioconférences s’ouvre après validation de l’inscription et confirmation d’un premier paiement.',
                        'Le certificat officiel est délivré après réussite au quiz et règlement intégral de la formation.',
                        'Les ressources pédagogiques sont protégées par le droit d’auteur : tout partage non autorisé est interdit.',
                    ],
                    'sections' => [
                        [
                            'heading' => '1. Objet',
                            'body' => 'Les présentes Conditions Générales d’Utilisation (CGU) régissent l’accès et l’utilisation du site web et de l’application mobile Excellence Digital Center (EDC). En créant un compte, vous acceptez sans réserve l’ensemble de ces conditions.',
                        ],
                        [
                            'heading' => '2. Comptes utilisateurs et sécurité',
                            'body' => 'L’utilisateur s’engage à fournir des informations exactes, complètes et à jour lors de son inscription (nom, adresse e-mail et, le cas échéant, numéro de téléphone). Vous êtes responsable de la confidentialité de vos identifiants de connexion et de toute activité effectuée depuis votre compte.',
                        ],
                        [
                            'heading' => '3. Formations, paiements et certificats',
                            'body' => 'L’accès aux cours, supports pédagogiques, quiz et visioconférences d’une formation est ouvert après validation de l’inscription et confirmation d’un premier paiement par l’équipe EDC. Les paiements peuvent être effectués en une ou plusieurs tranches selon les modalités convenues. La délivrance du certificat officiel requiert à la fois la réussite du quiz d’évaluation et le règlement intégral de la formation.',
                        ],
                        [
                            'heading' => '4. Services numériques',
                            'body' => 'Les demandes de services soumises via l’application (développement, design, accompagnement, etc.) font l’objet d’une étude et d’un devis personnalisé par l’équipe EDC. Les délais et livrables sont confirmés directement avec le client.',
                        ],
                        [
                            'heading' => '5. Propriété intellectuelle et comportement',
                            'body' => 'Tous les contenus pédagogiques, vidéos, documents, quiz, visuels, logos et certificats émis par EDC sont protégés par le droit d’auteur. Toute reproduction, revente ou partage non autorisé des ressources pédagogiques, ainsi que tout comportement abusif, peut entraîner la suspension ou la résiliation immédiate du compte.',
                        ],
                        [
                            'heading' => '6. Évolution des conditions',
                            'body' => 'Excellence Digital Center se réserve le droit d’adapter les présentes CGU pour tenir compte des évolutions légales ou techniques de la plateforme. La version en vigueur est toujours consultable depuis le site web et l’application mobile.',
                        ],
                    ],
                ],
                'privacy' => [
                    'title' => 'Politique de confidentialité',
                    'highlights' => [
                        'Nous collectons uniquement les données strictement nécessaires à vos formations, demandes de services et paiements.',
                        'EDC ne vend et ne loue jamais vos données personnelles à des tiers.',
                        'Vos mots de passe sont chiffrés et toutes les communications sont protégées par HTTPS.',
                        'Vous pouvez exporter ou supprimer votre compte et vos données personnelles à tout moment.',
                    ],
                    'sections' => [
                        [
                            'heading' => '1. Données collectées',
                            'body' => 'Dans le cadre de l’utilisation de l’application mobile et du site EDC, nous collectons uniquement les données nécessaires à la fourniture de nos services : nom complet, adresse e-mail, numéro de téléphone (facultatif), demandes de services (et pièces jointes fournies volontairement), inscriptions aux formations, preuves de paiement, progression pédagogique et jeton de notification push (Firebase Cloud Messaging).',
                        ],
                        [
                            'heading' => '2. Utilisation des données',
                            'body' => 'Vos données sont utilisées exclusivement pour gérer votre compte, valider vos paiements, vous donner accès aux cours, quiz, visioconférences et certificats, traiter vos demandes de services et vous envoyer les notifications liées à votre suivi.',
                        ],
                        [
                            'heading' => '3. Partage et sécurité',
                            'body' => 'EDC ne vend ni ne loue jamais vos données personnelles à des tiers. Les mots de passe sont chiffrés de manière irréversible, les fichiers sensibles (preuves de paiement, pièces jointes) sont stockés de façon privée avec contrôle d’accès strict et tous les échanges sont sécurisés par HTTPS.',
                        ],
                        [
                            'heading' => '4. Vos droits, conservation et suppression',
                            'body' => "Conformément aux bonnes pratiques de protection des données, vous pouvez demander à tout moment l’accès, la rectification, l’exportation ou la suppression définitive de vos données personnelles depuis votre espace Profil ou en nous contactant {$contactNote}.",
                        ],
                        [
                            'heading' => '5. Notifications et préférences',
                            'body' => 'Les notifications push servent à vous informer de la validation de vos paiements, de l’ouverture de vos cours, des prochaines visioconférences et des réponses à vos demandes. Vous pouvez les désactiver à tout moment depuis les paramètres de votre appareil.',
                        ],
                    ],
                ],
            ],
        ]);
    }
}
