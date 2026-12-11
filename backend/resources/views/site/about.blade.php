@extends('site.layout')

@section('title', 'À propos · Excellence Digital Center (EDC)')

@section('content')
    <section class="section">
        <div class="container" style="max-width: 960px;">
            <span class="pill">Former • Créer • Réussir</span>
            <h1 style="margin:0 0 16px;color:var(--deep);">À propos d’Excellence Digital Center (EDC)</h1>
            <div class="card" style="margin-bottom:24px;">
                <p style="margin-top:0;">
                    Ancré à <strong>Sirasso (région de Korhogo, Nord de la Côte d’Ivoire)</strong> et accessible partout depuis un smartphone, <strong>Excellence Digital Center (EDC)</strong> est né d’une conviction simple : le talent n’a ni frontières géographiques ni barrières financières.
                </p>
                <p>
                    Fondé par <strong>M. EBOAH Amon Francis</strong>, Professeur de Mathématiques / TICE au Lycée Moderne de Sirasso, EDC accompagne les élèves, étudiants, enseignants, employés de bureau, entrepreneurs et entreprises dans la maîtrise concrète du numérique et la réalisation de projets informatiques fiables.
                </p>
                <p style="margin-bottom:0;">
                    Notre plateforme réunit formations pratiques encadrées (supports de cours, vidéos, visioconférences, quiz évalués et certificats officiels vérifiables par QR Code) et prestations digitales sur mesure (outils Excel automatisés, sites web, applications mobiles et solutions numériques).
                </p>
            </div>

            <div class="grid">
                <article class="card">
                    <h3>Former</h3>
                    <p class="muted" style="margin:0;">
                        Des parcours concrets et progressifs accessibles depuis votre smartphone, avec paiement flexible en tranches (Mobile Money &amp; Carte bancaire) dès le 1er versement.
                    </p>
                </article>
                <article class="card">
                    <h3>Créer</h3>
                    <p class="muted" style="margin:0;">
                        Conception de sites web, applications mobiles, outils Excel automatisés, supports visuels et solutions digitales sur mesure.
                    </p>
                </article>
                <article class="card">
                    <h3>Réussir</h3>
                    <p class="muted" style="margin:0;">
                        Un accompagnement direct par messagerie et visioconférence jusqu’à l’obtention de votre certificat officiel EDC vérifiable par QR Code.
                    </p>
                </article>
            </div>

            <div class="compare-grid">
                <article class="card" style="border-color:#a7f3d0;background:#f0fdf4;">
                    <h2 style="margin:0 0 10px;color:#065f46;font-size:1.15rem;">✅ Ce qu’EDC est</h2>
                    <ul class="check-list">
                        <li><span style="color:#059669;font-weight:900;">✓</span><span>Un centre sérieux qui allie <strong>application mobile</strong> et <strong>vrai accompagnement humain</strong></span></li>
                        <li><span style="color:#059669;font-weight:900;">✓</span><span>Une porte ouverte dès le <strong>1er versement</strong> grâce au paiement sécurisé en tranches</span></li>
                        <li><span style="color:#059669;font-weight:900;">✓</span><span>Une certification <strong>méritée et vérifiable par QR Code</strong></span></li>
                        <li><span style="color:#059669;font-weight:900;">✓</span><span>Un studio digital qui <strong>prouve son savoir-faire</strong> avec sa propre plateforme Web + Mobile</span></li>
                    </ul>
                </article>
                <article class="card" style="border-color:#fecaca;background:#fef2f2;">
                    <h2 style="margin:0 0 10px;color:#991b1b;font-size:1.15rem;">❌ Ce qu’EDC n’est pas</h2>
                    <ul class="check-list">
                        <li><span style="color:#dc2626;font-weight:900;">✕</span><span>Un simple vendeur de PDF ou de vidéos qu’on vous laisse seul regarder</span></li>
                        <li><span style="color:#dc2626;font-weight:900;">✕</span><span>Une formation réservée uniquement aux grands budgets d’Abidjan</span></li>
                        <li><span style="color:#dc2626;font-weight:900;">✕</span><span>Un certificat de complaisance acheté sans vraie compétence</span></li>
                        <li><span style="color:#dc2626;font-weight:900;">✕</span><span>Des promesses en l’air sans démonstration concrète</span></li>
                    </ul>
                </article>
            </div>

            <div class="cta-band" style="margin-top:32px;">
                <h2>Prêt(e) à écrire votre prochaine réussite avec EDC ?</h2>
                <p>Téléchargez gratuitement l’application mobile EDC ou contactez notre équipe pour démarrer.</p>
                <div class="cta-band-actions">
                    <a class="btn yellow" href="{{ route('site.download') }}">Télécharger l’application</a>
                    <a class="btn ghost-light" href="{{ route('site.contact') }}">Nous contacter</a>
                </div>
            </div>
        </div>
    </section>
@endsection
