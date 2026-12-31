// Memuat jam kosong dari api/cek-slot.php setiap dokter atau tanggal berubah.
(function () {
  var form = document.getElementById('booking-form');
  if (!form) return;
  var api = form.dataset.api;
  var exclude = form.dataset.exclude || '0';
  var doctor = form.querySelector('[name="doctor_id"]');
  var date = form.querySelector('[name="date"]');
  var timeInput = form.querySelector('[name="time"]');
  var box = document.getElementById('slots');

  function render(slots, message) {
    box.innerHTML = '';
    if (!slots.length) { box.textContent = message || 'Tidak ada jam tersedia.'; return; }
    slots.forEach(function (t) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'slot' + (t === timeInput.value ? ' selected' : '');
      b.textContent = t;
      b.addEventListener('click', function () {
        timeInput.value = t;
        box.querySelectorAll('.slot').forEach(function (x) { x.classList.remove('selected'); });
        b.classList.add('selected');
      });
      box.appendChild(b);
    });
  }

  function load() {
    if (!doctor.value || !date.value) { box.textContent = 'Pilih dokter dan tanggal terlebih dahulu.'; return; }
    box.textContent = 'Memuat jam tersedia...';
    var q = '?doctor_id=' + encodeURIComponent(doctor.value) + '&date=' + encodeURIComponent(date.value) + '&exclude=' + encodeURIComponent(exclude);
    fetch(api + q, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var slots = j.slots || [];
        if (timeInput.value && slots.indexOf(timeInput.value) === -1) timeInput.value = '';
        render(slots, j.message);
      })
      .catch(function () { box.textContent = 'Gagal memuat jam. Coba lagi.'; });
  }

  if (doctor.tagName === 'SELECT') doctor.addEventListener('change', function () { timeInput.value = ''; load(); });
  date.addEventListener('change', function () { timeInput.value = ''; load(); });
  form.addEventListener('submit', function (ev) {
    if (!timeInput.value) { ev.preventDefault(); window.alert('Silakan pilih jam janji temu.'); }
  });
  load();
})();
