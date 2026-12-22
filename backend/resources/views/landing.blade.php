<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>PresenceHR – HR &amp; Attendance, simply</title>
<meta name="description" content="PresenceHR: face-recognition attendance, leave, performance appraisals, salary records and reports in one calm HR system.">
<link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@include('partials.cookie-banner')

<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v=3">
<link rel="stylesheet" href="{{ asset('css/index.css') }}?v=3">
<link rel="stylesheet" href="{{ asset('css/office-scene.css') }}?v=2">

<link rel="stylesheet" href="{{ asset('css/landing-intro.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('css/landing-calm.css') }}?v=3">
<script>document.documentElement.className+=' js'</script>
<link rel="stylesheet" href="{{ asset('css/presence-page-palette.css') }}?v=3">
</head>
<body>
<div class="progress" id="bar"></div>

<header id="hd"><div class="wrap">
  <a class="logo" href="#top"><svg class="brand-mark" viewBox="0 0 40 40" aria-hidden="true"><path class="brand-mark-primary" d="M6 21 15 8l6 8 5-7 8 10-8 12-7-8-5 8z" fill="none" stroke-width="3" stroke-linejoin="round"/><path class="brand-mark-accent" d="m14 21 5 5 10-12" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>PresenceHR</a>
  <nav id="nav"><a href="#story">Story</a><a href="#features">Features</a><a href="#try">Try it</a><a href="#roles">Roles</a></nav>
  <a class="btn btn-p" href="{{ route('terviq.login') }}">Sign in</a>
</div></header>

<!-- ================= HERO ================= -->
<section class="hero" id="top">
  <div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>
  <div class="wrap hero-in">
    <div class="hero-copy office-hero-copy">
      <span class="badge"><i></i>PresenceHR · HR workspace</span>
      <h1>HR and <span class="g">attendance</span>, in one place.</h1>
      <p class="lead">Track face check-ins, manage leave and salaries, and review performance in one workspace.</p>
      <ul class="hero-highlights" aria-label="Who PresenceHR serves">
        <li>Employees</li><li>HR teams</li><li>Administrators</li>
      </ul>
      <div class="cta">
        <a class="btn btn-p" href="{{ route('terviq.login') }}">Sign in</a>
        <a class="btn btn-o" href="#features">Explore features</a>
      </div>
      <div class="office-credit"><span>Built by <strong>the PresenceHR project team</strong></span></div>
    </div>
    <figure class="office-scene">
      @include('partials.office-scene')
      <figcaption class="arrival-caption">
        <span class="arrival-heading"><span class="arrival-indicator" aria-hidden="true"></span><span>Office arrivals<small>Entrance attendance</small></span></span>
        <span class="arrival-statuses" aria-label="Example arrivals show on time and late attendance">
          <span class="arrival-status arrival-first" aria-hidden="true"><i></i>On time <small>08:57</small></span>
          <span class="arrival-status arrival-late" aria-hidden="true"><i></i>Late <small>09:12</small></span>
          <span class="arrival-status arrival-last" aria-hidden="true"><i></i>On time <small>08:49</small></span>
        </span>
      </figcaption>
    </figure>
  </div>

</section>

<!-- ================= NUMBERS ================= -->
<section class="band">
  <div class="wrap">
    <div class="stat reveal"><b data-count="12" data-suf="">0</b><span>core tables, one clean database</span></div>
    <div class="stat reveal" style="--d:100ms"><b data-count="3" data-suf="">0</b><span>roles: Admin, HR, Employee</span></div>
    <div class="stat reveal" style="--d:200ms"><b data-count="1" data-suf=" click">0</b><span>to approve or reject leave</span></div>
    <div class="stat reveal" style="--d:300ms"><b data-count="100" data-suf="%">0</b><span>history kept, archive never delete</span></div>
  </div>
</section>

<!-- ================= STORY (pinned scene) ================= -->
<section class="story" id="story">
  <div class="wrap">
    <div class="head center">
      <span class="eyebrow reveal">A day with PresenceHR</span>
      <h2 class="reveal" style="--d:80ms">Scroll. Watch one day get built.</h2>
      <p class="lead reveal" style="--d:160ms">Follow Sara from the front door to the monthly report. Every step on the right happens by itself.</p>
    </div>

    <div class="story-grid">
      <div class="chapters" id="chapters">
        <div class="rail"><i></i></div>
        <article class="chap"><div class="cb"><span class="num">1</span><h3>Walk in</h3><p>A camera at the door finds the face and sends only the user id to the system. No card, no pass, no queue.</p><span class="how">Face service → user id → Laravel</span></div></article>
        <article class="chap"><div class="cb"><span class="num">2</span><h3>The day writes itself</h3><p>Come in, break and get out are recorded at the door. The backend applies the time rules: on time, late or incomplete, with break minutes counted.</p><span class="how">Time rules live in the backend</span></div></article>
        <article class="chap"><div class="cb"><span class="num">3</span><h3>Ask for leave</h3><p>From the dashboard the employee sends a request and watches the balance change right away.</p><span class="how">Medical · normal · live balance</span></div></article>
        <article class="chap"><div class="cb"><span class="num">4</span><h3>One click to decide</h3><p>HR approves or rejects, and the employee is told immediately. Nothing is lost or deleted, only archived.</p><span class="how">Approve · reject · notify</span></div></article>
        <article class="chap"><div class="cb"><span class="num">5</span><h3>See the month</h3><p>Reports turn the month into graphs a manager can read in half a minute.</p><span class="how">Graphs + a data table</span></div></article>
      </div>

      <div class="stage-wrap">
        <div class="stage" id="stage" data-s="-1" aria-hidden="true">
          <div class="sbar"><i></i><i></i><i></i><span id="stitle">Door camera</span>
            <div class="sdots"><i></i><i></i><i></i><i></i><i></i></div><em id="sclock">08:57</em></div>
          <div class="sbody">

            <!-- scene 1: door camera -->
            <div class="sc sc0"><div class="cam0">
              <div class="cf">
                <i class="k k1"></i><i class="k k2"></i><i class="k k3"></i><i class="k k4"></i>
                <svg class="fc" viewBox="0 0 120 140" fill="none" stroke="#7FA6E0" stroke-width="2.2" stroke-linecap="round"><ellipse cx="60" cy="62" rx="34" ry="44"/><path d="M26 58c-3 0-5 4-3 9M94 58c3 0 5 4 3 9M44 54h12M64 54h12M60 62v14M50 88c6 5 14 5 20 0M20 136c4-22 20-30 40-30s36 8 40 30"/></svg>
                <div class="ln0"></div>
              </div>
              <div class="tag0"><span class="av" style="background:var(--present)">✓</span><div><b>Sara A.</b> recognized<br><small>Checked in · 08:57</small></div><span class="pill ok">Present</span></div>
            </div></div>

            <!-- scene 2: the day -->
            <div class="sc sc1">
              <div class="tl-head"><div><small>Sara A. · today</small><b>Day recorded</b></div><span class="pill ok pop1">On time</span></div>
              <div class="track">
                <i class="s s1"></i><i class="s s2"></i><i class="s s3"></i>
                <span class="m m1" style="left:9.5%">Come in<br><b>08:57</b></span>
                <span class="m m2" style="left:48%">Break<br><b>40 min</b></span>
                <span class="m m3" style="left:90.3%">Get out<br><b>17:02</b></span>
              </div>
              <div class="hours"><span>08</span><span>10</span><span>12</span><span>14</span><span>16</span><span>18</span></div>
              <div class="kpis"><div><small>Worked</small><b>7h 55m</b></div><div><small>Break</small><b>40 min</b></div><div><small>Status</small><b>Complete</b></div></div>
            </div>

            <!-- scene 3: leave request -->
            <div class="sc sc2"><div class="lv">
              <div class="ucard">
                <div class="uh"><span class="av">SA</span><div><b>Sara A.</b><small>Employee</small></div></div>
                <div class="bal"><small>Leave balance</small><b><span class="b10">10</span><span class="b8">8</span>&nbsp;days</b></div>
                <div class="bal"><small>Normal leave</small><b>2 days</b></div>
                <button class="send" type="button" tabindex="-1">Send request</button>
              </div>
              <div class="arrow"><i class="fly">➤</i></div>
              <div class="hcard">
                <div class="hh"><span>HR inbox</span><span class="pill wn">1 new</span></div>
                <div class="slotbox">
                  <div class="slot">Waiting…</div>
                  <div class="rq"><span class="av">SA</span><div><b>Sara A.</b><small>2 days · normal</small></div><span class="pill wn">Pending</span></div>
                </div>
              </div>
            </div></div>

            <!-- scene 4: approve -->
            <div class="sc sc3"><div class="ap">
              <div class="aph"><b>Leave requests</b><span class="pill wn">1 pending</span></div>
              <div class="aprow">
                <span class="av">SA</span><div class="who"><b>Sara A.</b><small>Normal leave · 2 days</small></div>
                <span class="stw"><span class="st-p pill wn">Pending</span><span class="st-a pill ok">Approved</span></span>
                <div class="acts"><button class="bt rej" type="button" tabindex="-1">Reject</button><button class="bt apv" type="button" tabindex="-1">Approve</button></div>
              </div>
              <div class="note"><span class="av" style="background:var(--present)">✓</span><div><b>Sara A. was notified</b><small>Balance updated · nothing deleted</small></div></div>
            </div></div>

            <!-- scene 5: report -->
            <div class="sc sc4"><div class="rp">
              <div class="rph"><div><small>Attendance · March</small><b class="big">94%</b></div><span class="pill ok">+3% vs Feb</span></div>
              <div class="chart">
                <i style="--h:58%;--i:0"></i><i style="--h:72%;--i:1"></i><i style="--h:64%;--i:2"></i><i style="--h:88%;--i:3"></i><i style="--h:76%;--i:4"></i><i style="--h:94%;--i:5"></i>
                <i style="--h:70%;--i:6"></i><i style="--h:84%;--i:7"></i><i style="--h:62%;--i:8"></i><i style="--h:90%;--i:9"></i><i style="--h:80%;--i:10"></i><i style="--h:96%;--i:11"></i>
              </div>
              <div class="kp3"><div><small>Present</small><b style="color:#4ade80">92%</b></div><div><small>Late</small><b style="color:#fbbf24">5%</b></div><div><small>Absent</small><b style="color:#f87171">3%</b></div></div>
            </div></div>

          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= FEATURES (bento) ================= -->
<section class="features" id="features">
  <div class="wrap">
    <div class="head"><span class="eyebrow reveal">Features</span><h2 class="reveal" style="--d:80ms">Everything HR does, in one place.</h2><p class="lead reveal" style="--d:160ms">Each part does one job well and talks to the others, so nothing gets typed twice.</p></div>
    <div class="bento">

      <article class="tile t-a reveal">
        <div class="tt"><h3>Face attendance</h3><p>A camera recognizes the employee and records come-in, break and get-out automatically. Only a face embedding is stored, never a photo gallery.</p><span class="chip">HR can enter a manual pass as a fallback</span></div>
        <div class="mini-cam"><i class="k k1"></i><i class="k k2"></i><i class="k k3"></i><i class="k k4"></i>
          <svg viewBox="0 0 120 140" fill="none" stroke="#7FA6E0" stroke-width="2.4" stroke-linecap="round"><ellipse cx="60" cy="62" rx="34" ry="44"/><path d="M44 54h12M64 54h12M60 62v14M50 88c6 5 14 5 20 0M20 136c4-22 20-30 40-30s36 8 40 30"/></svg>
          <div class="ln0"></div></div>
      </article>

      <article class="tile t-b reveal" style="--d:90ms">
        <h3>Leave &amp; approvals</h3><p>Medical and normal leave with live balances and a one-click decision.</p>
        <div class="mini-lv"><span class="av">OM</span><div><b>Omar M.</b><small>2 days</small></div>
          <span class="stw"><span class="pill wn lp1">Pending</span><span class="pill ok lp2">Approved</span></span></div>
      </article>

      <article class="tile t-c reveal">
        <h3>Performance &amp; appraisals</h3><p>Managers record review periods, ratings, achievements and goals for employees.</p>
        <div class="pbs"><div class="pb"><small>Onboarding</small><span><i style="--w:82%"></i></span></div><div class="pb"><small>Q3 audit</small><span><i style="--w:56%"></i></span></div><div class="pb"><small>Rollout</small><span><i style="--w:34%"></i></span></div></div>
      </article>

      <article class="tile t-d reveal" style="--d:90ms">
        <h3>Warnings &amp; strikes</h3><p>Clear rules, applied the same way for everyone, with who and why on record.</p>
        <div class="wk"><i></i><i></i><i></i><span class="strike">Strike</span></div>
      </article>

      <article class="tile t-e reveal" style="--d:180ms">
        <h3>Reports</h3><p>Graphs and a data table show attendance and leave trends at a glance.</p>
        <div class="mbars"><i style="--h:50%"></i><i style="--h:76%"></i><i style="--h:62%"></i><i style="--h:92%"></i><i style="--h:70%"></i><i style="--h:84%"></i></div>
      </article>

      <article class="tile t-f reveal">
        <div class="lock"><svg viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg></div>
        <div class="tt"><h3>Safe by design</h3><p>Every record is protected, and every change keeps its history.</p></div>
        <div class="chips"><span class="chip">Role-based access</span><span class="chip">Secure cookies</span><span class="chip">Archive-only data</span><span class="chip">Reset by email</span></div>
      </article>
    </div>
  </div>
</section>

<!-- ================= TRY IT ================= -->
<section class="try" id="try">
  <div class="wrap try-grid">
    <div class="try-copy">
      <span class="eyebrow reveal">Try it</span>
      <h2 class="reveal" style="--d:80ms">Be the camera.</h2>
      <p class="lead reveal" style="--d:160ms">Tap a person to check them in. The door clock moves on with every check-in, and anyone after 09:00 counts as late. This is exactly the rule the backend applies.</p>
      <div class="cta reveal" style="--d:240ms">
        <button class="btn btn-p" id="play" type="button">Check everyone in</button>
        <button class="btn btn-o" id="reset" type="button">Reset</button>
      </div>
    </div>
    <div class="demo reveal from-r" style="--d:120ms">
      <div class="dh">
        <div class="clock"><small>Door clock</small><span id="dclock">08:49</span></div>
        <div class="cn">
          <div><b id="c-ok" style="color:var(--present)">0</b><small>Present</small></div>
          <div><b id="c-wn" style="color:var(--late)">0</b><small>Late</small></div>
          <div><b id="c-bd" style="color:var(--absent)">6</b><small>Not in</small></div>
        </div>
      </div>
      <div class="seg"><i id="s-ok" style="background:var(--present)"></i><i id="s-wn" style="background:var(--late)"></i><i id="s-bd" style="background:#cbd5e1"></i></div>
      <div id="people"></div>
      <div class="dmsg" id="dmsg">Everyone is in. Zero forms, zero chasing.</div>
    </div>
  </div>
</section>

<!-- ================= ROLES ================= -->
<section class="roles" id="roles">
  <div class="wrap">
    <div class="head"><span class="eyebrow reveal">Roles</span><h2 class="reveal" style="--d:80ms">The right view for each person.</h2></div>
    <div class="rtabs reveal" role="tablist" aria-label="Roles">
      <button role="tab" aria-selected="true" type="button">Admin</button>
      <button role="tab" aria-selected="false" type="button">HR</button>
      <button role="tab" aria-selected="false" type="button">Employee</button>
    </div>
    <div class="rpwrap reveal" style="--d:120ms">
      <div class="rpanel on" role="tabpanel" style="--c:var(--primary)">
        <div class="rl"><h3>Admin</h3><p>Runs the company rules and the people who run HR.</p><ul><li>Sets company rules and strike values</li><li>Manages HR accounts</li><li>Sees every report</li></ul></div>
        <div class="mnav"><ul><li style="--n:0" class="cur">Dashboard</li><li style="--n:1">HR team</li><li style="--n:2">Departments</li><li style="--n:3">Settings</li><li style="--n:4">Reports</li></ul><div class="mm"><i></i><i></i><i></i></div></div>
      </div>
      <div class="rpanel" role="tabpanel" style="--c:var(--accent)" hidden>
        <div class="rl"><h3>HR</h3><p>Looks after employees from first day to archive.</p><ul><li>Manages employees</li><li>Approves leave in one click</li><li>Fixes attendance and issues warnings</li></ul></div>
        <div class="mnav"><ul><li style="--n:0" class="cur">Dashboard</li><li style="--n:1">Employees</li><li style="--n:2">Leave</li><li style="--n:3">Attendance</li><li style="--n:4">Reports</li></ul><div class="mm"><i></i><i></i><i></i></div></div>
      </div>
      <div class="rpanel" role="tabpanel" style="--c:var(--late)" hidden>
        <div class="rl"><h3>Employee</h3><p>Everything about their own workday, leave and performance reviews.</p><ul><li>Sees own attendance</li><li>Requests leave and sees the balance</li><li>Reads published appraisals</li></ul></div>
        <div class="mnav"><ul><li style="--n:0" class="cur">Dashboard</li><li style="--n:1">Appraisals</li><li style="--n:2">Profile</li></ul><div class="mm"><i></i><i></i><i></i></div></div>
      </div>
    </div>
  </div>
</section>

<!-- ================= FINAL CTA ================= -->
<section class="cta-s" id="start">
  <div class="aurora" aria-hidden="true"><i></i><i></i></div>
  <div class="wrap">
    <h2 class="reveal">Give your team their time back.</h2>
    <p class="lead reveal" style="--d:100ms">Sign in and see your dashboard in seconds. No setup calls, no paper.</p>
    <div class="cta reveal" style="--d:200ms"><a class="btn btn-w" href="{{ route('terviq.login') }}">Sign in to PresenceHR</a><a class="btn btn-o" href="#top">Back to top</a></div>
    <div class="pts reveal" style="--d:300ms"><span>Face attendance</span><span>Leave &amp; approvals</span><span>Performance reviews</span><span>Salary records</span><span>Reports</span></div>
  </div>
</section>

<footer><div class="wrap"><a class="logo" href="#top"><svg class="brand-mark" viewBox="0 0 40 40" aria-hidden="true"><path class="brand-mark-primary" d="M6 21 15 8l6 8 5-7 8 10-8 12-7-8-5 8z" fill="none" stroke-width="3" stroke-linejoin="round"/><path class="brand-mark-accent" d="m14 21 5 5 10-12" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>PresenceHR</a><span>© 2026 PresenceHR. HR &amp; Attendance system.</span></div></footer>

<script>
(function(){
  var rm=matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine=matchMedia('(hover: hover) and (pointer: fine)').matches;
  var $=function(s,c){return (c||document).querySelector(s)};
  var $$=function(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s))};
  var clamp=function(v){return Math.max(0,Math.min(1,v))};

  /* reveal on scroll */
  var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})},{threshold:0,rootMargin:'0px 0px -4% 0px'});
  $$('.reveal').forEach(function(el){io.observe(el)});

  /* count-up numbers */
  var co=new IntersectionObserver(function(es){es.forEach(function(e){if(!e.isIntersecting)return;co.unobserve(e.target);
    var n=e.target,t=+n.dataset.count,s=n.dataset.suf||'',st=null;
    if(rm||!t){n.textContent=t+s;return}
    (function f(ts){st=st||ts;var p=Math.min((ts-st)/1400,1);n.textContent=Math.round(t*(1-Math.pow(1-p,3)))+s;if(p<1)requestAnimationFrame(f)})(performance.now())})},{threshold:.5});
  $$('[data-count]').forEach(function(n){co.observe(n)});

  /* pinned story */
  var story=$('#story'),stage=$('#stage'),scs=$$('.sc',stage),chaps=$$('.chap'),dots=$$('.sdots i'),
      stitle=$('#stitle'),sclock=$('#sclock'),rail=$('.rail i'),cur=-2;
  var titles=['Door camera','Attendance · today','Leave request','HR · approvals','Reports · March'];
  var clocks=['08:57','17:02','09:40','10:05','31 Mar'];
  function scene(i){
    if(i===cur)return;cur=i;stage.dataset.s=i;
    scs.forEach(function(s,k){s.classList.toggle('on',k===i)});
    chaps.forEach(function(c,k){c.classList.toggle('act',k===i);c.classList.toggle('done',k<i)});
    dots.forEach(function(d,k){d.classList.toggle('on',k===i)});
    if(i>=0){stitle.textContent=titles[i];sclock.textContent=clocks[i]}
  }

  /* scroll-linked: progress bar, header, scrollspy, story, hero drift */
  var bar=$('#bar'),hd=$('#hd'),hero=$('#top'),links=$$('#nav a'),
      secs=links.map(function(a){return $(a.getAttribute('href'))}),tick=false;
  function frame(){
    tick=false;var y=scrollY,h=document.documentElement.scrollHeight-innerHeight;
    bar.style.transform='scaleX('+(h>0?y/h:0)+')';
    hd.classList.toggle('solid',y>40);
    if(!rm&&y<innerHeight*1.3)hero.style.setProperty('--py',y);
    var cu=-1;secs.forEach(function(s,i){var r=s.getBoundingClientRect();if(r.top<innerHeight*.4&&r.bottom>innerHeight*.4)cu=i});
    links.forEach(function(a,i){a.classList.toggle('on',i===cu)});

    var sr=stage.getBoundingClientRect();
if(sr.top<innerHeight*.95&&sr.bottom>innerHeight*.05){      var mid=innerHeight*(innerWidth<900?.7:.5),best=0,bd=1e9;
      chaps.forEach(function(c,k){var r=c.getBoundingClientRect(),d=Math.abs(r.top+r.height/2-mid);if(d<bd){bd=d;best=k}});
      scene(best);
      var a=chaps[0].getBoundingClientRect(),z=chaps[chaps.length-1].getBoundingClientRect();
      var c0=a.top+a.height/2,cn=z.top+z.height/2;
      rail.style.height=(clamp((mid-c0)/(cn-c0))*100)+'%';
    }else scene(-1);
  }
  addEventListener('scroll',function(){if(!tick){tick=true;requestAnimationFrame(frame)}},{passive:true});
  addEventListener('resize',frame);frame();

  /* "Be the camera" demo */
  var P=[['Sara A.','Engineering','#3968AC'],['Omar M.','Design','#0F766E'],['Lina K.','Finance','#7C3AED'],['Hadi R.','Operations','#DB2777'],['Maya S.','Support','#EA580C'],['Karim B.','Sales','#0891B2']];
  var list=$('#people'),dclock=$('#dclock'),msg=$('#dmsg'),timer=0,START=8*60+49,STEP=3,clock=START,cnt;
  var el={ok:$('#c-ok'),wn:$('#c-wn'),bd:$('#c-bd')},seg={ok:$('#s-ok'),wn:$('#s-wn'),bd:$('#s-bd')};
  function hm(m){return ('0'+Math.floor(m/60)).slice(-2)+':'+('0'+m%60).slice(-2)}
  function ini(n){var p=n.split(' ');return p[0].charAt(0)+p[1].charAt(0)}
  function paint(bump){
    ['ok','wn','bd'].forEach(function(k){
      el[k].textContent=cnt[k];seg[k].style.setProperty('--v',cnt[k]);
      if(bump===k){el[k].classList.remove('bump');void el[k].offsetWidth;el[k].classList.add('bump')}
    });
    dclock.textContent=hm(clock);
  }
  function build(){
    list.innerHTML=P.map(function(p,i){
      return '<div class="pr" data-i="'+i+'"><span class="av" style="background:'+p[2]+'">'+ini(p[0])+'</span><div class="pn"><b>'+p[0]+'</b><small>'+p[1]+'</small></div><span class="pill bd ps">Not in</span><button class="ck" type="button">Check in</button></div>';
    }).join('');
  }
  function reset(){
    clearInterval(timer);timer=0;clock=START;cnt={ok:0,wn:0,bd:P.length};
    build();msg.classList.remove('show');paint();
  }
  function checkIn(row){
    if(!row||row.classList.contains('is-in'))return;
    var late=clock>540,stamp=hm(clock),ps=$('.ps',row),ck=$('.ck',row);
    ps.className='pill ps '+(late?'wn':'ok');ps.textContent=late?'Late':'Present';
    ck.textContent=stamp;ck.disabled=true;
    row.classList.add('is-in','arrive');
    var k=late?'wn':'ok';cnt[k]++;cnt.bd--;clock+=STEP;paint(k);
    if(cnt.bd===0)msg.classList.add('show');
  }
  list.addEventListener('click',function(e){var b=e.target.closest('.ck');if(b)checkIn(b.closest('.pr'))});
  $('#play').addEventListener('click',function(){
    if(timer)return;
    timer=setInterval(function(){
      var next=$('.pr:not(.is-in)',list);
      if(!next){clearInterval(timer);timer=0;return}
      checkIn(next);
    },rm?50:650);
  });
  $('#reset').addEventListener('click',reset);
  reset();

  /* role tabs */
  var tabs=$$('.rtabs button'),panels=$$('.rpanel');
  tabs.forEach(function(t,k){t.addEventListener('click',function(){
    tabs.forEach(function(b,j){b.setAttribute('aria-selected',j===k?'true':'false')});
    panels.forEach(function(p,j){p.hidden=j!==k;p.classList.toggle('on',j===k)});
  })});

  /* mouse: hero glow + tile spotlight (desktop only) */
  if(fine&&!rm){
    hero.addEventListener('pointermove',function(e){
      var r=hero.getBoundingClientRect();
      hero.style.setProperty('--hx',(e.clientX-r.left)+'px');
      hero.style.setProperty('--hy',(e.clientY-r.top)+'px');
    },{passive:true});
    $$('.tile').forEach(function(t){
      t.addEventListener('pointermove',function(e){
        var r=t.getBoundingClientRect();
        t.style.setProperty('--mx',(e.clientX-r.left)+'px');
        t.style.setProperty('--my',(e.clientY-r.top)+'px');
      },{passive:true});
    });
  }
})();
</script>
</body>
</html>
