<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PetCare | Messages</title>
  <link rel="stylesheet" href="../css/global.css">
  <link rel="stylesheet" href="../css/component.css">
  <link rel="stylesheet" href="../css/messages.css">
</head>
<body>
  <main class="shell messages-shell inbox-shell">
    <header class="topline messages-title">
      <div><h1>Messages</h1><p class="sub">Chat with your pet sitter</p></div>
      <span class="messages-mark">✉</span>
    </header>

    <section class="inbox-page">
      <div class="conversation-heading inbox-heading"><h2>Active booking chats</h2><span class="pill" id="chatCount">0 chats</span></div>
      <div id="conversationList"></div>
      <div class="inbox-empty-hint" id="inboxEmpty"><span>🐾</span><p>Chat will appear automatically when a booking is active. Conversations close when the booking ends.</p></div>
    </section>
  </main>

  <nav class="bottom-nav">
    <a href="{{ url('/home') }}"><span class="navicon">⌂</span>Home</a>
    <a href="{{ url('/my-booking') }}"><span class="navicon">▣</span>Booking</a>
    <a href="{{ url('/pets') }}"><span class="navicon">🐾</span>My Pets</a>
    <a class="active" href="{{ url('/messages') }}"><span class="navicon">✉</span>Message</a>
    <a href="{{ url('/my-profile') }}"><span class="navicon">♙</span>Profile</a>
</nav>
<script src="../js/petcare-state.js"></script>
<script>
(() => {
 const esc = s => String(s ?? "").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
 const active = window.PetCareState.activeBookings(); const chats=window.PetCareState.getChats(); active.forEach(b=>window.PetCareState.chatFor(b));
 const list=document.getElementById('conversationList');
 document.getElementById('chatCount').textContent=`${active.length} chat${active.length===1?'':'s'}`;
 document.getElementById('inboxEmpty').hidden=active.length>0;
 list.innerHTML=active.map(b=>{ const c=chats[b.id]; const last=c?.messages?.slice(-1)[0]; return `<a class="conversation inbox-conversation" href="chat-room.html?booking=${encodeURIComponent(b.id)}"><img src="${window.PetCareState.sitterPhoto(b.sitterName)}" alt="${esc(b.sitterName||'Pet sitter')}" onerror="this.style.display='none'"><span class="conversation-copy"><strong>${esc(b.sitterName || 'Pet Sitter')}</strong><small>${esc(b.pet)} · ${esc(b.service)}</small><em>${last?esc(last.text):'Booking chat is ready. Say hello!'}</em></span><span class="conversation-trailing"><span class="online-dot"></span></span></a>`; }).join('');
})();
</script>
<script src="../js/petcare-language.js"></script>
</body>
</html>
