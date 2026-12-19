<?php
/**
 * Theme bootstrap — must be the FIRST thing inside <head>.
 *
 * Two-stage, deliberately:
 *   1. PHP reads the mr_theme cookie and stamps data-theme on <html> in the
 *      layout itself, so the very first byte already carries the right theme.
 *   2. This inline script reconciles with localStorage (authoritative on this
 *      device) and with the OS setting when the mode is "system" — before the
 *      browser paints, so there is never a flash of the wrong theme.
 *
 * It is inline and tiny on purpose: an external file would load too late.
 */
?>
<script>
(function () {
  var MODES = ['light', 'dark', 'system'];
  var mode;
  try { mode = localStorage.getItem('mr-theme'); } catch (e) { mode = null; }
  if (MODES.indexOf(mode) === -1) {
    var m = document.cookie.match(/(?:^|;\s*)mr_theme=(light|dark|system)/);
    mode = m ? m[1] : 'system';
  }
  var effective = mode === 'system'
    ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
    : mode;
  document.documentElement.setAttribute('data-theme', effective);
  document.documentElement.setAttribute('data-theme-mode', mode);
  // Remembered desktop sidebar collapse (hamburger) — applied before paint.
  try {
    if (localStorage.getItem('mr_sidebar_collapsed') === '1' && window.matchMedia('(min-width: 992px)').matches) {
      document.documentElement.classList.add('mr-sb-collapsed');
    }
  } catch (e) { /* storage unavailable */ }
})();
</script>
