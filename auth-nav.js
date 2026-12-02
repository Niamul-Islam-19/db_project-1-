/* Smart Crop Tracking System - public-page nav auth state.
   Shows Login/Register when logged out, Dashboard/Logout when logged in. */
(function () {
  var box = document.getElementById('navActions');
  if (!box) return;

  fetch('backend/me.php', { credentials: 'same-origin' })
    .then(function (r) { return r.ok ? r.json() : null; })
    .then(function (me) {
      if (!me) return; // not logged in - keep the default Login/Register buttons
      var first = (me.full_name || 'Farmer').split(' ')[0];
      box.innerHTML =
        '<span style="font-size:.85rem;color:var(--muted);margin-right:4px">Hi, ' + first + '</span>' +
        '<a class="button button--outline button--sm" href="backend/logout.php">Logout</a>' +
        '<a class="button button--primary button--sm" href="dashboard/dashboard.html">Dashboard</a>';
    })
    .catch(function () {});
})();
