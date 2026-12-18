/*!
 * SML Terminal — Phase B data wiring for the artifact shell.
 * Replaces the design's sample numbers with REAL quotes from the site's own
 * /wp-json/sml/v1/quote endpoint (single connection, 8s poll, stale-aware).
 * Slots are discovered by their LABELS at runtime (VOLUME / VWAP / BID / ASK /
 * SPREAD / High / Low / Open / Prev close / Last), so a re-exported design keeps
 * working. Alert count wired from /sml/v1/ticker-alerts. No fabricated values:
 * anything we can't fetch keeps an em-dash, never a fake number.
 */
(function () {
  'use strict';
  if (window.SML_TV2_LIVE !== 1 && !/[?&]tv2=1(&|$)/.test(location.search)) return; // live flag or explicit preview
  var SYM = ((new URLSearchParams(location.search)).get('symbol') || 'SPY').toUpperCase().replace(/[^A-Z0-9.\-]/g, '') || 'SPY';

  function fmtM(v) { if (v == null) return '—'; v = Number(v); if (v >= 1e9) return (v / 1e9).toFixed(2) + 'B'; if (v >= 1e6) return (v / 1e6).toFixed(2) + 'M'; if (v >= 1e3) return (v / 1e3).toFixed(1) + 'K'; return String(v); }
  function f2(v) { return v == null ? '—' : Number(v).toFixed(2); }

  function leaves(scope) { return [].filter.call(scope.querySelectorAll('span,div,p,b,strong,em'), function (e) { return e.children.length === 0; }); }
  function findLeaf(scope, rx) { var L = leaves(scope); for (var i = 0; i < L.length; i++) { if (rx.test((L[i].textContent || '').trim())) return L[i]; } return null; }
  // Resolve the value by the artifact's cell structure, not by its current
  // text. Other live modules may legitimately replace a captured value with
  // an em dash before this module boots, so requiring a digit creates a race
  // that leaves quote fields permanently unwired.
  function valueFor(label) {
    if (!label) return null;
    var cell = label.closest && label.closest('[data-dc-tpl="332"], [data-dc-tpl="41"]');
    if (cell) {
      var wrap = cell.querySelector('[data-dc-tpl="334"], [data-dc-tpl="43"]');
      if (wrap) return wrap.querySelector('.sc-interp') || wrap;
    }
    var p = label, hops = 0;
    while (p && hops < 3) {
      p = p.parentElement; hops++;
      if (!p) break;
      var cands = leaves(p).filter(function (e) {
        return e !== label && !label.contains(e) && (e.textContent || '').trim() !== (label.textContent || '').trim();
      });
      if (cands.length) return cands[cands.length - 1];
    }
    return null;
  }
  function setTxt(el, txt) { if (el && el.textContent !== txt) el.textContent = txt; }

  function boot(root) {
    var shell = root.querySelector(':scope > :last-child') || root;
    while (shell && shell.children.length === 1) shell = shell.children[0]; // unwrap capture nesting
    var zones = (shell && shell.children.length >= 4) ? shell : root;       // [header, strip, tabs, body]
    var strip = zones.children[1] || root;
    var body = zones.children[3] || root;
    var rail = body.children[1] || body;

    // ---- one-time identity substitution ($SPY tokens + company name) ----
    leaves(root).forEach(function (e) {
      var t = (e.textContent || '').trim();
      if (t === '$SPY') e.textContent = '$' + SYM;
      else if (t.indexOf('$SPY') >= 0 && t.length < 90) e.textContent = t.split('$SPY').join('$' + SYM);
    });
    var nameEl = findLeaf(strip, /State Street SPDR|ETF Trust/i) || findLeaf(strip, /^[A-Z][A-Za-z0-9 .,&'()-]{8,60}$/);
    setTxt(nameEl, '—'); // captured sample name must not survive for other symbols
    fetch('/wp-json/sml/v1/ticker-card?symbol=' + SYM).then(function (r) { return r.json(); }).then(function (d) {
      if (!d || !d.name || d.name === d.symbol) return;
      setTxt(nameEl, d.name);
    }).catch(function () {});

    // ---- locate quote slots by label ----
    var slots = {};
    function grab(scope, rx, key) { var l = findLeaf(scope, rx); if (l) { var v = valueFor(l); if (v) slots[key] = v; } }
    grab(strip, /^VOLUME$/i, 'volume');
    grab(strip, /^VWAP$/i, 'vwap');
    grab(strip, /^BID \/ ASK$/i, 'bidask');
    grab(strip, /^SPREAD$/i, 'spread');
    slots.prevInline = findLeaf(strip, /^Prev close/i);            // label+value in one leaf
    // big last price: the largest-font numeric leaf in the strip
    var big = null, bigSize = 0;
    leaves(strip).forEach(function (e) { var t = (e.textContent || '').trim(); if (/^[0-9]{1,5}\.[0-9]{2}$/.test(t)) { var fs = parseFloat(getComputedStyle(e).fontSize) || 0; if (fs > bigSize) { bigSize = fs; big = e; } } });
    slots.last = big;
    slots.change = strip.querySelector('[data-dc-tpl="36"]') || findLeaf(strip, /^[+−-][0-9.,]+ \([+−-]?[0-9.,]+%\)$/);
    slots.time = root.querySelector('[data-dc-tpl="63"]') || findLeaf(root, /[A-Z][a-z]{2} \d{1,2}, \d{4}.*\bET\b/);
    // rail "Quotes" card
    grab(rail, /^High$/, 'qHigh'); grab(rail, /^Low$/, 'qLow'); grab(rail, /^Open$/, 'qOpen');
    grab(rail, /^Volume$/i, 'qVolume'); grab(rail, /^Prev\.? ?close$/i, 'qPrev'); grab(rail, /^Last$/i, 'qLast');
    grab(rail, /^(Avg \(VWAP\)|VWAP|Avg)$/i, 'qVwap'); grab(rail, /^Bid$/i, 'qBid'); grab(rail, /^Ask$/i, 'qAsk');
    // design-only cells with no live data owner — discovered so the blanking
    // pass below turns their capture-day samples into permanent honest dashes
    grab(rail, /^Turnover$/i, 'xTurnover'); grab(rail, /^(Mkt|Mkr)\.? ?Cap$/i, 'xMktCap'); grab(rail, /^Shares( Out)?$/i, 'xShares');

    // The design's captured sample numbers must NEVER pass as data: blank every
    // discovered slot NOW — only a real quote response repaints them, so invalid
    // tickers and failed fetches show honest dashes, not the capture-day price.
    Object.keys(slots).forEach(function (k) {
      var el = slots[k]; if (!el) return;
      if (k === 'prevInline') el.textContent = 'Prev close —';
      else if (k === 'bidask') el.textContent = '— / —';
      else el.textContent = '—';
    });

    // ---- live quote: one poller, stale-aware, never fabricates ----
    var fullQuote = null, lastFullAt = 0;
    function mergeQuote(previous, patch) {
      var merged = {}, key;
      previous = previous || {};
      patch = patch || {};
      for (key in previous) if (Object.prototype.hasOwnProperty.call(previous, key)) merged[key] = previous[key];
      for (key in patch) if (Object.prototype.hasOwnProperty.call(patch, key) && patch[key] !== undefined && patch[key] !== null) merged[key] = patch[key];
      return merged;
    }
    function apply(q, complete) {
      if (!q || q.symbol !== SYM) return;
      fullQuote = mergeQuote(fullQuote, q);
      q = fullQuote;
      if (complete) lastFullAt = Date.now();
      setTxt(slots.last, f2(q.current));
      if (slots.change) {
        var up = (q.change || 0) >= 0;
        setTxt(slots.change, (up ? '+' : '') + f2(q.change) + ' (' + (up ? '+' : '') + (q.percentChange == null ? '—' : Number(q.percentChange).toFixed(2)) + '%)');
        slots.change.style.color = up ? '#00e07a' : '#ff4757';
      }
      if (slots.last) slots.last.title = (q.stale ? 'Delayed/stale · ' : 'Live · ') + 'source: ' + (q.source || 'n/a');
      setTxt(slots.volume, fmtM(q.volume));
      setTxt(slots.vwap, f2(q.vwap));
      setTxt(slots.bidask, f2(q.bid) + ' / ' + f2(q.ask));
      setTxt(slots.spread, (q.ask != null && q.bid != null) ? (q.ask - q.bid).toFixed(2) : '—');
      if (slots.prevInline) setTxt(slots.prevInline, 'Prev close ' + f2(q.previousClose));
      setTxt(slots.qHigh, f2(q.high)); setTxt(slots.qLow, f2(q.low)); setTxt(slots.qOpen, f2(q.open));
      setTxt(slots.qVolume, fmtM(q.volume)); setTxt(slots.qPrev, f2(q.previousClose)); setTxt(slots.qLast, f2(q.current));
      setTxt(slots.qVwap, f2(q.vwap)); setTxt(slots.qBid, f2(q.bid)); setTxt(slots.qAsk, f2(q.ask));
      if (slots.time && q.timestamp) {
        var stamp = Number(q.timestamp); if (stamp > 0 && stamp < 1e12) stamp *= 1000;
        if (stamp > 0) setTxt(slots.time, new Date(stamp).toLocaleString('en-US', { timeZone: 'America/New_York', month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' }) + ' ET');
      }
    }
    var chartQuoteAt = 0;
    function onChartQuote(event) {
      var q = event && event.detail;
      if (!q || !q.__smlFromChart || q.symbol && q.symbol !== SYM) return;
      chartQuoteAt = Date.now();
      apply(q, false);
    }
    window.addEventListener('tv2:quote', onChartQuote);
    function poll() {
      if (document.hidden) return;
      /* The native chart owns the authoritative quote stream. Keep this strip
         as a fallback only when the chart has not produced a quote recently. */
      if (window.SML_TV2_NATIVE_CHART === 1 && Date.now() - chartQuoteAt < 12000) return;
      if (window.SMLMarketRelay && window.SMLMarketRelay.isLive(SYM) && Date.now() - lastFullAt < 60000) return;
      fetch('/wp-json/sml/v1/quote?symbol=' + SYM, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (q) { apply(q, true); try { window.dispatchEvent(new CustomEvent('tv2:quote', { detail: q })); } catch (e) {} })   /* ONE poller: the native chart listens */
        .catch(function () {});
    }
    poll(); var pollTimer = setInterval(poll, 8000);
    if (window.SMLMarketRelay) window.SMLMarketRelay.subscribe(SYM, {
      onSnapshot: function (snapshot) {
        var quote = snapshot && snapshot.quote;
        var price = Number(snapshot && snapshot.last);
        if (!(price > 0) && quote) price = (Number(quote.bid) + Number(quote.ask)) / 2;
        if (!(price > 0)) return;
        var live = { symbol: SYM, current: price, bid: quote && quote.bid, ask: quote && quote.ask,
          timestamp: Number(snapshot.lastTradeAt || (quote && quote.t)) || Date.now(), source: 'massive-stream', stale: false };
        apply(live); try { window.dispatchEvent(new CustomEvent('tv2:quote', { detail: live })); } catch (_) {}
      },
      onTrade: function (trade) {
        if (!trade || !(Number(trade.price) > 0)) return;
        var live = { symbol: SYM, current: Number(trade.price), timestamp: Number(trade.t) || Date.now(), source: 'massive-stream', stale: false };
        apply(live); try { window.dispatchEvent(new CustomEvent('tv2:quote', { detail: live })); } catch (_) {}
      },
      onQuote: function (quote) {
        if (!quote || !(Number(quote.bid) > 0 && Number(quote.ask) > 0)) return;
        var live = { symbol: SYM, current: (Number(quote.bid) + Number(quote.ask)) / 2, bid: Number(quote.bid), ask: Number(quote.ask),
          timestamp: Number(quote.t) || Date.now(), source: 'massive-stream', stale: false };
        apply(live); try { window.dispatchEvent(new CustomEvent('tv2:quote', { detail: live })); } catch (_) {}
      }
    });
    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });

    // ---- alert box count (real) — terminal-alerts.js owns the pill when it is loaded ----
    if (window.SML_TV2_NATIVE_ALERTS !== 1) fetch('/wp-json/sml/v1/ticker-alerts?symbol=' + SYM, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(function (d) {
        var n = (d && d.alerts) ? d.alerts.length : 0;
        var c = findLeaf(rail, /^\d+ ACTIVE$/i) || findLeaf(root, /^\d+ ACTIVE$/i);
        setTxt(c, n + ' ACTIVE');
      }).catch(function () {});

    // banner reflects progress honestly
    var ban = root.querySelector(':scope > div');
    if (ban && /PREVIEW SHELL/.test(ban.textContent || '')) {
      ban.textContent = 'PREVIEW — live quote + alerts wired to real data. Chart, feed and remaining panels still show design samples; they wire in the next phases.';
    }
  }

  var tries = 0;
  var t = setInterval(function () {
    var r = document.getElementById('sml-tv2-root');
    if (r && r.getAttribute('data-artifact') === '1' && r.children.length > 1) { clearInterval(t); boot(r); }
    else if (++tries > 60) clearInterval(t);
  }, 300);
})();
