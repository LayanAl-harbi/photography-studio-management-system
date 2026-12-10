<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Atelier Frame — Studio Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,600;1,400&display=swap" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100" style="--bs-body-bg:#faf7f1; --bs-body-color:#34241e; --bs-body-font-family:'DM Sans',sans-serif;">

  <!-- Cream Header Banner -->
  <header class="border-bottom px-4 px-md-5 py-4" style="background-color:#fffcf8; border-color:#dfd0bf !important;">
    <div class="container-fluid px-0 d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <div class="text-uppercase fw-bold small mb-1" style="letter-spacing:2.5px; font-size:10px; color:#856d5c;">ATELIER FRAME · ANALYTICS &amp; INSIGHTS</div>
        <h1 class="display-5 mb-0" style="font-family:'Playfair Display',serif; color:#583522;">Studio <em style="color:#8c5c43;">dashboard</em></h1>
      </div>
      <div class="text-end">
        <span id="dataSourceBadge" class="badge rounded-0 mb-1" style="background-color:#583522;">SYNCING...</span>
        <p class="small mb-0" style="color:#6e5b4f;">Overview of booking counts, popular packages, photographers &amp; peak studio hours.</p>
        <form method="POST" action="{{ route('payment.logout') }}" class="mt-2">@csrf<button class="btn btn-outline-dark btn-sm" type="submit">Sign out {{ $admin['name'] ?? '' }}</button></form>
      </div>
    </div>
  </header>

  <!-- Main Content: All 6 Dashboards -->
  <main class="container-fluid px-4 px-md-5 py-5 flex-grow-1">
    <div id="dashboardError" class="alert alert-danger" role="status" aria-live="polite" hidden></div>
    <div class="row g-4">

      <!-- 1. Booking Summary -->
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#f0e5d7; border-color:#583522; box-shadow:5px 5px 0 #583522;">
          <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">01 · BOOKING SUMMARY</div>
          <h5 class="h4 mb-4 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">Studio Bookings Overview</h5>

          <div class="row g-3 text-center">
            <div class="col-4">
              <div class="p-3 bg-white border" style="border-color:#cbbba8 !important;">
                <div class="h2 fw-bold mb-0" style="font-family:'Playfair Display',serif; color:#583522;" id="statTotal">—</div>
                <div class="small text-secondary fw-semibold">Total</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 bg-white border" style="border-color:#cbbba8 !important;">
                <div class="h2 fw-bold mb-0 text-warning" id="statPending">—</div>
                <div class="small text-secondary fw-semibold">Pending</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 bg-white border" style="border-color:#cbbba8 !important;">
                <div class="h2 fw-bold mb-0 text-success" id="statCompleted">—</div>
                <div class="small text-secondary fw-semibold">Completed</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Most Requested Times -->
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:5px 5px 0 #c9def6;">
          <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">02 · PEAK DEMAND</div>
          <h5 class="h4 mb-3 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">Most Requested Times</h5>
          <ul class="list-group list-group-flush" id="requestedTimesList"></ul>
        </div>
      </div>

      <!-- 3. Most Booked Photographer -->
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:5px 5px 0 #c9def6;">
          <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">03 · TOP PERFORMER</div>
          <h5 class="h4 mb-3 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">Most Booked Photographer</h5>

          <div class="p-4 border d-flex justify-content-between align-items-center" style="background-color:#e9f1f9; border-color:#583522 !important;">
            <div>
              <div class="h4 fw-bold mb-1" style="color:#583522;" id="topPhName">—</div>
              <div class="small text-secondary">Average Client Rating: <strong id="topPhRating">—</strong></div>
            </div>
            <span class="badge rounded-0 fs-6 px-3 py-2" style="background-color:#583522;" id="topPhCount">—</span>
          </div>
        </div>
      </div>

      <!-- 4. Most Popular Package -->
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:5px 5px 0 #c9def6;">
          <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">04 · CLIENT FAVORITE</div>
          <h5 class="h4 mb-3 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">Most Popular Package</h5>

          <div class="p-4 border d-flex justify-content-between align-items-center" style="background-color:#faf7f1; border-color:#cbbba8 !important;">
            <div>
              <div class="h4 fw-bold mb-1" style="color:#583522;" id="topPkgName">—</div>
              <div class="small text-secondary">Price <strong id="topPkgPrice">—</strong></div>
            </div>
            <span class="badge rounded-0 fs-6 px-3 py-2" style="background-color:#583522;" id="topPkgCount">—</span>
          </div>
        </div>
      </div>

      <!-- 5. Packages Card & Chart -->
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:5px 5px 0 #c9def6;">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">05 · CATALOG OVERVIEW</div>
              <h5 class="h4 mb-0 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">Photography Packages</h5>
            </div>
            <span class="badge rounded-0 fs-6 px-3 py-2" style="background-color:#583522;" id="activePkgBadge">—</span>
          </div>
          <div id="packagesChartContainer"></div>
        </div>
      </div>

      <!-- 6. Photographers Card & Chart -->
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:5px 5px 0 #c9def6;">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">06 · STUDIO TEAM</div>
              <h5 class="h4 mb-0 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">Photographers Activity</h5>
            </div>
            <span class="badge rounded-0 fs-6 px-3 py-2" style="background-color:#583522;" id="staffCountBadge">—</span>
          </div>
          <div id="photographersChartContainer"></div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#f0e5d7; border-color:#583522; box-shadow:5px 5px 0 #583522;">
          <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">07 · PAYMENTS</div>
          <h5 class="h4 mb-4 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">Payment summary</h5>
          <div class="row g-3 text-center">
            <div class="col-6"><div class="p-3 bg-white border"><div class="h3 fw-bold mb-0" id="paymentRevenue">—</div><div class="small text-secondary">Paid revenue (SAR)</div></div></div>
            <div class="col-6"><div class="p-3 bg-white border"><div class="h3 fw-bold mb-0" id="paymentCount">—</div><div class="small text-secondary">Transactions</div></div></div>
            <div class="col-6"><div class="p-3 bg-white border"><div class="h3 fw-bold mb-0 text-success" id="paidPaymentCount">—</div><div class="small text-secondary">Paid</div></div></div>
            <div class="col-6"><div class="p-3 bg-white border"><div class="h3 fw-bold mb-0 text-warning" id="unpaidPaymentCount">—</div><div class="small text-secondary">Unpaid</div></div></div>
          </div>
        </div>
      </div>

    </div>
  </main>

  <!-- Centered Powder Blue Footer -->
  <footer class="border-top border-2 px-4 py-4 text-center" style="background-color:#c9def6; border-color:#583522 !important;">
    <div style="font-family:'Playfair Display',serif; font-style:italic; font-size:26px; color:#583522; line-height:1;">Atelier Frame</div>
    <div class="fw-bold text-uppercase mt-1" style="font-size:9px; letter-spacing:3px; color:#463a35;">PHOTOGRAPHY STUDIO</div>
    <div class="mt-3 mb-1" style="font-size:13px; color:#34241e;">A little bit of magic in every frame.</div>
    <div class="small" style="color:#6e5b4f;">Payments &amp; Dashboard Service</div>
  </footer>

<script>
  function renderDashboard(data) {
    document.getElementById('dataSourceBadge').textContent = 'LIVE DATA';
    document.getElementById('dashboardError').hidden = true;
    document.getElementById('statTotal').textContent = data.booking_summary.total;
    document.getElementById('statPending').textContent = data.booking_summary.pending;
    document.getElementById('statCompleted').textContent = data.booking_summary.completed;

    const times = document.getElementById('requestedTimesList');
    times.replaceChildren();
    (data.requested_times || []).forEach(item => {
      const row = document.createElement('li');
      row.className = 'list-group-item px-0 py-3 d-flex justify-content-between align-items-center bg-transparent';
      const label = document.createElement('span');
      label.className = 'fw-semibold';
      label.textContent = item.slot;
      const count = document.createElement('span');
      count.className = 'badge rounded-pill px-3 py-2';
      count.style.backgroundColor = '#583522';
      count.textContent = `${item.count} bookings`;
      row.append(label, count);
      times.append(row);
    });

    const photographer = data.top_photographer;
    document.getElementById('topPhName').textContent = photographer?.name || 'No bookings';
    document.getElementById('topPhRating').textContent = photographer?.rating == null ? '—' : `${Number(photographer.rating).toFixed(1)} ★`;
    document.getElementById('topPhCount').textContent = photographer ? `${photographer.sessions} bookings` : '—';

    const packageRow = data.popular_package;
    document.getElementById('topPkgName').textContent = packageRow?.name || 'No bookings';
    document.getElementById('topPkgPrice').textContent = packageRow?.price == null ? '—' : `${Number(packageRow.price).toFixed(2)} SAR`;
    document.getElementById('topPkgCount').textContent = packageRow ? `${packageRow.count} orders` : '—';
    document.getElementById('activePkgBadge').textContent = `${data.active_packages} Active`;
    document.getElementById('staffCountBadge').textContent = `${data.staff_count} Staff`;
    renderBars('packagesChartContainer', data.packages || [], 'count', 'bookings', '#583522');
    renderBars('photographersChartContainer', data.photographers || [], 'sessions', 'sessions', '#8c5c43');
    document.getElementById('paymentRevenue').textContent = Number(data.payment_summary.total_revenue).toFixed(2);
    document.getElementById('paymentCount').textContent = data.payment_summary.total_transactions;
    document.getElementById('paidPaymentCount').textContent = data.payment_summary.paid_transactions;
    document.getElementById('unpaidPaymentCount').textContent = data.payment_summary.unpaid_transactions;
  }

  function renderBars(targetId, rows, countKey, label, color) {
    const target = document.getElementById(targetId);
    target.replaceChildren();
    rows.forEach(item => {
      const line = document.createElement('div');
      line.className = 'mb-3';
      const labels = document.createElement('div');
      labels.className = 'd-flex justify-content-between small fw-semibold mb-1';
      const name = document.createElement('span');
      name.textContent = item.name;
      const count = document.createElement('span');
      count.textContent = `${item[countKey]} ${label}`;
      labels.append(name, count);
      const track = document.createElement('div');
      track.className = 'progress rounded-0';
      track.style.height = '10px';
      track.style.backgroundColor = '#f0e5d7';
      const bar = document.createElement('div');
      bar.className = 'progress-bar';
      bar.style.width = `${Math.max(0, Math.min(100, Number(item.percent) || 0))}%`;
      bar.style.backgroundColor = color;
      track.append(bar);
      line.append(labels, track);
      target.append(line);
    });
  }

  async function loadDashboard() {
    const badge = document.getElementById('dataSourceBadge');
    try {
      const res = await fetch('/dashboard/data', { headers: { 'Accept': 'application/json' } });
      const liveData = await res.json().catch(() => ({}));
      if (!res.ok) {
        throw new Error(liveData.message || `Dashboard data unavailable (${res.status}).`);
      }
      renderDashboard(liveData);
    } catch (error) {
      badge.textContent = 'UNAVAILABLE';
      const alert = document.getElementById('dashboardError');
      alert.textContent = error.message || 'Dashboard data is currently unavailable. Please retry.';
      alert.hidden = false;
    }
  }

  loadDashboard();
</script>
</body>
</html>
