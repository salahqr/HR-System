<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>PresenceHR – HR &amp; Attendance, simply</title>
<meta name="description" content="PresenceHR: face-recognition attendance, leave, projects and reports in one calm HR system.">
<link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@include('partials.cookie-banner')

<link rel="stylesheet" href="{{ asset('css/landing.css') }}">
<link rel="stylesheet" href="{{ asset('css/index.css') }}">
</head>
<body>
<div class="progress" id="bar"></div>
<header id="hd"><div class="wrap">
  <a class="logo" href="#top"><i>P</i>PresenceHR</a>
  <nav id="nav"><a href="#features">Features</a><a href="#story">How it works</a><a href="#camera">Face check-in</a><a href="#roles">Roles</a><a href="#live">Live status</a></nav>
  <a class="btn btn-p" href="{{ route('terviq.login') }}">Sign in</a>
</div></header>

<section class="hero grid-pat bg-d" id="top">
  <div class="blob b1" data-speed="-.12"></div><div class="blob b2" data-speed=".1"></div>
  <div class="wrap">
    <div>
      <span class="badge reveal"><i></i>Face-recognition attendance, live</span>
      <h1 class="reveal" style="--d:80ms">Know who’s in, <span>without ever asking.</span></h1>
      <p class="lead reveal" style="--d:160ms">Attendance by camera, leave you can approve in one click, projects and reports that stay quiet and clear. No paper, no passes, no chasing.</p>
      <div class="cta reveal" style="--d:240ms"><a class="btn btn-p" href="{{ route('terviq.login') }}">Get started</a><a class="btn btn-o" href="#story">See how it works</a></div>
      <div class="trust reveal" style="--d:320ms"><div><b data-count="1" data-suf=" camera">0</b>face recognition</div><div><b data-count="3" data-suf=" sec">0</b>to check in</div><div><b data-count="0" data-suf=" paper">0</b>forms</div></div>
    </div>
    <div class="stage reveal from-r" style="--d:200ms" data-speed=".05" aria-hidden="true"><div class="chip c-a"><span class="av" style="background:var(--ok)">✓</span><div><b>Sara A.</b><small>Checked in · 08:57</small></div></div><div class="chip c-b"><span class="av" style="background:var(--teal)">✓</span><div><b>Leave approved</b><small>Omar M. · 2 days</small></div></div><div class="mock">
      <div class="sb"><span></span><span></span><span></span><span></span></div>
      <div class="main">
        <div class="cards">
          <div class="card reveal from-s" style="--d:500ms"><small>Present</small><b style="color:var(--ok)">42</b></div>
          <div class="card reveal from-s" style="--d:620ms"><small>Late</small><b style="color:var(--warn)">5</b></div>
          <div class="card reveal from-s" style="--d:740ms"><small>Absent</small><b style="color:var(--bad)">3</b></div>
        </div>
        <div class="card reveal" style="--d:860ms"><small>This week</small><div class="bars"><i style="--h:60%;--i:0"></i><i style="--h:82%;--i:1"></i><i style="--h:70%;--i:2"></i><i style="--h:95%;--i:3"></i><i style="--h:78%;--i:4"></i><i style="--h:40%;--i:5"></i></div></div>
        <div class="card rows reveal" style="--d:980ms">
          <div class="row"><span class="av">SA</span>Sara A.<span class="pill ok">Present</span></div>
          <div class="row"><span class="av" style="background:var(--teal)">OM</span>Omar M.<span class="pill wn">Late</span></div>
          <div class="row"><span class="av" style="background:#64748B">LK</span>Lina K.<span class="pill bd">Absent</span></div>
        </div>
      </div>
    </div></div>
  </div>
  <div class="marquee" aria-hidden="true"><div class="mq"><span>Face check-in</span><span>Leave approvals</span><span>Projects &amp; tasks</span><span>Warnings &amp; strikes</span><span>Reports</span><span>Role-based access</span><span>Archive-only history</span><span>Face check-in</span><span>Leave approvals</span><span>Projects &amp; tasks</span><span>Warnings &amp; strikes</span><span>Reports</span><span>Role-based access</span><span>Archive-only history</span></div></div>
</section>

<section class="bg-s grid-pat" id="stats">
  <div class="wrap stats">
    <div class="stat reveal"><b data-count="12" data-suf="">0</b><span>core tables, one clean database</span></div>
    <div class="stat reveal" style="--d:100ms"><b data-count="3" data-suf="">0</b><span>roles: Admin, HR, Employee</span></div>
    <div class="stat reveal" style="--d:200ms"><b data-count="1" data-suf=" click">0</b><span>to approve or reject leave</span></div>
    <div class="stat reveal" style="--d:300ms"><b data-count="100" data-suf="%">0</b><span>history kept, archive never delete</span></div>
  </div>
</section>

<section class="bg-w" id="features">
  <div class="wrap">
    <div class="head"><span class="eyebrow reveal">Features</span><h2 class="reveal" style="--d:80ms">Everything HR does, in one place.</h2><p class="lead reveal" style="--d:160ms">Each part of PresenceHR does one job well and talks to the others, so nothing gets typed twice.</p></div>
    <div class="feat">
      <article class="fcard reveal"><div class="ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6M4 7V4h3M20 7V4h-3"/></svg></div><h3>Face attendance</h3><p>A camera recognizes the employee and records come-in, break and get-out automatically.</p></article>
      <article class="fcard reveal" style="--d:90ms"><div class="ico t"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M9 15l2 2 4-4"/></svg></div><h3>Leave &amp; approvals</h3><p>Medical and normal leave with live balances and a simple approve or reject flow.</p></article>
      <article class="fcard reveal" style="--d:180ms"><div class="ico"><svg viewBox="0 0 24 24"><path d="M12 3l9 4-9 4-9-4 9-4zM3 12l9 4 9-4M3 17l9 4 9-4"/></svg></div><h3>Projects &amp; tasks</h3><p>Department heads and project managers can create projects in their assigned departments, assign tasks and track progress.</p></article>
      <article class="fcard reveal"><div class="ico t"><svg viewBox="0 0 24 24"><path d="M12 3l9 16H3L12 3zM12 10v4M12 17h.01"/></svg></div><h3>Warnings &amp; strikes</h3><p>Clear company rules applied the same way for everyone, with who and why on record.</p></article>
      <article class="fcard reveal" style="--d:90ms"><div class="ico"><svg viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/></svg></div><h3>Reports</h3><p>Graphs and a data table that show attendance and leave trends at a glance.</p></article>
      <article class="fcard reveal" style="--d:180ms"><div class="ico t"><svg viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg></div><h3>Safe by design</h3><p>Role-based access, secure cookies and archive-only data keep every record protected.</p></article>
    </div>
  </div>
</section>

<section class="bg-d grid-pat" id="story">
  <div class="wrap story">
    <div class="sticky">
      <span class="eyebrow reveal">A day with PresenceHR</span>
      <h2 class="reveal" style="--d:80ms">From the front door to the monthly report.</h2>
      <p class="lead reveal" style="--d:160ms">Scroll and follow one employee through an ordinary day. Every step happens by itself.</p>
    </div>
    <div class="steps" id="steps">
      <div class="line"><div class="fill"></div></div>
      <div class="step reveal from-r" data-n="1"><h3>Walk in</h3><p>The camera sees the face, recognizes the employee and sends the user id to the system.</p></div>
      <div class="step reveal from-r" data-n="2" style="--d:60ms"><h3>Day recorded</h3><p>The time rules run in the backend: on time, late or incomplete, with break minutes counted.</p></div>
      <div class="step reveal from-r" data-n="3"><h3>Ask for leave</h3><p>The employee sends a request from the dashboard and sees the remaining balance instantly.</p></div>
      <div class="step reveal from-r" data-n="4"><h3>One click to decide</h3><p>HR approves or rejects, and the employee is told right away. Nothing is lost or deleted.</p></div>
      <div class="step reveal from-r" data-n="5"><h3>See the big picture</h3><p>Reports turn the month into graphs a manager can read in half a minute.</p></div>
    </div>
  </div>
</section>

<section class="bg-s grid-pat" id="camera">
  <div class="wrap two">
    <div class="cam reveal from-l" aria-label="Face recognition preview">
      <div class="corner c1"></div><div class="corner c2"></div><div class="corner c3"></div><div class="corner c4"></div>
      <svg class="face" viewBox="0 0 120 140" fill="none" stroke="#7FA6E0" stroke-width="2.2" stroke-linecap="round"><ellipse cx="60" cy="62" rx="34" ry="44"/><path d="M26 58c-3 0-5 4-3 9M94 58c3 0 5 4 3 9M44 54h12M64 54h12M60 62v14M50 88c6 5 14 5 20 0M20 136c4-22 20-30 40-30s36 8 40 30"/></svg>
      <div class="scan"></div>
      <div class="tag"><span class="av" style="background:var(--ok)">✓</span><div><b>Sara A.</b> recognized<br><small style="color:var(--muted)">Checked in · 08:57</small></div><span class="pill ok">Present</span></div>
    </div>
    <div>
      <span class="eyebrow reveal">Face check-in</span>
      <h2 class="reveal" style="--d:80ms">No cards. No passes. Just walk in.</h2>
      <p class="lead reveal" style="--d:160ms">A separate face service finds who is in front of the camera and tells the system. Only a face embedding is stored, never a photo album of your people.</p>
      <ul class="ticks reveal" style="--d:240ms"><li>Come-in, break and get-out recorded automatically</li><li>Only a face embedding is stored, not a photo gallery</li><li>HR can enter a manual pass as a fallback</li></ul>
    </div>
  </div>
</section>

<section class="bg-w" id="roles">
  <div class="wrap">
    <div class="head"><span class="eyebrow reveal">Roles</span><h2 class="reveal" style="--d:80ms">The right view for each person.</h2></div>
    <div class="roles">
      <div class="role reveal" style="--c:var(--primary)"><h3>Admin</h3><ul><li>Sets company rules</li><li>Manages HR accounts</li><li>Sees every report</li></ul></div>
      <div class="role reveal" style="--c:var(--teal);--d:100ms"><h3>HR</h3><ul><li>Manages employees</li><li>Approves leave</li><li>Fixes attendance</li></ul></div>
      <div class="role reveal" style="--c:var(--warn);--d:200ms"><h3>Employee</h3><ul><li>Sees own attendance</li><li>Requests leave</li><li>Follows own projects</li></ul></div>
    </div>
  </div>
</section>

<section class="bg-d grid-pat" id="live">
  <div class="blob b1" data-speed="-.08" style="opacity:.3"></div>
  <div class="wrap two" style="position:relative;z-index:1">
    <div>
      <span class="eyebrow reveal">Live status</span>
      <h2 class="reveal" style="--d:80ms">Know today in one glance.</h2>
      <p class="lead reveal" style="--d:160ms">Four colors, one meaning each, used the same way on every page.</p>
      <div data-lazy><div class="sk"></div></div>
      <template id="live-t"><div class="status">
        <div class="st reveal from-s" style="--c:var(--ok)"><b>Present</b><span>Approved &amp; on time</span></div>
        <div class="st reveal from-s" style="--c:var(--warn);--d:90ms"><b>Late</b><span>Pending review</span></div>
        <div class="st reveal from-s" style="--c:var(--bad);--d:180ms"><b>Absent</b><span>Rejected or missing</span></div>
        <div class="st reveal from-s" style="--c:var(--primary);--d:270ms"><b>Info</b><span>Notes &amp; updates</span></div>
      </div></template>
    </div>
    <div class="feed reveal from-r" style="--d:120ms">
      <div class="fh"><b>Today’s activity</b><span class="pill ok" style="margin:0">Live</span></div>
      <div class="fr reveal" style="--d:200ms"><span class="av" style="background:var(--ok)">SA</span><div>Sara A.<small>Checked in</small></div><time>08:57</time><span class="pill ok">Present</span></div>
      <div class="fr reveal" style="--d:300ms"><span class="av" style="background:var(--warn)">OM</span><div>Omar M.<small>Checked in</small></div><time>09:21</time><span class="pill wn">Late</span></div>
      <div class="fr reveal" style="--d:400ms"><span class="av">LK</span><div>Lina K.<small>Leave request</small></div><time>09:40</time><span class="pill wn">Pending</span></div>
      <div class="fr reveal" style="--d:500ms"><span class="av" style="background:var(--teal)">HR</span><div>Hadi R.<small>Leave request</small></div><time>10:05</time><span class="pill ok">Approved</span></div>
      <div class="fr reveal" style="--d:600ms"><span class="av" style="background:var(--bad)">MS</span><div>Maya S.<small>No check-in</small></div><time>10:30</time><span class="pill bd">Absent</span></div>
    </div>
  </div>
</section>

<section class="cta-s" id="start">
  <div class="blob b2" data-speed=".08" style="opacity:.35"></div>
  <div class="wrap">
    <span class="badge reveal"><i></i>Ready when you are</span>
    <h2 class="reveal" style="--d:80ms">Give your team their time back.</h2>
    <p class="lead reveal" style="--d:160ms">Sign in and see your dashboard in seconds. No setup calls, no paper.</p>
    <div class="cta reveal" style="--d:240ms"><a class="btn btn-w" href="{{ route('terviq.login') }}">Sign in to PresenceHR</a><a class="btn btn-o" href="#top">Back to top</a></div>
    <div class="pts reveal" style="--d:320ms"><span>Face attendance</span><span>Leave &amp; approvals</span><span>Projects</span><span>Reports</span></div>
  </div>
</section>

<footer><div class="wrap"><a class="logo" href="#top" style="color:#fff"><i>P</i>PresenceHR</a><span>© 2026 PresenceHR. HR &amp; Attendance system.</span></div></footer>

<script>
(function(){
  var rm=matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $=function(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s))};
  // reveal on scroll (elements build in as they enter)
  var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})},{threshold:.15,rootMargin:'0px 0px -6% 0px'});
  function watch(r){$('.reveal',r).forEach(function(el){io.observe(el)})}
  watch();
  // counters
  var co=new IntersectionObserver(function(es){es.forEach(function(e){if(!e.isIntersecting)return;co.unobserve(e.target);
    var t=+e.target.dataset.count,s=e.target.dataset.suf||'',n=e.target,st=null;
    if(rm||!t){n.textContent=t+s;return}
    (function f(ts){st=st||ts;var p=Math.min((ts-st)/1400,1);n.textContent=Math.round(t*(1-Math.pow(1-p,3)))+s;if(p<1)requestAnimationFrame(f)})(performance.now())})},{threshold:.6});
  $('[data-count]').forEach(function(n){co.observe(n)});
  // lazy sections: content is created only when near the viewport
  var lo=new IntersectionObserver(function(es){es.forEach(function(e){if(!e.isIntersecting)return;lo.unobserve(e.target);
    var t=document.getElementById('live-t');e.target.replaceChildren(t.content.cloneNode(true));e.target.style.minHeight='0';watch(e.target)})},{rootMargin:'300px'});
  $('[data-lazy]').forEach(function(n){lo.observe(n)});
  // scroll-linked: progress bar, header, parallax, timeline, scrollspy
  var bar=document.getElementById('bar'),hd=document.getElementById('hd'),steps=document.getElementById('steps'),
      par=$('[data-speed]'),links=$('#nav a'),secs=links.map(function(a){return document.querySelector(a.getAttribute('href'))}),tick=false;
  function frame(){
    tick=false;var y=scrollY,h=document.documentElement.scrollHeight-innerHeight;
    bar.style.transform='scaleX('+(h>0?y/h:0)+')';
    hd.classList.toggle('solid',y>40);
    if(!rm&&y<innerHeight*1.3)par.forEach(function(el){el.style.translate='0 '+(y*el.dataset.speed*-1)+'px'});
    var r=steps.getBoundingClientRect(),p=Math.max(0,Math.min(1,(innerHeight*.6-r.top)/r.height));
    steps.style.setProperty('--p',p);
    var cur=-1;secs.forEach(function(s,i){if(s.getBoundingClientRect().top<innerHeight*.4)cur=i});
    links.forEach(function(a,i){a.classList.toggle('on',i===cur)});
  }
  addEventListener('scroll',function(){if(!tick){tick=true;requestAnimationFrame(frame)}},{passive:true});
  addEventListener('resize',frame);frame();
})();
</script>
</body>
</html>
