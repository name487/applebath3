/* Helpers shared by the cart, wishlist, checkout and order pages */
window.SHOP = {
  /* GST: percent, and whether it is already inside the listed prices (true) or added on top (false) */
  GST: 18,
  GST_INCLUDED: false,
  /* SAMPLE coupon codes: replace with real ones. percent = % off, flat = rupees off, min = smallest subtotal */
  COUPONS: {
    WELCOME5: { percent: 5, min: 0 },
    AVIVO1000: { flat: 1000, min: 25000 }
  },
  /* why a code cannot be used on this subtotal, or '' when it can */
  couponError: function (code, subtotal) {
    var c = this.COUPONS.hasOwnProperty(code) && this.COUPONS[code];
    if (!c) return 'This coupon code is not valid.';
    if (!subtotal) return 'Coupons apply to priced products only.';
    if (subtotal < c.min) return 'Add products worth ' + APP.money(c.min) + ' or more to use ' + code + '.';
    return '';
  },
  bill: function (subtotal, code) {
    var c = code && !this.couponError(code, subtotal) ? this.COUPONS[code] : null;
    var discount = c ? Math.min(subtotal, Math.round(c.flat || subtotal * c.percent / 100)) : 0;
    var net = subtotal - discount, rate = this.GST;
    var gst = Math.round(this.GST_INCLUDED ? net * rate / (100 + rate) : net * rate / 100);
    return { subtotal: subtotal, code: c ? code : '', discount: discount, rate: rate, included: this.GST_INCLUDED, gst: gst, total: this.GST_INCLUDED ? net : net + gst };
  },
  /* <dt>/<dd> rows: subtotal, coupon, GST, total */
  billRows: function (b) {
    if (!b.subtotal) return '<dt class="grand">Total</dt><dd class="grand">' + APP.money(0) + '</dd>';
    return '<dt>Subtotal</dt><dd>' + APP.money(b.subtotal) + '</dd>' +
      (b.discount ? '<dt>Coupon ' + APP.esc(b.code) + '</dt><dd>- ' + APP.money(b.discount) + '</dd>' : '') +
      '<dt>' + (b.included ? 'Includes GST ' : 'GST ') + b.rate + '%</dt><dd>' + APP.money(b.gst) + '</dd>' +
      '<dt class="grand">Total</dt><dd class="grand">' + APP.money(b.total) + '</dd>';
  },
  coupon: function () { return this.load('coupon') || ''; },
  clamp: function (v) { return Math.min(999, Math.max(1, parseInt(v, 10) || 1)); },
  items: function () {
    return APP.read('enquiry').filter(function (i) { return i && APP.byId(i.id); }).map(function (i) { return { id: i.id, options: i.options || '', qty: SHOP.clamp(i.qty), sel: i.sel }; });
  },
  quantity: function (list) { return list.reduce(function (a, i) { return a + i.qty; }, 0); },
  empty: function (message) { return '<div class="empty">' + message + '<br><a class="btn" href="products.php">Return to Shop</a></div>'; },
  load: function (key) { try { return JSON.parse(localStorage.getItem(key)); } catch (e) { return null; } },
  save: function (key, value) { try { localStorage.setItem(key, JSON.stringify(value)); return true; } catch (e) { return false; } },
  reference: function () {
    var d = new Date(), two = function (n) { return ('0' + n).slice(-2); };
    return 'ABT-' + d.getFullYear() + two(d.getMonth() + 1) + two(d.getDate()) + '-' + Math.random().toString(36).slice(2, 6).toUpperCase();
  }
};
