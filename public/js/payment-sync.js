(() => {
  const button = document.getElementById('simulatePayment');
  if (!button) return;

  let user = null;
  for (const key of ['petcareMockupCurrentUser', 'petcareCurrentUser', 'user']) {
    try {
      user = JSON.parse(localStorage.getItem(key) || 'null');
      if (user?.email) break;
    } catch (_) {}
  }

  const token = localStorage.getItem('token');
  const suffix = String(user?.id || user?.email || '').toLowerCase().replace(/[^a-z0-9_-]/g, '_');
  const pendingKey = `petcarePendingBooking_${suffix}`;
  let booking = null;
  try { booking = JSON.parse(localStorage.getItem(pendingKey) || 'null'); } catch (_) {}

  // Keep the old browser-only demo handler for legacy local bookings.
  if (!token || !booking?.id || !/^\d+$/.test(String(booking.id))) return;

  button.onclick = null;
  button.addEventListener('click', async () => {
    button.disabled = true;
    try {
      const response = await fetch(`/api/bookings/${encodeURIComponent(booking.id)}/simulate-payment`, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'Authorization': `Bearer ${token}` }
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(result.message || 'Pembayaran demo gagal dicatat.');

      booking.paymentStatus = result.data?.status || 'Paid (Demo)';
      booking.paymentMethod = result.data?.method || 'QR Demo';
      booking.paymentProvider = 'PetCare Simulation';
      booking.status = 'Upcoming';
      booking.paidAt = result.data?.paid_at || new Date().toISOString();

      const listKey = `petcareBookings_${suffix}`;
      let list = [];
      try { list = JSON.parse(localStorage.getItem(listKey) || '[]'); } catch (_) {}
      if (!Array.isArray(list)) list = [];
      const index = list.findIndex(item => String(item.id) === String(booking.id));
      if (index >= 0) list[index] = booking;
      else list.unshift(booking);
      localStorage.setItem(listKey, JSON.stringify(list));
      localStorage.removeItem(pendingKey);

      document.getElementById('statusBox')?.classList.add('paid');
      document.getElementById('statusTitle').textContent = 'Payment Demo Berhasil';
      document.getElementById('statusText').textContent = 'Pembayaran demo dan booking sudah tersimpan di database.';
      button.hidden = true;
      document.getElementById('successBox').hidden = false;
    } catch (error) {
      alert(error.message || 'Pembayaran gagal dicatat. Coba lagi.');
      button.disabled = false;
    }
  });
})();
