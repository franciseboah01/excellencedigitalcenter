@extends('site.layout')

@section('title', 'Vérifier un certificat · Excellence Digital Center (EDC)')
@section('meta_description', 'Vérifiez instantanément l’authenticité d’un certificat officiel Excellence Digital Center (EDC) et consultez son relevé de compétences validées.')

@section('content')
    <section class="hero" style="padding: 46px 0 42px;">
        <div class="container" style="max-width: 780px;">
            <span class="pill">Authenticité officielle · Recruteurs &amp; Apprenants</span>
            <h1>Vérifier un certificat EDC</h1>
            <p style="margin-bottom: 0;">
                Saisissez le numéro unique figurant sur le certificat pour confirmer son authenticité et consulter le relevé officiel des cours et quiz validés.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container" style="max-width: 780px;">
            <div class="card">
                <form method="post" action="{{ route('site.certificates.verify.submit') }}">
                    @csrf
                    <label for="certificate-code" style="display:block;font-weight:800;color:var(--deep);margin-bottom:8px;">
                        Numéro du certificat
                    </label>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:stretch;">
                        <input
                            id="certificate-code"
                            name="code"
                            type="text"
                            value="{{ old('code', request('code')) }}"
                            placeholder="Ex. EDC-2026-AB12CD"
                            autocomplete="off"
                            required
                            maxlength="64"
                            style="flex:1;min-width:220px;padding:12px 14px;border:1px solid var(--border);border-radius:10px;font:inherit;font-size:1rem;text-transform:uppercase;letter-spacing:.04em;"
                        >
                        <button type="submit" class="btn" style="padding:12px 22px;">
                            Vérifier ce certificat
                        </button>
                    </div>
                    @error('code')
                        <div style="margin-top:12px;padding:12px 14px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:.92rem;font-weight:600;">
                            {{ $message }}
                        </div>
                    @enderror
                </form>

                <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);font-size:.9rem;" class="muted">
                    <strong style="color:var(--deep);display:block;margin-bottom:6px;">Comment trouver le code ?</strong>
                    <ul class="check-list" style="margin-top:6px;">
                        <li><span style="color:var(--blue);font-weight:900;">1.</span><span>Repérez le numéro unique imprimé en bas du certificat (format <strong>EDC-AAAA-XXXXXX</strong>).</span></li>
                        <li><span style="color:var(--blue);font-weight:900;">2.</span><span>Ou scannez directement le <strong>QR Code</strong> présent sur le certificat avec l’appareil photo de votre téléphone.</span></li>
                        <li><span style="color:var(--blue);font-weight:900;">3.</span><span>La page officielle affiche le nom du titulaire, la formation, la mention, les quiz réussis et les chapitres validés.</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
@endsection
