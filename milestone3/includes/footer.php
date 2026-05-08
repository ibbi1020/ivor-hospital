</main>
<footer class="bottom"><small>IVOR Paine Memorial Hospital — CS204 Milestone 3</small></footer>
<script>
// Close any open <details> in the topnav when clicking outside, or when
// another <details> is opened. Keeps clicking a menu item still working —
// navigation happens before the close fires.
(function () {
  document.addEventListener('click', function (e) {
    document.querySelectorAll('.topnav details[open]').forEach(function (d) {
      if (!d.contains(e.target)) d.removeAttribute('open');
    });
  });
  document.querySelectorAll('.topnav details').forEach(function (d) {
    d.addEventListener('toggle', function () {
      if (!d.open) return;
      document.querySelectorAll('.topnav details[open]').forEach(function (other) {
        if (other !== d) other.removeAttribute('open');
      });
    });
  });
})();
</script>
</body></html>
