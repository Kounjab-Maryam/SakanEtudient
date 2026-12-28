{{-- resources/views/owner/notifications.blade.php --}}
@extends('layouts.app')

@section('content')
<style>
    .on-page { max-width: 900px; padding: 8px 4px 48px; }
    .on-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
    .on-h1 { margin: 0 0 4px; font-size: 32px; color: #1e3a2f; }
    .on-sub { margin: 0; color: #5c7468; }
    .on-btn { padding: 10px 18px; border: 0; border-radius: 12px; background: #1e3a2f; color: #fff; font: inherit; font-size: 14px; cursor: pointer; }
    .on-btn:hover { background: #2b5443; }
    .on-flash { padding: 12px 16px; border-radius: 12px; background: #d8f0e4; color: #1e3a2f; margin-bottom: 16px; }

    .on-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 10px; }
    .on-item { display: flex; gap: 14px; align-items: center; padding: 16px 18px; background: #fff; border: 1px solid #e2ebe6; border-radius: 18px; text-decoration: none; color: #1e3a2f; transition: transform .12s, box-shadow .12s; }
    .on-item:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(30,58,47,.08); }
    .on-item.is-unread { background: #f1f8f4; border-color: #b9dcc9; }

    .on-ico { width: 42px; height: 42px; border-radius: 14px; display: grid; place-items: center; flex: none; background: #eaf0ec; }
    .on-ico svg { width: 21px; height: 21px; }
    .on-ico--request  { background: #fbe9c8; color: #7a5410; }
    .on-ico--reservation { background: #e6dff5; color: #4b3a7a; }
    .on-ico--review { background: #fbe9c8; color: #7a5410; }
    .on-ico--message  { background: #dbe9f7; color: #24527f; }
    .on-ico--approved { background: #d8f0e4; color: #1e5a3e; }
    .on-ico--rejected { background: #f8dcd7; color: #7a2a1d; }

    .on-body { flex: 1; min-width: 0; }
    .on-body p { margin: 0 0 2px; font-weight: 500; }
    .on-body small { color: #6b8176; }
    .on-new { font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; background: #e8a33d; color: #1e3a2f; }
    .on-empty { padding: 40px; text-align: center; color: #6b8176; background: #fff; border: 1px solid #e2ebe6; border-radius: 18px; }
</style>

<div class="on-page">
    <div class="on-head">
        <div>
            <h1 class="on-h1">Notifications</h1>
            <p class="on-sub">
                @if ($unread > 0) {{ $unread }} nouvelle(s) notification(s) @else Vous êtes à jour @endif
                · les 30 derniers jours
            </p>
        </div>
        @if ($unread > 0)
            <form method="POST" action="{{ route('owner.notifications.read') }}">
                @csrf
                <button class="on-btn">Tout marquer comme lu</button>
            </form>
        @endif
    </div>

    @if (session('success')) <div class="on-flash">{{ session('success') }}</div> @endif

    @php
        $icons = [
            'request'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            'reservation' => '<path d="M3 21V7l9-4 9 4v14"/><path d="M9 21v-6h6v6"/>',
            'review'   => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
            'message'  => '<path d="M4 5h16v11H9l-5 4z"/>',
            'approved' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/>',
            'rejected' => '<circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/>',
        ];
    @endphp

    <ul class="on-list">
        @forelse ($events as $e)
            <li>
                <a href="{{ $e['url'] }}" class="on-item {{ $e['unread'] ? 'is-unread' : '' }}">
                    <span class="on-ico on-ico--{{ $e['type'] }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$e['type']] ?? '' !!}</svg>
                    </span>
                    <span class="on-body">
                        <p>{{ $e['text'] }}</p>
                        <small>{{ \Carbon\Carbon::parse($e['at'])->diffForHumans() }}</small>
                    </span>
                    @if ($e['unread']) <span class="on-new">Nouveau</span> @endif
                </a>
            </li>
        @empty
            <li class="on-empty">Aucune notification pour le moment.</li>
        @endforelse
    </ul>
</div>
@endsection
