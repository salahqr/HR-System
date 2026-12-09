<div id="cookie-banner" class="cookie-banner" role="dialog" aria-live="polite" aria-label="Cookie notice" hidden>
  <p>
    PresenceHR uses cookies to keep you signed in. With your OK, we also use optional cookies to improve the site.
  </p>
  <div class="cookie-actions">
    <button type="button" id="cookie-reject" class="cookie-btn cookie-btn--ghost">Reject optional</button>
    <button type="button" id="cookie-accept" class="cookie-btn">Accept all</button>
  </div>
</div>

<script>
(function () {
  var KEY = 'presencehr_cookie_consent';
  var banner = document.getElementById('cookie-banner');

  function getChoice() {
    try { return localStorage.getItem(KEY); } catch (e) { return null; }
  }
  function setChoice(value) {
    try { localStorage.setItem(KEY, value); } catch (e) {}
    banner.hidden = true;
    if (value === 'accepted') loadOptionalScripts();
  }
  function loadOptionalScripts() {
    // put analytics or other optional scripts here, so they only load after Accept
  }

  var choice = getChoice();
  if (choice === null) {
    banner.hidden = false;
  } else if (choice === 'accepted') {
    loadOptionalScripts();
  }

  document.getElementById('cookie-accept').addEventListener('click', function () { setChoice('accepted'); });
  document.getElementById('cookie-reject').addEventListener('click', function () { setChoice('rejected'); });
})();
</script>