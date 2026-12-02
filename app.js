/* Smart Crop Tracking System - dashboard data layer (field-centric).
   One ACTIVE FIELD is chosen in the top bar; every page then shows only that
   field's journey and records. */
(function () {
  var page = document.body.getAttribute('data-page') || '';
  var q = new URLSearchParams(location.search);
  var fid = '', jid = '';
  var fieldsAll = [], journeysAll = [], fjs = [];

  function api(path) {
    return fetch('../backend/' + path, { credentials: 'same-origin' }).then(function (r) {
      if (r.status === 401) { location.href = '../farmer_login.html'; throw new Error('auth'); }
      if (!r.ok) throw new Error(r.status);
      return r.json();
    });
  }
  function $(s) { return document.querySelector(s); }
  function money(n) { return '৳' + Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 }); }
  function moneyN(n) { return (n === null || n === undefined) ? '—' : money(n); }
  function fmtDate(d) { return d ? new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'; }
  function statusCls(s) { return s === 'Harvested' || s === 'Closed' ? 'done' : (s === 'Planned' ? 'planned' : ''); }
  function empty(msg) { return '<div class="empty-state"><p>' + msg + '</p></div>'; }
  function setContent(html) { $('.main-content').innerHTML = html; }
  function same(a, b) { return String(a) === String(b); }
  function curField() { return fieldsAll.filter(function (f) { return same(f.field_id, fid); })[0]; }
  function curJourney() { return fjs.filter(function (j) { return same(j.journey_id, jid); })[0]; }

  function noJourneyMsg() {
    var f = curField();
    if (!f) return 'You have no fields yet. <a href="add_field.html">Add your first field</a>.';
    return 'No crop journey on <b>' + f.field_name + '</b> yet. <a href="start_journey.html?field_id=' + fid + '">Start a journey</a> (no recommendation needed) or <a href="recommendation.html?field_id=' + fid + '">get a recommendation</a>.';
  }

  /* ---- decide the active field and its current journey ---- */
  function pickContext() {
    var qj = q.get('journey_id'), qf = q.get('field_id'), j0;
    if (qj) { j0 = journeysAll.filter(function (j) { return same(j.journey_id, qj); })[0]; if (j0) fid = String(j0.field_id); }
    if (!fid && qf && fieldsAll.some(function (f) { return same(f.field_id, qf); })) fid = qf;
    if (!fid) { var s = localStorage.getItem('field_id'); if (s && fieldsAll.some(function (f) { return same(f.field_id, s); })) fid = s; }
    if (!fid && fieldsAll.length) fid = String(fieldsAll[0].field_id);
    if (fid) localStorage.setItem('field_id', fid);
    fjs = journeysAll.filter(function (j) { return same(j.field_id, fid); });
    if (qj && fjs.some(function (j) { return same(j.journey_id, qj); })) jid = qj;
    if (!jid) { var sj = sessionStorage.getItem('journey_' + fid); if (sj && fjs.some(function (j) { return same(j.journey_id, sj); })) jid = sj; }
    if (!jid && fjs.length) { var act = fjs.filter(function (j) { return j.status !== 'Closed'; })[0]; jid = String((act || fjs[0]).journey_id); }
    if (jid) sessionStorage.setItem('journey_' + fid, jid);
  }

  /* ---- top bar: field + journey switchers ---- */
  function reloadWithout() {
    var p = new URLSearchParams(location.search); p.delete('field_id'); p.delete('journey_id'); p.delete('error');
    var qs = p.toString(); location.href = location.pathname + (qs ? '?' + qs : '');
  }
  function buildSwitcher() {
    var box = $('.topbar-search'); if (!box) return;
    var fOpts = fieldsAll.length ? fieldsAll.map(function (f) { return '<option value="' + f.field_id + '"' + (same(f.field_id, fid) ? ' selected' : '') + '>' + f.field_name + '</option>'; }).join('') : '<option value="">No fields yet</option>';
    var html = '<label>Field</label><select id="fieldSwitch"' + (fieldsAll.length ? '' : ' disabled') + '>' + fOpts + '</select>';
    if (fjs.length > 1) {
      html += '<label>Journey</label><select id="journeySwitch">' + fjs.map(function (j) { return '<option value="' + j.journey_id + '"' + (same(j.journey_id, jid) ? ' selected' : '') + '>' + j.crop_name + ' — ' + fmtDate(j.start_date) + '</option>'; }).join('') + '</select>';
    }
    var wrap = document.createElement('div'); wrap.className = 'ctx'; wrap.innerHTML = html;
    box.parentNode.replaceChild(wrap, box);
    var fs = document.getElementById('fieldSwitch');
    if (fs) fs.addEventListener('change', function () { localStorage.setItem('field_id', fs.value); reloadWithout(); });
    var js = document.getElementById('journeySwitch');
    if (js) js.addEventListener('change', function () { sessionStorage.setItem('journey_' + fid, js.value); reloadWithout(); });
  }

  function timeline(status) {
    var steps = ['Planned', 'Growing', 'Harvested', 'Closed'], labels = ['Planning', 'Growing', 'Harvest', 'Sales'];
    var idx = steps.indexOf(status); if (idx < 0) idx = 0;
    return '<div class="timeline" style="grid-template-columns:repeat(4,1fr)">' + labels.map(function (l, i) {
      return '<div>' + (i <= idx ? '&#10003;' : '&#9675;') + '<br>' + l + '</div>';
    }).join('') + '</div>';
  }

  function fillTable(cfg) {
    if (!jid) return;
    api('journey_details.php?journey_id=' + jid).then(function (d) {
      var rows = d[cfg.key] || [];
      var wrap = document.createElement('div'); wrap.className = 'table-wrap'; wrap.style.marginTop = '24px';
      var old = $('.main-content .table-wrap'); if (old) old.remove();
      wrap.innerHTML = rows.length
        ? '<table><tr>' + cfg.head.map(function (h) { return '<th>' + h + '</th>'; }).join('') + '</tr>' +
          rows.map(function (r) { return '<tr>' + cfg.cols(r).map(function (c) { return '<td>' + c + '</td>'; }).join('') + '</tr>'; }).join('') + '</table>'
        : empty('No records yet for this field’s journey.');
      $('.main-content').appendChild(wrap);
    }).catch(function () {});
  }

  var recordPages = ['activities', 'irrigation', 'fertilizer', 'health', 'expenses', 'harvest', 'sales'];

  var pages = {
    dashboard: function () {
      var f = curField(), st = document.querySelectorAll('.stat strong'), lb = document.querySelectorAll('.stat span');
      lb[0].textContent = 'Field area'; lb[1].textContent = 'Journeys on this field'; lb[2].textContent = 'Actual expenses'; lb[3].textContent = 'Expected profit';
      if (!f) {
        st[0].textContent = '—'; st[1].textContent = '0'; st[2].textContent = money(0); st[3].textContent = money(0);
        $('.journey').innerHTML = empty(noJourneyMsg()); return;
      }
      var sub = $('.page-head p'); if (sub) sub.innerHTML = 'Showing everything for <b>' + f.field_name + '</b> (' + f.area_acres + ' acres, ' + f.soil_type + ' soil). Change field from the top bar.';
      st[0].textContent = f.area_acres + ' ac'; st[1].textContent = fjs.length;
      if (!jid) { st[2].textContent = money(0); st[3].textContent = money(0); $('.journey').innerHTML = empty(noJourneyMsg()); return; }
      api('journey_details.php?journey_id=' + jid).then(function (d) {
        var j = d.journey;
        st[2].textContent = money(d.actual_expense); st[3].textContent = moneyN(d.expected_profit);
        $('.journey').innerHTML = '<div class="page-head" style="margin-bottom:6px"><h3 style="font-family:var(--font-display);color:var(--forest)">Current Crop Journey</h3><span class="status ' + statusCls(j.status) + '">' + j.status + '</span></div>' +
          '<p><b>' + j.crop_name + '</b> — ' + j.field_name + ' — ' + j.area_acres + ' Acres</p>' + timeline(j.status) +
          '<div class="form-actions" style="flex-wrap:wrap"><a class="btn outline sm" href="journey_details.html?journey_id=' + jid + '">View journey details &rarr;</a><a class="btn sm outline" href="start_journey.html?field_id=' + fid + '">+ New journey on this field</a></div>';
      });
    },
    fields: function () {
      var box = $('.cards');
      if (!fieldsAll.length) { box.outerHTML = empty('No fields yet. <a href="add_field.html">Add your first field</a>.'); return; }
      box.innerHTML = fieldsAll.map(function (x) {
        var on = same(x.field_id, fid), n = journeysAll.filter(function (j) { return same(j.field_id, x.field_id); }).length;
        return '<div class="card field-card' + (on ? ' active' : '') + '">' + (on ? '<span class="active-tag">Active</span>' : '') +
          '<div class="field-photo"><svg class="ico"><use href="#i-pin"/></svg></div><h3>' + x.field_name + '</h3>' +
          '<div class="field-meta"><span>' + x.area_acres + ' Acres</span><span>' + (x.location || '') + '</span><span>' + x.soil_type + ' soil</span><span>Irrigation: ' + (x.irrigation_available == 1 ? 'Available' : 'Not available') + '</span><span>' + n + ' journey' + (n === 1 ? '' : 's') + '</span></div>' +
          '<div class="field-actions" style="flex-wrap:wrap"><a class="btn sm" href="dashboard.html?field_id=' + x.field_id + '">Open</a><a class="btn sm outline" href="start_journey.html?field_id=' + x.field_id + '">Start journey</a><a class="btn sm outline" href="recommendation.html?field_id=' + x.field_id + '">Get recommendation</a><a class="btn sm outline" href="edit_field.html?field_id=' + x.field_id + '">Edit</a><a class="btn sm outline" href="../backend/fields_delete.php?field_id=' + x.field_id + '" onclick="return confirm(\'Delete this field and all its data?\')">Delete</a></div></div>';
      }).join('');
    },
    recommendation: function () {
      if (q.get('error')) { var er = document.querySelector('.main-content .form-error'); if (er) er.innerHTML += ' <a href="start_journey.html?field_id=' + fid + '" style="color:var(--field);font-weight:700">Start a journey without recommendation &rarr;</a>'; }
      var sel = $('select[name=field_id]');
      sel.innerHTML = fieldsAll.length ? fieldsAll.map(function (x) { return '<option value="' + x.field_id + '">' + x.field_name + ' — ' + x.area_acres + ' Acres — ' + x.soil_type + '</option>'; }).join('') : '<option value="">Add a field first</option>';
      if (fid) sel.value = fid;
    },
    recommendation_result: function () {
      api('recommendation_result.php?recommendation_id=' + (q.get('recommendation_id') || 0)).then(function (d) {
        var h = d.header;
        var html = '<div class="page-head"><div><h2>Recommended Crops</h2><p>' + h.field_name + ' &bull; ' + h.area_acres + ' Acres &bull; ' + h.soil_type + ' soil &bull; ' + h.season + ' season</p></div></div><div class="cards">';
        html += d.results.map(function (r) {
          return '<div class="crop-result' + (r.is_recommended == 1 ? ' recommended' : '') + '"><h3>' + r.crop_name + '</h3>' +
            '<p>Estimated Expense: ' + money(r.estimated_expense) + '</p><p>Expected Revenue: ' + money(r.expected_revenue) + '</p>' +
            '<p class="profit">Expected Profit: ' + money(r.expected_profit) + '</p>' +
            '<form action="../backend/journey_start.php" method="post" class="form-actions"><input type="hidden" name="field_id" value="' + h.field_id + '"><input type="hidden" name="crop_id" value="' + r.crop_id + '"><input type="hidden" name="start_date" value="' + new Date().toISOString().slice(0, 10) + '"><button class="btn sm" type="submit">Start journey with ' + r.crop_name + '</button></form></div>';
        }).join('') + '</div><p style="color:var(--muted);font-size:.85rem;margin-top:16px">The top crop has the highest calculated expected profit for this field and season using reference data. It is an estimate, not a guarantee.</p>';
        setContent(html);
      }).catch(function () { setContent(empty('Recommendation not found.')); });
    },
    start_journey: function () {
      document.getElementById('sj-start').value = new Date().toISOString().slice(0, 10);
      api('crops_list.php').then(function (c) {
        var fs = document.getElementById('sj-field'), cs = document.getElementById('sj-crop');
        fs.innerHTML = fieldsAll.length ? fieldsAll.map(function (x) { return '<option value="' + x.field_id + '">' + x.field_name + ' — ' + x.area_acres + ' Acres</option>'; }).join('') : '<option value="">Add a field first</option>';
        cs.innerHTML = '<option value="">Select crop</option>' + c.map(function (x) { return '<option value="' + x.crop_id + '">' + x.crop_name + '</option>'; }).join('') + '<option value="other">Other — type my own crop</option>';
        if (fid) fs.value = fid;
        var wrap = document.getElementById('sj-custom-wrap'), inp = document.getElementById('sj-custom');
        cs.addEventListener('change', function () {
          var other = cs.value === 'other';
          wrap.style.display = other ? '' : 'none'; inp.required = other;
          if (other) inp.focus(); else inp.value = '';
        });
      });
    },
    journeys: function () {
      var all = q.get('all') === '1', list = all ? journeysAll : fjs, f = curField();
      var sub = $('.page-head p');
      if (sub) sub.innerHTML = all ? 'Journeys across all your fields. <a href="journeys.html" style="color:var(--field);font-weight:700">Show only ' + (f ? f.field_name : 'active field') + '</a>' : 'Journeys on <b>' + (f ? f.field_name : '—') + '</b>. <a href="journeys.html?all=1" style="color:var(--field);font-weight:700">Show all fields</a>';
      var wrap = $('.table-wrap');
      if (!list.length) { wrap.outerHTML = empty(noJourneyMsg()); return; }
      wrap.innerHTML = '<table><tr><th>Crop</th><th>Field</th><th>Area</th><th>Start Date</th><th>Status</th><th>Action</th></tr>' + list.map(function (j) {
        return '<tr><td>' + j.crop_name + '</td><td>' + j.field_name + '</td><td>' + j.area_acres + ' Acres</td><td>' + fmtDate(j.start_date) + '</td><td><span class="status ' + statusCls(j.status) + '">' + j.status + '</span></td><td><a class="btn sm" href="journey_details.html?journey_id=' + j.journey_id + '">View</a></td></tr>';
      }).join('') + '</table>';
    },
    journey_details: function () {
      if (!jid) { setContent(empty(noJourneyMsg())); return; }
      api('journey_details.php?journey_id=' + jid).then(function (d) {
        var j = d.journey, L = function (p) { return p + '?journey_id=' + jid; };
        setContent('<div class="page-head"><div><h2>' + j.crop_name + ' — ' + j.field_name + '</h2><p>Started ' + fmtDate(j.start_date) + ' &bull; Expected harvest ' + fmtDate(j.expected_harvest_date) + '</p></div><span class="status ' + statusCls(j.status) + '">' + j.status + '</span></div>' +
          '<div class="cards"><div class="card"><h3>Field Information</h3><p>Area: ' + j.area_acres + ' Acres</p><p>Soil: ' + j.soil_type + '</p></div>' +
          '<div class="card"><h3>Expected</h3><p>Estimated Expense: ' + moneyN(d.expected_expense) + '</p><p>Expected Revenue: ' + moneyN(d.expected_revenue) + '</p><p class="profit">Expected Profit: ' + moneyN(d.expected_profit) + '</p>' + (d.expected_profit === null ? '<p style="font-size:.8rem">No reference cost data for this crop, so no estimate. Actual records below still work.</p>' : '') + '</div>' +
          '<div class="card"><h3>Actual so far</h3><p>Expenses: ' + money(d.actual_expense) + '</p><p>Sales: ' + money(d.actual_sales) + '</p><p class="profit">Profit: ' + money(d.actual_profit) + '</p></div></div>' +
          '<div class="journey" style="margin-top:20px"><h3>Journey Progress</h3>' + timeline(j.status) +
          '<div class="form-actions" style="flex-wrap:wrap"><a class="btn sm outline" href="' + L('activities.html') + '">+ Activity</a><a class="btn sm outline" href="' + L('irrigation.html') + '">+ Irrigation</a><a class="btn sm outline" href="' + L('fertilizer.html') + '">+ Fertilizer</a><a class="btn sm outline" href="' + L('health.html') + '">+ Health note</a><a class="btn sm outline" href="' + L('expenses.html') + '">+ Expense</a><a class="btn sm" href="' + L('harvest.html') + '">Record harvest</a><a class="btn sm gold" href="' + L('sales.html') + '">Record sale</a><a class="btn sm outline" href="' + L('reports.html') + '">Report</a></div></div>' +
          '<div class="journey" style="margin-top:20px"><h3>Recent activity</h3>' + (d.activities.length ? '<table style="min-width:0">' + d.activities.slice(0, 6).map(function (a) { return '<tr><td>' + fmtDate(a.activity_date) + '</td><td>' + a.activity_type + '</td><td>' + (a.description || '') + '</td></tr>'; }).join('') + '</table>' : empty('No activities logged yet.')) + '</div>');
      }).catch(function () { setContent(empty('Journey not found.')); });
    },
    activities: function () { fillTable({ key: 'activities', head: ['Date', 'Type', 'Description'], cols: function (r) { return [fmtDate(r.activity_date), r.activity_type, r.description || '']; } }); },
    irrigation: function () { fillTable({ key: 'irrigation', head: ['Date', 'Method', 'Amount', 'Cost'], cols: function (r) { return [fmtDate(r.irrigation_date), r.method || '', (r.water_amount || 0) + ' ' + (r.unit || ''), money(r.cost)]; } }); },
    fertilizer: function () { fillTable({ key: 'fertilizer', head: ['Date', 'Fertilizer', 'Quantity', 'Cost'], cols: function (r) { return [fmtDate(r.application_date), r.fertilizer_name, r.quantity + ' ' + (r.unit || ''), money(r.cost)]; } }); },
    health: function () { fillTable({ key: 'health', head: ['Date', 'Status', 'Issue', 'Action'], cols: function (r) { return [fmtDate(r.observation_date), r.health_status, r.issue || '—', r.action_taken || '—']; } }); },
    harvest: function () { fillTable({ key: 'harvests', head: ['Date', 'Quantity (kg)', 'Grade'], cols: function (r) { return [fmtDate(r.harvest_date), Number(r.quantity_kg).toLocaleString(), r.quality_grade || '—']; } }); },
    sales: function () { fillTable({ key: 'sales', head: ['Date', 'Buyer', 'Qty (kg)', 'Price/kg', 'Total'], cols: function (r) { return [fmtDate(r.sale_date), r.buyer_name || '—', Number(r.quantity_kg).toLocaleString(), money(r.price_per_kg), money(r.total_amount)]; } }); },
    expenses: function () {
      if (!jid) return;
      api('expenses_list.php?journey_id=' + jid).then(function (d) {
        var s = document.querySelectorAll('.stat strong');
        var top = d.by_category.slice().sort(function (a, b) { return b.total - a.total; });
        s[0].textContent = money(d.total);
        [1, 2, 3].forEach(function (i) {
          var c = top[i - 1]; s[i].textContent = c ? money(c.total) : money(0);
          s[i].parentNode.querySelector('span').textContent = c ? c.category : '—';
        });
        var wrap = document.createElement('div'); wrap.className = 'table-wrap'; wrap.style.marginTop = '24px';
        wrap.innerHTML = d.rows.length ? '<table><tr><th>Date</th><th>Category</th><th>Description</th><th>Amount</th></tr>' + d.rows.map(function (r) { return '<tr><td>' + fmtDate(r.expense_date) + '</td><td>' + r.category + '</td><td>' + (r.description || '') + '</td><td>' + money(r.amount) + '</td></tr>'; }).join('') + '</table>' : empty('No expenses yet.');
        $('.main-content').appendChild(wrap);
      });
    },
    reports: function () {
      if (!jid) { setContent(empty(noJourneyMsg())); return; }
      api('reports.php?journey_id=' + jid).then(function (d) {
        function diff(a, b) { if (a === null || a === undefined) return '<td>—</td>'; var x = b - a; return '<td style="color:var(--field-dark);font-weight:700">' + (x >= 0 ? '+' : '-') + money(Math.abs(x)) + '</td>'; }
        setContent('<div class="page-head"><div><h2>Expected vs Actual Report</h2><p>' + d.crop_name + ' — ' + d.field_name + '</p></div><a class="btn outline sm" href="#" onclick="window.print();return false">Print / Save PDF</a></div>' +
          '<div class="report-grid">' + [['Estimated Expense', d.estimated_expense], ['Actual Expense', d.actual_expense], ['Expected Revenue', d.expected_revenue], ['Actual Sales', d.actual_sales], ['Expected Profit', d.expected_profit], ['Actual Profit', d.actual_profit]].map(function (x) { return '<div class="report-card"><span>' + x[0] + '</span><strong>' + moneyN(x[1]) + '</strong></div>'; }).join('') + '</div>' +
          '<div class="table-wrap" style="margin-top:24px"><table><tr><th>Category</th><th>Expected</th><th>Actual</th><th>Difference</th></tr>' +
          '<tr><td>Expense</td><td>' + moneyN(d.estimated_expense) + '</td><td>' + money(d.actual_expense) + '</td>' + diff(d.estimated_expense, d.actual_expense) + '</tr>' +
          '<tr><td>Revenue</td><td>' + moneyN(d.expected_revenue) + '</td><td>' + money(d.actual_sales) + '</td>' + diff(d.expected_revenue, d.actual_sales) + '</tr>' +
          '<tr><td>Profit</td><td>' + moneyN(d.expected_profit) + '</td><td>' + money(d.actual_profit) + '</td>' + diff(d.expected_profit, d.actual_profit) + '</tr></table></div>' +
          '<p style="color:var(--muted);font-size:.85rem;margin-top:14px">Harvested: ' + Number(d.harvest_quantity_kg).toLocaleString() + ' kg. Figures marked Expected come from reference crop data and are estimates.</p>');
      }).catch(function () { setContent(empty('Report not available.')); });
    }
  };

  /* ---- start up ---- */
  api('me.php').then(function (me) {
    var n = document.querySelector('.who .name'); if (n) n.textContent = me.full_name;
    var a = document.querySelector('.avatar'); if (a) a.textContent = me.full_name.split(' ').map(function (p) { return p[0]; }).slice(0, 2).join('').toUpperCase();
    if (page === 'dashboard') { var h = $('.page-head h2'); if (h) h.textContent = 'Welcome back, ' + me.full_name.split(' ')[0]; }
    var role = document.querySelector('.who .role'); if (role) role.textContent = me.email;
  }).catch(function () {});

  var exit = document.querySelector('.side-foot a'); if (exit) { exit.href = '../backend/logout.php'; exit.querySelector('span').textContent = 'Logout'; }

  Promise.all([api('fields_list.php'), api('journeys_list.php')]).then(function (r) {
    fieldsAll = r[0]; journeysAll = r[1];
    pickContext(); buildSwitcher();

    // hidden journey_id on record forms (never on forms that create fields/journeys)
    document.querySelectorAll('form').forEach(function (f) {
      var act = f.getAttribute('action') || '';
      if (/fields_add|fields_update|recommendation_run|journey_start|blog_submit/.test(act)) return;
      if (jid && !f.querySelector('[name=journey_id]')) {
        var h = document.createElement('input'); h.type = 'hidden'; h.name = 'journey_id'; h.value = jid; f.appendChild(h);
      }
    });

    var mc = $('.main-content');
    var err = q.get('error');
    if (err) { var p = document.createElement('p'); p.className = 'form-error'; p.textContent = err; mc.insertBefore(p, mc.firstChild); }

    if (recordPages.indexOf(page) >= 0) {
      var b = document.createElement('div'); b.className = 'ctx-banner';
      var f = curField(), j = curJourney();
      if (!f || !jid) { b.innerHTML = noJourneyMsg(); var form = mc.querySelector('.form-box'); if (form) form.style.display = 'none'; }
      else b.innerHTML = 'Recording for field <b>' + f.field_name + '</b> &mdash; <b>' + j.crop_name + '</b> (' + j.status + ', started ' + fmtDate(j.start_date) + ')<a href="journeys.html">Journeys</a>';
      mc.insertBefore(b, mc.firstChild);
    }

    document.querySelectorAll('.form-box input[type=date]').forEach(function (d) {
      if (!d.value && d.name !== 'expected_harvest_date') d.value = new Date().toISOString().slice(0, 10);
    });
    if (pages[page]) pages[page]();
  }).catch(function () {});
})();
