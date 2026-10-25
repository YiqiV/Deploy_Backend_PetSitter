(() => {
  const BOOKINGS_KEY = "petcareBookings";
  const CHAT_KEY = "petcareBookingChats";
  const read = (key, fallback) => { try { const v = JSON.parse(localStorage.getItem(key)); return v ?? fallback; } catch (_) { return fallback; } };
  const save = (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch (_) {} };
  function bookingStatus(b, now = new Date()) {
    if (b.status === "Cancelled") return "Cancelled";
    const start = new Date(`${b.date}T${b.time || "00:00"}:00`);
    const end = new Date(`${b.date}T${b.endTime || b.time || "23:59"}:00`);
    if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) return b.status || "Upcoming";
    if (now >= end) return "Completed";
    if (now >= start) return "Active";
    return "Upcoming";
  }
  function getBookings() {
    const bookings = read(BOOKINGS_KEY, []);
    if (!Array.isArray(bookings)) return [];
    let changed = false;
    bookings.forEach(b => { const status = bookingStatus(b); if (b.status !== status) { b.status = status; changed = true; } });
    if (changed) save(BOOKINGS_KEY, bookings);
    return bookings;
  }
  function activeBookings() { return getBookings().filter(b => bookingStatus(b) === "Active"); }
  function getChats() { return read(CHAT_KEY, {}); }
  function chatFor(booking) {
    const chats = getChats();
    if (!chats[booking.id]) chats[booking.id] = { bookingId: booking.id, pet: booking.pet, sitterName: booking.sitterName || "Pet Sitter", status: "active", messages: [] };
    chats[booking.id].status = bookingStatus(booking) === "Active" ? "active" : "ended";
    save(CHAT_KEY, chats); return chats[booking.id];
  }
  window.PetCareState = { getBookings, bookingStatus, activeBookings, getChats, saveChats: chats => save(CHAT_KEY, chats), chatFor };
})();
