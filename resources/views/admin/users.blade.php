{{-- resources/views/admin/users.blade.php --}}
@extends('layouts.app')

@section('title', 'Utilisateurs')

@section('content')
    @php
        $roles = ['student' => 'Étudiant', 'owner' => 'Propriétaire', 'admin' => 'Administrateur'];
    @endphp

    <h1 class="section-title" style="margin-top:0">Utilisateurs</h1>

    @if (session('status')) <p class="alert">{{ session('status') }}</p> @endif
    @if (session('error')) <p class="alert alert-error">{{ session('error') }}</p> @endif

    <form method="GET" action="{{ route('admin.users.index') }}" class="filters">
        <input type="text" name="q" value="{{ $q }}" placeholder="Nom ou e-mail">

        <select name="role">
            <option value="">Tous les rôles ({{ $roleCounts->sum() }})</option>
            @foreach ($roles as $key => $label)
                <option value="{{ $key }}" @selected($role === $key)>{{ $label }} ({{ $roleCounts[$key] ?? 0 }})</option>
            @endforeach
        </select>

        <button type="submit" class="btn">Filtrer</button>

        @if ($q !== '' || $role)
            <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Réinitialiser</a>
        @endif
    </form>

    <section class="panel" style="margin-top:1.25rem">
        @forelse ($users as $u)
            <article class="row">
                <div class="row-main">
                    <h3>{{ $u->name }}</h3>
                    <p>{{ $u->email }} @if ($u->phone) · {{ $u->phone }} @endif</p>
                    <p class="muted">Inscrit le {{ \Carbon\Carbon::parse($u->created_at)->format('d/m/Y') }}</p>
                </div>

                <div class="row-side">
                    <span class="status">{{ $roles[$u->role] ?? $u->role }}</span>

                    @if ($u->role !== 'admin' && (int) $u->id !== (int) auth()->id())
                        <form method="POST" action="{{ route('admin.users.destroy', $u->id) }}"
                              onsubmit="return confirm('Supprimer ce compte et ses données ?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="link-danger">Supprimer</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p class="empty">Aucun utilisateur trouvé.</p>
        @endforelse
    </section>

    {{ $users->links('vendor.pagination.sakan') }}
@endsection
