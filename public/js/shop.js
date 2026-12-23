/* Helpers shared by the cart, wishlist, checkout and order pages */
window.SHOP = {
  /* GST percent, whether it is already inside the listed prices, and coupon codes
     (percent = % off, flat = rupees off, min = smallest subtotal). Set in the admin panel. */
  GST: (window.SHOP_CONFIG || {}).gst || 0,
  GST_INCLUDED: !!(window.SHOP_CONFIG || {}).gstIncluded,
  COUPONS: (window.SHOP_CONFIG || {}).coupons || {},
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
  /* GST charged on top of an amount, or 0 when prices already include GST */
  gstOnTop: function (amount) {
    return !this.GST_INCLUDED && this.GST > 0 && amount > 0 ? Math.round(amount * this.GST / 100) : 0;
  },
  /* <dt>/<dd> rows: subtotal, coupon, GST, total */
  /* Bill rows. With the buyer's state, GST is shown as CGST + SGST (half the rate each) for the
     seller's own state and IGST for other states, as on the invoice; without it, as one GST line. */
  billRows: function (b, state) {
    if (!b.subtotal) return '<dt class="grand">Total</dt><dd class="grand">' + APP.money(0) + '</dd>';
    var extra = !b.included && b.rate > 0 ? ' <small>(GST @' + b.rate + '% extra)</small>' : '';
    return '<dt>Subtotal</dt><dd>' + APP.money(b.subtotal) + extra + '</dd>' +
      (b.discount ? '<dt>Coupon ' + APP.esc(b.code) + '</dt><dd>- ' + APP.money(b.discount) + '</dd>' : '') +
      this.taxes(b, state).map(function (t) {
        return '<dt>' + (b.included ? 'Includes ' : '') + t.label + '</dt><dd>' + (t.amount ? APP.money(t.amount) : '₹0') + '</dd>';
      }).join('') +
      '<dt class="grand">Total</dt><dd class="grand">' + APP.money(b.total) + '</dd>';
  },
  taxes: function (b, state) {
    var seller = String((window.SHOP_CONFIG || {}).sellerState || '').trim().toLowerCase(),
      rate = +b.rate, half = rate / 2, gst = +b.gst;
    if (!state) return [{ label: 'GST ' + rate + '%', amount: gst }];
    if (seller && String(state).trim().toLowerCase() === seller) {
      var cgst = Math.round(gst / 2);
      return [{ label: 'CGST (' + half + '%)', amount: cgst }, { label: 'SGST (' + half + '%)', amount: gst - cgst }];
    }
    return [{ label: 'IGST (' + rate + '%)', amount: gst }];
  },
  coupon: function () { return this.load('coupon') || ''; },
  clamp: function (v) { return Math.min(999, Math.max(1, parseInt(v, 10) || 1)); },
  items: function () {
    return APP.read('enquiry').filter(function (i) { return i && APP.byId(i.id); }).map(function (i) { return { id: i.id, options: i.options || '', qty: SHOP.clamp(i.qty), sel: i.sel }; });
  },
  quantity: function (list) { return list.reduce(function (a, i) { return a + i.qty; }, 0); },
  empty: function (message) { return '<div class="empty">' + message + '<br><a class="btn" href="products">Return to Shop</a></div>'; },
  load: function (key) { try { return JSON.parse(localStorage.getItem(key)); } catch (e) { return null; } },
  save: function (key, value) { try { localStorage.setItem(key, JSON.stringify(value)); return true; } catch (e) { return false; } },
  reference: function () {
    var d = new Date(), two = function (n) { return ('0' + n).slice(-2); };
    return 'ABT-' + d.getFullYear() + two(d.getMonth() + 1) + two(d.getDate()) + '-' + Math.random().toString(36).slice(2, 6).toUpperCase();
  }
};
