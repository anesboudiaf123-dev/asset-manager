/* Small QR code generator (no library needed). Byte mode, error correction level M, versions 1-10 (up to 213 characters).
   Use:  IrisQR.svg('https://site/item.php?s=PC-0001')  ->  text of an <svg> picture
         IrisQR.matrix('text')                           ->  array of rows (true = dark square)                          */
(function (root) {
  'use strict';

  // ---- tables for level M, versions 1..10 ----
  var ECC_PER_BLOCK = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];
  var NUM_BLOCKS    = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];

  function rawModules(ver) {
    var r = (16 * ver + 128) * ver + 64;
    if (ver >= 2) { var n = Math.floor(ver / 7) + 2; r -= (25 * n - 10) * n - 55; if (ver >= 7) { r -= 36; } }
    return r;
  }
  function dataCodewords(ver) { return Math.floor(rawModules(ver) / 8) - ECC_PER_BLOCK[ver] * NUM_BLOCKS[ver]; }

  // ---- Reed-Solomon over GF(256) ----
  function gfMul(x, y) { var z = 0; for (var i = 7; i >= 0; i--) { z = (z << 1) ^ ((z >>> 7) * 0x11D); z ^= ((y >>> i) & 1) * x; } return z; }
  function rsDivisor(deg) {
    var res = []; for (var i = 0; i < deg; i++) { res.push(0); } res[deg - 1] = 1;
    var root = 1;
    for (var k = 0; k < deg; k++) {
      for (var j = 0; j < deg; j++) { res[j] = gfMul(res[j], root); if (j + 1 < deg) { res[j] ^= res[j + 1]; } }
      root = gfMul(root, 2);
    }
    return res;
  }
  function rsRemainder(data, div) {
    var res = div.map(function () { return 0; });
    data.forEach(function (b) {
      var f = b ^ res.shift(); res.push(0);
      div.forEach(function (c, i) { res[i] ^= gfMul(c, f); });
    });
    return res;
  }

  function utf8(str) {
    var out = [], s = unescape(encodeURIComponent(str));
    for (var i = 0; i < s.length; i++) { out.push(s.charCodeAt(i)); }
    return out;
  }
  function bit(x, i) { return ((x >>> i) & 1) !== 0; }

  function encode(text) {
    var bytes = utf8(text), ver, cap;
    for (ver = 1; ver <= 10; ver++) {
      cap = dataCodewords(ver) * 8;
      if (4 + (ver < 10 ? 8 : 16) + bytes.length * 8 <= cap) { break; }
    }
    if (ver > 10) { throw new Error('Text too long for the QR code'); }

    // 1) bit stream
    var bits = [];
    function put(val, len) { for (var i = len - 1; i >= 0; i--) { bits.push((val >>> i) & 1); } }
    put(4, 4); put(bytes.length, ver < 10 ? 8 : 16);
    bytes.forEach(function (b) { put(b, 8); });
    put(0, Math.min(4, cap - bits.length));
    put(0, (8 - bits.length % 8) % 8);
    for (var pad = 0xEC; bits.length < cap; pad ^= 0xEC ^ 0x11) { put(pad, 8); }
    var data = [];
    for (var i = 0; i < bits.length; i += 8) { var v = 0; for (var j = 0; j < 8; j++) { v = (v << 1) | bits[i + j]; } data.push(v); }

    // 2) error correction, blocks, interleave
    var nb = NUM_BLOCKS[ver], eccLen = ECC_PER_BLOCK[ver], total = Math.floor(rawModules(ver) / 8);
    var shortBlocks = nb - total % nb, shortLen = Math.floor(total / nb), div = rsDivisor(eccLen), blocks = [], k = 0;
    for (var b = 0; b < nb; b++) {
      var dat = data.slice(k, k + shortLen - eccLen + (b < shortBlocks ? 0 : 1)); k += dat.length;
      var ecc = rsRemainder(dat, div);
      if (b < shortBlocks) { dat.push(0); }
      blocks.push(dat.concat(ecc));
    }
    var all = [];
    for (var x = 0; x < blocks[0].length; x++) {
      blocks.forEach(function (blk, bi) { if (x !== shortLen - eccLen || bi >= shortBlocks) { all.push(blk[x]); } });
    }

    // 3) draw
    var size = ver * 4 + 17, mod = [], fn = [];
    for (var y = 0; y < size; y++) { mod.push(new Array(size).fill(false)); fn.push(new Array(size).fill(false)); }
    function setFn(px, py, dark) { mod[py][px] = dark; fn[py][px] = true; }
    function finder(cx, cy) {
      for (var dy = -4; dy <= 4; dy++) for (var dx = -4; dx <= 4; dx++) {
        var d = Math.max(Math.abs(dx), Math.abs(dy)), xx = cx + dx, yy = cy + dy;
        if (xx >= 0 && xx < size && yy >= 0 && yy < size) { setFn(xx, yy, d !== 2 && d !== 4); }
      }
    }
    function align(cx, cy) { for (var dy = -2; dy <= 2; dy++) for (var dx = -2; dx <= 2; dx++) { setFn(cx + dx, cy + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1); } }
    for (var t = 0; t < size; t++) { setFn(6, t, t % 2 === 0); setFn(t, 6, t % 2 === 0); }
    finder(3, 3); finder(size - 4, 3); finder(3, size - 4);
    var pos = [];
    if (ver > 1) {
      var na = Math.floor(ver / 7) + 2, step = Math.ceil((ver * 4 + 4) / (na * 2 - 2)) * 2;
      pos = [6]; for (var p = size - 7; pos.length < na; p -= step) { pos.splice(1, 0, p); }
    }
    for (var ai = 0; ai < pos.length; ai++) for (var aj = 0; aj < pos.length; aj++) {
      if ((ai === 0 && aj === 0) || (ai === 0 && aj === pos.length - 1) || (ai === pos.length - 1 && aj === 0)) { continue; }
      align(pos[ai], pos[aj]);
    }
    function formatBits(mask) {
      var d = (0 << 3) | mask, rem = d;                    // level M = 0
      for (var i = 0; i < 10; i++) { rem = (rem << 1) ^ ((rem >>> 9) * 0x537); }
      return ((d << 10) | rem) ^ 0x5412;
    }
    function drawFormat(mask) {
      var bs = formatBits(mask), i;
      for (i = 0; i <= 5; i++) { setFn(8, i, bit(bs, i)); }
      setFn(8, 7, bit(bs, 6)); setFn(8, 8, bit(bs, 7)); setFn(7, 8, bit(bs, 8));
      for (i = 9; i < 15; i++) { setFn(14 - i, 8, bit(bs, i)); }
      for (i = 0; i < 8; i++) { setFn(size - 1 - i, 8, bit(bs, i)); }
      for (i = 8; i < 15; i++) { setFn(8, size - 15 + i, bit(bs, i)); }
      setFn(8, size - 8, true);
    }
    function drawVersion() {
      if (ver < 7) { return; }
      var rem = ver; for (var i = 0; i < 12; i++) { rem = (rem << 1) ^ ((rem >>> 11) * 0x1F25); }
      var bs = (ver << 12) | rem;
      for (var j = 0; j < 18; j++) { var c = bit(bs, j), a = size - 11 + j % 3, bb = Math.floor(j / 3); setFn(a, bb, c); setFn(bb, a, c); }
    }
    drawFormat(0); drawVersion();

    // codewords in the zigzag order
    var bi2 = 0;
    for (var right = size - 1; right >= 1; right -= 2) {
      if (right === 6) { right = 5; }
      for (var vert = 0; vert < size; vert++) for (var jj = 0; jj < 2; jj++) {
        var px = right - jj, up = ((right + 1) & 2) === 0, py = up ? size - 1 - vert : vert;
        if (!fn[py][px] && bi2 < all.length * 8) { mod[py][px] = bit(all[bi2 >>> 3], 7 - (bi2 & 7)); bi2++; }
      }
    }

    function applyMask(mask) {
      for (var y2 = 0; y2 < size; y2++) for (var x2 = 0; x2 < size; x2++) {
        var inv;
        switch (mask) {
          case 0: inv = (x2 + y2) % 2 === 0; break;
          case 1: inv = y2 % 2 === 0; break;
          case 2: inv = x2 % 3 === 0; break;
          case 3: inv = (x2 + y2) % 3 === 0; break;
          case 4: inv = (Math.floor(x2 / 3) + Math.floor(y2 / 2)) % 2 === 0; break;
          case 5: inv = x2 * y2 % 2 + x2 * y2 % 3 === 0; break;
          case 6: inv = (x2 * y2 % 2 + x2 * y2 % 3) % 2 === 0; break;
          default: inv = ((x2 + y2) % 2 + x2 * y2 % 3) % 2 === 0;
        }
        if (!fn[y2][x2] && inv) { mod[y2][x2] = !mod[y2][x2]; }
      }
    }
    // simple penalty (any mask gives a valid code, a good one just scans more easily)
    function penalty() {
      var s = 0, dark = 0, y3, x3, run;
      for (y3 = 0; y3 < size; y3++) {
        run = 1;
        for (x3 = 0; x3 < size; x3++) {
          if (mod[y3][x3]) { dark++; }
          if (x3 > 0 && mod[y3][x3] === mod[y3][x3 - 1]) { run++; if (run === 5) { s += 3; } else if (run > 5) { s++; } } else { run = 1; }
        }
      }
      for (x3 = 0; x3 < size; x3++) {
        run = 1;
        for (y3 = 1; y3 < size; y3++) {
          if (mod[y3][x3] === mod[y3 - 1][x3]) { run++; if (run === 5) { s += 3; } else if (run > 5) { s++; } } else { run = 1; }
        }
      }
      for (y3 = 0; y3 < size - 1; y3++) for (x3 = 0; x3 < size - 1; x3++) {
        var c = mod[y3][x3]; if (c === mod[y3][x3 + 1] && c === mod[y3 + 1][x3] && c === mod[y3 + 1][x3 + 1]) { s += 3; }
      }
      var k2 = Math.ceil(Math.abs(dark * 20 - size * size * 10) / (size * size)) - 1; s += Math.max(0, k2) * 10;
      return s;
    }
    var best = 0, bestScore = Infinity;
    for (var m = 0; m < 8; m++) {
      applyMask(m); drawFormat(m);
      var sc = penalty(); if (sc < bestScore) { bestScore = sc; best = m; }
      applyMask(m);
    }
    applyMask(best); drawFormat(best);
    return mod;
  }

  function svg(text, opts) {
    opts = opts || {};
    var m = encode(text), n = m.length, q = opts.quiet == null ? 2 : opts.quiet, d = '';
    for (var y = 0; y < n; y++) {
      var x = 0;
      while (x < n) {
        if (m[y][x]) { var s = x; while (x < n && m[y][x]) { x++; } d += 'M' + (s + q) + ' ' + (y + q) + 'h' + (x - s) + 'v1h-' + (x - s) + 'z'; } else { x++; }
      }
    }
    var tot = n + q * 2;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + tot + ' ' + tot + '" shape-rendering="crispEdges" role="img">' +
           '<rect width="' + tot + '" height="' + tot + '" fill="' + (opts.light || '#fff') + '"/><path d="' + d + '" fill="' + (opts.dark || '#000') + '"/></svg>';
  }

  var api = { matrix: encode, svg: svg };
  if (typeof module !== 'undefined' && module.exports) { module.exports = api; } else { root.IrisQR = api; }
})(typeof window !== 'undefined' ? window : this);