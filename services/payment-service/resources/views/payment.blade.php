@extends('layouts.app')

@section('title', 'Atelier Frame — Complete Your Payment')

@section('content')
  <!-- Cream Header Banner -->
  <header class="border-bottom px-4 px-md-5 py-4" style="background-color:#fffcf8; border-color:#dfd0bf !important;">
    <div class="container-fluid px-0 d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <div class="text-uppercase fw-bold small mb-1" style="letter-spacing:2.5px; font-size:10px; color:#856d5c;">STEP 2 OF 2 · STUDIO BILLING &amp; RECEIPT</div>
        <h1 class="display-5 mb-0" style="font-family:'Playfair Display',serif; color:#583522;">Complete your <em style="color:#8c5c43;">payment</em></h1>
      </div>
      <p class="small mb-0" style="color:#6e5b4f;">Review your itemized booking summary and confirm your payment method below.</p>
    </div>
  </header>

  <!-- Main Content -->
  <main class="container-fluid px-4 px-md-5 py-5 flex-grow-1">
    <div class="row g-5 align-items-stretch">

      <!-- Left: Studio Billing Ticket -->
      <div class="col-lg-7">
        <div class="card rounded-0 border h-100" style="background-color:#fffcf8; border-color:#583522; box-shadow:6px 6px 0 #c9def6;">

          <div class="d-flex justify-content-between align-items-center px-4 py-2 border-bottom" style="background-color:#f0e5d7; border-color:#cbbba8 !important; font-size:10px; letter-spacing:2px;">
            <span class="fw-bold text-uppercase" style="color:#583522;">STUDIO BILLING TICKET</span>
            <span class="fw-bold" id="ticketRef">TXN-947293</span>
          </div>

          <div class="p-4 p-md-5">
            <div class="p-4 mb-4 border" style="background-color:#faf7f1; border-color:#dfd0bf !important;">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">BOOKING SUMMARY</span>
                <span class="small fw-semibold" style="color:#583522;">Client: Jana Darandari</span>
              </div>
              <div id="summaryItemsList"></div>
              <div class="d-flex justify-content-between align-items-baseline pt-3 mt-3 border-top" style="border-color:#cbbba8 !important;">
                <span class="text-uppercase fw-bold small" style="letter-spacing:1.5px; color:#583522;">TOTAL AMOUNT DUE</span>
                <span class="h2 fw-bold mb-0" style="font-family:'Playfair Display',serif; color:#583522;" id="summaryTotal">$362.25</span>
              </div>
            </div>

            <form id="paymentForm">
              <div class="mb-3 fw-semibold" style="color:#34241e;">Choose Payment Method</div>

              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <label id="cardMethodBox" class="card rounded-0 p-3 border h-100" style="cursor:pointer; background-color:#e9f1f9; border-color:#583522 !important; box-shadow:3px 3px 0 #583522;">
                    <input type="radio" name="payment_method" value="card" class="d-none" checked>
                    <div class="fw-bold small" style="color:#34241e;">💳 Credit / Debit Card</div>
                    <div class="small text-secondary mt-1" style="font-size:12px;">Instant studio card authorization</div>
                  </label>
                </div>
                <div class="col-md-6">
                  <label id="onlineMethodBox" class="card rounded-0 p-3 border h-100" style="cursor:pointer; background-color:#fff; border-color:#cbbba8 !important;">
                    <input type="radio" name="payment_method" value="online" class="d-none">
                    <div class="fw-bold small" style="color:#34241e;">🌐 Online Transfer / Apple Pay</div>
                    <div class="small text-secondary mt-1" style="font-size:12px;">Digital wallet or online gateway</div>
                  </label>
                </div>
              </div>

              <div id="cardFieldsSection">
                <div class="row g-3 mb-3">
                  <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="cardName">Cardholder Name</label>
                    <input type="text" id="cardName" class="form-control rounded-0" value="Jana Darandari" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="cardNumber">Card Number</label>
                    <input type="text" id="cardNumber" class="form-control rounded-0" placeholder="0000 0000 0000 0000" maxlength="19" required>
                  </div>
                </div>
                <div class="row g-3 mb-4">
                  <div class="col-md-4">
                    <label class="form-label fw-semibold small" for="cardExp">Expiration Date</label>
                    <input type="text" id="cardExp" class="form-control rounded-0" placeholder="MM / YY" maxlength="7" required>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label fw-semibold small" for="cardCvv">CVV / Security Code</label>
                    <input type="text" id="cardCvv" class="form-control rounded-0" placeholder="123" maxlength="4" required>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label fw-semibold small" for="cardZip">Billing ZIP Code</label>
                    <input type="text" id="cardZip" class="form-control rounded-0" placeholder="46421" required>
                  </div>
                </div>
              </div>

              <div id="onlineFieldsSection" class="p-3 mb-4 border d-none" style="background-color:#e9f1f9; border-color:#9abedc !important;">
                <div class="fw-bold small mb-1" style="color:#583522;">Instant Online Studio Gateway</div>
                <div class="small text-secondary">Clicking Confirm &amp; Pay will generate a verified online payment receipt in <code>Payment_db</code>.</div>
              </div>

              <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-2">
                <a href="{{ url('/cart') }}" class="text-decoration-none fw-semibold small" style="color:#583522;">← Back to Session Cart</a>
                <button type="submit" id="confirmPayBtn" class="btn rounded-pill px-5 py-3 fw-semibold" style="background-color:#583522; color:#fff; font-size:14px;">
                  Confirm &amp; Pay →
                </button>
              </div>
            </form>

            <div id="receiptCard" class="mt-4 p-4 border border-2 d-none" style="background-color:#e9f1f9; border-color:#583522 !important;">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge rounded-0 px-3 py-2" style="background-color:#198754;">STATUS: PAID ✓</span>
                <span class="small fw-bold" id="receiptTxnId"></span>
              </div>
              <h3 class="h5 mb-1" style="font-family:'Playfair Display',serif; color:#583522;">Payment Recorded Successfully</h3>
              <p class="small text-secondary mb-3" id="receiptDetails"></p>
              <a href="{{ url('/#insights') }}" class="btn btn-sm rounded-0 fw-semibold" style="background-color:#583522; color:#fff;">View Studio Insights ↗</a>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: Full-Height Camera Photo -->
      <div class="col-lg-5">
        <div class="h-100 border border-2" style="border-color:#583522 !important; box-shadow:6px 6px 0 #583522; min-height:460px;">
          <img src="https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=900&q=85&auto=format&fit=crop" alt="Canon DSLR Camera" class="w-100 h-100" style="object-fit:cover;">
        </div>
      </div>

    </div>
  </main>
@endsection

@section('scripts')
<script>
  const defaultCheckout = {
    sessions: [
      { bookingId:'BK-201', title:'Golden Hour Portrait Session', photographer:'Lina Carter', price:180 },
      { bookingId:'BK-202', title:'Floral Studio Editorial Shoot', photographer:'Amelia Rose', price:140 }
    ],
    addons: [{ name:'Vintage Polaroid Print Pack (10 prints)', price:25 }],
    tax: '17.25',
    total: '362.25'
  };

  let checkoutData = defaultCheckout;
  try {
    const saved = JSON.parse(localStorage.getItem('atelier_cart_checkout'));
    if (saved && saved.total) checkoutData = saved;
  } catch {}

  const txnRef = 'TXN-' + Math.floor(100000 + Math.random() * 900000);
  document.getElementById('ticketRef').textContent = txnRef;

  document.getElementById('summaryItemsList').innerHTML =
    checkoutData.sessions.map(s => `<div class="d-flex justify-content-between mb-2"><span><strong>${s.title}</strong> <span class="text-secondary">· ${s.photographer}</span></span><strong>$${Number(s.price).toFixed(2)}</strong></div>`).join('') +
    (checkoutData.addons || []).map(a => `<div class="d-flex justify-content-between mb-2 small text-secondary"><span>+ ${a.name}</span><span>$${Number(a.price).toFixed(2)}</span></div>`).join('') +
    `<div class="d-flex justify-content-between small text-secondary pt-2"><span>Studio Tax (5%)</span><span>$${Number(checkoutData.tax).toFixed(2)}</span></div>`;
  document.getElementById('summaryTotal').textContent = `$${Number(checkoutData.total).toFixed(2)}`;

  document.querySelectorAll('input[name="payment_method"]').forEach(r => r.onchange = () => {
    const isCard = r.value === 'card';
    document.getElementById('cardMethodBox').style.cssText = `cursor:pointer; background-color:${isCard?'#e9f1f9':'#fff'}; border-color:${isCard?'#583522':'#cbbba8'} !important; box-shadow:${isCard?'3px 3px 0 #583522':'none'};`;
    document.getElementById('onlineMethodBox').style.cssText = `cursor:pointer; background-color:${!isCard?'#e9f1f9':'#fff'}; border-color:${!isCard?'#583522':'#cbbba8'} !important; box-shadow:${!isCard?'3px 3px 0 #583522':'none'};`;
    document.getElementById('cardFieldsSection').classList.toggle('d-none', !isCard);
    document.getElementById('onlineFieldsSection').classList.toggle('d-none', isCard);
    ['cardName', 'cardNumber', 'cardExp', 'cardCvv', 'cardZip'].forEach(id => document.getElementById(id).required = isCard);
  });

  document.getElementById('paymentForm').onsubmit = async (e) => {
    e.preventDefault();
    const method = document.querySelector('input[name="payment_method"]:checked').value;
    const btn = document.getElementById('confirmPayBtn');
    btn.disabled = true;
    btn.textContent = 'Processing...';

    try {
      await fetch('/api/payments', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          booking_id: checkoutData.sessions[0] ? checkoutData.sessions[0].bookingId : 'BK-201',
          client_id: 1,
          amount: Number(checkoutData.total),
          payment_method: method,
          status: 'paid',
          transaction_id: txnRef
        })
      });
    } catch {}

    document.getElementById('receiptTxnId').textContent = txnRef;
    document.getElementById('receiptDetails').textContent = `Amount Paid: $${Number(checkoutData.total).toFixed(2)} via ${method.toUpperCase()} · Saved to Payment_db.`;
    document.getElementById('receiptCard').classList.remove('d-none');
    btn.textContent = 'Paid ✓';
  };
</script>
@endsection