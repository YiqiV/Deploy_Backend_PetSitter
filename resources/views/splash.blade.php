@extends('layouts.app')

@section('title', 'PetCare | Splash Screen')
@section('body-class', 'splash-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/component.css') }}">
    <link rel="stylesheet" href="{{ asset('css/splash.css') }}">
@endpush

@section('content')
  <main class="shell no-nav splash-shell">
    <div class="splash-brand"><span class="brand-paw">🐾</span><span class="brand">Pet<span>Care</span></span></div>
    <section class="splash-hero" id="splashSwipe" aria-label="Introduction slides">
      <div class="splash-glow splash-glow-one"></div><div class="splash-glow splash-glow-two"></div>
      <img class="splash-pets" src="{{ asset('assets/splash.png') }}" alt="A happy dog and cat">
      <div class="splash-bubble bubble-heart">♡</div><div class="splash-bubble bubble-paw">🐾</div>
    </section>
    <section class="splash-copy">
      <span class="splash-kicker" id="slideKicker">A LITTLE MORE LOVE, EVERY DAY</span>
      <h1 id="slideTitle">Better care.<br><span>Happier pets.</span></h1>
      <p id="slideText">Thoughtful care for your best friend, whenever you need it.</p>
      <div class="splash-dots" id="splashDots" aria-label="Slide 1 of 3"><span class="active"></span><span></span><span></span></div>
      <div class="splash-controls"><button type="button" id="splashPrev" class="splash-skip" aria-label="Previous slide">←</button><button type="button" id="splashNext" class="btn splash-cta">Next <span aria-hidden="true">→</span></button></div>

      <p class="splash-login-hint"><a id="splashSkip" href="{{ url('/login') }}">Skip intro</a> · <a href="{{ url('/register') }}">Create account</a> · Already have an account? <a href="{{ url('/login') }}">Log in</a></p>
    </section>
  </main>
@endsection

@push('scripts')
<script>
(() => {
 const slides=[
  {kicker:'A LITTLE MORE LOVE, EVERY DAY',title:'Better care.<br><span>Happier pets.</span>',text:'Thoughtful care for your best friend, whenever you need it.'},
  {kicker:'TRUSTED SITTERS, PEACE OF MIND',title:'Care you can<br><span>count on.</span>',text:'Find caring pet sitters who fit your schedule and your pet’s routine.'},
  {kicker:'STAY CLOSE, EVEN WHEN AWAY',title:'Every update.<br><span>More comfort.</span>',text:'Keep in touch with your sitter and enjoy every little update.'}
 ]; let index=0,startX=0;
 const hero=document.getElementById('splashSwipe'), dots=document.querySelectorAll('#splashDots span'), next=document.getElementById('splashNext'), prev=document.getElementById('splashPrev');
 function render(){const s=slides[index];document.getElementById('slideKicker').textContent=s.kicker;document.getElementById('slideTitle').innerHTML=s.title;document.getElementById('slideText').textContent=s.text;dots.forEach((d,i)=>d.classList.toggle('active',i===index));document.getElementById('splashDots').setAttribute('aria-label',`Slide ${index+1} of 3`);next.innerHTML=index===2?'Get Started <span aria-hidden="true">→</span>':'Next <span aria-hidden="true">→</span>';next.classList.toggle('full',index===2);prev.style.visibility=index===0?'hidden':'visible';document.getElementById('splashSkip').style.visibility=index===2?'hidden':'visible';}

 function move(delta){if(index+delta<0)return;if(index+delta>=slides.length){window.location.href='{{ url('/register') }}';return;}index+=delta;render();}
 
 next.addEventListener('click',()=>move(1));prev.addEventListener('click',()=>move(-1));hero.addEventListener('pointerdown',e=>{startX=e.clientX});hero.addEventListener('pointerup',e=>{const dx=e.clientX-startX;if(Math.abs(dx)>60)move(dx<0?1:-1)});render();
})();
</script>
<script src="{{ asset('js/petcare-language.js') }}"></script>
@endpush