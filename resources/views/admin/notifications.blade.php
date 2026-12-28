{{-- resources/views/admin/notifications.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="adm-page">
    <h1 class="adm-h1">Notifications</h1>
    <p class="adm-sub">Ce qui demande votre attention, du plus récent au plus ancien.</p>

    <ul class="adm-feed">
        @forelse ($events as $e)
            <li>
                <span class="adm-dot adm-dot--{{ $e['icon'] }}"></span>
                <div>
                    <p>{{ $e['text'] }}</p>
                    <small>{{ \Carbon\Carbon::parse($e['at'])->diffForHumans() }}</small>
                </div>
            </li>
        @empty
            <li class="adm-empty">Rien de nouveau.</li>
        @endforelse
    </ul>
</div>
@endsection
