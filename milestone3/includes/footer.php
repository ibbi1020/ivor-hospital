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

// Searchable combobox: text input filters a <ul> of options; click or Enter
// commits the selected value into the sibling hidden <input>.
(function () {
  document.querySelectorAll('.combo').forEach(function (combo) {
    var input  = combo.querySelector('.combo-input');
    var hidden = combo.querySelector('input[type=hidden]');
    var list   = combo.querySelector('.combo-list');
    var items  = Array.prototype.slice.call(list.querySelectorAll('li'));
    var activeIdx = -1;

    function visibleItems() { return items.filter(function (li) { return !li.hidden; }); }
    function setActive(idx) {
      var vis = visibleItems();
      activeIdx = Math.max(-1, Math.min(idx, vis.length - 1));
      items.forEach(function (li) { li.classList.remove('active'); });
      if (activeIdx >= 0) {
        vis[activeIdx].classList.add('active');
        vis[activeIdx].scrollIntoView({ block: 'nearest' });
      }
    }
    function filter(q) {
      q = q.trim().toLowerCase();
      var anyVisible = false;
      items.forEach(function (li) {
        var match = !q || li.textContent.toLowerCase().indexOf(q) !== -1;
        li.hidden = !match;
        if (match) anyVisible = true;
      });
      var emptyMsg = list.querySelector('.combo-empty');
      if (!anyVisible) {
        if (!emptyMsg) {
          emptyMsg = document.createElement('li');
          emptyMsg.className = 'combo-empty';
          emptyMsg.textContent = 'No matches';
          list.appendChild(emptyMsg);
        }
      } else if (emptyMsg) {
        emptyMsg.remove();
      }
      activeIdx = -1;
    }
    function select(li) {
      hidden.value = li.dataset.value;
      input.value = li.textContent;
      list.hidden = true;
    }

    input.addEventListener('focus', function () { list.hidden = false; });
    input.addEventListener('input', function () {
      hidden.value = ''; // clear committed value when user edits
      filter(input.value);
      list.hidden = false;
    });
    input.addEventListener('keydown', function (e) {
      var vis = visibleItems();
      if (e.key === 'ArrowDown') { e.preventDefault(); setActive(activeIdx + 1); list.hidden = false; }
      else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(activeIdx - 1); }
      else if (e.key === 'Enter') {
        if (vis.length === 0) return;
        e.preventDefault();
        select(activeIdx >= 0 ? vis[activeIdx] : vis[0]);
      } else if (e.key === 'Escape') {
        list.hidden = true;
      }
    });
    list.addEventListener('mousedown', function (e) { // mousedown so blur doesn't fire first
      var li = e.target.closest('li[data-value]');
      if (li) { e.preventDefault(); select(li); }
    });
    document.addEventListener('click', function (e) {
      if (!combo.contains(e.target)) list.hidden = true;
    });
  });
})();
</script>
</body></html>
