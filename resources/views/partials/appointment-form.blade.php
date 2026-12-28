{{-- Formulaire « Demander une visite »
     @include('partials.appointment-form', ['listingId' => $listing->id, 'listingLabel' => $listing->title, 'embedded' => true]) --}}
@include('partials.student-ui')
<div class="{{ ($embedded ?? false) ? '' : 'su-card' }}" style="margin:{{ ($embedded ?? false) ? '1.75rem 0 0' : '20px 0' }}">
    <h3 class="su-title" style="margin:0 0 6px">Demander une visite</h3>
    @if(!empty($listingLabel))<div class="su-meta" style="margin-bottom:10px">Logement : {{ $listingLabel }}</div>@endif

    @if($errors->has('visit_date') || $errors->has('visit_time') || $errors->has('listing_id'))
        <div class="su-err"><ul>
            @foreach(['listing_id','visit_date','visit_time'] as $f)@error($f)<li>{{ $message }}</li>@enderror @endforeach
        </ul></div>
    @endif

    <form method="POST" action="{{ route('student.visits.store') }}" class="su-form" style="grid-template-columns:1fr">
        @csrf
        <input type="hidden" name="listing_id" value="{{ $listingId }}">
        <div>
            <label>Date souhaitée</label>
            <input type="date" name="visit_date" min="{{ now()->toDateString() }}" max="{{ now()->addDays(60)->toDateString() }}" value="{{ old('visit_date') }}" required>
        </div>
        <div>
            <label>Heure souhaitée</label>
            <select name="visit_time" required>
                <option value="">Choisir une heure</option>
                @foreach(\App\Http\Controllers\StudentVisitController::SLOTS as $slot)
                    <option value="{{ $slot }}" {{ old('visit_time') === $slot ? 'selected' : '' }}>{{ $slot }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Message (facultatif)</label>
            <textarea name="message" rows="3" maxlength="500" placeholder="Ex : je suis disponible après mes cours.">{{ old('message') }}</textarea>
        </div>
        <div><button class="su-btn" type="submit" style="width:100%">Envoyer la demande</button></div>
    </form>
    <p class="su-meta" style="margin-top:10px">Une visite programmée n'est pas une réservation : elle sert seulement à voir le logement avant de décider.</p>
</div>
