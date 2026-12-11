(() => {
  const CURRENT_KEY = "petcareMockupCurrentUser";
  function currentUser(){try{return JSON.parse(localStorage.getItem(CURRENT_KEY)||"null");}catch{return null;}}
  function userSuffix(){const u=currentUser();return u?String(u.id||u.email||"guest").toLowerCase().replace(/[^a-z0-9_-]/g,"_"):"guest";}
  function bookingsKey(){return `petcareBookings_${userSuffix()}`;} function pendingKey(){return `petcarePendingBooking_${userSuffix()}`;}
  function getBookings(){try{const x=JSON.parse(localStorage.getItem(bookingsKey())||"[]");return Array.isArray(x)?x:[];}catch{return[];}}
  function saveBookings(list){localStorage.setItem(bookingsKey(),JSON.stringify(list));}
  function bookingStatus(b){if(b.status==="Cancelled")return"Cancelled";if(b.refundRequest&&["Refund In Progress","Refund Approved"].includes(b.refundRequest.status))return"Refund In Progress";if(b.refundRequest&&b.refundRequest.status==="Refund Returned")return"Cancelled";const start=new Date(`${b.date}T${b.time||"07:00"}:00`),end=new Date(`${b.endDate||b.date}T${b.endTime||b.time||"19:00"}:00`),now=new Date();if(now>=end){if(b.status!=="Completed"){b.status="Completed";b.completedAt=b.completedAt||end.toISOString();const list=getBookings();const i=list.findIndex(x=>String(x.id)===String(b.id));if(i>=0){list[i]=b;saveBookings(list);}}return"Completed";}if(now>=start)return"Active";return"Upcoming";}
  function activeBookings(){return getBookings().filter(b=>bookingStatus(b)==="Active");}
  function chatsKey(){return `petcareChats_${userSuffix()}`;}
  function getChats(){try{return JSON.parse(localStorage.getItem(chatsKey())||"{}");}catch{return{};}}
  function saveChats(chats){localStorage.setItem(chatsKey(),JSON.stringify(chats));}
  function chatFor(booking){const chats=getChats();if(!chats[booking.id])chats[booking.id]={messages:[]};saveChats(chats);return chats[booking.id];}
  function sitterPhoto(name){const roster={"Evan Luca":"petsitter1.png","Noah Rhase":"petsitter2.png","Milan Chase":"petsitter3.png","Sasha Reid":"petsitter4.png","Arlo Blake":"petsitter5.png","James Park":"petsitter6.png"};return `../assets/${roster[name]||"petsitter1.png"}`;}
  window.PetCareState={currentUser,userSuffix,bookingsKey,pendingKey,getBookings,saveBookings,bookingStatus,activeBookings,getChats,saveChats,chatFor,sitterPhoto};
})();
