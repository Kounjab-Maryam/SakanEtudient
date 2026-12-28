{{-- resources/views/owner/verification.blade.php --}}
@extends('layouts.app')

@section('content')
@include('partials.owner-ui')
<div class="ou-page">
    <h1 class="ou-h1">Vérification du compte</h1>
    <p class="ou-sub">Prouvez votre identité et que vous proposez bien ce logement, pour rassurer les étudiants.</p>

    @if (session('success')) <div class="ou-flash">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="ou-flash ou-flash--error">{{ session('error') }}</div> @endif
    @if ($errors->any())     <div class="ou-flash ou-flash--error">{{ $errors->first() }}</div> @endif

    @php $status = $verification->status ?? 'none'; @endphp

    @if ($status === 'approved')
        <div class="ou-card" style="background:#eef6f1;border-color:#b9dcc9">
            <div class="ou-row" style="align-items:center">
                <div>
                    <h3 style="margin:0 0 4px">Compte vérifié ✔</h3>
                    <div class="ou-meta">Validé {{ \Carbon\Carbon::parse($verification->reviewed_at)->diffForHumans() }}.
                        Votre profil rassure désormais les étudiants.</div>
                </div>
                <span class="ou-pill ou-pill--approved">Vérifié</span>
            </div>
        </div>
    @elseif ($status === 'pending')
        <div class="ou-card" style="background:#fff8e8;border-color:#f0dba6">
            <div class="ou-row" style="align-items:center">
                <div>
                    <h3 style="margin:0 0 4px">Dossier en cours d'examen</h3>
                    <div class="ou-meta">Envoyé {{ \Carbon\Carbon::parse($verification->updated_at)->diffForHumans() }}. Vous serez notifié dès la décision.</div>
                </div>
                <span class="ou-pill ou-pill--pending">En attente</span>
            </div>
        </div>
    @elseif ($status === 'rejected')
        <div class="ou-card" style="background:#fdf1ef;border-color:#f0c4bd">
            <div class="ou-row" style="align-items:center">
                <div>
                    <h3 style="margin:0 0 4px">Dossier refusé</h3>
                    <div class="ou-meta">Motif : {{ $verification->admin_note ?: 'non précisé' }}. Vous pouvez renvoyer un dossier corrigé ci-dessous.</div>
                </div>
                <span class="ou-pill ou-pill--rejected">Refusé</span>
            </div>
        </div>
    @endif

    @if (in_array($status, ['none', 'rejected'], true))
        <form method="POST" action="{{ route('owner.verification.store') }}" enctype="multipart/form-data" class="ou-card ou-form">
            @csrf
            <h3>Vos informations</h3>
            <div class="ou-cols">
                <label>Nom complet
                    <input type="text" name="full_name" value="{{ old('full_name', $verification->full_name ?? auth()->user()->name) }}" required>
                </label>
                <label>Numéro de CIN
                    <input type="text" name="id_number" value="{{ old('id_number', $verification->id_number ?? '') }}" required>
                </label>
                <label>Téléphone
                    <input type="text" name="phone" value="{{ old('phone', $verification->phone ?? '') }}">
                </label>
                <label>Nom de la résidence
                    <input type="text" name="establishment_name" placeholder="Ex : Résidence Les Orangers" value="{{ old('establishment_name', $verification->establishment_name ?? '') }}" required>
                </label>
            </div>
            <label>Adresse du logement
                <input type="text" name="establishment_address" placeholder="Ex : Rue Ibn Sina, Daoudiate, Marrakech" value="{{ old('establishment_address', $verification->establishment_address ?? '') }}" required>
            </label>

            <h3 style="margin-top:8px">Documents</h3>
            <div class="ou-cols">
                <label>Copie de la CIN (recto)
                    <input type="file" name="id_document" accept=".jpg,.jpeg,.png,.pdf" required>
                </label>
                <label>Justificatif (titre de propriété, contrat ou attestation)
                    <input type="file" name="proof_document" accept=".jpg,.jpeg,.png,.pdf" required>
                </label>
            </div>
            <div class="ou-meta">Formats acceptés : JPG, PNG ou PDF, 4 Mo maximum. Vos documents sont stockés de façon privée et visibles uniquement par l'administrateur.</div>

            <div><button class="ou-btn">Envoyer mon dossier</button></div>
        </form>
    @elseif ($verification)
        <div class="ou-card">
            <h3>Informations transmises</h3>
            <div class="ou-cols">
                <div><div class="ou-meta">Nom complet</div><b>{{ $verification->full_name }}</b></div>
                <div><div class="ou-meta">CIN</div><b>{{ $verification->id_number }}</b></div>
                <div><div class="ou-meta">Résidence</div><b>{{ $verification->establishment_name }}</b></div>
                <div><div class="ou-meta">Adresse du logement</div><b>{{ $verification->establishment_address }}</b></div>
            </div>
        </div>
    @endif
</div>
@endsection
