// Shared JavaScript for UI behaviour and AJAX placeholders
$(function () {
  $('#login-form').on('submit', function (e) {
    e.preventDefault();
    $('#login-alerts').html('');

    const data = $(this).serialize();
$.ajax({
  url: 'api/login.php', // relative path
  method: 'POST',
  data: data, // { username, password }
  dataType: 'json', // expect JSON from server
  success: function (res) {
    if (res.success) {
      // redirect after login
      window.location.href = 'dashboard.html';
    } else {
      // show server-provided error message
      $('#login-alerts').html(
        '<div class="alert alert-danger">' + res.message + '</div>'
      );
    }
  },
  error: function (xhr, status, error) {
    let message = 'Server error';

    // Try to parse JSON if returned (sometimes 500 still returns JSON)
    try {
      let res = JSON.parse(xhr.responseText);
      if (res.message) message = res.message;
    } catch (e) {
      console.log('Invalid JSON response:', xhr.responseText);
    }

    console.log('AJAX Error:', error, 'Status:', status);
    $('#login-alerts').html(
      '<div class="alert alert-danger">' + message + '</div>'
    );
  }
});
  });

$(function() {
  $('#btn-logout').on('click', function() {
    if (confirm('Are you sure you want to log out?')) {
      $.ajax({
        url: 'api/logout.php', // adjust path if needed
        method: 'GET',
        dataType: 'json',
        success: function(res) {
          if (res.success) {
            alert(res.message);
            window.location.href = 'login.html';
          } else {
            alert('Logout failed: ' + res.message);
          }
        },
        error: function(xhr, status, error) {
          alert('Server error while logging out.\n\nDetails: ' + xhr.status + ' ' + error);
          console.error('Logout error:', xhr.responseText);
        }
      });
    }
  });
});

console.log('Logout button loaded!');

  // DASHBOARD - fetch fund and recent transactions
  if (window.location.pathname.endsWith('dashboard.html')) {
    fetchFund();
    fetchRecent();
    loadSystemInfo();

    $('#btn-add-fund').on('click', function () { $('#modal-add-fund').modal('show'); });

    $('#form-add-fund').on('submit', function (e) {
      e.preventDefault();
      const post = $(this).serialize();
      $.post('api/funds.php', post, function (res) {
        if (res.success) {
          $('#modal-add-fund').modal('hide');
          fetchFund();
          fetchRecent();
          alert('Fund updated. Remaining: ₱' + res.remaining_amount);
        } else alert('Error: ' + res.message);
      }, 'json').fail(() => alert('Server error'));
    });

    $('#btn-view-audit').on('click', function () {
      window.open('audit.html', '_blank');
    });
  }

  function fetchFund() {
    // ✅ Use correct relative path — no leading slash
    $.getJSON('api/funds.php', function (res) {
      if (res.success) {
        // ✅ Convert safely and handle empty/null values
        const remaining = Number(res.remaining_amount) || 0;
        const updated = res.updated_at || '-';

        $('#remaining-fund').text(
          '₱' + remaining.toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
          })
        );
        $('#fund-last-updated').text('Updated: ' + updated);
      } else {
        $('#remaining-fund').text('₱0.00');
        $('#fund-last-updated').text('Updated: -');
      }
    }).fail(() => console.log('fund fetch failed'));
  }

  function loadSystemInfo() {
    $.getJSON('api/user_session.php', function (res) {
      if (res.success && res.user) {
        $('#user-name').text(res.user.full_name || res.user.username);
        $('#user-role').text(res.user.role || 'N/A');
      } else {
        $('#user-name').text('Unknown');
        $('#user-role').text('N/A');
      }
    }).fail(() => {
      $('#user-name').text('Error');
      $('#user-role').text('Error');
    });
  }

  function fetchRecent() {
    $.getJSON('api/reports/recent.php', function (res) {
      if (res.success) {
        const list = res.data || [];
        const $ul = $('#recent-transactions').empty();

        if (!list.length) {
          $ul.append('<li class="list-group-item text-muted">No recent transactions</li>');
          return;
        }

        list.forEach(r => {
          $ul.append(`
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <strong>${r.type}</strong> — ${r.patient_name}<br>
              <small class="text-muted">${r.created_by_name || ''} • ${r.created_at}</small>
            </div>
            <span>₱${Number(r.amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}</span>
          </li>
        `);
        });
      }
    }).fail(() => console.log('recent fetch failed'));
  }

  // ASSISTANCE FORM (DOH / DSWD)
  if (window.location.pathname.endsWith('forms_doh_dsw.html')) {
    $('#select-type').on('change', function () { $('#form-type').val($(this).val()); });

    $('#assistance-form').on('submit', function (e) {
      e.preventDefault();
      const data = $(this).serialize();
      $('#btn-submit-assist').prop('disabled', true);
      $.post('api/assistance/create.php', data, function (res) {
        if (res.success) {
          alert('Saved. Remaining: ₱' + res.remaining_amount);
          $('#assistance-form')[0].reset();
          loadAssistanceList();
        } else {
          alert('Error: ' + res.message);
        }
      }, 'json').fail(() => alert('Server error')).always(() => $('#btn-submit-assist').prop('disabled', false));
    });

    loadAssistanceList();
  }

  function loadAssistanceList() {
    $.getJSON('api/assistance/list.php?limit=10', function (res) {
      const $wrap = $('#assistance-list');
      $wrap.empty();

      if (res.success && Array.isArray(res.data) && res.data.length) {
        res.data.forEach(a => {
          $wrap.append(`
          <div class="card mb-2">
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                <strong>${a.type}</strong> — ${a.patient_name}<br>
                <small class="text-muted">${a.created_at}</small><br>
                <span>${a.hospital}</span>
              </div>
              <div class="text-right">
                ₱${Number(a.amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}
              </div>
            </div>
          </div>
        `);
        });
      } else {
        $wrap.html('<div class="text-muted">No entries found.</div>');
      }
    }).fail(xhr => {
      console.log('Error:', xhr.responseText);
      $('#assistance-list').html('<div class="text-danger">Failed to load data.</div>');
    });
  }

  // OTHER CLIENTS
  if (window.location.pathname.endsWith('other_clients.html')) {
    $('#other-form').on('submit', function (e) {
      e.preventDefault();
      const data = $(this).serialize();
      $.post('api/other_clients.php', data, function (res) {
        if (res.success) {
          alert('Saved');
          $('#other-form')[0].reset();
          loadOtherList();
        } else alert('Error: ' + res.message);
      }, 'json').fail(() => alert('Server error'));
    });

    loadOtherList();
  }

  function loadOtherList() {
    $.getJSON('api/other_clients.php?limit=20', function (res) {
      const $wrap = $('#other-list');
      $wrap.empty();

      if (res.success && Array.isArray(res.data) && res.data.length) {
        res.data.forEach(o => {
          $wrap.append(`
        <div class="card mb-2">
          <div class="card-body d-flex justify-content-between align-items-center">
            <div>
              <strong>${o.category}</strong> — ${o.name}<br>
              <small class="text-muted">${o.created_at}</small>
            </div>
            <div><span class="badge badge-secondary">${o.status}</span></div>
          </div>
        </div>
      `);
        });
      } else {
        $wrap.html('<div class="text-muted">No items found.</div>');
      }
    }).fail(xhr => {
      console.error('Error loading other clients:', xhr.responseText);
      $('#other-list').html('<div class="text-danger">Failed to load data.</div>');
    });
  }


  // REPORTS
  if (window.location.pathname.endsWith('reports.html')) {
    $('#btn-generate-report').on('click', function () {
      const date = $('#report-date').val();
      if (!date) return alert('Please select a date.');
      generateReport(date);
    });

    $('#btn-print-report').on('click', function () {
      window.print();
    });

    // Auto-load today's report
    const today = new Date().toISOString().slice(0, 10);
    $('#report-date').val(today);
    generateReport(today);
  }

  function generateReport(date) {
    $('#report-result').html('<div class="text-center text-muted">Loading...</div>');
    $.getJSON(`api/reports/daily.php?date=${date}`, function (res) {
      if (res.success) {
        const rows = res.data;
        const totals = res.totals;
        const grand = res.grand_total;

        let html = `
        <h5 class="mb-3">Report for ${res.date}</h5>
        <table class="table table-bordered table-sm">
          <thead class="thead-light">
            <tr>
              <th>Type</th>
              <th>Patient</th>
              <th>Assistance</th>
              <th>Amount (₱)</th>
              <th>Processed By</th>
              <th>Date/Time</th>
            </tr>
          </thead>
          <tbody>
      `;

        if (!rows.length) {
          html += `<tr><td colspan="6" class="text-center text-muted">No records found for this date</td></tr>`;
        } else {
          rows.forEach(r => {
            html += `
            <tr>
              <td>${r.type}</td>
              <td>${r.patient_name}</td>
              <td>${r.assistance_provided || '-'}</td>
              <td>₱${Number(r.amount).toLocaleString(undefined, { minimumFractionDigits: 2 })}</td>
              <td>${r.created_by_name || ''}</td>
              <td>${r.created_at}</td>
            </tr>
          `;
          });
        }

        html += `
          </tbody>
        </table>
      `;

        // Totals section
        html += `<h6 class="mt-3">Totals by Type</h6><ul>`;
        for (const [type, total] of Object.entries(totals)) {
          html += `<li>${type}: ₱${Number(total).toLocaleString(undefined, { minimumFractionDigits: 2 })}</li>`;
        }
        html += `</ul><h5 class="mt-2 text-primary">Grand Total: ₱${Number(grand).toLocaleString(undefined, { minimumFractionDigits: 2 })}</h5>`;

        $('#report-result').html(html);
      } else {
        $('#report-result').html('<div class="text-danger">Error generating report.</div>');
      }
    }).fail(() => {
      $('#report-result').html('<div class="text-danger">Server error loading report.</div>');
    });
  }

  // Simple global search (navigates to reports with search param) - placeholder
  $('#btn-search').on('click', function () {
    const q = $('#global-search').val().trim();
    if (!q) return;
    window.location.href = 'reports.html?q=' + encodeURIComponent(q);
  });

});
