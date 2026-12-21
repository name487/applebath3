/* MRP in rupees, from the AVIVO price list, July 2026 (Avivo Catalogue.pdf).
   A single number is the price of the product.
   A list follows the order of the choices on the product page:
     massage tubs: Plain Bathtub, A1, A2, A3
     Oslo: without faucet, with faucet      Libero: size I, size II
     steam generator: 4.5, 6, 9, 12, 15, 18 kW
   A product missing from this list shows "Price on Request". */
window.PRICES = {
  // built-in
  'rio': [17100, 117000, 144000, 194400],
  'astra': [17100, 117000, 144000, 194400],
  'kana': [18900, 123300, 148500, 198000],
  'polo': [26100, 144000, 171000, 221400],
  'aura': [26100, 144000, 171000, 221400],
  'relax': [45000, 162000, 191600, 242000],
  'alex-i': [48500, 162000, 187200, 242100],
  'alex-ii': [48500, 162000, 187200, 242100],
  'alex-iii': [55000, 171000, 196300, 252000],
  // corner
  'cona': [34200, 144000, 171000, 221400],
  'corona': [40500, 154000, 180000, 232200],
  'dyna': [42300, 154000, 180000, 232200],
  'cirino': [50400, 162000, 190000, 244000],
  // round (A1 to A3 are without any panel)
  'cosmo': [45000, 162000, 187200, 242000],
  'omega': [54000, 171000, 196200, 252000],
  // free standing
  'opal': 108000,
  'bellona': 108000,
  'ziva': 117000,
  'revent': 108000,
  'revita': 108000,
  'oslo': [108000, 135000],
  'lavida': 117000,
  'figo': 108000,
  'libero': [108000, 118000],
  'eviva': 117000,
  // steam
  'steam-generator': [55000, 58000, 70000, 82000, 99000, 108000]
};

/* DUMMY PRICES: random placeholders, NOT from the AVIVO price list.
   Replace them with real MRPs, or delete this block to show "Price on Request" again. */
window.PRICES['rio'][4] = 223800; // A4
window.PRICES['cello'] = [25100, 122200, 150800, 203000, 222800]; // plain, A1, A2, A3, A4
window.PRICES['astra'][4] = 208000; // A4
window.PRICES['kana'][4] = 222400; // A4
window.PRICES['polo'][4] = 244800; // A4
window.PRICES['aura'][4] = 249300; // A4
window.PRICES['relax'][4] = 260000; // A4
window.PRICES['alex-i'][4] = 257700; // A4
window.PRICES['alex-ii'][4] = 271400; // A4
window.PRICES['alex-iii'][4] = 280200; // A4
window.PRICES['cona'][4] = 243200; // A4
window.PRICES['corona'][4] = 260400; // A4
window.PRICES['dyna'][4] = 258500; // A4
window.PRICES['cirino'][4] = 268900; // A4
window.PRICES['cosmo'][4] = 265600; // A4
window.PRICES['omega'][4] = 271500; // A4
// copper and brass tubs: DUMMY prices, replace with the real price list
window.PRICES['copper-slipper-plinth'] = 177500;
window.PRICES['copper-clawfoot-slipper'] = 133500;
window.PRICES['copper-double-slipper-rings'] = 196000;
window.PRICES['copper-pedestal-roll-top'] = 261500;
window.PRICES['copper-roll-top-base'] = 107000;
window.PRICES['brass-clawfoot-slipper'] = 113500;
window.PRICES['copper-clawfoot-nickel-interior'] = 305000;
window.PRICES['black-clawfoot-copper-interior'] = 232000;
window.PRICES['black-hammered-clawfoot'] = 119000;
window.PRICES['copper-soaking-tub'] = 188500;
window.PRICES['verdigris-soaking-tub'] = 244000;
window.PRICES['copper-round-soaking-tub'] = 109500;
window.PRICES['verdigris-clawfoot-slipper'] = 224500;
window.PRICES['antique-copper-double-ended'] = 149500;
window.PRICES['copper-mosaic-double-slipper'] = 104500;
window.PRICES['copper-boat-white-interior'] = 117000;
window.PRICES['black-boat-copper-rim'] = 206000;
window.PRICES['copper-double-slipper-nickel'] = 202000;
window.PRICES['aged-copper-boat-white-interior'] = 112500;
window.PRICES['polished-copper-boat-nickel-rim'] = 156500;
window.PRICES['copper-oval'] = 118000;
window.PRICES['green-clawfoot-nickel-interior'] = 236000;
window.PRICES['polished-copper-boat'] = 203500;
window.PRICES['polished-copper-roll-top-white'] = 110000;
window.PRICES['antique-copper-boat'] = 306500;
window.PRICES['antique-copper-clawfoot'] = 239500;
window.PRICES['dark-copper-oval'] = 126500;
window.PRICES['antique-copper-studded-slipper'] = 152000;
