<section class="admin-panel" id="admin-panel-payments" role="tabpanel" aria-labelledby="admin-tab-payments" data-admin-panel="payments" hidden>
  <h2 class="admin-panel__heading">Payments</h2>
  <p class="admin-panel__intro">Review checkout links and recorded payments. Open a booking to record or refresh its payment status.</p>
  <div class="admin-card">
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Booking</th><th>Traveller</th><th>Amount</th><th>Mode</th><th>Payment status</th></tr></thead>
        <tbody>
          @forelse ($payments as $payment)
            <tr>
              <td><a href="{{ route('admin.bookings.show', $payment) }}">{{ $payment->reference }}</a></td>
              <td>{{ $payment->name }}</td>
              <td>&#8369;{{ number_format(($payment->paid_amount ?? ($payment->total_price * 100)) / 100, 2) }}</td>
              <td>{{ $payment->paid_at ? ucfirst($payment->payment_mode) : ($payment->demoPayment ? 'Demo · '.ucfirst($payment->demoPayment->payment_method) : ucfirst($payment->payment_mode)) }}</td>
              <td>{{ $payment->paid_at ? 'Paid' : ($payment->demoPayment ? 'Demo successful' : 'Awaiting payment') }}</td>
            </tr>
          @empty
            <tr><td class="admin-empty" colspan="5">No payment links yet. Generate one from a confirmed booking.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($payments->hasPages())
      <nav class="admin-pager" aria-label="Payment pages">
        @if ($payments->previousPageUrl()) <a href="{{ $payments->previousPageUrl() }}">Previous</a> @endif
        <span>Page {{ $payments->currentPage() }} of {{ $payments->lastPage() }}</span>
        @if ($payments->nextPageUrl()) <a href="{{ $payments->nextPageUrl() }}">Next</a> @endif
      </nav>
    @endif
  </div>
</section>
