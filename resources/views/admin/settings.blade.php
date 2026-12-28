{{-- resources/views/admin/settings.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="adm-page">
    <h1 class="adm-h1">Paramètres</h1>
    <p class="adm-sub">Réglages généraux de la plateforme.</p>

    @if (session('success')) <div class="adm-flash">{{ session('success') }}</div> @endif
    @if ($errors->any()) <div class="adm-flash adm-flash--error">{{ $errors->first() }}</div> @endif

    <form method="POST" action="{{ route('admin.settings.save') }}" class="adm-card adm-stack">
        @csrf @method('PUT')

        <label>Nom de la plateforme
            <input type="text" name="site_name" value="{{ old('site_name', $values['site_name']) }}" required>
        </label>
        <label>E-mail de contact
            <input type="email" name="contact_email" value="{{ old('contact_email', $values['contact_email']) }}">
        </label>
        <label>WhatsApp du support
            <input type="text" name="support_whatsapp" value="{{ old('support_whatsapp', $values['support_whatsapp']) }}" placeholder="2126XXXXXXXX">
        </label>
        <label>Nombre maximum de photos par annonce
            <input type="number" name="max_photos" min="1" max="20" value="{{ old('max_photos', $values['max_photos']) }}" required>
        </label>
        <label class="adm-check">
            <input type="checkbox" name="require_approval" value="1" @checked(old('require_approval', $values['require_approval']) == '1')>
            Les nouvelles annonces doivent être validées par un administrateur
        </label>

        <button class="adm-btn">Enregistrer</button>
    </form>

    <div class="adm-card">
        <strong>Exports (rapports)</strong>
        <p class="adm-meta">Télécharger les données au format CSV, ouvrable dans Excel.</p>
        <div class="adm-inline">
            <a class="adm-btn adm-btn--ghost" href="{{ route('admin.export', 'users') }}">Utilisateurs</a>
            <a class="adm-btn adm-btn--ghost" href="{{ route('admin.export', 'listings') }}">Annonces</a>
        </div>
    </div>
</div>
@endsection
