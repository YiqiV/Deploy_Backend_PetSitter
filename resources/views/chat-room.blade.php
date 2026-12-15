<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PetCare | Chat Room</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/component.css') }}">
  <link rel="stylesheet" href="{{ asset('css/messages.css') }}">
</head>
<body>
  <main class="shell messages-shell room-shell">
    <header class="room-topbar">
      <a class="back-to-inbox" href="{{ url('/messages') }}" aria-label="Back to messages">←</a>
      <div><h1>Chat Room</h1><p class="sub">Your conversation</p></div>
    </header>

    <section class="chat-panel room-chat-panel">
      <header class="chat-header">
        <img id="chatAvatar" src="" alt="Conversation participant" hidden>
        <div class="chat-person"><h2 id="chatName">Kurniawan Hendra</h2><p id="chatStatus"><span class="online-dot"></span> Online · Milo's Sitter</p></div>
        <span class="chat-paw">🐾</span>
      </header>
      <div class="chat-context"><span>Booking conversation</span><strong id="chatPetContext">Milo · Pet care updates</strong><small>Your pet sitter can share photo updates here. You can send your pet’s care schedule below.</small></div>
      <main class="chat-area room-chat-area" id="chatArea" aria-live="polite"></main>
      <div class="care-schedule-box"><label for="careScheduleInput">Pet care schedule (optional)</label><input id="careScheduleInput" type="text" maxlength="300" placeholder="Example: feeding at 8:00 AM and 5:00 PM"><button type="button" id="sendSchedule">Send schedule</button></div>
      <form class="chat-composer" id="chatForm">
        <label class="attach-photo" for="chatPhotoInput" title="Kirim foto">＋</label><input type="file" id="chatPhotoInput" accept="image/*" hidden>
        <input type="text" id="messageInput" placeholder="Write a message..." autocomplete="off" maxlength="500" aria-label="Tulis pesan">
        <button class="send-btn" type="submit" aria-label="Send message">➤</button>
      </form>
      <p class="chat-demo-note" id="chatNote">Chat is available only while your booking is active.</p>
    </section>
  </main>

  <nav class="bottom-nav">
    <a href="{{ url('/home') }}"><span class="navicon">⌂</span>Home</a>
    <a href="{{ url('/my-booking') }}"><span class="navicon">▣</span>Booking</a>
    <a href="{{ url('/pets') }}"><span class="navicon">🐾</span>My Pets</a>
    <a class="active" href="{{ url('/messages') }}"><span class="navicon">✉</span>Message</a>
    <a href="{{ url('/my-profile') }}"><span class="navicon">♙</span>Profile</a>
  </nav>

<script>
(() => {
  const $ = id => document.getElementById(id);
  const token = localStorage.getItem('token');
  let user = {};
  try { user = JSON.parse(localStorage.getItem('user') || '{}'); } catch (_) {}
  const role = localStorage.getItem('role') || user.role;
  const bookingId = new URLSearchParams(location.search).get('booking');
  const loginUrl = @json(url('/login'));
  const inboxUrl = @json(url('/messages'));
  const form = $('chatForm');
  const input = $('messageInput');
  const sendButton = form.querySelector('[type="submit"]');
  const photoInput = $('chatPhotoInput');
  photoInput.disabled = true;
  photoInput.parentElement.hidden = true;

  const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[char]));
  const avatarUrl = photo => {
    const path = String(photo || '').trim();
    if (!path) return '';
    if (/^(https?:|data:|blob:)/i.test(path) || path.startsWith('/')) return path;
    return `/storage/${path.replace(/^storage\//, '')}`;
  };

  function closed(message) {
    $('chatArea').innerHTML = `<div class="empty-state"><div class="empty-icon">🔒</div><h3>Chat unavailable</h3><p>${esc(message)}</p><a class="btn secondary" href="${inboxUrl}">Back to Messages</a></div>`;
    input.disabled = true;
    sendButton.disabled = true;
    $('sendSchedule').disabled = true;
    $('careScheduleInput').disabled = true;
    $('chatNote').textContent = 'This conversation is closed.';
  }

  async function request(url, options = {}) {
    const response = await fetch(url, {
      ...options,
      headers: {
        'Accept': 'application/json',
        'Authorization': `Bearer ${token}`,
        ...(options.body ? { 'Content-Type': 'application/json' } : {}),
        ...(options.headers || {})
      }
    });
    const result = await response.json().catch(() => ({}));
    if (response.status === 401) {
      localStorage.removeItem('token');
      location.replace(loginUrl);
      throw new Error('Please log in again.');
    }
    if (!response.ok) {
      const error = new Error(result.message || 'Chat gagal dimuat.');
      error.status = response.status;
      throw error;
    }
    return result.data;
  }

  let activeBooking = null;
  let latestMessageId = 0;
  let messagesLoaded = false;
  function messageMarkup(messages) {
    return messages.map(message => {
      const mine = String(message.sender_id) === String(user.id);
      const createdAt = message.created_at ? new Date(message.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '';
      return `<div class="message-row ${mine ? 'mine' : ''}"><div class="message-bubble ${mine ? 'mine' : ''}"><p>${esc(message.message)}</p><time>${esc(createdAt)}</time></div></div>`;
    }).join('');
  }
  function renderMessages(messages, append = false) {
    const chatArea = $('chatArea');
    if (append) {
      if (messages.length) {
        chatArea.querySelector('.empty-state')?.remove();
        chatArea.insertAdjacentHTML('beforeend', messageMarkup(messages));
      }
    } else {
      chatArea.innerHTML = messages.length ? messageMarkup(messages) : '<div class="empty-state"><p>Belum ada pesan. Kirim pesan pertama untuk memulai percakapan.</p></div>';
    }
    if (messages.length) chatArea.scrollTop = chatArea.scrollHeight;
    latestMessageId = Math.max(latestMessageId, ...messages.map(message => Number(message.id) || 0));
  }

  async function loadMessages() {
    if (!activeBooking || activeBooking.status !== 'Active') return;
    const messages = await request(`/api/messages?booking_id=${encodeURIComponent(bookingId)}&after_id=${latestMessageId}`);
    const list = Array.isArray(messages) ? messages : [];
    renderMessages(list, messagesLoaded);
    messagesLoaded = true;
  }

  async function init() {
    if (!token) { location.replace(loginUrl); return; }
    if (!['pet_owner', 'owner', 'pet_sitter'].includes(role)) {
      location.replace(role === 'admin' ? @json(url('/admin/dashboard')) : loginUrl);
      return;
    }
    if (!bookingId) { closed('Pilih chat dari daftar percakapan terlebih dahulu.'); return; }

    try {
      const bookingResult = await request(`/api/bookings/${encodeURIComponent(bookingId)}`);
      activeBooking = bookingResult?.data || bookingResult;
      if (!activeBooking || (String(activeBooking.owner_id) !== String(user.id) && String(activeBooking.sitter_id) !== String(user.id))) {
        closed('Akun ini bukan bagian dari booking tersebut.');
        return;
      }
      if (activeBooking.status !== 'Active') {
        $('chatName').textContent = role === 'pet_sitter' ? (activeBooking.owner?.name || 'Pet Owner') : (activeBooking.sitter?.name || 'Pet Sitter');
        $('chatPetContext').textContent = `${activeBooking.pet?.name || 'Pet'} · ${activeBooking.service || 'PetCare'}`;
        closed('Chat hanya tersedia saat booking sedang berlangsung.');
        return;
      }

      const counterpart = role === 'pet_sitter' ? activeBooking.owner : activeBooking.sitter;
      $('chatName').textContent = counterpart?.name || (role === 'pet_sitter' ? 'Pet Owner' : 'Pet Sitter');
      $('chatStatus').innerHTML = '<span class="online-dot"></span> Active booking';
      $('chatPetContext').textContent = `${activeBooking.pet?.name || 'Pet'} · ${activeBooking.service || 'PetCare'}`;
      const photo = avatarUrl(counterpart?.photo);
      if (photo) { $('chatAvatar').src = photo; $('chatAvatar').hidden = false; }
      await loadMessages();
    } catch (error) {
      closed(error.message || 'Percakapan gagal dimuat.');
      return;
    }

    form.addEventListener('submit', async event => {
      event.preventDefault();
      const message = input.value.trim();
      if (!message || !activeBooking || activeBooking.status !== 'Active') return;
      sendButton.disabled = true;
      try {
        await request('/api/messages', {
          method: 'POST',
          body: JSON.stringify({ booking_id: bookingId, message })
        });
        input.value = '';
        await loadMessages();
      } catch (error) {
        alert(error.message || 'Pesan gagal dikirim.');
      } finally {
        sendButton.disabled = false;
      }
    });

    $('sendSchedule').addEventListener('click', async () => {
      const schedule = $('careScheduleInput').value.trim();
      if (!schedule) { alert('Masukkan jadwal perawatan terlebih dahulu.'); return; }
      input.value = `Jadwal perawatan hewan: ${schedule}`;
      form.requestSubmit();
      $('careScheduleInput').value = '';
    });

    const pollMessages = async () => {
      try {
        await loadMessages();
      } catch (error) {
        if (error.status === 403) {
          window.clearInterval(polling);
          closed(error.message);
        }
      }
    };
    const polling = window.setInterval(pollMessages, 2500);
  }

  init();
})();
</script>
<script src="{{ asset('js/petcare-language.js') }}"></script>
</body>
</html>
