<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PetCare | Booking</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/component.css') }}">
  <link rel="stylesheet" href="{{ asset('css/my-booking.css') }}?v={{ filemtime(public_path('css/my-booking.css')) }}">
</head>
<body>
  <main class="shell booking-shell">
    <header class="topline booking-topline">
      <h1>Booking</h1>
    </header>

    <div class="booking-tabs" role="tablist" aria-label="Booking pages">
      <button class="main-tab selected" type="button" data-page="bookingForm" role="tab">Book a Service</button>
      <button class="main-tab" type="button" data-page="bookings" role="tab">My Bookings</button>
    </div>

    <!-- BOOKING FORM -->
    <section id="bookingFormPage">
<div class="card booking-form-card">
        <p class="eyebrow">BOOK A SERVICE</p>
        <h2>Book a Service</h2>
        <p class="muted">Choose your pet, service, and schedule. PetCare will automatically assign an available sitter.</p>

        <form id="bookingForm">
          <label for="petName">Choose My Pet</label>
          <select id="petName" name="petName" required></select><div id="selectedPetPreview" class="selected-pet-preview" hidden></div>
          <p class="field-help" id="petPickerHelp">Choose one of your pets saved in My Pets.</p>

          <div class="pet-details-block">
            <div class="section-heading"><span class="section-step">01</span><div><h3>Pet Details</h3><p>Required information for safe, prepared care.</p></div></div>
            <div class="booking-fields-grid">
              <div class="booking-field"><label for="bookingPetType">Pet Type <span class="required-mark">*</span></label><select id="bookingPetType" name="bookingPetType" required><option value="">Select pet type</option><option>Dog</option><option>Cat</option><option>Bird</option><option>Rabbit</option><option>Other</option></select></div>
              <div class="booking-field"><label for="bookingPetAge">Age <span class="required-mark">*</span></label><input id="bookingPetAge" name="bookingPetAge" required maxlength="30" placeholder="e.g. 2 years"></div>
              <div class="booking-field"><label for="bookingPetBreed">Breed <span class="required-mark">*</span></label><input id="bookingPetBreed" name="bookingPetBreed" required maxlength="50" placeholder="e.g. Golden Retriever"></div>
              <div class="booking-field"><label for="bookingPetWeight">Weight (kg) <span class="required-mark">*</span></label><input id="bookingPetWeight" name="bookingPetWeight" required type="number" min="0.1" max="200" step="0.1" placeholder="e.g. 8.5"></div>
            </div>
            <div class="booking-field"><label for="bookingPetHealth">Health, allergies & medication</label><textarea id="bookingPetHealth" name="bookingPetHealth" rows="2" maxlength="500" placeholder="Mention allergies, medical needs, or medication. Write 'None' if not applicable."></textarea></div>
            <div class="booking-field"><label for="bookingPetBehavior">Behavior & care routine</label><textarea id="bookingPetBehavior" name="bookingPetBehavior" rows="2" maxlength="500" placeholder="Temperament, feeding schedule, triggers, or special instructions."></textarea></div>
          </div>

          <label for="serviceType">Service</label>
          <select id="serviceType" name="serviceType" required>
            <option value="Drop-in Visit">Drop-in Visit</option>
            <option value="Pet Care House">Pet Care House · Day &amp; Overnight</option>
          </select>
          <p class="field-help" id="serviceHelp">Drop-in Visit: 1–5 hours at your home, between 07:00 and 19:00.</p>

          <label for="bookingDate">Check-in / Visit Date</label>
          <input id="bookingDate" name="bookingDate" type="date" required>

          <div id="checkoutDateGroup" hidden>
            <label for="bookingEndDate">Check-out Date</label>
            <input id="bookingEndDate" name="bookingEndDate" type="date">
          </div>

          <label for="bookingTime">Check-in / Start Time</label>
          <select id="bookingTime" name="bookingTime" required></select>
          <div id="checkoutTimeGroup" hidden>
            <label for="bookingEndTime">Check-out Time</label>
            <select id="bookingEndTime" name="bookingEndTime"></select>
          </div>
          <p class="field-help" id="timeHelp">Operating hours: 07:00–19:00. Book at least 2 hours in advance.</p>

          <div id="durationGroup">
            <label for="bookingDuration">Duration</label>
            <select id="bookingDuration" name="bookingDuration" required></select>
          </div>
          <div class="price-preview"><span id="durationSummary">Duration: 1 hour</span><strong id="bookingPricePreview">Rp75.000</strong><small id="endTimePreview">Ends at 08:00</small></div>

          <label for="bookingNote">Notes (optional)</label>
          <textarea id="bookingNote" name="bookingNote" rows="3" placeholder="Tell the sitter anything important about your pet"></textarea>

          <button class="primary-button" type="submit">Confirm Booking</button>
        </form>
      </div>
    </section>

    <!-- MY BOOKINGS -->
    <section id="bookingsPage" hidden>
      <div class="status-tabs" role="tablist" aria-label="Filter bookings">
        <button class="status-tab" type="button" data-status="Active" role="tab">Active</button>
        <button class="status-tab selected" type="button" data-status="Upcoming" role="tab" aria-selected="true">Upcoming</button>
        <button class="status-tab" type="button" data-status="Refund" role="tab">Refund</button>
        <button class="status-tab" type="button" data-status="Completed" role="tab">History</button>
      </div>
      <div id="bookingList" class="booking-list" aria-live="polite"></div>

      <div id="bookingDetailPanel" class="card detail-panel" hidden>
        <div class="detail-header">
          <h2>Booking Details</h2>
          <button id="closeDetails" class="close-button" type="button" aria-label="Close details">×</button>
        </div>
        <div id="bookingDetailContent"></div>
        <section id="refundSection" class="refund-section" hidden>
          <div class="refund-heading"><span class="refund-icon">↩</span><div><h3>Refund Request</h3><p>Submit at least 1 hour before the service starts. The request is saved to your account and reviewed by Admin. Refund transfers are simulated and are not sent to a bank or e-wallet.</p></div></div>
          <button id="refundToggle" class="refund-toggle" type="button" aria-expanded="false"><span><strong>Request a refund</strong><small>Open the refund form</small></span><span class="refund-toggle-arrow">⌄</span></button>
          <form id="refundForm" class="refund-form" hidden>
            <div class="booking-field"><label for="refundReason">Reason for refund <span class="required-mark">*</span></label><select id="refundReason" name="refundReason" required><option value="">Select a reason</option><option>Change of plans</option><option>Incorrect booking details</option><option>Pet health or emergency</option><option>Service no longer needed</option><option>Other</option></select></div>
            <div class="booking-field"><label for="refundExplanation">Additional details <span class="required-mark">*</span></label><textarea id="refundExplanation" name="refundExplanation" rows="3" required maxlength="700" placeholder="Please explain why you need a refund."></textarea></div>
            <div class="booking-field"><label for="refundProof">Payment screenshot <span class="required-mark">*</span></label><input id="refundProof" name="refundProof" type="file" accept="image/*" required><small class="field-help">Upload a screenshot of your payment confirmation (image, max 2 MB).</small></div>
            <div class="refund-bank-grid">
              <div class="booking-field"><label for="refundBank">Bank / e-wallet <span class="required-mark">*</span></label><input id="refundBank" name="refundBank" required maxlength="60" placeholder="e.g. BCA, BRI, DANA"></div>
              <div class="booking-field"><label for="refundAccountName">Account holder <span class="required-mark">*</span></label><input id="refundAccountName" name="refundAccountName" required maxlength="80" placeholder="Name on account"></div>
            </div>
            <div class="booking-field"><label for="refundAccountNumber">Account number <span class="required-mark">*</span></label><input id="refundAccountNumber" name="refundAccountNumber" required inputmode="numeric" maxlength="40" placeholder="Bank or e-wallet account number"></div>
            <p class="refund-notice">Demo flow: Submitted → Admin Review → Approved/Rejected. The 1×24-hour estimate starts after admin approval. This demo does not send bank or e-wallet transfers.</p>
            <button class="primary-button" type="submit">Submit Refund Request</button>
          </form>
          <div id="refundSubmittedNotice" class="refund-submitted" hidden></div>
        </section>
        <button id="backToBookings" class="secondary-button" type="button">Back to My Bookings</button>
      </div>
    </section>
  </main>

  <nav class="bottom-nav">
    <a href="{{ url('/home') }}"><span class="navicon">⌂</span>Home</a>
    <a class="active" href="{{ url('/my-booking#bookings') }}"><span class="navicon">▣</span>Booking</a>
    <a href="{{ url('/pets') }}"><span class="navicon">🐾</span>My Pets</a>
    <a href="{{ url('/messages') }}"><span class="navicon">✉</span>Message</a>
    <a href="{{ url('/my-profile') }}"><span class="navicon">♙</span>Profile</a>
  </nav>

<script>
(() => {
  const sitters = [];

  const $ = id => document.getElementById(id);
  let selectedSitter = null;
  let activeFilter = "All";
  let currentStatus = "Upcoming";
  let serviceCatalog = [];
  // Laravel login stores the authenticated user under `user`; older mockup pages
  // use the PetCare-specific keys. Accept all supported keys so this page does
  // not send a successfully logged-in owner back to the login screen.
  const currentUser = (() => {
    for (const key of ["petcareMockupCurrentUser", "petcareCurrentUser", "user"]) {
      try {
        const user = JSON.parse(localStorage.getItem(key) || "null");
        if (user && user.email) return user;
      } catch (_) {}
    }
    return null;
  })();
  if (!currentUser || !currentUser.email) { window.location.replace(@json(url('/login'))); return; }
  const sessionRole = localStorage.getItem('role') || currentUser.role;
  if (sessionRole === 'admin') { window.location.replace(@json(url('/admin/dashboard'))); return; }
  if (sessionRole === 'pet_sitter') { window.location.replace(@json(url('/sitter/dashboard'))); return; }
  if (sessionRole && sessionRole !== 'pet_owner' && sessionRole !== 'owner') { window.location.replace(@json(url('/login'))); return; }
  const userSuffix = String(currentUser.id || currentUser.email).toLowerCase().replace(/[^a-z0-9_-]/g, "_");
  const BOOKINGS_KEY = `petcareBookings_${userSuffix}`;
  const PENDING_KEY = `petcarePendingBooking_${userSuffix}`;
  let bookings = [];
  try { bookings = JSON.parse(localStorage.getItem(BOOKINGS_KEY) || "[]"); if (!Array.isArray(bookings)) bookings = []; } catch (_) { bookings = []; }
  const legacySitterMap = {"Olivia Bennett":"s4","Ethan Wilson":"s1","Sophia Carter":"s5","Noah Anderson":"s2","Ava Mitchell":"s6"};
  let migratedSitter = false;
  bookings.forEach(b => { if (legacySitterMap[b.sitterName]) { const newId=legacySitterMap[b.sitterName], sitter=sitters.find(x=>x.id===newId); if(sitter){b.sitterId=sitter.id;b.sitterName=sitter.name;migratedSitter=true;} } });
  function saveBookings() { try { localStorage.setItem(BOOKINGS_KEY, JSON.stringify(bookings)); } catch (_) {} }
  if (migratedSitter) saveBookings();

  function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, c => ({
      "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
    })[c]);
  }

  function todayISO() {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,"0")}-${String(d.getDate()).padStart(2,"0")}`;
  }

  function isHouseService(service) {
    return String(service || '').toLowerCase().includes('pet care house');
  }

  function configuredServicePrice(service, fallback) {
    const configured = serviceCatalog.find(item => item.name === service);
    return Number(configured?.price) || Number(fallback) || 0;
  }

  function statusOf(booking) {
    if (booking.paymentStatus === "Menunggu Pembayaran") {
      if (Number(booking.paymentExpiresAt || 0) <= Date.now()) { booking.paymentStatus="Expired"; booking.status="Expired"; saveBookings(); return "Expired"; }
      return "Menunggu Pembayaran";
    }
    if (booking.status === "Expired") return "Expired";
    if (booking.status === "Cancelled") return "Cancelled";
    if (booking.refundRequest && ["Refund In Progress","Refund Approved","Refund Returned"].includes(booking.refundRequest.status)) return booking.refundRequest.status === "Refund Returned" ? "Cancelled" : "Refund In Progress";
    if (["Completed", "Complete"].includes(String(booking.status || ""))) return "Completed";
    const start = new Date(`${booking.date}T${booking.time || "00:00"}:00`);
    const end = new Date(`${booking.endDate || booking.date}T${booking.endTime || booking.time || "23:59"}:00`);
    const now = new Date();
    if (!Number.isNaN(end.getTime()) && now >= end) {
      if (booking.status !== "Completed") { booking.status = "Completed"; booking.completedAt = booking.completedAt || end.toISOString(); saveBookings(); }
      return "Completed";
    }
    if (!Number.isNaN(start.getTime()) && now >= start) {
      if (booking.status !== "Active") { booking.status = "Active"; saveBookings(); }
      return "Active";
    }
    return "Upcoming";
  }

  function formatDate(value) {
    if (!value) return "—";
    return new Date(value + "T00:00:00").toLocaleDateString("en-US", {
      month: "short", day: "numeric", year: "numeric"
    });
  }

  function formatTime(value) {
    if (!value) return "—";
    const [h, m] = value.split(":").map(Number);
    const d = new Date();
    d.setHours(h, m, 0, 0);
    return d.toLocaleTimeString("en-US", { hour: "numeric", minute: "2-digit" });
  }

  function showPage(page) {
    $("bookingFormPage").hidden = page !== "bookingForm";
    $("bookingsPage").hidden = page !== "bookings";
    document.querySelectorAll(".main-tab").forEach(tab => {
      const selected = tab.dataset.page === page || (["payment"].includes(page) && tab.dataset.page === "bookingForm");
      tab.classList.toggle("selected", selected);
      tab.setAttribute("aria-selected", String(selected));
    });
    if (page === "bookings") renderBookings();
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  function findAvailableSitter(service, date, startTime, endDate, endTime) {
    const candidates = sitters;
    const isHouse = String(service || "").toLowerCase().includes("pet care house");
    const requestedStart = new Date(`${date}T${startTime}:00`).getTime();
    const requestedEnd = new Date(`${endDate}T${endTime}:00`).getTime();
    const overlappingBookings = sitter => bookings.filter(b => {
      if (b.sitterId !== sitter.id || ["Cancelled","Expired","Refund Returned"].includes(b.status) || b.paymentStatus === "Expired") return false;
      const existingStart = new Date(`${b.date}T${b.time || "07:00"}:00`).getTime();
      const existingEnd = new Date(`${b.endDate || b.date}T${b.endTime || "19:00"}:00`).getTime();
      return requestedStart < existingEnd && requestedEnd > existingStart;
    });
    return candidates.find(sitter => {
      if (sitter.availability === "Unavailable") return false;
      const conflicts = overlappingBookings(sitter);
      // Pet Care House can host multiple pets with one sitter. The API checks
      // the shared house capacity; the browser only avoids mixing in-home visits.
      return isHouse ? conflicts.every(b => String(b.service || "").toLowerCase().includes("pet care house")) : conflicts.length === 0;
    }) || null;
  }

  function resolveBookingPetPhoto(booking) {
    if (booking && booking.petPhoto) return booking.petPhoto;
    // Older bookings may not have stored the photo snapshot. Recover it from My Pets.
    const petList = typeof getPets === "function" ? getPets() : [];
    const pet = petList.find(item => String(item.id) === String(booking && booking.petId))
      || petList.find(item => String(item.name || "").trim().toLowerCase() === String(booking && booking.pet || "").trim().toLowerCase());
    return pet && pet.photo ? pet.photo : "";
  }

  function imageUrl(value) {
    const path = String(value || '').trim();
    if (!path) return '';
    if (/^(https?:|data:|blob:)/i.test(path) || path.startsWith('../') || path.startsWith('/')) return path;
    if (path.startsWith('assets/')) return `/${path}`;
    return `/${path.startsWith('storage/') ? path : `storage/${path}`}`;
  }

  function renderBookings() {
    $("bookingDetailPanel").hidden = true;
    $("bookingList").hidden = false;

    const refundStatuses = ["Refund In Progress", "Refund Approved"];
    const filtered = bookings.filter(b => currentStatus === "Upcoming"
      ? ["Upcoming", "Menunggu Pembayaran"].includes(statusOf(b))
      : currentStatus === "Refund" ? refundStatuses.includes(statusOf(b))
      : currentStatus === "Completed" ? ["Completed", "Cancelled", "Expired"].includes(statusOf(b))
      : statusOf(b) === currentStatus);
    if (!filtered.length) {
      $("bookingList").innerHTML = `
        <div class="empty-state">
          <div class="empty-icon">🐾</div>
          <h3>No ${escapeHTML(currentStatus)} Bookings</h3>
          <p>Your bookings in this category will appear here.</p>
          <button class="primary-button" id="findSitterFromEmpty" type="button">Book a Service</button>
        </div>`;
      $("findSitterFromEmpty").addEventListener("click", () => showPage("bookingForm"));
      return;
    }

    $("bookingList").innerHTML = filtered.map(b => `
      <article class="booking-card">
        <div class="pet-photo ${b.petType === "Cat" ? "cat" : b.petType === "Dog" ? "dog" : b.petType === "Bird" ? "bird" : "other"}">${resolveBookingPetPhoto(b) ? `<img src="${escapeHTML(imageUrl(resolveBookingPetPhoto(b)))}" alt="${escapeHTML(b.pet)}" onerror="this.replaceWith(document.createTextNode('🐾'))">` : (b.petType === "Cat" ? "🐱" : b.petType === "Dog" ? "🐶" : b.petType === "Bird" ? "🐦" : "🐾")}</div>
        <div class="booking-info">
          <span class="status-badge ${statusOf(b).toLowerCase().replace(/\s+/g,"-")}">${statusOf(b)}</span>
          <h2>${escapeHTML(b.pet)}</h2>
          <p class="service">${escapeHTML(b.service)} · ${escapeHTML(b.sitterName || "Pet Sitter")}</p>
          <p class="date">${formatDate(b.date)}</p>
          <p class="time"><span class="time-icon">◷</span> ${formatTime(b.time)} – ${formatTime(b.endTime)} · ${b.duration} ${b.unitType || "hour"}${Number(b.duration) > 1 ? "s" : ""}</p>
          <p class="booking-amount">${formatRupiah(b.amount || 0)}</p>
          ${statusOf(b)==="Menunggu Pembayaran"?`<a class="details-button" href="{{ url('/payment') }}">Lanjutkan Pembayaran →</a>`:''}
          <button class="details-button" type="button" data-booking="${escapeHTML(b.id)}">View Details →</button>
        </div>
      </article>
    `).join("");

    $("bookingList").querySelectorAll("[data-booking]").forEach(button => {
      button.addEventListener("click", () => openBookingDetails(button.dataset.booking));
    });
  }

  let currentBookingDetailId = null;
  function openBookingDetails(id, shouldScroll = true) {
    const b = bookings.find(item => String(item.id) === String(id));
    if (!b) return;
    currentBookingDetailId = b.id;
    $("bookingList").hidden = true;
    $("bookingDetailPanel").hidden = false;
    const sitter = sitters.find(item => item.id === b.sitterId) || sitters.find(item => item.name === b.sitterName);
    const sitterPhoto = sitter ? imageUrl(sitter.photo) : "";
    const bookingPetPhoto = resolveBookingPetPhoto(b);
    const petIcon = b.petType === "Cat" ? "🐱" : b.petType === "Dog" ? "🐶" : b.petType === "Bird" ? "🐦" : b.petType === "Rabbit" ? "🐰" : "🐾";
    const houseBooking = String(b.service).includes("Pet Care House");
    $("bookingDetailContent").innerHTML = `
      <section class="assigned-sitter-card"><div class="assigned-sitter-head"><div class="sitter-photo-frame">${sitterPhoto ? `<img class="assigned-sitter-photo" src="${escapeHTML(sitterPhoto)}" alt="${escapeHTML(b.sitterName || "Pet Sitter")}" data-photo-fallback="${escapeHTML(sitter ? sitter.initials : "PS")}">` : `<span class="assigned-sitter-fallback">${escapeHTML(sitter ? sitter.initials : "PS")}</span>`}</div><div class="assigned-sitter-copy"><small>YOUR ASSIGNED PET SITTER</small><h3>${escapeHTML(b.sitterName || "Pet Sitter")}</h3><p>${escapeHTML(sitter ? sitter.role : "Pet Care Team")}</p></div></div><p class="sitter-bio">${escapeHTML(sitter ? sitter.description : "Your sitter is assigned based on service and schedule availability.")}</p><div class="sitter-actions"><a class="secondary-button sitter-profile-link" href="{{ url('/sitter-details') }}?booking=${encodeURIComponent(b.id)}">View Sitter Profile</a><a class="primary-button sitter-message-link ${statusOf(b) !== "Active" ? "disabled-link" : ""}" href="{{ url('/chat-room') }}?booking=${encodeURIComponent(b.id)}" ${statusOf(b) !== "Active" ? 'aria-disabled="true" tabindex="-1"' : ""}>Message Sitter</a>${houseBooking ? `<a class="secondary-button cctv-link" style="cursor:pointer;color:#2877e8;text-decoration:none" href="{{ url('/cctv') }}?booking=${encodeURIComponent(b.id)}">Open CCTV Simulation</a>` : ""}</div></section>
      <div class="booking-detail-pet-photo${bookingPetPhoto ? "" : " is-fallback"}">${bookingPetPhoto ? `<img src="${escapeHTML(imageUrl(bookingPetPhoto))}" alt="${escapeHTML(b.pet)}" data-photo-fallback="${petIcon}">` : `<span>${petIcon}</span>`}</div>
      <div class="detail-item"><span>Pet Name</span><strong>${escapeHTML(b.pet)}</strong></div>
      <div class="detail-item"><span>Pet Type</span><strong>${escapeHTML(b.petType || "—")}</strong></div>
      <div class="detail-item"><span>Age</span><strong>${escapeHTML(b.petAge || "—")}</strong></div>
      <div class="detail-item"><span>Breed</span><strong>${escapeHTML(b.petBreed || "—")}</strong></div>
      <div class="detail-item"><span>Weight</span><strong>${escapeHTML(b.petWeight ? b.petWeight + " kg" : "—")}</strong></div>
      <div class="detail-item"><span>Health &amp; Allergies</span><strong>${escapeHTML(b.petHealth || "Not provided")}</strong></div>
      <div class="detail-item"><span>Behavior &amp; Routine</span><strong>${escapeHTML(b.petBehavior || "Not provided")}</strong></div>
      <div class="detail-item"><span>Pet Sitter</span><strong>${escapeHTML(b.sitterName || "Pet Sitter")}</strong></div>
      <div class="detail-item"><span>Service</span><strong>${escapeHTML(b.service === "Pet Care House - Day Care" || b.service === "Pet Care House - Overnight" ? "Pet Care House" : b.service)}</strong></div>
      <div class="detail-item"><span>Check-in / Date</span><strong>${formatDate(b.date)}</strong></div>
      ${b.endDate && b.endDate !== b.date ? `<div class="detail-item"><span>Check-out Date</span><strong>${formatDate(b.endDate)}</strong></div>` : ""}
      <div class="detail-item"><span>Time</span><strong>${formatTime(b.time)} – ${formatTime(b.endTime)}</strong></div>
      <div class="detail-item"><span>Duration</span><strong>${b.service === "Pet Care House" ? `${b.dayUnits || b.duration} day${Number(b.dayUnits || b.duration) !== 1 ? "s" : ""} · ${b.nightUnits || 0} night${Number(b.nightUnits || 0) !== 1 ? "s" : ""}` : `${b.duration} ${b.unitType || "hour"}${Number(b.duration) > 1 ? "s" : ""}`}</strong></div>
      ${b.service === "Pet Care House" ? `<div class="detail-item"><span>Rate</span><strong>${formatRupiah(b.dayRate || b.rate)} / day + ${formatRupiah(b.nightRate || (b.rate + 25000))} / night</strong></div>` : ""}
      <div class="detail-item"><span>Total</span><strong>${formatRupiah(b.amount || 0)}</strong></div>
      <div class="detail-item"><span>Status</span><strong>${statusOf(b)}</strong></div>
      <div class="detail-item"><span>Payment</span><strong>${escapeHTML(b.paymentMethod ? `${b.paymentMethod}${b.paymentProvider ? " · " + b.paymentProvider : ""}` : "Not recorded")}</strong></div>
      <div class="detail-item"><span>Payment Status</span><strong>${escapeHTML(b.paymentStatus || "—")}</strong></div>
      ${statusOf(b)==="Menunggu Pembayaran"?`<a class="primary-button" href="{{ url('/payment') }}">Lanjutkan Pembayaran</a>`:''}
      <div class="detail-item"><span>Notes</span><strong>${escapeHTML(b.note || "No additional notes.")}</strong></div>
    `;
    $("bookingDetailContent").querySelectorAll('[data-photo-fallback]').forEach(image => {
      image.addEventListener('error', () => {
        const fallback = image.dataset.photoFallback || '🐾';
        const frame = image.parentElement;
        frame.classList.add('is-fallback');
        image.remove();
        if (frame.classList.contains('sitter-photo-frame')) frame.textContent = fallback;
        else frame.innerHTML = `<span>${escapeHTML(fallback)}</span>`;
      }, { once: true });
    });
    renderRatingSection(b);
    renderRefundSection(b);
    if (shouldScroll) window.scrollTo({ top: 0, behavior: "smooth" });
  }

  function renderRatingSection(b) {
    const old = document.getElementById("ratingSection"); if (old) old.remove();
    if (statusOf(b) !== "Completed") return;
    const completedAt = new Date(b.completedAt || `${b.endDate || b.date}T${b.endTime || b.time || "23:59"}:00`).getTime();
    const inWindow = Date.now() >= completedAt && Date.now() <= completedAt + 24*60*60*1000;
    const section = document.createElement("section"); section.id="ratingSection"; section.className="rating-section";
    if (b.rating) { section.innerHTML=`<h3>Thanks for rating ${escapeHTML(b.sitterName || "your sitter")}!</h3><p>Your rating: <span class="rating-summary-stars" aria-label="${Number(b.rating)} out of 5 stars">${"★".repeat(Number(b.rating))}${"☆".repeat(5-Number(b.rating))}</span></p>${b.review?`<p>${escapeHTML(b.review)}</p>`:""}`; }
    else if (inWindow) { section.innerHTML=`<h3>How was your pet's care?</h3><p>Give a rating within 24 hours after the sitter marks the booking complete. A written review is optional (maximum 500 characters).</p><div class="rating-stars" role="radiogroup" aria-label="Rate sitter">${[1,2,3,4,5].map(n=>`<button type="button" role="radio" aria-checked="false" data-rate="${n}" aria-label="${n} stars">☆</button>`).join("")}</div><textarea id="ratingReview" rows="3" maxlength="500" placeholder="Write a short review (optional)"></textarea><p id="ratingError" role="alert"></p><button class="primary-button" id="submitRating" type="button" disabled>Submit Rating</button>`; let chosen=0; section.querySelectorAll("[data-rate]").forEach(btn=>btn.onclick=()=>{chosen=Number(btn.dataset.rate);section.querySelectorAll("[data-rate]").forEach(x=>{const selected=Number(x.dataset.rate)<=chosen;x.textContent=selected?"★":"☆";x.classList.toggle("is-selected",selected);x.setAttribute("aria-checked",String(Number(x.dataset.rate)===chosen));});section.querySelector("#submitRating").disabled=false;}); section.querySelector("#submitRating").onclick=async()=>{if(!chosen)return;const submit=section.querySelector("#submitRating"),error=section.querySelector("#ratingError");submit.disabled=true;error.textContent="";try{const response=await fetch(`/api/bookings/${encodeURIComponent(b.id)}/rating`,{method:"POST",headers:{...apiHeaders(),"Content-Type":"application/json"},body:JSON.stringify({rating:chosen,review:section.querySelector("#ratingReview").value.trim()})});const result=await response.json().catch(()=>({}));if(!response.ok)throw new Error(result.errors?Object.values(result.errors).flat()[0]:result.message||"Rating gagal disimpan.");b.rating=result.data.rating;b.review=result.data.review;b.ratedAt=result.data.rated_at;saveBookings();renderRatingSection(b);}catch(e){error.textContent=e.message||"Rating gagal disimpan.";submit.disabled=false;}}; }
    else { section.innerHTML="<h3>Rating window closed</h3><p>Ratings can be submitted within 24 hours after a booking is completed.</p>"; }
    $("bookingDetailContent").appendChild(section);
  }

  let refundBookingId = null;
  function refundCutoff(b) { return new Date(`${b.date}T${b.time || "00:00"}:00`).getTime() - 60 * 60 * 1000; }
  function renderRefundSection(b) {
    refundBookingId = b.id;
    const section = $("refundSection"), form = $("refundForm"), notice = $("refundSubmittedNotice");
    const upcoming = statusOf(b) === "Upcoming";
    const paid = /paid/i.test(String(b.paymentStatus || ""));
    const rejected = b.refundRequest?.status === "Refund Rejected";
    const canRequest = upcoming && paid && Date.now() <= refundCutoff(b) && (!b.refundRequest || rejected);
    section.hidden = !(upcoming && paid || b.refundRequest);
    const toggle = $("refundToggle");
    if (toggle) toggle.hidden = !canRequest;
    form.hidden = true;
    if (toggle) toggle.setAttribute("aria-expanded", "false");
    notice.hidden = !b.refundRequest;
    if (b.refundRequest) {
      const refundStatus = b.refundRequest.status || "Refund In Progress";
      const refundMessage = refundStatus === "Refund Returned" ? "The refund has been returned. This booking is now Cancelled." : refundStatus === "Refund Approved" ? "Admin approved your refund. The transfer is being processed; this booking remains on hold." : refundStatus === "Refund Rejected" ? "Admin rejected this refund request. Your booking remains active; you may submit a new request while the refund window is open." : "Your booking is on hold while the admin reviews the refund request. The service will not start while the refund is in progress.";
      notice.innerHTML = `<strong>${escapeHTML(refundStatus === "Refund Returned" ? "Refund Returned · Booking Cancelled" : refundStatus)}</strong><p>${refundMessage}</p>${refundStatus === "Refund Rejected" ? "" : "<p>Refund processing: up to 1×24 hours after admin approval.</p>"}${refundStatus === "Refund In Progress" && Date.now() <= refundCutoff(b) ? `<button type="button" class="secondary-button" id="keepBookingButton">Keep This Booking</button>` : ""}`;
      const keep = document.getElementById("keepBookingButton"); if (keep) keep.onclick = async () => {
        if (Date.now() > refundCutoff(b)) { alert("The booking can no longer be resumed because the refund window has closed."); return; }
        if (!confirm("Cancel the refund request and continue with this booking?")) return;
        try {
          const response = await fetch(`/api/refunds/${encodeURIComponent(b.refundRequest.id)}`, { method: 'DELETE', headers: apiHeaders() });
          const result = await response.json().catch(() => ({}));
          if (!response.ok) throw new Error(result.message || 'Refund request could not be cancelled.');
          await syncBookingsFromDatabase();
          openBookingDetails(b.id);
        } catch (error) { alert(error.message || 'Refund request could not be cancelled.'); }
      };
    } else if (upcoming && paid && Date.now() > refundCutoff(b)) {
      notice.hidden = false;
      notice.innerHTML = `<strong>Refund window closed</strong><p>Refund requests must be submitted at least 1 hour before the service starts.</p>`;
    }
  }
  $("refundToggle").addEventListener("click", () => {
    const form = $("refundForm"), toggle = $("refundToggle");
    const opening = form.hidden;
    form.hidden = !opening;
    toggle.setAttribute("aria-expanded", String(opening));
    toggle.classList.toggle("open", opening);
    toggle.querySelector(".refund-toggle-arrow").textContent = opening ? "⌃" : "⌄";
  });

  $("refundForm").addEventListener("submit", event => {
    event.preventDefault();
    const b = bookings.find(item => String(item.id) === String(refundBookingId));
    if (!b || statusOf(b) !== "Upcoming" || !/paid/i.test(String(b.paymentStatus || "")) || Date.now() > refundCutoff(b)) { alert("Refund requests are only available for paid upcoming bookings, until 1 hour before the service starts."); return; }
    const file = $("refundProof").files && $("refundProof").files[0];
    if (!file || !file.type.startsWith("image/")) { alert("Please upload your payment screenshot."); return; }
    if (file.size > 2 * 1024 * 1024) { alert("Payment screenshot must be 2 MB or smaller."); return; }
    const reader = new FileReader();
    reader.onload = () => {
      const image = new Image();
      image.onload = async () => {
        const maxSide = 1400, scale = Math.min(1, maxSide / Math.max(image.width, image.height));
        const canvas = document.createElement("canvas");
        canvas.width = Math.max(1, Math.round(image.width * scale));
        canvas.height = Math.max(1, Math.round(image.height * scale));
        canvas.getContext("2d").drawImage(image, 0, 0, canvas.width, canvas.height);
        const compressedProof = canvas.toDataURL("image/jpeg", 0.76);
        try {
          const response = await fetch('/api/refunds', {
            method: 'POST',
            headers: { ...apiHeaders(), 'Content-Type': 'application/json' },
            body: JSON.stringify({
              payment_id: b.paymentId,
              reason: $("refundReason").value,
              explanation: $("refundExplanation").value.trim(),
              proof: compressedProof,
              bank: $("refundBank").value.trim(),
              account_name: $("refundAccountName").value.trim(),
              account_number: $("refundAccountNumber").value.trim()
            })
          });
          const result = await response.json().catch(() => ({}));
          if (!response.ok) {
            const firstError = result.errors ? Object.values(result.errors).flat()[0] : null;
            throw new Error(firstError || result.message || 'Refund request could not be submitted.');
          }
          const refund = result.data;
          b.refundRequest = {
            id: refund.id, reason: refund.reason, explanation: refund.explanation,
            proof: refund.proof, bank: refund.bank, accountName: refund.account_name,
            accountNumber: refund.account_number, requestedAt: refund.created_at,
            status: 'Refund In Progress', expectedRefund: 'Within 1×24 hours after admin approval'
          };
          saveBookings();
          currentStatus = 'Refund';
          document.querySelectorAll('.status-tab').forEach(tab => {
            const selected = tab.dataset.status === currentStatus;
            tab.classList.toggle('selected', selected);
            tab.setAttribute('aria-selected', String(selected));
          });
          renderRefundSection(b);
          alert("Refund request submitted. Admin will review it; the request is now listed under Refund.");
        } catch (error) {
          alert(error.message || 'Refund request could not be submitted.');
        }
      };
      image.onerror = () => alert("Could not process the payment screenshot. Please try another image.");
      image.src = String(reader.result || "");
    };
    reader.onerror = () => alert("Could not read the payment screenshot. Please try again.");
    reader.readAsDataURL(file);
  });

  document.querySelectorAll(".main-tab").forEach(tab => {
    tab.addEventListener("click", () => showPage(tab.dataset.page));
  });

  $("closeDetails").addEventListener("click", () => {
    renderBookings();
  });
  $("backToBookings").addEventListener("click", () => {
    renderBookings();
  });

  document.querySelectorAll(".status-tab").forEach(tab => {
    tab.addEventListener("click", () => {
      currentStatus = tab.dataset.status;
      document.querySelectorAll(".status-tab").forEach(item => {
        const selected = item === tab;
        item.classList.toggle("selected", selected);
        item.setAttribute("aria-selected", String(selected));
      });
      renderBookings();
    });
  });

  $("bookingForm").addEventListener("submit", async event => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const petId = String(form.get("petName"));
    const pet = getPets().find(item => String(item.id) === petId);
    const petType = String(form.get("bookingPetType") || "").trim();
    const petAge = String(form.get("bookingPetAge") || "").trim();
    const petBreed = String(form.get("bookingPetBreed") || "").trim();
    const petWeight = String(form.get("bookingPetWeight") || "").trim();
    const petHealth = String(form.get("bookingPetHealth") || "").trim();
    const petBehavior = String(form.get("bookingPetBehavior") || "").trim();
    const service = String(form.get("serviceType"));
    const date = String(form.get("bookingDate"));
    const time = String(form.get("bookingTime"));
    const isHouse = isHouseService(service);
    const isDropIn = !isHouse;
    const endDate = isDropIn ? date : String(form.get("bookingEndDate") || "");
    const endTime = isDropIn ? "" : String(form.get("bookingEndTime") || "");
    let units = 1;
    let duration = 1;
    let finalEndTime = endTime;
    if (!getPets().length) { alert("You must add at least one pet profile before making a booking. Add your pet in My Pets."); window.location.href=@json(url('/pets')); return; }
    if (!pet) { alert("Please choose the pet for this service."); return; }
    if (!petType || !petAge || !petBreed || !petWeight || !petHealth || !petBehavior) { alert("Please complete all required pet details. Enter None if there are no allergies or special care needs."); return; }
    if (date < todayISO()) { alert("Please choose today or a future date."); return; }
    if (!time || timeToMinutes(time) < 420 || timeToMinutes(time) > 1080) {
      alert("Check-in or visit time must be between 07:00 and 18:00."); return;
    }
    const serviceStart = new Date(`${date}T${time}:00`);
    const minimumStart = Date.now() + 2 * 60 * 60 * 1000;
    if (serviceStart.getTime() < minimumStart) { alert("Please book at least 2 hours before the service starts."); return; }
    if (isDropIn) {
      duration = Number(form.get("bookingDuration"));
      units = duration;
      const endMinutes = timeToMinutes(time) + duration * 60;
      if (duration < 1 || duration > 5 || endMinutes > 1140) {
        alert("Drop-in Visit must last 1–5 hours and finish by 19:00."); return;
      }
      finalEndTime = minutesToTime(endMinutes);
    } else {
      if (!endDate || endDate < date || !endTime || timeToMinutes(endTime) < 420 || timeToMinutes(endTime) > 1140) {
        alert("Please choose valid check-in and check-out dates and times between 07:00 and 19:00."); return;
      }
      const start = new Date(`${date}T00:00:00`);
      const end = new Date(`${endDate}T00:00:00`);
      const dateDifference = Math.round((end - start) / 86400000);
      if (isHouse) {
        const checkOut = new Date(`${endDate}T${endTime}:00`);
        if (dateDifference < 0 || checkOut <= serviceStart) { alert("Check-out must be after check-in. For an overnight stay, choose the following date and a morning check-out time."); return; }
        const stayUnits = calculateHouseUnits(date,time,endDate,endTime);
        if (stayUnits.dayUnits + stayUnits.nightUnits < 1) { alert("Please choose a stay that includes at least 4 hours of daytime care or overnight care."); return; }
        units = stayUnits.dayUnits + stayUnits.nightUnits;
      } else {
        units = dateDifference;
        if (units < 1) { alert("Please choose a check-out date after check-in."); return; }
      }
      duration = units;
    }
    // Capacity is checked by the API against shared database bookings. This
    // browser cache only contains local data and can disagree across owners.
    selectedSitter = findAvailableSitter(service, date, time, endDate, finalEndTime || "19:00");
    if (!selectedSitter) {
      const suggestions=[];
      for(let offset=1;offset<=7;offset++){const d=new Date(`${date}T00:00:00`);d.setDate(d.getDate()+offset);const ds=`${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,"0")}-${String(d.getDate()).padStart(2,"0")}`;const shiftedEnd=new Date(`${endDate}T00:00:00`);if(!isDropIn)shiftedEnd.setDate(shiftedEnd.getDate()+offset);const ed=isDropIn?ds:`${shiftedEnd.getFullYear()}-${String(shiftedEnd.getMonth()+1).padStart(2,"0")}-${String(shiftedEnd.getDate()).padStart(2,"0")}`;if(findAvailableSitter(service,ds,"09:00",ed,isDropIn?"12:00":endTime)){suggestions.push(`${ds} at 09:00`);break;}}
      const reason=service==="Pet Care House"?"Pet Care House is at full capacity for the selected schedule.":"All pet sitters are busy at the selected time.";
      alert(`${reason} Please choose another schedule.${suggestions.length?" Suggested alternative: "+suggestions[0]:" Try another date or time."}`); return;
    }
    const unitType = isDropIn ? "hour" : "day + night";
    const stayUnits = isDropIn ? {dayUnits:0,nightUnits:0} : calculateHouseUnits(date,time,endDate,finalEndTime);
    const dayUnits = stayUnits.dayUnits;
    const nightUnits = stayUnits.nightUnits;
    const configuredRate = configuredServicePrice(service, selectedSitter.rate);
    const dayRate = isHouse ? configuredRate : 0;
    const nightRate = isHouse ? configuredRate + 25000 : 0;
    const bookingAmount = isDropIn ? configuredRate * units : dayRate * dayUnits + nightRate * nightUnits;
    const submitButton = event.currentTarget.querySelector('[type="submit"]');
    submitButton.disabled = true;
    try {
      const response = await fetch('/api/bookings', {
        method: 'POST',
        headers: { ...apiHeaders(), 'Content-Type': 'application/json' },
        body: JSON.stringify({
          sitter_id: selectedSitter.id,
          pet_id: pet.id,
          start_date: date,
          end_date: endDate,
          service,
          start_time: time,
          end_time: finalEndTime,
          duration,
          day_units: dayUnits,
          night_units: nightUnits,
          notes: String(form.get('bookingNote') || '').trim()
        })
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) {
        const validation = result.errors ? Object.values(result.errors).flat()[0] : null;
        throw new Error(validation || result.message || 'Booking gagal disimpan ke database.');
      }
      const booking = normalizeBooking(result.data);
      booking.paymentExpiresAt = Date.now() + 30 * 60 * 1000;
      bookings.unshift(booking);
      saveBookings();
      localStorage.setItem(PENDING_KEY, JSON.stringify(booking));
      window.location.href = @json(url('/payment'));
    } catch (error) {
      alert(error.message || 'Booking gagal disimpan. Coba lagi.');
    } finally {
      submitButton.disabled = false;
    }
  });

  const bookingUser = currentUser;
  const bookingEmail = String(bookingUser && bookingUser.email || "").trim().toLowerCase();
  const bookingSuffix = String(bookingUser && bookingUser.id || bookingEmail || "guest").toLowerCase().replace(/[^a-z0-9_-]/g, "_");
  const PETS_KEY = `petcarePets_${bookingSuffix}`;
  const apiHeaders = () => ({
    'Accept': 'application/json',
    'Authorization': `Bearer ${localStorage.getItem('token') || ''}`
  });
  function getPets() {
    try { const saved = localStorage.getItem(PETS_KEY); return saved === null ? [] : (JSON.parse(saved) || []); }
    catch (_) { return []; }
  }
  function normalizeBooking(record) {
    const pet = record.pet || {};
    const sitter = record.sitter || {};
    const payment = record.payment || {};
    const refund = payment.refund || null;
    const refundStatus = refund ? ({ pending: 'Refund In Progress', approved: 'Refund Approved', rejected: 'Refund Rejected', refunded: 'Refund Returned' }[String(refund.status || '').toLowerCase()] || refund.status) : null;
    const dateOnly = value => String(value || '').slice(0, 10);
    const timeOnly = value => String(value || '').includes('T') ? String(value).slice(11, 16) : String(value || '').slice(0, 5);
    const startDate = dateOnly(record.start_date);
    const endDate = dateOnly(record.end_date);
    const startTime = timeOnly(record.start_time);
    const endTime = timeOnly(record.end_time);
    const durationMinutes = Math.max(0, timeToMinutes(endTime) - timeToMinutes(startTime));
    const houseUnits = String(record.service || '').toLowerCase().includes('pet care house')
      ? calculateHouseUnits(startDate, startTime, endDate, endTime)
      : { dayUnits: 0, nightUnits: 0 };
    const duration = houseUnits.dayUnits + houseUnits.nightUnits || Math.max(1, Math.round(durationMinutes / 60));
    const createdAt = record.created_at || new Date().toISOString();
    const rawPaymentStatus = String(payment.status || 'Menunggu Pembayaran');
    const paymentStatus = /^pending$/i.test(rawPaymentStatus)
      ? 'Menunggu Pembayaran'
      : /^paid$/i.test(rawPaymentStatus) ? 'Paid (Demo)' : rawPaymentStatus;
    return {
      id: String(record.id), userId: record.owner_id, userEmail: currentUser.email,
      pet: pet.name || 'Pet', petId: record.pet_id, petPhoto: pet.photo_url || pet.photo || '',
      petType: pet.type || pet.species || '', petAge: pet.age || '', petBreed: pet.breed || '',
      petWeight: pet.weight || '', petHealth: pet.health || '', petBehavior: pet.behavior || '',
      sitterId: String(record.sitter_id), sitterName: sitter.name || 'Pet Sitter',
      service: record.service, date: startDate, endDate, time: startTime, endTime,
      duration, unitType: String(record.service || '').toLowerCase().includes('pet care house') ? 'day + night' : 'hour',
      dayUnits: houseUnits.dayUnits, nightUnits: houseUnits.nightUnits,
      status: record.status || 'Upcoming', paymentStatus,
      rating: record.rating ?? null, review: record.review || '',
      completedAt: record.completed_at || record.completedAt || null,
      ratedAt: record.rated_at || record.ratedAt || null,
      refundRequest: refund ? {
        id: refund.id,
        reason: refund.reason,
        explanation: refund.explanation,
        proof: refund.proof,
        bank: refund.bank,
        accountName: refund.account_name,
        accountNumber: refund.account_number,
        requestedAt: refund.created_at,
        status: refundStatus,
        adminNote: refund.admin_note,
        reviewedAt: refund.reviewed_at,
        expectedRefund: 'Within 1×24 hours after admin approval'
      } : null,
      paymentMethod: payment.method || '', paymentProvider: payment.gateway_response?.provider || '',
      paymentId: payment.id || null, paymentExpiresAt: new Date(new Date(createdAt).getTime() + 30 * 60 * 1000).getTime(),
      createdAt, note: record.notes || '', amount: Number(record.total_price || payment.amount || 0),
      rate: Number(record.total_price || 0), demo: true
    };
  }
  async function syncPetsFromDatabase() {
    if (!localStorage.getItem('token')) return;
    try {
      const response = await fetch('/api/pets', { headers: apiHeaders() });
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !Array.isArray(result.data)) return;
      const pets = result.data.map(pet => ({
        ...pet,
        type: pet.type || pet.species || '',
        photo: pet.photo_url || pet.photo || ''
      }));
      localStorage.setItem(PETS_KEY, JSON.stringify(pets));
      populatePetPicker();
    } catch (_) {}
  }
  async function syncSittersFromDatabase() {
    if (!localStorage.getItem('token')) return;
    try {
      const response = await fetch('/api/sitters/available', { headers: apiHeaders() });
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !Array.isArray(result.data)) return;
      sitters.splice(0, sitters.length, ...result.data.map(sitter => ({
        id: String(sitter.id), name: sitter.name, role: 'Pet Sitter',
        experience: 'PetCare team', location: sitter.city || 'PetCare',
        rating: String(sitter.rating ?? '—'), reviews: Number(sitter.ratings_count || 0),
        rate: Number(sitter.price_per_day || 75000), service: 'Both',
        initials: String(sitter.name || 'PS').split(' ').map(part => part[0]).join('').slice(0, 2).toUpperCase(),
        photo: sitter.photo_url || '', description: sitter.bio || 'Pet Sitter PetCare yang tersedia.'
      })));
      updatePricePreview();
    } catch (_) {}
  }
  async function syncBookingsFromDatabase() {
    if (!localStorage.getItem('token')) return;
    try {
      const detailsWereOpen = !$('bookingDetailPanel').hidden;
      const openBookingId = currentBookingDetailId;
      const refundFormWasOpen = !$('refundForm').hidden;
      const detailHasFocusedControl = $('bookingDetailContent').contains(document.activeElement);
      const ratingEditorOpen = Boolean(openBookingId && $('bookingDetailContent').querySelector('.rating-stars'));
      const response = await fetch('/api/bookings/owner', { headers: apiHeaders() });
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !Array.isArray(result.data)) return;
      bookings = result.data.map(normalizeBooking);
      saveBookings();
      if (detailsWereOpen && openBookingId && (refundFormWasOpen || detailHasFocusedControl || ratingEditorOpen)) return;
      renderBookings();
      if (detailsWereOpen && openBookingId) openBookingDetails(openBookingId, false);
    } catch (_) {}
  }
  function populatePetPicker() {
    const select = $("petName");
    if (!select) return;
    const pets = getPets();
    select.innerHTML = pets.length
      ? '<option value="">Select your pet</option>' + pets.map(p => `<option value="${escapeHTML(p.id)}">${escapeHTML(p.name)} · ${escapeHTML(p.type || p.breed || "Pet")}</option>`).join("")
      : '<option value="">No pets added yet</option>';
    $("petPickerHelp").textContent = pets.length ? "Choose a pet saved in My Pets." : "Open My Pets and add your pet first.";
    select.onchange = () => {
      const pet = pets.find(item => String(item.id) === String(select.value));
      $("bookingPetType").value = pet && pet.type || "";
      $("bookingPetAge").value = pet && pet.age || "";
      $("bookingPetBreed").value = pet && pet.breed || "";
      $("bookingPetWeight").value = pet && pet.weight || "";
      $("bookingPetHealth").value = pet && (pet.health || pet.allergies || pet.medication) || "";
      $("bookingPetBehavior").value = pet && (pet.behavior || pet.routine) || "";
      const preview=$("selectedPetPreview"); if(pet){preview.hidden=false;preview.innerHTML=`${pet.photo?`<img src="${escapeHTML(imageUrl(pet.photo))}" alt="${escapeHTML(pet.name)}" onerror="this.replaceWith(document.createTextNode('🐾'))">`:`<span>🐾</span>`}<strong>${escapeHTML(pet.name)}</strong><small>${escapeHTML(pet.type||"Pet")} · ${escapeHTML(pet.breed||"Breed not set")} · ${escapeHTML(pet.age||"Age not set")}</small>`;}else{preview.hidden=true;preview.innerHTML="";}
    };
  }
  function timeToMinutes(value) { const [h,m] = String(value || "0:0").split(":").map(Number); return h*60+m; }
  function minutesToTime(value) { return `${String(Math.floor(value/60)).padStart(2,"0")}:${String(value%60).padStart(2,"0")}`; }
  function calculateHouseUnits(startDate, startTime, endDate, endTime) {
    const start = new Date(`${startDate}T${startTime}:00`), end = new Date(`${endDate}T${endTime}:00`);
    if (!(end > start)) return {dayUnits:0,nightUnits:0};
    let dayUnits=0, nightUnits=0;
    const cursor = new Date(`${startDate}T00:00:00`), last = new Date(`${endDate}T00:00:00`);
    for (let d=new Date(cursor); d<=last; d.setDate(d.getDate()+1)) {
      const y=d.getFullYear(), m=String(d.getMonth()+1).padStart(2,"0"), day=String(d.getDate()).padStart(2,"0"), iso=`${y}-${m}-${day}`;
      const dayStart=new Date(`${iso}T07:00:00`), dayEnd=new Date(`${iso}T19:00:00`);
      const nightStart=new Date(`${iso}T19:00:00`), nightEnd=new Date(d.getTime()+86400000); nightEnd.setHours(7,0,0,0);
      const overlap=(a,b)=>Math.max(0,Math.min(end.getTime(),b.getTime())-Math.max(start.getTime(),a.getTime()));
      if(overlap(dayStart,dayEnd)>=4*60*60*1000) dayUnits++;
      if(overlap(nightStart,nightEnd)>=4*60*60*1000) nightUnits++;
    }
    return {dayUnits,nightUnits};
  }
  function updateTimeOptions() {
    const service = $("serviceType").value;
    const isHouse = isHouseService(service);
    const isDropIn = !isHouse;
    const isOvernight = isHouse;
    $("checkoutDateGroup").hidden = isDropIn;
    $("checkoutTimeGroup").hidden = isDropIn;
    $("durationGroup").hidden = !isDropIn;
    $("bookingEndDate").required = !isDropIn;
    $("bookingEndTime").required = !isDropIn;
    $("bookingDuration").required = isDropIn;
    const timeSelect = $("bookingTime"), endTimeSelect = $("bookingEndTime"), durationSelect = $("bookingDuration");
    const selectedDate = $("bookingDate").value || todayISO();
    if (isHouse && $("bookingEndDate").value <= selectedDate) { const next=new Date(`${selectedDate}T00:00:00`); next.setDate(next.getDate()+1); $("bookingEndDate").value=`${next.getFullYear()}-${String(next.getMonth()+1).padStart(2,"0")}-${String(next.getDate()).padStart(2,"0")}`; }
    else if ($("bookingEndDate").value && $("bookingEndDate").value < selectedDate) $("bookingEndDate").value=selectedDate;
    const isToday = selectedDate === todayISO();
    const earliestMinutes = isToday ? Math.ceil((Date.now() + 2 * 60 * 60 * 1000 - new Date(`${selectedDate}T00:00:00`).getTime()) / 60000 / 30) * 30 : 420;
    const startTimes = [];
    for (let mins = 420; mins <= 1080; mins += 30) {
      if (mins >= earliestMinutes) startTimes.push(minutesToTime(mins));
    }
    const previousStart = timeSelect.value;
    timeSelect.innerHTML = startTimes.length
      ? '<option value="">Select start time</option>' + startTimes.map(t => `<option value="${t}">${formatTime(t)}</option>`).join("")
      : '<option value="">No available times today</option>';
    if (startTimes.includes(previousStart)) timeSelect.value = previousStart;
    const startMins = timeSelect.value ? timeToMinutes(timeSelect.value) : (startTimes[0] ? timeToMinutes(startTimes[0]) : 420);
    const selectedEndDate = $("bookingEndDate").value || selectedDate;
    const checkoutCanBeEarlier = selectedEndDate > selectedDate;
    const endTimes = [];
    for (let mins = 420; mins <= 1140; mins += 30) if (checkoutCanBeEarlier || mins > startMins) endTimes.push(minutesToTime(mins));
    const previousEnd = endTimeSelect.value;
    endTimeSelect.innerHTML = '<option value="">Select check-out time</option>' + endTimes.map(t => `<option value="${t}">${formatTime(t)}</option>`).join("");
    if (endTimes.includes(previousEnd)) endTimeSelect.value = previousEnd;
    const maxDuration = Math.min(5, Math.floor((1140 - startMins) / 60));
    const oldDuration = Number(durationSelect.value) || 1;
    durationSelect.innerHTML = Array.from({length: Math.max(0, maxDuration)}, (_, i) => `<option value="${i + 1}">${i + 1} hour${i ? "s" : ""}</option>`).join("");
    durationSelect.value = maxDuration ? String(Math.min(oldDuration, maxDuration)) : "";
    $("serviceHelp").textContent = isDropIn
      ? `${service || 'Drop-in Visit'}: 1–5 hours at the owner's home. Start between 7 AM and 6 PM; service must finish by 7 PM.`
      : "Pet Care House: daily care plus overnight stay when your booking spans nights. Check-in and check-out between 7 AM and 7 PM. Charged per care day and per night.";
    $("timeHelp").textContent = isToday ? "Operating hours: 7 AM–7 PM. Same-day bookings require at least 2 hours' notice." : "Operating hours: 7 AM–7 PM. Book at least 2 hours before service.";
    $("bookingEndDate").min = selectedDate;
    if (!$("bookingEndDate").value || $("bookingEndDate").value < selectedDate) $("bookingEndDate").value = selectedDate;
    updatePricePreview();
  }
  function updatePricePreview() {
    const service = $("serviceType").value;
    const isHouse = isHouseService(service);
    const isDropIn = !isHouse;
    const startTime = $("bookingTime").value || "07:00";
    const endTime = $("bookingEndTime").value || "19:00";
    let units = 1, summary = "", endText = "";
    if (isDropIn) {
      units = Number($("bookingDuration").value) || 1;
      summary = `Duration: ${units} hour${units > 1 ? "s" : ""}`;
      endText = `Ends at ${formatTime(minutesToTime(timeToMinutes(startTime) + units * 60))}`;
    } else {
      const startDate = $("bookingDate").value;
      const endDate = $("bookingEndDate").value;
      if (startDate && endDate && endDate >= startDate) {
        const diff = Math.round((new Date(`${endDate}T00:00:00`) - new Date(`${startDate}T00:00:00`)) / 86400000);
        const stayUnits = calculateHouseUnits(startDate, startTime, endDate, endTime);
        const dayUnits = stayUnits.dayUnits;
        const nightUnits = stayUnits.nightUnits;
        units = dayUnits + nightUnits;
        summary = `Duration: ${dayUnits} day${dayUnits !== 1 ? "s" : ""} · ${nightUnits} night${nightUnits !== 1 ? "s" : ""}`;
        endText = `Check-out: ${formatDate(endDate)} at ${formatTime(endTime)}`;
      } else { units = 0; summary = "Choose check-out date"; endText = "Select your booking dates"; }
    }
    const startDate = $("bookingDate").value || todayISO();
    const previewEndDate = isDropIn ? startDate : ($("bookingEndDate").value || startDate);
    const previewEndTime = isDropIn
      ? minutesToTime(timeToMinutes(startTime) + (Number($("bookingDuration").value) || 1) * 60)
      : ($("bookingEndTime").value || "19:00");
    selectedSitter = $("bookingTime").value
      ? findAvailableSitter(service, startDate, startTime, previewEndDate, previewEndTime)
      : null;
    const matchingSitters = sitters.filter(s => isHouse ? s.service === "Pet Care House" : s.service === "Drop-in Visit");
    const baseRate = selectedSitter ? selectedSitter.rate : (matchingSitters.length ? Math.min(...matchingSitters.map(s => s.rate)) : 85000);
    const dayRate = configuredServicePrice(service, baseRate);
    const nightRate = dayRate + 25000;
    const startDateValue = $("bookingDate").value;
    const endDateValue = $("bookingEndDate").value || startDateValue;
    const diffDays = Math.max(0, Math.round((new Date(`${endDateValue}T00:00:00`) - new Date(`${startDateValue}T00:00:00`)) / 86400000));
    const stayUnits = isHouse ? calculateHouseUnits(startDateValue, startTime, endDateValue, endTime) : {dayUnits:0,nightUnits:0};
    const amount = isDropIn ? dayRate * Math.max(0, units) : dayRate * stayUnits.dayUnits + nightRate * stayUnits.nightUnits;
    $("durationSummary").textContent = summary;
    $("bookingPricePreview").textContent = formatRupiah(amount);
    $("endTimePreview").textContent = $("bookingTime").value && !selectedSitter
      ? "No sitter available for this schedule"
      : isHouse ? `${formatRupiah(dayRate)} / day + ${formatRupiah(nightRate)} / night · ${endText}` : endText;
  }

  async function syncServiceCatalog() {
    try {
      const response = await fetch('/api/services', { headers: { 'Accept': 'application/json' } });
      if (!response.ok) return;
      const result = await response.json();
      const services = Array.isArray(result.data) ? result.data : [];
      if (!services.length) return;
      serviceCatalog = services;
      const select = $('serviceType');
      const selected = new URLSearchParams(location.search).get('service') || select.value;
      select.innerHTML = services.map(service => `<option value="${escapeHTML(service.name)}">${escapeHTML(service.name)}</option>`).join('');
      select.value = services.some(service => service.name === selected) ? selected : services[0].name;
      updateTimeOptions();
    } catch (_) {
      // Keep built-in options available if the service catalog is unreachable.
    }
  }

  $("serviceType").addEventListener("change", () => { if (isHouseService($("serviceType").value) && $("bookingEndDate").value <= $("bookingDate").value) { const next=new Date(`${$("bookingDate").value||todayISO()}T00:00:00`); next.setDate(next.getDate()+1); $("bookingEndDate").value=`${next.getFullYear()}-${String(next.getMonth()+1).padStart(2,"0")}-${String(next.getDate()).padStart(2,"0")}`; } updateTimeOptions(); });
  $("bookingTime").addEventListener("change", () => { updateTimeOptions(); updatePricePreview(); });
  $("bookingDuration").addEventListener("change", updatePricePreview);
  $("bookingEndTime").addEventListener("change", updatePricePreview);
  $("bookingDate").addEventListener("change", () => {
    $("bookingEndDate").min = $("bookingDate").value;
    updateTimeOptions();
    updatePricePreview();
  });
  $("bookingEndDate").addEventListener("change", () => { updateTimeOptions(); updatePricePreview(); });
  $("petName").addEventListener("focus", populatePetPicker);

  function priceNumber(priceText) {
    const match = String(priceText || "").match(/[0-9.]+/);
    return match ? Number(match[0].replace(/\./g, "")) : 75000;
  }

  function formatRupiah(value) {
    return new Intl.NumberFormat("id-ID", {
      style: "currency", currency: "IDR", maximumFractionDigits: 0
    }).format(value).replace(/\u00a0/g, " ");
  }

  // Open the correct section when navigating from Home links with a hash.
  const serviceFromHome = new URLSearchParams(location.search).get("service");
  if(serviceFromHome && ["Drop-in Visit","Pet Care House"].includes(serviceFromHome)) { $("serviceType").value=serviceFromHome; }
  const requestedSection = location.hash === "#bookings" ? "bookings" : "bookingForm";
  $("bookingDate").min = todayISO();
  populatePetPicker();
  const initialBookButton = $("bookingForm").querySelector('[type="submit"]');
  initialBookButton.disabled = true;
  if ($("bookingEndDate") && !$("bookingEndDate").value) { const next=new Date(); next.setDate(next.getDate()+1); $("bookingEndDate").value=`${next.getFullYear()}-${String(next.getMonth()+1).padStart(2,"0")}-${String(next.getDate()).padStart(2,"0")}`; }
  updateTimeOptions();
  renderBookings();
  showPage(requestedSection);
  Promise.all([syncPetsFromDatabase(), syncSittersFromDatabase(), syncBookingsFromDatabase(), syncServiceCatalog()])
    .finally(() => { initialBookButton.disabled = false; });
  window.setInterval(() => {
    if (document.visibilityState === 'visible' && !$('bookingsPage').hidden) syncBookingsFromDatabase();
  }, 10000);
})();
</script>
<script src="../js/petcare-language.js"></script>
</body>
</html>
