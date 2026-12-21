/* Company details and categories are in resources/views/partials/footer.blade.php */

/* A Series hydrotherapy packages, from page 4 of the AVIVO catalogue */
(function () {
  var panel = 'Bathtub with front/side panel', whirl = 'Whirlpool massage', over = 'Bathtub overflow set', head = 'Headrest (pillow)',
    pneu = 'Pneumatic controller', spine = 'Spinal massage', faucet = 'Faucet / underwater lights', air = 'Air bubble massage';
  var plain = ['Plain Bathtub', ['Acrylic bathtub only, without massage system']];
  var a = [
    ['A1', [panel, whirl, over, head, pneu, spine]],
    ['A2', [panel, whirl, over, head, pneu, spine, faucet]],
    ['A3', [panel, whirl, over, head, spine, faucet, air]]];
  var noPanel = function (k) { return [k[0], k[1].filter(function (f) { return f !== panel; })].concat(k.slice(2)); };
  /* Each massage tub choice: [name, features, position in the PRICES list (-1 = Price on Request), label on the box].
     Add new choices at the END of the list, so that saved carts keep pointing at the right one. */
  var tub = function (letter) { return ['Plain Bathtub ' + letter, plain[1], 0, letter]; };
  var massage = a.map(function (k, i) { return [k[0], k[1], i + 1]; });
  var a4 = ['A4', ['Features on request'], 4];
  var later = ['B', 'C', 'D', 'E', 'F'].map(tub);
  var free = ['Pure acrylic', 'Ergonomically designed', 'Bathtub overflow set', 'Fully covered decorative front apron', 'Stainless steel frame (bracket)'];
  var kw = function (size, body, area, phase) {
    return [size + ' kW', ['For up to ' + area + ' cubic feet', phase + ' phase', 'Outer body in ' + body + ', inner tank in S.S.',
      'Feather touch control panel with time and temperature', 'Auto drain', 'Steam head not included']];
  };
  window.PACKAGES = {
    'a-series': [tub('A')].concat(massage, [a4], later),
    'a-series-round': [tub('A')].concat(massage.map(noPanel), [a4], later),
    'oslo': [['Without Faucet', free], ['With Faucet', free.concat('Faucet')]],
    'steam-gen': [kw('4.5', 'M.S.', 120, 1), kw('6', 'M.S.', 200, 1), kw('9', 'M.S.', 300, 3), kw('12', 'M.S.', 450, 3), kw('15', 'S.S.', 550, 3), kw('18', 'S.S.', 650, 3)]
  };
  window.SERIES_NAMES = { 'a-series': 'A Series Hydrotherapy', 'a-series-round': 'A Series Hydrotherapy', 'oslo': 'Faucet option', 'steam-gen': 'Steam generator models' };
  window.PACK_TITLES = { 'oslo': 'Faucet', 'steam-gen': 'Model' };
})();

/* Colour choices shown on product pages, by category or by product id */
window.COLORS = {
  categories: { bathtubs: ['White', 'Ivory'] },
  /* by sub-category: copper and brass tubs have a fixed finish, so no White / Ivory choice */
  subs: { metal: [] },
  products: {},
  swatch: { 'White': '#ffffff', 'Ivory': '#fff4d8', 'Matt Black': '#222222' }
};
