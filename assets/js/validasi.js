// Validasi sisi client untuk <form data-validate>. Validasi server (PHP) tetap wajib.
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.setAttribute('novalidate', '');
    var inputs = form.querySelectorAll('input, select, textarea');

    function check(input) {
      var msg = '';
      if (input.validity && !input.validity.valid) msg = input.dataset.msg || input.validationMessage;
      if (!msg && input.dataset.match) {
        var other = form.querySelector('[name="' + input.dataset.match + '"]');
        if (other && other.value !== input.value) msg = 'Konfirmasi tidak cocok.';
      }
      var holder = input.closest('.form-group');
      var span = holder ? holder.querySelector('.field-error') : null;
      if (span) span.textContent = msg;
      input.classList.toggle('invalid', !!msg);
      return !msg;
    }

    inputs.forEach(function (i) {
      if (i.type === 'hidden' || i.type === 'submit') return;
      i.addEventListener('blur', function () { check(i); });
    });
    form.addEventListener('submit', function (ev) {
      var ok = true;
      inputs.forEach(function (i) {
        if (i.type === 'hidden' || i.type === 'submit') return;
        if (!check(i)) ok = false;
      });
      if (!ok) {
        ev.preventDefault();
        var first = form.querySelector('.invalid');
        if (first) first.focus();
      }
    });
  });
});
