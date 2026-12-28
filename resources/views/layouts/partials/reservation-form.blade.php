{{-- resources/views/partials/reservation-form.blade.php --}}
{{-- Utilisation dans la page d'un logement :
     @if (auth()->check() && auth()->user()->role === 'student')
         @include('partials.reservation-form', ['listingId' => $listing->id])
     @endif --}}
<form method="POST" action="{{ route('reservations.store') }}"
      style="background:#fff;border:1px solid #e2ebe6;border-radius:20px;padding:20px 22px;display:flex;flex-direction:column;gap:12px;margin-top:18px">
    @csrf
    <input type="hidden" name="listing_id" value="{{ $listingId }}">
    <strong style="color:#1e3a2f;font-size:18px">Réserver ce logement</strong>

    @if (session('success')) <div style="padding:10px 14px;border-radius:12px;background:#d8f0e4;color:#1e3a2f">{{ session('success') }}</div> @endif
    @if (session('error'))   <div style="padding:10px 14px;border-radius:12px;background:#f8dcd7;color:#7a2a1d">{{ session('error') }}</div> @endif
    @if ($errors->any())     <div style="padding:10px 14px;border-radius:12px;background:#f8dcd7;color:#7a2a1d">{{ $errors->first() }}</div> @endif

    <label style="display:flex;flex-direction:column;gap:4px;font-size:14px;font-weight:600;color:#1e3a2f">Date d'arrivée
        <input type="date" name="start_date" min="{{ now()->toDateString() }}" value="{{ old('start_date') }}" required
               style="padding:10px 14px;border:1px solid #cddad3;border-radius:12px;font:inherit">
    </label>
    <label style="display:flex;flex-direction:column;gap:4px;font-size:14px;font-weight:600;color:#1e3a2f">Date de départ
        <input type="date" name="end_date" value="{{ old('end_date') }}" required
               style="padding:10px 14px;border:1px solid #cddad3;border-radius:12px;font:inherit">
    </label>
    <label style="display:flex;flex-direction:column;gap:4px;font-size:14px;font-weight:600;color:#1e3a2f">Message (facultatif)
        <textarea name="message" rows="2" maxlength="500"
                  style="padding:10px 14px;border:1px solid #cddad3;border-radius:12px;font:inherit">{{ old('message') }}</textarea>
    </label>
    <button style="padding:12px 18px;border:0;border-radius:12px;background:#1e3a2f;color:#fff;font:inherit;cursor:pointer">
        Envoyer la demande de réservation
    </button>
</form>
