/* Shared layout, product cards, wishlist, enquiry cart and search */
(function () {
  var S = window.SITE, CATS = window.CATEGORIES, P = window.PRODUCTS || [];

  var ICON = {
    search: '<path d="M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14Zm9 16-4-4"/>',
    heart: '<path d="M12 20s-8-4.6-8-10.5A4.5 4.5 0 0 1 12 6.6a4.5 4.5 0 0 1 8 2.9C20 15.4 12 20 12 20Z"/>',
    bag: '<path d="M5 8h14l-1 12H6L5 8Zm4 0V6a3 3 0 0 1 6 0v2"/>',
    menu: '<path d="M4 7h16M4 12h16M4 17h16"/>',
    close: '<path d="M6 6l12 12M18 6 6 18"/>',
    mail: '<path d="M4 6h16v12H4V6Zm0 1 8 6 8-6"/>',
    phone: '<path d="M6 4h4l2 5-2.5 1.5a11 11 0 0 0 4 4L15 12l5 2v4a2 2 0 0 1-2 2A14 14 0 0 1 4 6a2 2 0 0 1 2-2Z"/>',
    pin: '<path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11Zm0-8.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/>',
    eye: '<path d="M2 12s3.500-6 10-6 10 6 10 6-3.500 6-10 6S2 12 2 12Zm10 3a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/>',
    chat: '<path d="M4 20l1.500-4.500A8 8 0 1 1 8.500 18.500L4 20Z"/>',
    prev: '<path d="M15 5l-7 7 7 7"/>', next: '<path d="m9 5 7 7-7 7"/>'
  };
  function icon(n) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' + ICON[n] + '</svg>'; }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }

  function read(k) { try { var v = JSON.parse(localStorage.getItem(k)); return Array.isArray(v) ? v : []; } catch (e) { return []; } }
  function write(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* storage blocked */ } if (k === 'wishlist') saveWish(v); counts(); }

  /* A signed-in customer's wishlist is kept in their account; the browser holds a copy.
     After signing out (or when the session ends) the browser forgets anything that belonged to the account. */
  var OWNER = 'wishlistOwner', PRIVATE = ['wishlist', 'enquiry', 'checkoutDetails', 'lastOrder', 'coupon', 'pendingWish', OWNER];
  function header() { return document.getElementById('site-header'); }
  function saveWish(list) {
    var h = header(), token = document.querySelector('meta[name="csrf-token"]');
    if (!h || !h.dataset.wishlistUrl || !window.fetch) return;
    fetch(h.dataset.wishlistUrl, {
      method: 'PUT', credentials: 'same-origin', keepalive: true,
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '' },
      body: JSON.stringify({ ids: list })
    }).catch(function () { /* kept in the browser; sent again with the next change */ });
  }
  function syncAccount() {
    var h = header(); if (!h) return;
    try {
      var id = h.dataset.customer || '0', owner = localStorage.getItem(OWNER);
      if (h.dataset.signedOut) { PRIVATE.forEach(function (k) { localStorage.removeItem(k); }); return; }
      if (id === '0') {
        /* the session ended without signing out: drop what belonged to the account */
        if (owner) ['wishlist', 'checkoutDetails', OWNER].forEach(function (k) { localStorage.removeItem(k); });
        return;
      }
      var saved = JSON.parse(h.dataset.wishlist || '[]'), list = saved.slice();
      /* first page in this browser for this account: keep hearts tapped before wishlists were saved to accounts */
      if (!owner) read('wishlist').forEach(function (w) { if (list.indexOf(w) === -1) list.push(w); });
      localStorage.setItem(OWNER, id);
      localStorage.setItem('wishlist', JSON.stringify(list));
      if (list.length !== saved.length) saveWish(list);
    } catch (e) { /* storage blocked */ }
  }

  function byId(id) { return P.filter(function (p) { return p.id === id; })[0]; }
  function catOf(id) { return CATS.filter(function (c) { return c.id === id; })[0]; }
  function subName(id) {
    var n = (window.SERIES_NAMES || {})[id] || ((window.SHAPES || {})[id] ? window.SHAPES[id] + ' Bathtubs' : '');
    CATS.forEach(function (c) { c.subs.forEach(function (s) { if (s[0] === id) n = s[1]; }); if (c.id === id) n = c.name; });
    return n;
  }
  /* does product p belong to sub-category id? Falls back to the product's own shape. */
  function inSub(p, id) {
    var r = (window.SUBMATCH || {})[id];
    if (!r) return p.sub === id;
    return (r.sub || []).indexOf(p.sub) > -1 || (r.ids || []).indexOf(p.id) > -1 ||
      (r.series || []).some(function (s) { return p.series.indexOf(s) > -1; });
  }
  function sizeText(s) { return s ? s.mm + ' mm' : ''; }
  function sizeSummary(p) {
    if (!p.sizes.length) return subName(p.sub);
    return sizeText(p.sizes[0]) + (p.sizes.length > 1 ? ' + ' + (p.sizes.length - 1) + ' more' : '');
  }
  function url(p) { return 'product?id=' + encodeURIComponent(p.id); }

  /* View Details + WhatsApp + Call. Until numbers are set in config.js the round buttons open the contact page. */
  var WA = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.500 20.500l1.300-4.300a8.500 8.500 0 1 1 3.100 3.100l-4.400 1.200Z"/><path class="fill" d="M9 7.800c.4-.2.8-.1 1 .3l.8 1.800c.1.300 0 .5-.4 1-.3.300-.3.500-.1.800a7 7 0 0 0 2.900 2.600c.3.100.5.100.7-.1l.8-1c.2-.300.5-.300.8-.200l1.700.8c.4.200.5.400.4.800-.2 1.200-1.300 2-2.400 2-1.500 0-3.600-.8-5.200-2.5C8.600 12.6 7.900 11.100 8 9.9c.1-1 .5-1.700 1-2.100Z"/></svg>';
  function contactButtons(p) {
    var text = p ? 'Hello, please share the price and details for ' + p.name + '.' : 'Hello, I would like to know more about your products.';
    var wa = S.whatsapp ? 'href="https://wa.me/' + S.whatsapp + '?text=' + encodeURIComponent(text) + '" target="_blank" rel="noopener"' : 'href="contact"';
    var call = S.phone ? 'href="tel:' + S.phone.replace(/[^+\d]/g, '') + '"' : 'href="contact"';
    var about = p ? ' about ' + esc(p.name) : '';
    return '<span class="reach"><a class="round wa" ' + wa + ' aria-label="WhatsApp us' + about + '" title="WhatsApp">' + WA + '</a>' +
      '<a class="round call" ' + call + ' aria-label="Call us' + about + '" title="Call">' + icon('phone') + '</a></span>';
  }

  function money(n) { return n > 0 ? '₹' + Number(n).toLocaleString('en-IN') : 'Price on Request'; }
  /* price of one unit for the chosen options: sel = { size, pack }. Without sel it is the lowest listed price. */
  function price(p, sel) {
    var v = (window.PRICES || {})[p.id] || 0;
    if (!Array.isArray(v)) return v;
    var i = sel ? (p.series.length ? sel.pack : sel.size) : 0;
    var pack = sel && p.series.length && ((window.PACKAGES || {})[p.series[0]] || [])[i];
    if (pack && pack[2] != null) i = pack[2];
    return i < 0 ? 0 : v[i] || v[0];
  }
  /* true when an amount is a real price and GST is charged on top of it (shows "+ GST extra" via the .gst class) */
  function addsGst(amount) { var c = window.SHOP_CONFIG || {}; return amount > 0 && !c.gstIncluded && (c.gst || 0) > 0; }
  function gstClass(amount) { return addsGst(amount) ? 'gst' : ''; }
  function priceLabel(p) { return (Array.isArray((window.PRICES || {})[p.id]) ? 'From ' : '') + money(price(p)); }
  /* total of cart or order lines; 0 when any line has no price */
  function total(lines) {
    var sum = 0;
    for (var i = 0; i < lines.length; i++) { var each = lines[i].price != null ? lines[i].price : price(byId(lines[i].id) || {}, lines[i].sel); if (!each) return 0; sum += each * lines[i].qty; }
    return sum;
  }

  function card(p) {
    var liked = read('wishlist').indexOf(p.id) > -1;
    var second = p.images.length - p.drawingCount > 1 ? '<img class="alt" src="' + p.images[1] + '" alt="" loading="lazy">' : '';
    return '<article class="card">' +
      '<div class="card-media"><a href="' + url(p) + '"><img src="' + p.images[0] + '" alt="' + esc(p.name) + '" loading="lazy">' + second + '</a>' +
      '<div class="card-tools">' +
      '<button data-wish="' + p.id + '" class="' + (liked ? 'on' : '') + '" title="Wishlist" aria-label="Add to wishlist">' + icon('heart') + '</button>' +
      '<button data-quick="' + p.id + '" title="Quick view" aria-label="Quick view">' + icon('eye') + '</button></div>' +
      (p.images.length > 1 ? '<span class="count">' + p.images.length + ' photos</span>' : '') + '</div>' +
      '<div class="card-body"><small>' + esc(subName(p.sub)) + '</small><h3><a href="' + url(p) + '">' + esc(p.name) + '</a></h3>' +
      '<p>' + esc(p.sizes.length ? sizeSummary(p) : 'AVIVO') + '</p><strong class="' + gstClass(price(p)) + '">' + priceLabel(p) + '</strong>' +
      '<div class="card-actions"><a class="btn view" href="' + url(p) + '">View Details</a>' + contactButtons(p) + '</div></div></article>';
  }

  function addToCart(id, options, qty, sel) {
    var cart = read('enquiry'), opt = options || '';
    var found = cart.filter(function (i) { return i.id === id && i.options === opt; })[0];
    if (found) found.qty += qty || 1; else cart.push({ id: id, options: opt, qty: qty || 1, sel: sel });
    write('enquiry', cart);
    toast((byId(id) || {}).name + ' added to your cart', 'cart', 'View cart');
  }
  /* The wishlist needs an account: guests are sent to sign in and the product is added when they come back */
  var PENDING_WISH = 'pendingWish';
  function signedIn() { var h = header(); return !h || h.dataset.customer !== '0'; }
  function askToSignIn(id) {
    try { localStorage.setItem(PENDING_WISH, id); } catch (e) { /* storage blocked */ }
    location.href = 'login?return=' + encodeURIComponent(location.pathname + location.search);
  }
  function addPendingWish() {
    var id; try { id = localStorage.getItem(PENDING_WISH); localStorage.removeItem(PENDING_WISH); } catch (e) { return; }
    if (id && byId(id) && read('wishlist').indexOf(id) === -1) toggleWish(id);
  }
  function toggleWish(id) {
    var w = read('wishlist'), i = w.indexOf(id);
    if (i > -1) w.splice(i, 1); else w.push(id);
    write('wishlist', w);
    document.querySelectorAll('[data-wish="' + id + '"]').forEach(function (b) { b.classList.toggle('on', i === -1); });
    toast(i === -1 ? 'Saved to wishlist' : 'Removed from wishlist');
    document.dispatchEvent(new Event('wishlist'));
  }
  var timer;
  function toast(msg, link, label) {
    var t = document.getElementById('toast');
    t.innerHTML = esc(msg) + (link ? ' <a href="' + link + '">' + esc(label) + '</a>' : '');
    t.classList.add('show'); clearTimeout(timer);
    timer = setTimeout(function () { t.classList.remove('show'); }, 3200);
  }
  function counts() {
    var c = read('enquiry').reduce(function (a, i) { return a + i.qty; }, 0), w = read('wishlist').length;
    var a = document.getElementById('cartCount'), b = document.getElementById('wishCount');
    if (a) a.textContent = c; if (b) b.textContent = w;
  }

  /* Open WhatsApp when a number is configured, otherwise the visitor's email app */
  function send(subject, body) {
    if (S.whatsapp) window.open('https://wa.me/' + S.whatsapp + '?text=' + encodeURIComponent(subject + '\n\n' + body), '_blank', 'noopener');
    else location.href = 'mailto:' + S.email + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
  }
  /* POST JSON to the Laravel app. Calls done(status, body); status 0 means the request never reached the server. */
  function post(path, data, done) {
    var token = document.querySelector('meta[name="csrf-token"]');
    if (!window.fetch) { done(0, null); return; }
    fetch(path, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '' },
      body: JSON.stringify(data)
    }).then(function (r) {
      return r.json().then(function (b) { done(r.status, b); }, function () { done(r.status, null); });
    }, function () { done(0, null); });
  }
  /* the first validation message from a 422 response */
  function firstError(body) {
    var errors = body && body.errors, k = errors && Object.keys(errors)[0];
    return k ? errors[k][0] : (body && body.message) || '';
  }
  /* Save the enquiry on the server, which emails it to us. If the server cannot be reached,
     fall back to WhatsApp or the visitor's email app. */
  /* the honeypot and form timer travel next to the message, not inside it */
  var GUARD = ['website_url', 'form_time'];
  function bindForm(form, subject, extra) {
    /* forms built by script take the hidden fields from <template id="formguard"> */
    var guard = document.getElementById('formguard');
    if (guard && !form.querySelector('[name="form_time"]')) form.appendChild(guard.content.cloneNode(true));
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var fields = {}, lines = [], note = form.querySelector('.form-note'), button = form.querySelector('[type="submit"]'), hidden = {};
      new FormData(form).forEach(function (v, k) {
        if (GUARD.indexOf(k) >= 0) { hidden[k] = String(v); return; }
        v = String(v).trim();
        if (!v) return;
        fields[k] = fields[k] ? fields[k] + ', ' + v : v;
        lines.push(k + ': ' + v);
      });
      var more = extra ? extra() : '';
      if (more) fields['Enquiry'] = more;
      if (button) button.disabled = true;
      if (note) note.textContent = 'Sending...';
      post('enquiries', { subject: subject, page: location.pathname + location.search, fields: fields, website_url: hidden.website_url || '', form_time: hidden.form_time || '' }, function (status, body) {
        if (button) button.disabled = false;
        if (status === 201) {
          form.reset();
          if (note) note.textContent = 'Thank you, we have received your message. Our team will contact you soon.';
        } else if (status === 422) {
          if (note) note.textContent = firstError(body) || 'Please check the form and try again.';
        } else if (status === 429) {
          if (note) note.textContent = 'Too many messages were sent. Please wait a minute and try again.';
        } else if (status === 419) {
          /* the page was open longer than the session lasts, so its security token has expired */
          if (note) note.textContent = 'This page was open for a long time. Please reload the page and send your message again.';
        } else {
          send(subject, lines.join('\n') + (more ? '\n\n' + more : ''));
          if (note) note.textContent = 'We could not send your message from the website, so ' + (S.whatsapp ? 'WhatsApp' : 'your email app') + ' has been opened with it. Press send there to complete the enquiry. If nothing opened, write to ' + S.email + '.';
        }
      });
    });
  }

  /* ---------- layout ---------- */
  /* header and footer markup is in resources/views/partials; this attaches the menu and search behaviour */
  function layout() {
    document.getElementById('burger').onclick = function () { document.getElementById('nav').classList.toggle('open'); };
    /* phone menu: tapping a parent item opens or closes its list instead of leaving the page */
    document.getElementById('nav').addEventListener('click', function (e) {
      var link = e.target.closest('.has-drop > a, .has-sub > a');
      if (!link || !window.matchMedia('(max-width: 1150px)').matches) return;
      e.preventDefault();
      link.setAttribute('aria-expanded', link.parentNode.classList.toggle('expanded'));
    });
    document.getElementById('searchBtn').onclick = function () { document.getElementById('search').classList.toggle('open'); document.getElementById('q').focus(); };
    document.getElementById('q').oninput = function () {
      var q = this.value.trim().toLowerCase(), box = document.getElementById('results');
      if (!q) { box.innerHTML = ''; return; }
      var hit = P.filter(function (p) { return matches(p, q); });
      box.innerHTML = hit.length ? hit.slice(0, 8).map(function (p) {
        return '<a href="' + url(p) + '"><img src="' + p.images[0] + '" alt=""><span><b>' + esc(p.name) + '</b><small>' + esc(subName(p.sub)) + '</small></span></a>';
      }).join('') + (hit.length > 8 ? '<a class="all" href="products?q=' + encodeURIComponent(q) + '">See all ' + hit.length + ' results</a>' : '') : '<p>No products found.</p>';
    };
    document.getElementById('q').onkeydown = function (e) { if (e.key === 'Enter' && this.value.trim()) location.href = 'products?q=' + encodeURIComponent(this.value.trim()); };
    counts();
  }

  function matches(p, q) {
    return (p.name + ' ' + subName(p.sub) + ' ' + subName(p.category) + ' ' + p.series.map(subName).join(' ') + ' ' + p.tags.join(' ')).toLowerCase().indexOf(q) > -1;
  }

  function quickView(id) {
    var p = byId(id); if (!p) return;
    document.getElementById('modalBody').innerHTML = '<div class="quick"><div><img id="qvMain" src="' + p.images[0] + '" alt="' + esc(p.name) + '"><div class="thumbs">' +
      p.images.slice(0, 6).map(function (i) { return '<button data-qv="' + i + '"><img src="' + i + '" alt=""></button>'; }).join('') + '</div></div>' +
      '<div><small>' + esc(subName(p.sub)) + '</small><h2>' + esc(p.name) + '</h2><strong class="price ' + gstClass(price(p)) + '">' + priceLabel(p) + '</strong>' +
      (p.sizes.length ? '<ul>' + p.sizes.map(function (s) { return '<li>' + esc((s.label ? s.label + ': ' : '') + sizeText(s) + (s.ft ? ' (' + s.ft + ')' : '')) + '</li>'; }).join('') + '</ul>' : '<p>' + esc(p.desc) + '</p>') +
      '<div class="card-actions"><a class="btn view" href="' + url(p) + '">View Details</a>' + contactButtons(p) + '</div></div></div>';
    document.getElementById('modal').classList.add('open');
  }

  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-add],[data-wish],[data-quick],[data-close],[data-qv]');
    var m = document.getElementById('modal');
    if (e.target === m) m.classList.remove('open');
    if (!t) return;
    if (t.dataset.add) addToCart(t.dataset.add);
    if (t.dataset.wish) {
      if (!signedIn() && read('wishlist').indexOf(t.dataset.wish) === -1) askToSignIn(t.dataset.wish);
      else toggleWish(t.dataset.wish);
    }
    if (t.dataset.quick) quickView(t.dataset.quick);
    if (t.dataset.qv) document.getElementById('qvMain').src = t.dataset.qv;
    if (t.hasAttribute('data-close')) m.classList.remove('open');
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.open').forEach(function (n) { n.classList.remove('open'); });
  });

  syncAccount();
  layout();
  if (signedIn()) addPendingWish();
  window.addEventListener('pageshow', counts);
  window.addEventListener('storage', counts);
  window.APP = { addsGst: addsGst, gstClass: gstClass, money: money, price: price, total: total, contactButtons: contactButtons, esc: esc, icon: icon, card: card, byId: byId, catOf: catOf, subName: subName, inSub: inSub, sizeText: sizeText, read: read, write: write, addToCart: addToCart, matches: matches, bindForm: bindForm, url: url, post: post, firstError: firstError };
})();
