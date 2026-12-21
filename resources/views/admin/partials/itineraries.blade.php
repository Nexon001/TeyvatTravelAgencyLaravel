@php
  $featuredIds = $itineraries->where('is_active', true)->unique('nation')->pluck('id');
@endphp
<section class="admin-panel" id="admin-panel-itineraries" role="tabpanel" aria-labelledby="admin-tab-itineraries" data-admin-panel="itineraries" hidden>
  <h2 class="admin-panel__heading">Itineraries</h2>
  <p class="admin-panel__intro">Manage travel packages. Switch off an itinerary to hide it while keeping its history.</p>

  @if (session('admin_status'))
    <p class="admin-inbox__flash admin-inbox__flash--ok" role="status">{{ session('admin_status') }}</p>
  @endif
  @if (session('admin_error'))
    <p class="admin-inbox__flash admin-inbox__flash--err" role="alert">{{ session('admin_error') }}</p>
  @endif

  <div class="admin-card">
    <div class="admin-form-actions">
      <a class="admin-submit" href="{{ route('admin.itineraries.create') }}">Add an itinerary</a>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Nation</th><th>Itinerary</th><th>Days</th><th>Price</th><th>Seats / minimum</th><th>Departures</th><th>Status</th><th><span class="sr-only">Edit</span></th></tr></thead>
        <tbody>
          @forelse ($itineraries as $itinerary)
            <tr>
              <td>{{ $nationNames[$itinerary->nation] ?? $itinerary->nation }}</td>
              <td>{{ $itinerary->title }}@if ($itinerary->is_signature) <small>&middot; signature</small>@endif</td>
              <td>{{ $itinerary->days }}</td>
              <td>&#8369;{{ number_format($itinerary->price) }}</td>
              <td>{{ $itinerary->seats }} / {{ $itinerary->min_travelers }}</td>
              <td>{{ $itinerary->upcoming_departures }} coming up</td>
              <td>{{ $itinerary->is_active ? 'On sale' : 'Off' }}</td>
              <td>
                @if ($featuredIds->contains($itinerary->id))
                  <small class="payment-badge">Featured on home</small>
                @endif
                <details class="row-actions">
                  <summary aria-label="Actions for {{ $itinerary->title }}"><span aria-hidden="true">•••</span> Actions</summary>
                  <div class="row-actions__items">
                    <a href="{{ route('admin.itineraries.edit', $itinerary) }}">Edit itinerary</a>
                    @if ($itinerary->is_active && ! $featuredIds->contains($itinerary->id))
                      <form method="POST" action="{{ route('admin.itineraries.feature', $itinerary) }}">
                        @csrf
                        <button type="submit">Feature on home</button>
                      </form>
                    @endif
                    @if ($itinerary->bookings_count > 0)
                      <small>Booking history exists. Switch off in Edit to hide.</small>
                    @else
                      <details>
                        <summary>Delete itinerary</summary>
                        <p>Delete this itinerary and its unused departures?</p>
                        <form method="POST" action="{{ route('admin.itineraries.destroy', $itinerary) }}">
                          @csrf
                          @method('DELETE')
                          <button class="row-actions__danger" type="submit">Confirm deletion</button>
                        </form>
                      </details>
                    @endif
                  </div>
                </details>
              </td>
            </tr>
          @empty
            <tr><td class="admin-empty" colspan="8">No itineraries yet. Run <code>php artisan db:seed --class=ItinerarySeeder</code> or add one.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>
