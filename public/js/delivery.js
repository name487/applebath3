/* Pincode box on the product page. Settings come from window.DELIVERY */
window.deliveryCheck = function (after) {
  var cfg = window.DELIVERY;
  if (!cfg || !cfg.show || !after) return;
  var box = document.createElement('form');
  box.className = 'pincheck';
  box.noValidate = true;
  box.innerHTML = '<label for="pin">Check delivery to your pincode</label><div><input id="pin" inputmode="numeric" maxlength="6" placeholder="6 digit pincode"><button class="btn ghost" type="submit">Check</button></div><p role="status"></p>';
  after.parentNode.insertBefore(box, after.nextSibling);

  function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function addWorking(d, n) {
    d = new Date(d);
    while (n > 0) {
      d.setDate(d.getDate() + 1);
      if (d.getDay() !== 0 && cfg.closed.indexOf(iso(d)) < 0) n--;
    }
    return d;
  }
  function day(d) { return d.toLocaleDateString('en-IN', { weekday: 'short', day: 'numeric', month: 'short' }); }

  box.onsubmit = function (e) {
    e.preventDefault();
    var pin = box.querySelector('input').value.trim(), out = box.querySelector('p'), best, len = -1;
    if (!/^[1-9]\d{5}$/.test(pin)) { out.textContent = 'Enter a 6 digit pincode.'; return; }
    cfg.areas.forEach(function (a) {
      a.prefixes.forEach(function (p) {
        if (pin.indexOf(p) === 0 && p.length > len) { best = a; len = p.length; }
      });
    });
    var delivery = addWorking(new Date(), best.days);
    out.textContent = 'Estimated delivery: ' + best.label + ', around ' + day(delivery) + '. Installation from ' + day(addWorking(delivery, 1)) + '. ' +
      (best.charge ? 'Delivery and installation charge ' + APP.money(best.charge) + '.' : 'No extra delivery charge.') +
      ' This is an estimate; we confirm it in your quotation.';
  };
};
