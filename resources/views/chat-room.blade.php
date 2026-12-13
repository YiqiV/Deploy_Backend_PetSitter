<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PetCare | Chat Room</title>
  <link rel="stylesheet" href="../css/global.css">
  <link rel="stylesheet" href="../css/component.css">
  <link rel="stylesheet" href="../css/messages.css">
</head>
<body>
  <main class="shell messages-shell room-shell">
    <header class="room-topbar">
      <a class="back-to-inbox" href="messages.html" aria-label="Back to messages">←</a>
      <div><h1>Chat Room</h1><p class="sub">Your conversation</p></div>
    </header>

    <section class="chat-panel room-chat-panel">
      <header class="chat-header">
        <img id="chatAvatar" src="../assets/evanluca.jpe" alt="Sitter" onerror="this.style.display='none'">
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
    <a href="home.html"><span class="navicon">⌂</span>Home</a>
    <a href="my-booking.html"><span class="navicon">▣</span>Booking</a>
    <a href="pets.html"><span class="navicon">🐾</span>My Pets</a>
    <a class="active" href="messages.html"><span class="navicon">✉</span>Message</a>
    <a href="my-profile.html"><span class="navicon">♙</span>Profile</a>
  </nav>

<script src="../js/petcare-state.js"></script>
<script>
(() => {
 const $=id=>document.getElementById(id); const params=new URLSearchParams(location.search); const bookingId=params.get('booking'), isSupport=params.get('support')==='1';
 const bookings=window.PetCareState.getBookings(); const booking=bookings.find(b=>String(b.id)===String(bookingId));
 const isActive=isSupport || (booking && window.PetCareState.bookingStatus(booking)==='Active');
 const form=$('chatForm'), input=$('messageInput');
 function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
 if(isSupport){$('chatName').textContent='PetCare Customer Service';$('chatStatus').innerHTML='<span class="online-dot"></span> Demo support chat';$('chatAvatar').src='../assets/splash.png';$('chatPetContext').textContent='Customer Service · Pet Owner support';$('chatNote').textContent='Messages are stored in this browser as a customer service demo.';const supportKey='petcareCustomerServiceChat_'+String((JSON.parse(localStorage.getItem('petcareMockupCurrentUser')||'{}').id)||'guest');let support=JSON.parse(localStorage.getItem(supportKey)||'[]');chat={messages:support};$('chatForm').addEventListener('submit',e=>{e.preventDefault();const text=input.value.trim();if(!text)return;chat.messages.push({mine:true,text,time:new Date().toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})});localStorage.setItem(supportKey,JSON.stringify(chat.messages));input.value='';renderSupport();});function renderSupport(){$('chatArea').innerHTML=chat.messages.map(m=>`<div class="message-row ${m.mine?'mine':''}"><div class="message-bubble ${m.mine?'mine':''}">${m.photo?`<img class="chat-photo" src="${m.photo}" alt="Foto">`:''}${m.text?`<p>${esc(m.text)}</p>`:''}<time>${esc(m.time)}</time></div></div>`).join('');$('chatArea').scrollTop=$('chatArea').scrollHeight;}$('sendSchedule').hidden=true;$('careScheduleInput').parentElement.hidden=true;$('chatPhotoInput').addEventListener('change',()=>{const f=$('chatPhotoInput').files?.[0];if(!f||!f.type.startsWith('image/')||f.size>2*1024*1024){alert('Choose an image up to 2 MB.');return;}const rd=new FileReader();rd.onload=()=>{chat.messages.push({mine:true,photo:rd.result,text:'Lampiran foto',time:new Date().toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})});localStorage.setItem(supportKey,JSON.stringify(chat.messages));renderSupport();};rd.readAsDataURL(f);});renderSupport();return;}
 if(!isActive){ $('chatName').textContent=booking?.sitterName||'Conversation ended'; $('chatStatus').textContent=booking?'Booking completed or not active':'No active booking'; $('chatPetContext').textContent=booking?`${booking.pet} · ${booking.service}`:'A chat opens automatically when a booking becomes active.'; $('chatArea').innerHTML='<div class="empty-state"><div class="empty-icon">🔒</div><h3>Chat unavailable</h3><p>Chat can only be used during an active booking. It closes automatically when the booking ends.</p><a class="btn secondary" href="messages.html">Back to Messages</a></div>'; input.disabled=true; form.querySelector('button').disabled=true; $('chatNote').textContent='This conversation is closed.'; return; }
 const chats=window.PetCareState.getChats(); let chat=window.PetCareState.chatFor(booking); const avatar=window.PetCareState.sitterPhoto(booking.sitterName);
 $('chatName').textContent=booking.sitterName||'Pet Sitter'; $('chatStatus').innerHTML='<span class="online-dot"></span> Active booking'; $('chatAvatar').src=avatar; $('chatAvatar').alt=booking.sitterName||'Pet sitter'; $('chatPetContext').textContent=`${booking.pet} · ${booking.service}`;
 function render(){ $('chatArea').innerHTML=chat.messages.map(m=>`<div class="message-row ${m.mine?'mine':''}"><div class="message-bubble ${m.mine?'mine':''}">${m.photo?`<img class="chat-photo" src="${m.photo}" alt="Foto kabar hewan">`:''}${m.text?`<p>${esc(m.text)}</p>`:''}<time>${esc(m.time)}</time></div></div>`).join(''); $('chatArea').scrollTop=$('chatArea').scrollHeight; }
 form.addEventListener('submit',e=>{e.preventDefault(); const fresh=window.PetCareState.getBookings().find(b=>String(b.id)===String(bookingId)); if(!fresh || window.PetCareState.bookingStatus(fresh)!=='Active'){input.disabled=true;form.querySelector('button').disabled=true;$('chatNote').textContent='Booking ended. This chat is now closed.';return;} const text=input.value.trim(); if(!text)return; const now=new Date(); chat.messages.push({mine:true,text,time:now.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'})}); chats[booking.id]=chat; window.PetCareState.saveChats(chats); input.value=''; render(); });

 function addMessage(payload){const now=new Date();chat.messages.push({...payload,mine:true,time:now.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'})});chats[booking.id]=chat;window.PetCareState.saveChats(chats);render();}
 $('chatPhotoInput').addEventListener('change',()=>{const file=$('chatPhotoInput').files?.[0];if(!file)return;if(!file.type.startsWith('image/')||file.size>2*1024*1024){alert('Choose an image up to 2 MB.');$('chatPhotoInput').value='';return;}const reader=new FileReader();reader.onload=()=>{const img=new Image();img.onload=()=>{const scale=Math.min(1,900/Math.max(img.width,img.height)),c=document.createElement('canvas');c.width=Math.max(1,img.width*scale);c.height=Math.max(1,img.height*scale);c.getContext('2d').drawImage(img,0,0,c.width,c.height);addMessage({text:'Sent a pet update photo',photo:c.toDataURL('image/jpeg',.7)});};img.src=reader.result;};reader.readAsDataURL(file);});
 $('sendSchedule').addEventListener('click',()=>{const value=$('careScheduleInput').value.trim();if(!value){alert('Please enter the pet care schedule first.');return;}addMessage({text:'Pet care schedule: '+value});$('careScheduleInput').value='';});
 render();
})();
</script>
<script src="../js/petcare-language.js"></script>
</body>
</html>
