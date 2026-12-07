enum LegalDocumentType { cgu, privacy }

class LegalSection {
  const LegalSection({required this.heading, required this.body});

  final String heading;
  final String body;

  factory LegalSection.fromJson(Map<String, dynamic> json) {
    return LegalSection(
      heading: (json['heading'] ?? '').toString(),
      body: (json['body'] ?? '').toString(),
    );
  }
}

class LegalDocument {
  const LegalDocument({
    required this.type,
    required this.title,
    required this.version,
    required this.updatedAt,
    required this.highlights,
    required this.sections,
  });

  final LegalDocumentType type;
  final String title;
  final String version;
  final String updatedAt;
  final List<String> highlights;
  final List<LegalSection> sections;

  factory LegalDocument.fromJson(
    Map<String, dynamic> json, {
    required LegalDocumentType type,
    required String version,
    required String updatedAt,
  }) {
    final rawHighlights = json['highlights'];
    final highlights = rawHighlights is List
        ? rawHighlights
              .map((item) => item.toString())
              .where((s) => s.isNotEmpty)
              .toList()
        : const <String>[];

    final rawSections = json['sections'];
    final sections = rawSections is List
        ? rawSections
              .whereType<Map<String, dynamic>>()
              .map(LegalSection.fromJson)
              .where((s) => s.heading.isNotEmpty || s.body.isNotEmpty)
              .toList()
        : const <LegalSection>[];

    return LegalDocument(
      type: type,
      title: (json['title'] ?? '').toString(),
      version: version,
      updatedAt: updatedAt,
      highlights: highlights,
      sections: sections,
    );
  }

  static const LegalDocument fallbackCgu = LegalDocument(
    type: LegalDocumentType.cgu,
    title: 'Conditions Générales d’Utilisation (CGU)',
    version: '2026-12',
    updatedAt: '07/12/2026',
    highlights: [
      'Votre compte EDC est personnel : fournissez des informations exactes et gardez votre mot de passe confidentiel.',
      'L’accès aux cours, quiz et visioconférences s’ouvre après validation de l’inscription et confirmation d’un premier paiement.',
      'Le certificat officiel est délivré après réussite au quiz et règlement intégral de la formation.',
      'Les ressources pédagogiques sont protégées par le droit d’auteur : tout partage non autorisé est interdit.',
    ],
    sections: [
      LegalSection(
        heading: '1. Objet',
        body:
            'Les présentes Conditions Générales d’Utilisation (CGU) régissent l’accès et l’utilisation du site web et de l’application mobile Excellence Digital Center (EDC). En créant un compte, vous acceptez sans réserve l’ensemble de ces conditions.',
      ),
      LegalSection(
        heading: '2. Comptes utilisateurs et sécurité',
        body:
            'L’utilisateur s’engage à fournir des informations exactes, complètes et à jour lors de son inscription (nom, adresse e-mail et, le cas échéant, numéro de téléphone). Vous êtes responsable de la confidentialité de vos identifiants de connexion et de toute activité effectuée depuis votre compte.',
      ),
      LegalSection(
        heading: '3. Formations, paiements et certificats',
        body:
            'L’accès aux cours, supports pédagogiques, quiz et visioconférences d’une formation est ouvert après validation de l’inscription et confirmation d’un premier paiement par l’équipe EDC. Les paiements peuvent être effectués en une ou plusieurs tranches selon les modalités convenues. La délivrance du certificat officiel requiert à la fois la réussite du quiz d’évaluation et le règlement intégral de la formation.',
      ),
      LegalSection(
        heading: '4. Services numériques',
        body:
            'Les demandes de services soumises via l’application (développement, design, accompagnement, etc.) font l’objet d’une étude et d’un devis personnalisé par l’équipe EDC. Les délais et livrables sont confirmés directement avec le client.',
      ),
      LegalSection(
        heading: '5. Propriété intellectuelle et comportement',
        body:
            'Tous les contenus pédagogiques, vidéos, documents, quiz, visuels, logos et certificats émis par EDC sont protégés par le droit d’auteur. Toute reproduction, revente ou partage non autorisé des ressources pédagogiques, ainsi que tout comportement abusif, peut entraîner la suspension ou la résiliation immédiate du compte.',
      ),
      LegalSection(
        heading: '6. Évolution des conditions',
        body:
            'Excellence Digital Center se réserve le droit d’adapter les présentes CGU pour tenir compte des évolutions légales ou techniques de la plateforme. La version en vigueur est toujours consultable depuis le site web et l’application mobile.',
      ),
    ],
  );

  static const LegalDocument fallbackPrivacy = LegalDocument(
    type: LegalDocumentType.privacy,
    title: 'Politique de confidentialité',
    version: '2026-12',
    updatedAt: '07/12/2026',
    highlights: [
      'Nous collectons uniquement les données strictement nécessaires à vos formations, demandes de services et paiements.',
      'EDC ne vend et ne loue jamais vos données personnelles à des tiers.',
      'Vos mots de passe sont chiffrés et toutes les communications sont protégées par HTTPS.',
      'Vous pouvez exporter ou supprimer votre compte et vos données personnelles à tout moment.',
    ],
    sections: [
      LegalSection(
        heading: '1. Données collectées',
        body:
            'Dans le cadre de l’utilisation de l’application mobile et du site EDC, nous collectons uniquement les données nécessaires à la fourniture de nos services : nom complet, adresse e-mail, numéro de téléphone (facultatif), demandes de services (et pièces jointes fournies volontairement), inscriptions aux formations, preuves de paiement, progression pédagogique et jeton de notification push (Firebase Cloud Messaging).',
      ),
      LegalSection(
        heading: '2. Utilisation des données',
        body:
            'Vos données sont utilisées exclusivement pour gérer votre compte, valider vos paiements, vous donner accès aux cours, quiz, visioconférences et certificats, traiter vos demandes de services et vous envoyer les notifications liées à votre suivi.',
      ),
      LegalSection(
        heading: '3. Partage et sécurité',
        body:
            'EDC ne vend ni ne loue jamais vos données personnelles à des tiers. Les mots de passe sont chiffrés de manière irréversible, les fichiers sensibles (preuves de paiement, pièces jointes) sont stockés de façon privée avec contrôle d’accès strict et tous les échanges sont sécurisés par HTTPS.',
      ),
      LegalSection(
        heading: '4. Vos droits, conservation et suppression',
        body:
            'Conformément aux bonnes pratiques de protection des données, vous pouvez demander à tout moment l’accès, la rectification, l’exportation ou la suppression définitive de vos données personnelles depuis votre espace Profil ou en nous contactant via la page Contact de la plateforme.',
      ),
      LegalSection(
        heading: '5. Notifications et préférences',
        body:
            'Les notifications push servent à vous informer de la validation de vos paiements, de l’ouverture de vos cours, des prochaines visioconférences et des réponses à vos demandes. Vous pouvez les désactiver à tout moment depuis les paramètres de votre appareil.',
      ),
    ],
  );
}

class LegalBundle {
  const LegalBundle({
    required this.termsVersion,
    required this.updatedAt,
    required this.cgu,
    required this.privacy,
  });

  final String termsVersion;
  final String updatedAt;
  final LegalDocument cgu;
  final LegalDocument privacy;

  static const LegalBundle fallback = LegalBundle(
    termsVersion: '2026-12',
    updatedAt: '07/12/2026',
    cgu: LegalDocument.fallbackCgu,
    privacy: LegalDocument.fallbackPrivacy,
  );

  factory LegalBundle.fromJson(Map<String, dynamic> data) {
    final version = (data['terms_version'] ?? '2026-12').toString();
    final updatedAt = (data['updated_at'] ?? '').toString();

    final cguRaw = data['cgu'];
    final privacyRaw = data['privacy'];

    final cgu = cguRaw is Map<String, dynamic>
        ? LegalDocument.fromJson(
            cguRaw,
            type: LegalDocumentType.cgu,
            version: version,
            updatedAt: updatedAt,
          )
        : LegalDocument.fallbackCgu;

    final privacy = privacyRaw is Map<String, dynamic>
        ? LegalDocument.fromJson(
            privacyRaw,
            type: LegalDocumentType.privacy,
            version: version,
            updatedAt: updatedAt,
          )
        : LegalDocument.fallbackPrivacy;

    return LegalBundle(
      termsVersion: version,
      updatedAt: updatedAt,
      cgu: cgu.sections.isEmpty ? LegalDocument.fallbackCgu : cgu,
      privacy: privacy.sections.isEmpty
          ? LegalDocument.fallbackPrivacy
          : privacy,
    );
  }
}
