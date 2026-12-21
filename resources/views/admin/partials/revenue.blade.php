<section class="admin-panel" id="admin-panel-revenue" role="tabpanel" aria-labelledby="admin-tab-revenue" data-admin-panel="revenue" hidden>
  <h2 class="admin-panel__heading">Revenue</h2>
  <p class="admin-panel__intro">Review real collections and school demo activity. Demo amounts are shown for presentation purposes.</p>
  <div class="admin-home-charts">
    <section class="admin-chart-card">
      <h3 class="admin-chart-card__heading">Real gross revenue</h3>
      <strong class="admin-stat-card__value">&#8369;{{ number_format($paymentTotals['revenue'] / 100, 2) }}</strong>
<p class="admin-chart-card__caption">Live and desk payments before fees and refunds.</p>
    </section>
    <section class="admin-chart-card">
      <h3 class="admin-chart-card__heading">Demo revenue</h3>
      <strong class="admin-stat-card__value">&#8369;{{ number_format($paymentTotals['demoRevenue'] / 100, 2) }}</strong>
      <p class="admin-chart-card__caption">Successful school simulations. No money was collected.</p>
    </section>
    <section class="admin-chart-card">
      <h3 class="admin-chart-card__heading">Combined total</h3>
      <strong class="admin-stat-card__value">&#8369;{{ number_format($paymentTotals['displayRevenue'] / 100, 2) }}</strong>
      <p class="admin-chart-card__caption">Real and demo amounts combined.</p>
    </section>
    <section class="admin-chart-card">
      <h3 class="admin-chart-card__heading">Test payments</h3>
      <strong class="admin-stat-card__value">&#8369;{{ number_format($paymentTotals['testPayments'] / 100, 2) }}</strong>
      <p class="admin-chart-card__caption">Sandbox collections, excluded from revenue.</p>
    </section>
  </div>
  <div class="admin-card admin-revenue-details">
    <h3 class="admin-chart-card__heading">Monthly revenue</h3>
    <p class="admin-chart-card__caption">Real and demo collections for the last six months</p>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Month</th><th>Real</th><th>Demo</th><th>Combined</th></tr></thead>
        <tbody>
          @foreach ($monthlyRevenue as $month)
            <tr><td>{{ $month['label'] }}</td><td>&#8369;{{ number_format($month['realAmount'] / 100, 2) }}</td><td>&#8369;{{ number_format($month['demoAmount'] / 100, 2) }}</td><td>&#8369;{{ number_format($month['amount'] / 100, 2) }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</section>
