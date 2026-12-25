/* SML Live Watch — Phase 1 shell controller (admin preview ?lw=1)
   Vanilla-JS recreation of the design prototype's behavior. SAMPLE DATA ONLY —
   every number here is design sample content shown under the preview banner.
   Phases 2+ replace the sims with sml-live / sml-live-chat / sml-lb / sml-voice /
   sml-games / sml-engage wiring per the build plan. */
(function () {
  'use strict';
  var root = document.getElementById('sml-lw-root');
  if (!root || root.__slwBooted) return;
  root.__slwBooted = true;
  /* re-parent to a direct <body> child so the takeover CSS can hide everything else */
  if (root.parentNode !== document.body) document.body.appendChild(root);
  document.body.classList.add('slw-on');
  /* ADMIN: set by the go-live snippet (window.SML_LW_ADMIN); under the old admin-only
     preview snippet the global is absent and every viewer IS an admin. */
  var ADMIN = (typeof window.SML_LW_ADMIN !== 'undefined') ? !!window.SML_LW_ADMIN : true;
  /* ?sim=1 keeps the full design demo (sample chat etc.) — admins only; default is real data.
     window.SML_LW_FORCE_SIM powers the standalone showcase artifact. */
  var SIM = (ADMIN && /[?&]sim=1/.test(location.search)) || !!window.SML_LW_FORCE_SIM;
  /* The public loader provides the plugin's own WebRTC call-in client.  Keep
     the design-only voice panel for ?sim=1, but never sell a pass through the
     old request-and-meter-only shell on a real Watch Page. */
  var NATIVE_VOICE = !SIM && !!window.SML_LW_NATIVE_VOICE;

  /* ---------- sample data (verbatim from the design handoff) ---------- */
  var ACCENTS = ['#00ff88', '#00ccff', '#ffb454', '#ff7a45', '#ff2e66'];
  var TAPE = [['SPY', 772.18, 0.42], ['QQQ', 486.31, 0.61], ['NVDA', 128.44, -1.12], ['AAPL', 231.09, 0.18], ['TSLA', 243.77, 2.04], ['MSFT', 421.55, -0.33], ['AMD', 152.18, 1.27], ['META', 528.42, 0.72], ['AMZN', 198.63, -0.21], ['GOOGL', 174.28, 0.44], ['VIX', 14.82, -3.11], ['DXY', 103.44, 0.09]];
  var SEED = [['MW', 'marketwatchdog', 'Holding above VWAP all session, 772.18 is the line I care about.'], ['TR', 'tapereader', 'Volume drying up into the print. Spread still a penny.'], ['LK', 'loopkick', 'Adds at 771.30 worked. Trailing under 770.56 now.'], ['QV', 'quantvega', 'Short volume near 45% of tape again — mostly hedging.'], ['SB', 'swingbias', 'Fading the gap unless we clear 773.33 on real size.'], ['AF', 'ateflows', 'Ray, can you pull up the 5m order flow again?'], ['DN', 'deltaneutral', 'IV crush after tomorrow, weeklies not worth it here.'], ['CR', 'coreranger', 'Watching 748.22 if this ever rolls over.']];
  var POOL = [['JT', 'jettape', 'CPI in 9 minutes, sizing down.'], ['VX', 'vixwhisper', 'Vol bid but not panicked. 14.8 handle.'], ['GM', 'gammagrind', 'Dealers long gamma above 775, expect the chop.'], ['LN', 'longonly', 'Just here for the read, thanks Ray.'], ['BK', 'breakoutkid', '773.33 gets tagged today, calling it now.'], ['MS', 'micro_scalp', 'Filled 20 lots at the bid. Free money.'], ['ND', 'nodrawdown', 'Stop moved to break even, sleeping fine.'], ['HZ', 'hedgezoo', 'Puts for the print, calls for the drift.'], ['OP', 'openprint', 'That was a 4M share block on the tape.'], ['RT', 'ratiotrader', 'QQQ leading again, watch the spread.']];
  var CHAPTERS = [['0:00', 'Pre-market read', 'OPEN'], ['0:14', 'The open', 'TAPE'], ['0:41', 'Short volume check', 'DATA'], ['1:20', 'Options flow', 'FLOW'], ['1:48', 'Viewer Q&A', 'Q&A'], ['2:12', 'Into CPI', 'LIVE']];
  var TIERS = [['Bronze', 500, 15, 'Standard queue'], ['Silver', 2000, 20, 'Higher queue priority'], ['Gold', 5000, 30, 'Top of the queue'], ['Sponsor', 0, 90, 'Invite only — not yet purchasable']];
  var GAMES = [['Tic-Tac-Toe', '✕◯', '#00ff88', '2 players · 30s match', '14W · 3L · streak 4', '6 tables'], ['Connect Four', '●●', '#00ccff', '2 players · drop discs', '9W · 6L', '4 tables'], ['Checkers', '◉', '#ff7a45', '2 players · forced jumps', '5W · 5L', '3 tables'], ['Chess', '♞', '#c7d6e3', '2 players · full rules', '3W · 4L', '5 tables'], ['Spades', '♠', '#7d8cff', '4 players · teams', '11W · 8L', '2 tables'], ['Blackjack', '♣', '#ffb454', '4 seats vs dealer · chips are score only', '212 chips', '4 tables']];
  var GACC = { '#00ff88': '#0d1a15', '#00ccff': '#07161d', '#ff7a45': '#170d06', '#c7d6e3': '#10141a', '#7d8cff': '#0d0f1d', '#ffb454': '#150f05' };
  var PLATS = [['Reddit', 'R', '#ff5b26'], ['X / Twitter', 'X', '#c7d6e3'], ['Facebook', 'f', '#3f7bff'], ['Bluesky', 'B', '#3aa0ff'], ['Threads', '@', '#e6edf3'], ['Stocktwits', 'S', '#00ccff'], ['LinkedIn', 'in', '#4f9be8'], ['Moomoo', 'M', '#ffb454'], ['Instagram', 'I', '#ff5b8f']];
  var BOOSTERS = ['@breakoutkid', '@micro_scalp', '@vixwhisper', '@ratiotrader', '@openprint'];
  var ORBIT = [['Today’s levels, marked up', 'The $SPY chart I am trading from'], ['Open the CPI playbook', 'Free PDF for the Loop room'], ['Weekday schedule', 'Every broadcast, one page'], ['Order-flow cheat sheet', 'Reading the tape in 5 rules'], ['Yesterday’s recap clip', '90 seconds, the whole session']];
  var QUESTIONS = [[42, 'What invalidates the long above 771.30?', '@loopkick', 'ANSWERING'], [31, 'Do you trade the print or wait for the retest?', '@nodrawdown', 'QUEUED'], [24, 'How do you read short volume vs short interest?', '@quantvega', 'QUEUED'], [18, 'Any read on QQQ leading here?', '@ratiotrader', 'QUEUED'], [11, 'Position size into a CPI day?', '@longonly', 'ANSWERED']];
  var SEATS = [['RD', 'Ray', 'HOST'], ['MW', 'Marcus', 'SPEAKING'], ['QV', 'Vega', 'SPEAKING'], ['LK', 'Kick', 'MUTED'], ['TR', 'Tape', 'MUTED'], ['+9', 'More', 'LISTENING']];
  var REC = [['LIVE', 'Options desk: gamma into the print', '412 watching · Ivy Chen', 1, ''], ['LIVE', 'Small caps room, open mic', '96 watching · Dre Ruiz', 1, ''], ['UPLOAD', 'CPI reaction, unedited desk audio', '41K views · yesterday · Ray Dolo', 0, '58:12'], ['UPLOAD', 'How we read FINRA short volume', '128K views · 2w ago · Ray Dolo', 0, '22:40'], ['UPLOAD', 'Options flow, from scratch — part 4', '76K views · 1m ago · Loop Desk', 0, '31:05'], ['UPLOAD', 'The 748 support level, explained', '19K views · 3d ago · Ivy Chen', 0, '12:26'], ['STARTS 3:00', 'Power hour: the last 60 minutes of tape', 'Starts in 2h 14m · Ray Dolo', 2, ''], ['UPLOAD', 'Sizing down into CPI week', '33K views · 5d ago · Dre Ruiz', 0, '17:48'], ['UPLOAD', 'Reading the open: liquidity in 10 minutes', '52K views · 1w ago · Ray Dolo', 0, '10:04'], ['UPLOAD', 'Bags, bids and nil: Loop game night', '8K views · 2d ago · Loop Desk', 0, '44:19']];
  var TTT_LINES = [[0, 1, 2], [3, 4, 5], [6, 7, 8], [0, 3, 6], [1, 4, 7], [2, 5, 8], [0, 4, 8], [2, 4, 6]];
  var TOM_PRICE = 150, ARENA = { perShare: 250, winnerBonus: 5000, allNine: 1000, duration: '10 minute' };

  var S = {
    me: 0, canMod: false,                     /* live-chat mod tools (sml-lcm/v1) */
    t: 4823, viewers: 2841, playing: true, muted: false, tab: 0, chapter: 3,
    tick: 0, liked: false, likes: 4183, shared: false, shareAnim: 0, affFlash: 0,
    tomLeft: 3, tomWarm: 60, tomStage: 'idle', tomNote: '',
    subd: false, notify: false, vidSet: false, res: 0, speedIdx: 1, saved: false, theater: false, mk: false,
    aboutDeg: 0, aboutAuto: 0,
    msgs: [], thread: null, threadAvailable: false, chatHold: false,
    oIdx: 0, oAngle: 0, oPlaying: true, oHover: false, oLightbox: false,
    vStage: 'idle', tier: 1, queuePos: 3, vWait: 0, vLeft: 0,
    aLeft: 504, aShared: [], aImpr: 0, aClicks: 0,
    aRivals: [[7, 2140, 94], [5, 1533, 71], [4, 1102, 48], [3, 640, 26], [2, 401, 15]],
    gView: 'lobby', gGame: 0, ttt: ['', '', '', '', '', '', '', '', ''], tttTurn: 'X', tttDone: '', tttLine: [], tttLeft: 30,
    recPage: 0, recAt: 0, camScene: 'idle', matchSeq: 0, endedSeq: -1
  };
  if (SIM) {
    SEED.forEach(function (m, i) { S.msgs.push({ id: 'seed' + i, ini: m[0], h: m[1], tx: m[2], at: (28 - i * 3) + 'm', replies: [] }); });
    var addR = function (mi, arr) { S.msgs[mi].replies = arr.map(function (r, j) { return { ini: r[0], h: r[1], tx: r[2], at: (14 - j * 4) + 'm' }; }); };
    addR(2, [['QV', 'quantvega', 'Same fill. That level keeps printing.'], ['JT', 'jettape', 'Trailing under 770.56 too, thanks.'], ['BK', 'breakoutkid', 'Adds working all morning.'], ['HZ', 'hedgezoo', 'Careful into the print though.']]);
    addR(0, [['SB', 'swingbias', 'VWAP hold is the whole story today.'], ['RT', 'ratiotrader', 'Same read on QQQ.']]);
    addR(3, [['MW', 'marketwatchdog', 'Hedging, not conviction. Agreed.'], ['LN', 'longonly', 'Where do you see that data?'], ['QV', 'quantvega', 'FINRA daily files, linked in my bio.']]);
  }

  function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function hms(n) { var h = Math.floor(n / 3600), m = Math.floor((n % 3600) / 60), s = n % 60, p = function (v) { return String(v).padStart(2, '0'); }; return h + ':' + p(m) + ':' + p(s); }
  function el(id) { return root.querySelector(id); }
  function cdnBase() {
    var sc = document.querySelector('script[src*="live-watch.js"]');
    return sc ? sc.src.replace(/js\/live-watch\.js.*$/, '') : '';
  }

  /* ---------- markup ---------- */
  function tapeCells() {
    return TAPE.map(function (q) {
      if (!SIM) return '<div class="slw-tq" data-sym="' + q[0] + '"><span class="s">$' + q[0] + '</span><span class="p">—</span><span class="c">—</span></div>';
      return '<div class="slw-tq"><span class="s">$' + q[0] + '</span><span class="p">' + q[1].toFixed(2) + '</span><span class="c' + (q[2] < 0 ? ' dn' : '') + '">' + (q[2] >= 0 ? '+' : '') + q[2].toFixed(2) + '%</span></div>';
    }).join('');
  }
  function tabsHTML(ghost) {
    var names = ['Chat', 'Speak', 'Q&amp;A', '⚡ Boost', '▦ Play'];
    return names.map(function (n, i) {
      return '<button class="slw-tab' + (i === 3 ? ' boost' : '') + '" data-tab="' + i + '">' + n + '</button>';
    }).join('');
  }
  var logo = cdnBase() ? '<img src="' + cdnBase() + 'img/loop-logo.png" alt="Stock Market Loop">' : '<span style="font:800 13px/1 Archivo,sans-serif;color:#00ff88">STOCK MARKET LOOP</span>';

  root.innerHTML =
    '<div class="slw-amb"><div class="slw-amb-g"></div><div class="slw-amb-r"></div></div>' +
    /* the page's own nav bar (logo · WATCH, Terminal/Watch/Rooms/Alerts, ticker search, ON AIR) was deleted for everyone on 2026-09-14 — the site header above already carries navigation and search */
    /* the page's own quote tape was removed 2026-09-14: the site-wide header tape already rolls above it (owner: "remove the second ticker") */
    '<div class="slw-content"><div class="slw-stage">' +

    /* ===== main column ===== */
    '<div class="slw-main">' +
      '<div class="slw-player"><div class="slw-frame">' +
        '<div class="slw-media" id="slw-media"></div>' +
        '<div class="slw-frame-ph" id="slw-ph"><span class="t1">CHECKING THE DESK…</span><span class="t2">looking for a live source</span></div>' +
        '<div class="slw-scanlines"></div><div class="slw-vignette"></div><div class="slw-scan"></div>' +
        '<div class="slw-sweepwrap"><div class="slw-sweep"></div></div>' +
        '<div class="slw-topchips"><div class="slw-livechip"><span class="d"></span><span>LIVE</span></div>' +
          '<div class="slw-viewchip"><span class="n" id="slw-viewers">—</span><span class="w">watching</span></div></div>' +
        '<div class="slw-titleblk"><div class="ep"><i></i><span>MARKET OPEN LIVE · EP 214</span></div>' +
          '<h1><span class="sym">$SPY</span> into the CPI print</h1>' +
          '<div class="who"><span class="nm">Ray Dolo · Loop Desk</span><span class="sep"></span><span class="el"><span id="slw-elapsed">0:00:00</span> elapsed</span></div></div>' +
        '<div id="slw-tom-layer"></div>' +
        '<div class="slw-markers" id="slw-markers" style="display:none"><div class="slw-markers-h"><b>LIVE MARKERS</b><span>Paused · click a marker to jump, then snap back to the live edge</span></div><div class="slw-markers-g" id="slw-markers-g"></div></div>' +
        '<div class="slw-ctl">' +
          '<div class="slw-prog"><div class="buf"></div><div class="fill" id="slw-pfill"></div><div class="head" id="slw-phead"></div><span id="slw-pmarks"></span></div>' +
          '<div class="slw-ctl-row"><div class="slw-ctl-l">' +
            '<button class="slw-btn-sq" id="slw-play">❚❚</button>' +
            '<button class="slw-vol" id="slw-vol"><span class="g">◂))</span><span class="bar"><i></i></span></button>' +
            '<div class="slw-loopchip"><span class="d"></span><span>LIVE LOOP</span></div>' +
            '<span class="slw-clock"><span id="slw-clock">0:00:00</span> / LIVE</span>' +
          '</div><div class="slw-ctl-r">' +
            '<button class="slw-btn-term">Open $SPY terminal →</button>' +
            '<button class="slw-like" id="slw-like"><span class="g">👍</span> <span id="slw-likes">4,183</span><span class="slw-facepile" id="slw-likers" style="display:none"><i>QV</i><i>MS</i><i>HZ</i></span></button>' +
            '<button class="slw-tom-btn" id="slw-tom">🍅 <span id="slw-tom-lbl">Toss tomato</span> <span class="slw-tom-count" id="slw-tom-ct">3/3</span></button>' +
            '<button class="slw-share" id="slw-share">⤴ Share</button>' +
            '<button class="slw-gear" id="slw-mini" title="Keep watching in Loop-Kick (mini player)">⧉</button>' +
            '<button class="slw-gear" id="slw-gear" title="Settings">⚙</button>' +
            '<div id="slw-tom-pop"></div><div id="slw-menu"></div>' +
          '</div></div>' +
        '</div>' +
      '</div></div>' +

      /* info row */
      '<div class="slw-inforow">' +
        '<div class="slw-qcard"><div class="slw-qcard-h"><div class="sy"><span class="slw-qlogo" id="slw-qlogo"><img id="slw-qlogo-img" alt="" decoding="async"><span id="slw-qlogo-fallback">SP</span></span><span class="slw-qidentity"><span class="sym" id="slw-qsym">$SPY</span><span class="nm" id="slw-qname">SPDR S&amp;P 500 ETF Trust</span></span></div>' +
          '<div class="slw-vsync"><span class="bars"><i></i><i></i><i></i></span><span>VOICE SYNC</span></div></div>' +
        '<div class="slw-qcard-b"><div class="slw-qcard-top"><div class="slw-qcard-px"><span class="p" id="slw-qpx">—</span><span class="c" id="slw-qchg">—</span></div>' +
          '<div class="slw-qcard-grid"><span class="k">OPEN</span><span class="k">HIGH</span><span class="k">LOW</span><span class="k">VOL</span>' +
          '<span class="v" id="slw-qopen">—</span><span class="v hi" id="slw-qhigh">—</span><span class="v lo" id="slw-qlow">—</span><span class="v" id="slw-qvol">—</span></div></div>' +
          '<svg width="100%" height="52" viewBox="0 0 440 52" preserveAspectRatio="none" aria-hidden="true"><polygon id="slw-qfill" points="" style="opacity:.08"></polygon><polyline id="slw-qline" points="" style="fill:none;stroke-width:1.8;stroke-linejoin:round;stroke-linecap:round"></polyline></svg>' +
          '<div class="slw-qcard-x"><span id="slw-qstart">OPEN</span><span>REAL INTRADAY</span><span id="slw-qend">LATEST</span></div></div>' +
        '<div class="slw-qcard-f"><span class="heard" id="slw-qheard">🎙 Heard "spy" in the stream audio 0s ago</span>' +
          '<div class="dots" id="slw-qdots"></div><span class="mode">TOP 5</span></div></div>' +

        '<div class="slw-aboutwrap"><div class="slw-aboutflip" id="slw-flip">' +
          '<div class="slw-about"><div class="slw-about-h"><div class="slw-avatar">RD</div>' +
            '<div class="slw-about-id"><span class="nm">Ray Dolo <small>· Loop Desk channel · EP 214</small></span><span class="fo">48.2K followers · Streams the open every weekday, 9:15 ET</span></div>' +
            '<button class="slw-sub" id="slw-sub">Subscribe</button></div>' +
          '<span class="slw-about-desc">Live from the Loop Desk every weekday at 9:15 ET. Today: positioning into the <a href="#tag-cpi">#CPI</a> print, where the tape found liquidity at the <a href="#tag-marketopen">#MarketOpen</a>, and the <a href="#tag-shortvolume">#ShortVolume</a> picture on $SPY. Callers get the floor between segments — request the mic in the Speak tab. <a href="#tag-spy">#SPY</a> <a href="#tag-optionsflow">#OptionsFlow</a></span>' +
          '<div class="slw-affrow"><span class="lbl">AFFILIATE</span><a class="slw-aff" id="slw-aff0" href="#" target="_blank" rel="noopener sponsored">LoopKick charts — 20% off</a><a class="slw-aff" id="slw-aff1" href="#" target="_blank" rel="noopener sponsored">moomoo.com/r/loopdesk</a></div>' +
          '<div class="slw-about-f"><span class="cap">ABOUT THIS BROADCAST</span><div class="ctl"><button class="slw-more" id="slw-more">More</button><span class="hint">disclaimer</span><button class="slw-flipbtn" data-flip="-1">‹</button><button class="slw-flipbtn" data-flip="1">›</button></div></div></div>' +
          '<div class="slw-about back"><div class="slw-disc-h"><b>DISCLAIMER</b><span>auto-shows 30s every 15 min</span></div>' +
          '<span class="slw-disc-t">Broadcasts are for education and information only and are not investment advice or a recommendation to buy or sell any security. Quotes may be delayed. Callers speak for themselves. Live audio, including approved callers, is mixed into the stream and may remain in the archive.</span>' +
          '<div class="slw-about-f"><button class="slw-x" id="slw-more2">More</button><div class="ctl"><span class="hint">about</span><button class="slw-flipbtn" data-flip="-1">‹</button><button class="slw-flipbtn" data-flip="1">›</button></div></div></div>' +
        '</div></div>' +
      '</div>' +

      /* orbit */
      '<div class="slw-orbit-sec"><div class="oh"><span class="l">From the host</span><span class="r" id="slw-ocount2">1 / ' + ORBIT.length + '</span></div>' +
        '<div class="slw-orbit" id="slw-orbit" tabindex="0" role="region" aria-label="Host photos — use the left and right arrow keys to rotate">' +
          '<div class="slw-neb1"></div><div class="slw-neb2"></div><div class="slw-stars1"></div><div class="slw-stars2"></div><div class="slw-floor"></div>' +
          '<div class="slw-astroB"></div><div class="slw-astroC"></div>' +
          '<div class="slw-ring-persp"><div class="slw-ring" id="slw-ring"></div></div>' +
          '<div class="slw-astroA"></div>' +
          '<div class="slw-orbit-ctl"><button class="slw-orb-nav" id="slw-oprev" title="Previous image">‹</button>' +
          '<button class="slw-orb-pause" id="slw-opause" title="Pause rotation">❚❚ Pause</button>' +
          '<button class="slw-orb-nav" id="slw-onext" title="Next image">›</button>' +
          '<span class="slw-orb-count" id="slw-ocount">1 / ' + ORBIT.length + '</span></div></div>' +
        '<div class="slw-orbit-cap"><div class="l"><b id="slw-otitle"></b><span id="slw-osub"></span></div>' +
        '<div class="r"><button class="slw-btn2" id="slw-oenlarge">Enlarge</button><a class="slw-openlink" href="#" target="_blank" rel="noopener">Open link ↗</a></div></div>' +
      '</div>' +
    '</div>' +

    /* ===== rail ===== */
    '<div class="slw-rail">' +
      '<div class="slw-panel">' +
        '<div class="slw-cam" id="slw-cam"><div class="fr"><div class="ph"><span>Host cam lives here — off the stream, on the chat</span></div></div>' +
          '<div class="chip"><span class="d"></span><b>HOST CAM</b></div><div class="who"><span>Ray Dolo · off-screen cam</span></div><div class="fade"></div>' +
          '<div class="ghost-tabs" id="slw-tabs-ghost">' + tabsHTML(true) + '</div></div>' +
        '<div class="slw-call" id="slw-call"><div class="gl"></div><div class="row"><div class="av">IC</div><div class="tx">' +
          '<span class="k">📞 INCOMING STREAM CALL</span><span class="nm">Ivy Chen · Options desk</span>' +
          '<span class="st"><span class="rd">●</span> LIVE · <span id="slw-callv">398</span> watching her stream now</span></div>' +
          '<div class="btns"><button class="slw-accept">Accept</button><button class="slw-decline">Decline</button></div></div></div>' +
        '<div class="slw-dial" id="slw-dial"><div class="gl"></div><div class="row"><div class="avw"><div class="ring"></div><div class="av">IC</div></div><div class="tx">' +
          '<span class="k">📞 CALLING<i>…</i></span><span class="nm">Ray is calling Ivy Chen · Options desk</span>' +
          '<span class="st"><span class="rd">●</span> LIVE · <span id="slw-dialv">398</span> watching her stream · ringing <span id="slw-dials">4</span>s</span></div>' +
          '<button class="slw-decline">Cancel</button></div>' +
          '<div class="note"><span>Everyone in chat sees this call go out — if Ivy accepts, both streams link up live.</span></div></div>' +
        '<div class="slw-wait" id="slw-wait"><div class="av">JT</div><span class="tx"><b>@jettape</b> requested to speak · waiting for the host — the stream keeps rolling</span><span class="d"></span></div>' +
        '<div class="slw-tabs" id="slw-tabs-plain">' + tabsHTML(false) + '</div>' +

        /* chat */
        '<div id="slw-pane-0"><div class="slw-pinned"><b>PINNED</b><span>Levels for today: 771.30 / 773.33 / 748.22</span></div>' +
          '<div class="slw-sent"><b>STREAM SENTIMENT</b><span class="bar"><i></i></span><span class="pct">68% bullish</span></div>' +
          '<div class="slw-topthreads" id="slw-tt"><div class="hd"><b>🔥 TOP THREADS</b><span>the 3 busiest conversations, pinned</span></div><div id="slw-tt-rows"></div></div>' +
          '<div class="slw-feed" id="slw-feed"><div class="slw-chat-empty" id="slw-chat-empty" style="display:none">No messages yet — say something to the room.</div><div class="slw-feed-inner" id="slw-feed-inner"></div></div>' +
          '<div class="slw-thread" id="slw-thread"></div>' +
          '<div class="slw-gaterow" id="slw-gaterow" style="display:none"></div>' +
          '<div class="slw-composer" id="slw-composer"><button class="slw-gift" id="slw-gift" type="button" title="Send a Super Chat gift to the creator" aria-label="Send a Super Chat gift">🎁</button><div class="slw-giftpop" id="slw-giftpop" hidden></div><input class="cin" id="slw-cin" type="text" maxlength="500" placeholder="Say something to the room" autocomplete="off"><button class="slw-send" id="slw-csend">Send</button></div></div>' +

        /* speak */
        '<div id="slw-pane-1" style="display:none">' + (NATIVE_VOICE
          ? '<div class="slw-native-voice-wrap" id="slw-native-voice-slot" aria-live="polite"></div>'
          : '<div class="slw-voice-h"><div class="eq"><i></i><i></i><i></i></div><div class="tx"><b>On air right now</b><span>3 on the line · 118 listening</span></div></div>' +
          '<div class="slw-seats">' + SEATS.map(function (p) {
            var live = p[2] === 'HOST' || p[2] === 'SPEAKING';
            return '<div class="slw-seat"><div class="rg' + (live ? ' live' : '') + (p[2] === 'SPEAKING' ? ' speaking' : '') + '">' + p[0] + '</div><span class="nm">' + p[1] + '</span><span class="rl ' + p[2].toLowerCase() + '">' + p[2] + '</span></div>';
          }).join('') + '</div>' +
          '<div class="slw-vpass"><b>VOICE PASS</b><div class="bal"><span>Your balance</span><b id="slw-bucks">— LB</b></div></div>' +
          '<div class="slw-vbody" id="slw-vidle"><span class="intro">Buy a timed pass, then request the mic. The host approves one caller at a time and your audio goes straight into the broadcast.</span>' +
            '<div class="slw-tiers" id="slw-tiers"></div>' +
            '<div class="slw-vnote"><span>Add a note for the host (optional)</span></div>' +
            '<button class="slw-vreq" id="slw-vreq">Request to speak · 2,000 LB</button>' +
            '<button class="slw-vlisten">Listen only, no pass</button>' +
            '<span class="slw-vfine">Denied or failed connections are refunded automatically. Your mic stays off until the host approves you. Callers are mixed into the broadcast and may remain in the archive.</span></div>' +
          '<div class="slw-vqueue" id="slw-vqueue"><span class="t">In the host\'s queue</span>' +
            '<div class="card"><span class="pos" id="slw-qpos">#3</span><div class="bd"><b id="slw-qtier">Silver pass · 20s</b><span>Waiting for the host between segments</span></div></div>' +
            '<div class="slw-mic"><span class="l">MIC LEVEL</span><span class="bars" id="slw-micbars"></span></div>' +
            '<div class="slw-checks">' + ['Echo cancellation', 'Noise suppression', 'Auto gain', 'Mic ready'].map(function (c) { return '<div class="c"><b>✓</b><span>' + c + '</span></div>'; }).join('') + '</div>' +
            '<button class="slw-vleave" id="slw-vleave">Leave the queue &amp; refund</button></div>') + '</div>' +

        /* Q&A */
        '<div id="slw-pane-2" style="display:none">' + QUESTIONS.map(function (q) {
          return '<div class="slw-q"><div class="vote"><span class="a">▲</span><span class="n">' + q[0] + '</span></div><div class="bd"><span class="tx">' + esc(q[1]) + '</span><div class="mt"><span class="who">' + q[2] + '</span><span class="st ' + q[3].toLowerCase() + '">' + q[3] + '</span></div></div></div>';
        }).join('') +
          '<div class="slw-q-comp"><div class="in"><span>Ask the desk a question</span></div><button class="slw-send">Ask</button></div></div>' +

        /* boost */
        '<div id="slw-pane-3" style="display:none">' +
          '<div class="slw-boost-h"><div class="l"><div class="t"><b>⚡ BOOST ARENA</b><span class="live">LIVE ONLY</span></div>' +
            '<span class="sub">+' + ARENA.perShare + ' LB per verified share · winner +' + ARENA.winnerBonus.toLocaleString() + ' LB</span></div>' +
            '<div class="r"><span class="k" id="slw-atl">TIME LEFT</span><span class="v" id="slw-aclk">8:24</span></div></div>' +
          '<div class="slw-boost-over" id="slw-aover"><b>ROUND OVER</b><span><b id="slw-awin">—</b> takes the bonus.</span></div>' +
          '<div class="slw-boost-share"><div class="hd"><b>SHARE TO EARN</b><span id="slw-actn">0 / 9</span></div>' +
            '<div class="slw-plats" id="slw-plats"></div>' +
            '<div class="slw-allnine"><div class="hd"><span>ALL-9 BONUS</span><b>+1,000 LB</b></div><div class="bar"><i id="slw-a9"></i></div></div>' +
            '<div class="slw-bstats"><div class="slw-bstat"><b id="slw-ashr">0</b><span>SHARES</span></div>' +
            '<div class="slw-bstat"><b class="cy" id="slw-aimp">0</b><span>LINK CLICKS</span></div>' +
            '<div class="slw-bstat gold"><b id="slw-aearn">0</b><span>LB EARNED</span></div></div></div>' +
          '<div class="slw-lead-h"><b>LIVE LEADERBOARD</b><div class="upd"><i></i><span>UPDATING</span></div></div>' +
          '<div class="slw-lead-cols"><span>#</span><span>BOOSTER</span><span class="r">SHR</span><span class="r">CLK</span><span class="r">LB</span></div>' +
          '<div id="slw-aboard"></div>' +
          '<span class="slw-boost-fn">Set by the host: ' + ARENA.duration + ' round. Shares are verified by link tracking before Loop Bucks land. Top 3 paid.</span></div>' +

        /* play */
        '<div id="slw-pane-4" style="display:none"><span aria-live="polite" style="display:block;font-size:13px;line-height:1.5;overflow-wrap:anywhere" id="slw-glive"></span>' +
          '<div class="slw-play-h"><div class="t"><b>▦ WATCH &amp; PLAY</b><span>24 live tables</span></div>' +
            '<div class="g"><span class="slw-gate" id="slw-pgate">ACCESS UNLOCKED · HOLD 495+ LB</span><span class="rank" id="slw-prank">Rank <b>#214</b> · 31W · streak 4</span></div>' +
            '<span class="fn">Free games while the stream runs — the video never pauses. Nothing is staked or deducted.</span></div>' +
          '<div class="slw-lobby" id="slw-glob"><div class="slw-gtiles">' + GAMES.map(function (g, i) {
            return '<div class="slw-gtile"><div class="top"><span class="slw-gbadge" style="color:' + g[2] + ';background:' + GACC[g[2]] + ';text-shadow:0 0 8px ' + g[2] + '66">' + g[1] + '</span><span class="lv">' + g[5] + '</span></div>' +
              '<span class="nm">' + g[0] + '</span><span class="mt">' + g[3] + '</span><span class="rec">' + g[4] + '</span>' +
              '<button class="slw-gcta' + (i === 0 ? ' primary' : '') + '" data-game="' + i + '">' + (i === 0 ? 'Quick play' : 'Open a table') + '</button></div>';
          }).join('') + '</div>' +
            '<div class="slw-gopen"><div class="hd"><b>OPEN TABLES</b><a href="#">Leaderboard →</a></div>' +
            [[3, '@quantvega · rated 1420', '1/2'], [5, '@hedgezoo table · bidding open', '3/4'], [1, '@openprint · best of 3', '1/2']].map(function (t) {
              var g = GAMES[t[0]];
              return '<div class="slw-gtable"><div class="l"><span class="bg" style="color:' + g[2] + ';background:' + GACC[g[2]] + '">' + g[1] + '</span><div class="bd"><span class="nm">' + g[0] + ' · ' + t[2] + ' seats</span><span class="hs">' + t[1] + '</span></div></div><button class="slw-gjoin" data-game="' + t[0] + '">Join</button></div>';
            }).join('') + '</div></div>' +
          '<div class="slw-gwait" id="slw-gwait"><span class="bg" id="slw-gwbadge"></span><b id="slw-gwname"></b>' +
            '<span class="n">Waiting for an opponent · matchmaking is also looking for you</span>' +
            '<div class="code"><b>SML-4F7K</b><button class="slw-btn2" style="padding:11px 12px;font-size:9px">Copy</button></div>' +
            '<button class="slw-back" id="slw-gwback">Close table</button></div>' +
          '<div class="slw-gmatch" id="slw-gmatch"><div class="slw-gmatch-h"><div class="l"><button class="slw-back" id="slw-gback">← Lobby</button><b>Tic-Tac-Toe</b></div>' +
            '<div class="r"><span class="slw-ttt-clock" id="slw-tclk">30s</span><button class="slw-forfeit" id="slw-gforfeit">Forfeit</button></div></div>' +
            '<div class="slw-vschips"><div class="slw-pchip" id="slw-chipyou"><span class="m">✕</span><span class="n">You</span></div><span class="vs">vs</span>' +
            '<div class="slw-pchip" id="slw-chipopp"><span class="m">◯</span><span class="n">@tapereader</span></div></div>' +
            '<div class="slw-ttt-wrap"><div class="slw-ttt-persp"><div class="slw-ttt" role="grid" aria-label="Tic-tac-toe board" id="slw-ttt"></div></div>' +
            '<span class="slw-ttt-status" id="slw-tstat">Your move — place an ✕</span>' +
            '<div class="slw-ttt-btns" id="slw-tbtns"><button class="slw-rematch" id="slw-trematch">Rematch</button><button class="slw-btn2" id="slw-tlobby">Back to lobby</button></div>' +
            '<span class="slw-play-fn">Free to play. Chips and points are score only — Loop Bucks just unlock access.</span></div></div></div>' +
      '</div>' +

      /* recommended */
      '<div class="slw-rec"><div class="slw-rec-h"><div class="l"><b>Recommended next</b><span>Live channels and uploads, picked from what you watch</span></div>' +
        '<div class="r"><a href="#">Browse all →</a><span id="slw-recmeta">1 / 2 · Next 5 in 3:00</span></div></div>' +
        '<div id="slw-rec-rows"></div></div>' +
    '</div>' +
    '</div></div>' +

    /* lightbox + modal mounts */
    '<div id="slw-lb-mount"></div><div id="slw-modal-mount"></div>' +

    /* admin-only banner (scenario switcher rides along) */
    /* admin tools live in the Go Live hub (/go-live/), not on the watch page (owner 2026-09-23) */
    ''

  /* The plugin's native viewer owns the real microphone, signaling and WebRTC
     session. Move it into the Watch Page's Speak tab after the shell renders. */
  if (NATIVE_VOICE) {
    var nativeVoice = document.getElementById('sml-lw-native-voice');
    var nativeVoiceSlot = el('#slw-native-voice-slot');
    if (nativeVoice && nativeVoiceSlot) {
      nativeVoice.hidden = false;
      nativeVoiceSlot.appendChild(nativeVoice);
    }
  }

  /* pre-paint guard (wpcode/prepaint-guard.php): the shell is in the DOM — reveal */
  document.documentElement.classList.remove('sml-pp');

  /* ---------- module renderers ---------- */
  var feedInner = el('#slw-feed-inner');

  function avStyle(i) { return 'color:' + ACCENTS[i % 5]; }
  function avatarExtra(url) {
    return (url && /^https:\/\//.test(url)) ? ';background-image:url(' + esc(url) + ');background-size:cover;background-position:center' : '';
  }
  function replyCount(m) {
    var loaded = (m.replies || []).length;
    var stored = parseInt(m.replyCount, 10) || 0;
    return Math.max(loaded, stored);
  }
  /* Channel emotes: the creator's uploads render as :name: in chat. Only Premium members of the channel can SEND them (enforced by the server at send time). */
  var EM = { map: {}, list: [], can: false, join: '', channel: '', signed: false, ready: false };
  function emo(t) {
    if (!EM || !EM.ready || !t || t.indexOf(':') < 0) return t;
    return t.replace(/:([a-z0-9_]{2,24}):/gi, function (all, n) {
      var u = EM.map[String(n).toLowerCase()];
      return u ? '<img class="slw-emote" src="' + esc(u) + '" alt=":' + esc(n) + ':" title=":' + esc(n) + ':" loading="lazy">' : all;
    });
  }
  function emoPaint() {
    var pop = el('#slw-emopop'); if (!pop) return;
    var head = EM.can ? '<div class="ep-note">Your channel emotes</div>'
      : '<div class="ep-note lock">🔒 ' + (EM.signed ? 'Premium members of ' + esc(EM.channel || 'this channel') + ' can use these emotes.' : 'Sign in — Premium members of ' + esc(EM.channel || 'this channel') + ' can use these emotes.') +
        (EM.join && EM.signed ? ' <a href="' + esc(EM.join) + '" target="_blank" rel="noopener">Join Premium</a>' : '') + '</div>';
    pop.innerHTML = head + '<div class="ep-grid">' + EM.list.map(function (e) {
      return '<button type="button" class="ep-e' + (EM.can ? '' : ' off') + '" data-emo="' + esc(e.name) + '" title=":' + esc(e.name) + ':"' + (EM.can ? '' : ' disabled') + '><img src="' + esc(e.url) + '" alt=":' + esc(e.name) + ':"></button>';
    }).join('') + '</div>';
  }
  function loadEmotes() {
    if (SIM) return;
    api('/sml-emotes/v1/list/' + encodeURIComponent(HANDLE)).then(function (res) {
      var j = res.ok && res.j; if (!j || !Array.isArray(j.emotes) || !j.emotes.length) return;
      EM.list = j.emotes; EM.can = !!j.can_use; EM.join = j.join_url || ''; EM.channel = j.channel || ''; EM.signed = !!j.signed_in;
      j.emotes.forEach(function (e) { EM.map[String(e.name).toLowerCase()] = e.url; });
      EM.ready = true;
      var comp = el('#slw-composer'), cin = el('#slw-cin');
      if (comp && cin && !el('#slw-emo')) {
        var b = document.createElement('button'); b.type = 'button'; b.id = 'slw-emo'; b.className = 'slw-emo'; b.title = 'Channel emotes'; b.setAttribute('aria-label', 'Channel emotes'); b.textContent = '☺';
        var pop = document.createElement('div'); pop.id = 'slw-emopop'; pop.className = 'slw-emopop'; pop.hidden = true;
        comp.insertBefore(b, cin); comp.insertBefore(pop, cin);
        b.onclick = function () { pop.hidden = !pop.hidden; if (!pop.hidden) emoPaint(); };
        pop.addEventListener('click', function (ev) {
          var t = ev.target.closest('[data-emo]'); if (!t || !EM.can) return;
          cin.value += (cin.value && !/\s$/.test(cin.value) ? ' ' : '') + ':' + t.getAttribute('data-emo') + ': ';
          cin.focus(); pop.hidden = true;
        });
        document.addEventListener('click', function (ev) { if (!pop.hidden && !ev.target.closest('#slw-emopop') && !ev.target.closest('#slw-emo')) pop.hidden = true; });
      }
      if (S.msgs && S.msgs.length) renderFeed();
    }).catch(function () {});
  }

  function msgHTML(m, i) {
    if (m.sys) {
      return '<div class="slw-msg sys" data-id="' + m.id + '"><div class="av">' + m.ini + '</div><div class="bd">' +
        '<div class="hd"><span class="hn">GAME ARENA</span><span class="at">' + m.at + '</span></div>' +
        '<span class="tx">' + esc(m.tx) + '</span></div></div>';
    }
    var rl = replyCount(m);
    var avExtra = avatarExtra(m.avatar);
    var canRm = !!(m.rawId != null && (S.canMod || (S.me && m.uid && m.uid === S.me)));
    return '<div class="slw-msg' + (m.sc ? ' sc' : '') + '" data-id="' + m.id + '"><div class="av" style="' + avStyle(i) + avExtra + '">' + (avExtra ? '' : m.ini) + '</div><div class="bd">' +
      '<div class="hd"><span class="hn" style="' + avStyle(i) + '">@' + esc(m.h) + '</span><span class="at">' + m.at + '</span>' +
      '<button class="rp" data-th="' + m.id + '">↩ Reply</button>' +
      (canRm ? '<button class="rm" data-rm="' + esc(String(m.rawId)) + '" title="' + (S.canMod ? 'Remove (moderator)' : 'Remove my message') + '">✕</button>' : '') + '</div>' +
      '<span class="tx">' + emo(esc(m.tx)) + '</span>' +
      (rl ? '<button class="open-th" data-th="' + m.id + '">↳ ' + rl + ' repl' + (rl === 1 ? 'y' : 'ies') + ' — open thread</button>' : '') +
      '</div></div>';
  }
  function renderFeed() {
    var last = S.msgs.slice(-7);
    feedInner.innerHTML = last.map(function (m, i) { return msgHTML(m, i); }).join('');
    /* only the newest row plays the entry animation — re-renders must not replay it */
    for (var k = 0; k < feedInner.children.length - 1; k++) feedInner.children[k].style.animation = 'none';
    renderTop();
  }
  function renderTop() {
    var ranked = S.msgs.filter(function (m) { return replyCount(m) > 0 && !m.sys; })
      .sort(function (a, b) { return replyCount(b) - replyCount(a); }).slice(0, 3);
    el('#slw-tt').style.display = ranked.length ? '' : 'none';
    el('#slw-tt-rows').innerHTML = ranked.map(function (m, i) {
      return '<div class="slw-tt' + (i === 0 ? ' first' : '') + '" data-th="' + m.id + '"><span class="rk">' + (i + 1) + '</span>' +
        '<span class="tx"><b>@' + esc(m.h) + '</b> · ' + emo(esc(m.tx)) + '</span><span class="ct">' + replyCount(m) + ' ↩</span></div>';
    }).join('');
  }
  function threadMessage() {
    return S.msgs.filter(function (x) { return x.id === S.thread; })[0] || null;
  }
  function mapReply(r) {
    r = r || {};
    var name = String(r.display_name || r.displayName || r.handle || r.user_name || r.user || r.name || r.author || 'StockMarketLoop User').trim().replace(/^@/, '');
    if (!name) name = 'StockMarketLoop User';
    return {
      id: r.id != null ? String(r.id) : '',
      uid: parseInt(r.user_id || r.uid || 0, 10) || 0,
      ini: (name.slice(0, 2) || 'SL').toUpperCase(),
      h: name,
      tx: String(r.body || r.message || r.text || ''),
      at: relTime(r.created_at || r.at || r.time || r.created || ''),
      avatar: r.avatar || r.avatar_url || ''
    };
  }
  function threadPostAllowed() {
    if (!gateState || !gateState.loggedIn) return false;
    return !!(scheduledLive || !gateState.chat || gateState.chat.open);
  }
  function threadPostReason() {
    if (!gateState || !gateState.loggedIn) return 'Sign in to reply in this live thread.';
    if (!scheduledLive && gateState.chat && !gateState.chat.open) return 'Live chat access is required to reply in this thread.';
    return '';
  }
  function renderThread() {
    var tw = el('#slw-thread'), fw = el('#slw-feed'), tt = el('#slw-tt'), comp = el('#slw-composer');
    var m = threadMessage();
    if (!m) { tw.classList.remove('show'); fw.style.display = ''; tt.style.display = ''; comp.style.display = ''; return; }
    fw.style.display = 'none'; tt.style.display = 'none'; comp.style.display = 'none';
    var ti = S.msgs.indexOf(m);
    var rootAvatar = avatarExtra(m.avatar);
    var replies = (m.replies || []).slice(-100);
    var composer = threadPostAllowed()
      ? '<div class="slw-thread-comp"><input type="text" id="slw-draft" maxlength="500" placeholder="Reply to @' + esc(m.h) + '"><button class="slw-reply-send" id="slw-rsend">Reply</button></div>'
      : '<div class="slw-thread-gate">' + esc(threadPostReason()) + '</div>';
    tw.innerHTML = '<div class="slw-thread-h"><button class="slw-back" id="slw-tback">← All chat</button><b>THREAD</b><span>' + replyCount(m) + ' repl' + (replyCount(m) === 1 ? 'y' : 'ies') + '</span></div>' +
      '<div class="slw-thread-root"><div class="av" style="' + avStyle(ti) + rootAvatar + '">' + (rootAvatar ? '' : m.ini) + '</div><div class="bd">' +
      '<span class="hn" style="' + avStyle(ti) + '">@' + esc(m.h) + '</span><span class="at">' + m.at + '</span><span class="tx">' + emo(esc(m.tx)) + '</span></div></div>' +
      '<div class="slw-thread-list">' + (m.threadLoading ? '<div class="slw-chat-empty" style="display:block">Loading replies…</div>' : (replies.length ? replies.map(function (r, j) {
        var replyAvatar = avatarExtra(r.avatar);
        return '<div class="slw-reply"><div class="av" style="' + avStyle(j + 1) + replyAvatar + '">' + (replyAvatar ? '' : r.ini) + '</div><div class="bd">' +
          '<span class="hn" style="' + avStyle(j + 1) + '">@' + esc(r.h) + '</span><span class="at">' + r.at + '</span><span class="tx">' + esc(r.tx) + '</span></div></div>';
      }).join('') : '<div class="slw-chat-empty" style="display:block">No replies yet — start the thread.</div>')) + '</div>' + composer;
    tw.classList.add('show');
    el('#slw-tback').onclick = function () { S.thread = null; renderThread(); };
    var send = function () {
      var v = el('#slw-draft').value.trim();
      if (!v || m.threadSending) return;
      m.threadSending = true;
      el('#slw-rsend').disabled = true;
      el('#slw-rsend').textContent = '…';
      api('/sml-live-chat-threads/v1/room/' + CHAT_ROOM + '/message/' + encodeURIComponent(m.rawId) + '/replies', { method: 'POST', body: JSON.stringify({ body: v }) }).then(function (res) {
        if (!res.ok) {
          var note = el('#slw-thread-note');
          if (!note) { note = document.createElement('div'); note.id = 'slw-thread-note'; note.className = 'slw-thread-gate'; el('#slw-thread').appendChild(note); }
          note.textContent = (res.j && res.j.message) || 'Reply did not send — try again.';
          return;
        }
        if (res.j && res.j.reply) {
          m.replies = (m.replies || []).concat([mapReply(res.j.reply)]);
          m.replyCount = replyCount(m);
        }
        refreshThreadCounts(true);
        loadThread(m, true);
      }).catch(function () {
        var note = el('#slw-thread-note');
        if (!note) { note = document.createElement('div'); note.id = 'slw-thread-note'; note.className = 'slw-thread-gate'; el('#slw-thread').appendChild(note); }
        note.textContent = 'Reply did not send — check your connection.';
      }).then(function () {
        m.threadSending = false;
        var replyButton = el('#slw-rsend');
        if (replyButton) { replyButton.disabled = false; replyButton.textContent = 'Reply'; }
      });
    };
    if (el('#slw-rsend')) {
      el('#slw-rsend').onclick = send;
      el('#slw-draft').onkeydown = function (e) { if (e.key === 'Enter') { e.preventDefault(); send(); } };
    }
  }
  function gameNote(glyph, txt, eid) {
    var id = 'g-' + eid;
    if (S.msgs.some(function (m) { return m.id === id; })) return;
    S.msgs.push({ id: id, sys: true, ini: glyph, h: 'ARENA', tx: txt, at: 'now', replies: [] });
    S.msgs = S.msgs.slice(-24);
    renderFeed();
  }

  /* progress bar marks */
  el('#slw-pmarks').innerHTML = CHAPTERS.map(function (c, i) {
    return '<div class="mk' + (i <= S.chapter ? ' past' : '') + '" style="left:' + (6 + i * 15.5) + '%"></div>';
  }).join('');
  el('#slw-markers-g').innerHTML = CHAPTERS.map(function (c, i) {
    return '<div class="slw-ch' + (i === S.chapter ? ' on' : '') + '" data-ch="' + i + '"><div class="r"><span class="t">' + c[0] + '</span><span class="b">' + c[2] + '</span></div><span class="n">' + c[1] + '</span></div>';
  }).join('');

  /* The native voice client supplies its own controls.  The legacy pass UI is
     not rendered in that mode, so never initialize or bind its removed nodes. */
  if (!NATIVE_VOICE) {
    function renderTiers() {
      el('#slw-tiers').innerHTML = TIERS.map(function (t, i) {
        var locked = i === 3, on = i === S.tier;
        return '<div class="slw-tier' + (on ? ' on' : '') + (locked ? ' locked' : '') + '" data-tier="' + i + '"><div class="l"><span class="dot"></span>' +
          '<div style="display:flex;flex-direction:column;gap:4px"><span class="nm">' + t[0] + '</span><span class="nt">' + t[3] + '</span></div></div>' +
          '<div class="r"><span class="pr">' + (locked ? 'Soon' : t[1].toLocaleString() + ' LB') + '</span><span class="sc">' + t[2] + 's on air</span></div></div>';
      }).join('');
      el('#slw-vreq').textContent = 'Request to speak · ' + TIERS[S.tier][1].toLocaleString() + ' LB';
      Array.prototype.forEach.call(root.querySelectorAll('.slw-tier'), function (n) {
        n.onclick = function () { var i = +n.getAttribute('data-tier'); if (i !== 3) { S.tier = i; renderTiers(); } };
      });
    }
    renderTiers();
    el('#slw-micbars').innerHTML = new Array(19).join('<i></i>') + '<i class="amber"></i><i class="amber"></i>';
  }

  /* boost */
  function renderPlats() {
    var plats = el('#slw-plats');
    if (!plats) return; /* loaded site-wide: no arena markup outside the watch page */
    var locked = S.aLeft <= 0;
    plats.innerHTML = PLATS.map(function (p, i) {
      var done = S.aShared.indexOf(i) >= 0;
      return '<button class="slw-plat' + (done ? ' done' : '') + '" data-plat="' + i + '"' + (locked && !done ? ' style="opacity:.45;cursor:default"' : '') + '>' +
        '<span class="mk" style="color:' + p[2] + '">' + p[1] + '</span><span class="nm">' + p[0] + '</span>' +
        '<span class="st">' + (done ? '✓ SHARED' : (locked ? 'CLOSED' : '+' + ARENA.perShare + ' LB')) + '</span></button>';
    }).join('');
    Array.prototype.forEach.call(root.querySelectorAll('.slw-plat'), function (n) {
      n.onclick = function () {
        var i = +n.getAttribute('data-plat');
        if (S.aLeft <= 0 || S.aShared.indexOf(i) >= 0) return;
        S.aShared.push(i); renderPlats(); renderBoost();
      };
    });
  }
  function renderBoost() {
    if (!el('#slw-actn')) return; /* same guard as renderPlats */
    var locked = S.aLeft <= 0;
    var myLb = S.aShared.length * ARENA.perShare + (S.aShared.length === 9 ? ARENA.allNine : 0);
    el('#slw-actn').textContent = S.aShared.length + ' / 9';
    el('#slw-a9').style.width = (S.aShared.length / 9 * 100).toFixed(0) + '%';
    el('#slw-ashr').textContent = S.aShared.length;
    el('#slw-aimp').textContent = S.aImpr.toLocaleString();
    el('#slw-aearn').textContent = myLb.toLocaleString();
    var am = Math.floor(S.aLeft / 60), asx = S.aLeft % 60;
    var clk = el('#slw-aclk');
    clk.textContent = locked ? '0:00' : am + ':' + String(asx).padStart(2, '0');
    clk.className = 'v' + (locked ? ' ended' : (S.aLeft < 60 ? ' warn' : ''));
    el('#slw-atl').textContent = locked ? 'ENDED' : 'TIME LEFT';
    var entries = BOOSTERS.map(function (nm, i) {
      var r = S.aRivals[i];
      return { name: nm, sh: r[0], im: r[1], ck: r[2], lb: r[0] * ARENA.perShare, me: false };
    });
    entries.push({ name: 'You', sh: S.aShared.length, im: S.aImpr, ck: S.aClicks, lb: myLb, me: true });
    entries.sort(function (a, b) { return (b.im + b.ck * 8 + b.sh * 120) - (a.im + a.ck * 8 + a.sh * 120); });
    el('#slw-aboard').innerHTML = entries.map(function (e, i) {
      return '<div class="slw-brow' + (e.me ? ' me' : (i % 2 ? ' alt' : '')) + '"><span class="rk' + (i === 0 ? ' top' : (i < 3 ? ' t3' : '')) + '">' + (i + 1) + '</span>' +
        '<span class="nm">' + e.name + '</span><span class="v">' + e.sh + '/9</span><span class="v w">' + e.im.toLocaleString() + '</span><span class="lb">' + e.lb.toLocaleString() + '</span></div>';
    }).join('');
    var over = el('#slw-aover');
    if (locked) { over.classList.add('show'); el('#slw-awin').textContent = entries[0].me ? 'You' : entries[0].name; }
    else over.classList.remove('show');
  }
  renderPlats(); renderBoost();

  /* recommended */
  function renderRec() {
    if (!SIM) return; /* real mode renders via loadRec */
    el('#slw-rec-rows').innerHTML = REC.slice(S.recPage * 5, S.recPage * 5 + 5).map(function (v) {
      var live = v[3] === 1;
      return '<div class="slw-rv"><div class="th"><div class="ar"></div><div class="ph"><span>THUMB</span></div>' +
        (v[3] !== 0 ? '<div class="badge' + (live ? ' live' : '') + '">' + v[0] + '</div>' : '') +
        (v[4] ? '<div class="dur">' + v[4] + '</div>' : '') + '</div>' +
        '<div class="bd"><span class="tt">' + esc(v[1]) + '</span><div class="mt"><span class="d' + (live ? ' live' : (v[3] === 2 ? ' soon' : '')) + '"></span><span>' + esc(v[2]) + '</span></div></div></div>';
    }).join('');
  }
  renderRec();

  /* orbit */
  var ringEl = el('#slw-ring');
  var OITEMS = ORBIT.map(function (o) { return { img: '', title: o[0], sub: o[1], link: '' }; });
  var N = OITEMS.length, R = Math.max(290, N * 56);
  var ocards = ringEl.children;
  function buildOrbit(items) {
    OITEMS = items;
    N = Math.max(1, OITEMS.length);
    R = Math.max(290, N * 56);
    S.oIdx = 0; S.oAngle = 0;
    ringEl.innerHTML = OITEMS.map(function (o, i) {
      var media = o.img
        ? '<img class="oimg" src="' + esc(o.img) + '" alt="' + esc(o.title || 'Host image') + '">' +
          (o.title ? '<span class="ocap">' + esc(o.title) + '</span>' : '')
        : '<div class="ph"><span>Image or GIF ' + (i + 1) + '<br>— creator photo slot —</span></div>' +
          '<div class="cap"><b>' + esc(o.title) + '</b><span>' + esc(o.sub) + '</span></div>';
      return '<div class="slw-ocard' + (o.img ? ' img' : '') + '" data-oi="' + i + '" role="button" aria-label="' + esc(o.title || 'Host image') + ' — image ' + (i + 1) + ' of ' + N + '">' + media + '</div>';
    }).join('');
    ocards = ringEl.children;
    Array.prototype.forEach.call(ocards, function (c) {
      c.onclick = function () {
        var i = +c.getAttribute('data-oi');
        if (i === S.oIdx) { openLightbox(); return; }
        var delta = ((i - S.oIdx) % N + N) % N;
        if (delta > N / 2) delta -= N;
        orbStep(delta);
      };
    });
    orbitPaint(false);
  }
  function orbitPaint(smooth) {
    for (var i = 0; i < N; i++) {
      var a = ((((i * (360 / N) - S.oAngle) % 360) + 540) % 360) - 180;
      var d = (Math.cos(a * Math.PI / 180) + 1) / 2;
      var c = ocards[i];
      c.style.transition = smooth ? 'transform 1.05s linear, opacity 1.05s linear, box-shadow 1.05s linear, filter 1.05s linear' : 'transform .8s cubic-bezier(.22,.7,.25,1), opacity .8s ease, box-shadow .8s ease, filter .8s ease';
      c.style.transform = 'rotateY(' + a.toFixed(2) + 'deg) translateZ(' + R + 'px) rotateY(' + (-a * 0.62).toFixed(2) + 'deg) scale(' + (0.74 + 0.26 * d).toFixed(3) + ')';
      c.style.opacity = (0.22 + 0.78 * d).toFixed(2);
      c.style.filter = 'saturate(' + (0.6 + 0.4 * d).toFixed(2) + ') blur(' + ((1 - d) * 1.1).toFixed(2) + 'px)';
      c.style.zIndex = Math.round(d * 100);
      var active = i === S.oIdx;
      c.classList.toggle('active', active);
      /* boxless image cards carry their own drop-shadow — a box glow would redraw the frame */
      c.style.boxShadow = c.classList.contains('img') ? 'none' : (active ? '0 30px 70px -24px rgba(0,255,136,.45), 0 0 0 1px rgba(0,255,136,.28)' : '0 20px 50px -30px rgba(0,0,0,.9)');
    }
    var cur = OITEMS[S.oIdx] || { title: '', sub: '', link: '' };
    el('#slw-ocount').textContent = (S.oIdx + 1) + ' / ' + N;
    el('#slw-ocount2').textContent = (S.oIdx + 1) + ' / ' + N;
    el('#slw-otitle').textContent = cur.title || '';
    el('#slw-osub').textContent = cur.sub || '';
    var lk = root.querySelector('.slw-orbit-cap .slw-openlink');
    if (lk) { lk.style.display = cur.link ? '' : 'none'; if (cur.link) lk.href = cur.link; }
  }
  function orbStep(dir) {
    var step = 360 / N, k = Math.round(S.oAngle / step) + dir;
    S.oAngle = k * step;
    S.oIdx = ((k % N) + N) % N;
    orbitPaint(false);
  }
  el('#slw-oprev').onclick = function () { orbStep(-1); };
  el('#slw-onext').onclick = function () { orbStep(1); };
  el('#slw-opause').onclick = function () {
    S.oPlaying = !S.oPlaying;
    var b = el('#slw-opause');
    b.classList.toggle('paused', !S.oPlaying);
    b.innerHTML = S.oPlaying ? '❚❚ Pause' : '▶ Play';
  };
  var orbitEl = el('#slw-orbit');
  orbitEl.addEventListener('mouseenter', function () { S.oHover = true; });
  orbitEl.addEventListener('mouseleave', function () { S.oHover = false; });
  orbitEl.addEventListener('wheel', function (e) {
    e.preventDefault();
    orbitEl.__acc = (orbitEl.__acc || 0) + e.deltaY;
    if (Math.abs(orbitEl.__acc) > 55) { orbStep(orbitEl.__acc > 0 ? 1 : -1); orbitEl.__acc = 0; }
  }, { passive: false });
  function openLightbox() {
    S.oLightbox = true;
    var cur = OITEMS[S.oIdx] || { img: '', title: '', sub: '', link: '' };
    var media = cur.img
      ? '<img src="' + esc(cur.img) + '" alt="' + esc(cur.title || 'Host image') + '" style="max-width:min(82vw,900px);max-height:70vh;width:auto;height:auto;display:block;border-radius:12px;filter:drop-shadow(0 30px 60px rgba(0,0,0,.85))">'
      : '<div class="slw-lb-img"><span>Creator image or GIF</span></div>';
    el('#slw-lb-mount').innerHTML = '<div class="slw-lb" id="slw-lb"><div class="slw-lb-row">' +
      '<button class="slw-lb-nav" id="slw-lbp">‹</button>' + media + '<button class="slw-lb-nav" id="slw-lbn">›</button></div>' +
      '<div class="slw-lb-cap"><b>' + esc(cur.title || '') + '</b><span>' + esc(cur.sub || '') + (cur.sub ? ' · ' : '') + (S.oIdx + 1) + ' / ' + N + '</span></div>' +
      '<div class="slw-lb-btns">' + (cur.link ? '<a class="slw-lb-open" href="' + esc(cur.link) + '" target="_blank" rel="noopener">Open link ↗</a>' : '') + '<button class="slw-btn2" id="slw-lbx">Close (Esc)</button></div></div>';
    el('#slw-lbx').onclick = closeLightbox;
    el('#slw-lbp').onclick = function () { orbStep(-1); openLightbox(); };
    el('#slw-lbn').onclick = function () { orbStep(1); openLightbox(); };
  }
  function closeLightbox() { S.oLightbox = false; el('#slw-lb-mount').innerHTML = ''; }
  el('#slw-oenlarge').onclick = openLightbox;
  buildOrbit(OITEMS);
  window.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeLightbox(); closeModal(); return; }
    var owns = S.oLightbox || S.oHover || orbitEl.contains(document.activeElement);
    if (!owns) return;
    if (e.key === 'ArrowLeft') { e.preventDefault(); orbStep(-1); }
    else if (e.key === 'ArrowRight') { e.preventDefault(); orbStep(1); }
  });

  /* about flip + modal */
  function paintFlip() { el('#slw-flip').style.transform = 'rotateY(' + S.aboutDeg + 'deg)'; }
  Array.prototype.forEach.call(root.querySelectorAll('.slw-flipbtn'), function (b) {
    b.onclick = function () { S.aboutDeg += 180 * (+b.getAttribute('data-flip')); S.aboutAuto = 0; paintFlip(); };
  });
  function openModal() {
    el('#slw-modal-mount').innerHTML = '<div class="slw-modal" id="slw-modal"><div class="slw-modal-c">' +
      '<div class="slw-modal-h"><b>About this broadcast</b><button class="slw-x" id="slw-mx">Close ✕</button></div>' +
      '<span class="slw-modal-t">Live from the Loop Desk every weekday at 9:15 ET. Today: positioning into the <a href="#tag-cpi">#CPI</a> print, where the tape found liquidity at the <a href="#tag-marketopen">#MarketOpen</a>, and the <a href="#tag-shortvolume">#ShortVolume</a> picture on $SPY. Callers get the floor between segments — request the mic in the Speak tab. Voice passes, the Boost Arena, and Watch &amp; Play games are open for this stream; alerts fire through the terminal as levels break.</span>' +
      '<div class="slw-tagrow"><a class="slw-tag" href="#">#SPY</a><a class="slw-tag" href="#">#CPI</a><a class="slw-tag" href="#">#MarketOpen</a><a class="slw-tag" href="#">#ShortVolume</a><a class="slw-tag" href="#">#OptionsFlow</a></div>' +
      '<span class="fn">Hashtags open a feed of every video, post, photo and article using that tag.</span>' +
      '<div class="disc"><b>DISCLAIMER</b><span>Broadcasts are for education and information only and are not investment advice or a recommendation to buy or sell any security. Quotes may be delayed. Callers speak for themselves. Live audio, including approved callers, is mixed into the stream and may remain in the archive.</span></div></div></div>';
    el('#slw-mx').onclick = closeModal;
    el('#slw-modal').onclick = function (e) { if (e.target === el('#slw-modal')) closeModal(); };
  }
  function closeModal() { el('#slw-modal-mount').innerHTML = ''; }
  el('#slw-more').onclick = openModal;
  el('#slw-more2').onclick = openModal;

  /* player controls */
  el('#slw-play').onclick = function () {
    S.playing = !S.playing;
    var b = el('#slw-play');
    b.textContent = S.playing ? '❚❚' : '▶';
    b.classList.toggle('play', !S.playing);
    if (S.playing) { S.mk = false; el('#slw-markers').style.display = 'none'; }
  };
  el('#slw-vol').onclick = function () {
    S.muted = !S.muted;
    el('#slw-vol').className = 'slw-vol' + (S.muted ? ' muted' : '');
    el('#slw-vol').innerHTML = S.muted ? '<span class="g">◂✕</span><span class="ml">MUTED</span>' : '<span class="g">◂))</span><span class="bar"><i></i></span>';
  };
  el('#slw-phead').addEventListener('mouseenter', function () { if (!S.playing) { S.mk = true; el('#slw-markers').style.display = ''; } });
  el('#slw-markers').addEventListener('mouseleave', function () { S.mk = false; el('#slw-markers').style.display = 'none'; });
  Array.prototype.forEach.call(root.querySelectorAll('.slw-ch'), function (n) {
    n.onclick = function () {
      S.chapter = +n.getAttribute('data-ch');
      Array.prototype.forEach.call(root.querySelectorAll('.slw-ch'), function (x) { x.classList.toggle('on', +x.getAttribute('data-ch') === S.chapter); });
      S.mk = false; el('#slw-markers').style.display = 'none';
    };
  });
  el('#slw-like').onclick = function () {
    S.liked = !S.liked;
    el('#slw-like').classList.toggle('on', S.liked);
    el('#slw-likes').textContent = (S.likes + (S.liked ? 1 : 0)).toLocaleString();
    el('#slw-likers').style.display = S.liked ? '' : 'none';
  };
  el('#slw-sub').onclick = function () {
    S.subd = !S.subd;
    var b = el('#slw-sub');
    if (S.subd) { b.className = 'slw-sub notify'; b.textContent = '🔕 Notify me'; }
    else { b.className = 'slw-sub'; b.textContent = 'Subscribe'; }
  };

  /* share */
  function paintShare() {
    var b = el('#slw-share');
    if (S.shared) { b.className = 'slw-share done'; b.innerHTML = '<span class="arm">💪</span> Shared <span class="slw-facepile sharers"><i>JT</i><i>VX</i><i>BK</i></span>'; b.title = 'The creator sees everyone who shared — giveaways run off this list'; }
    else if (S.shareAnim > 0) { b.className = 'slw-share mail'; b.innerHTML = '<span class="box">📬<span class="m1">✉️</span><span class="m2">✉️</span><span class="m3">✉️</span></span> Share it!'; }
    else { b.className = 'slw-share'; b.innerHTML = '⤴ Share'; b.title = ''; }
  }
  el('#slw-share').onclick = function () { S.shared = !S.shared; S.shareAnim = 0; paintShare(); };

  /* tomato */
  function paintTomBtn() {
    if (!SIM) return; /* real mode paints from the sml-lw API (paintTomReal) */
    var active = S.tomWarm > 0 && S.tomLeft > 0;
    var b = el('#slw-tom');
    b.classList.toggle('off', !active);
    el('#slw-tom-lbl').textContent = active ? 'Toss tomato' : '';
    el('#slw-tom-ct').textContent = active ? S.tomLeft + '/3' : (S.tomLeft <= 0 ? 'none left' : 'warm-up over');
    b.title = active ? '' : "Tomatoes open in the 60s warm-up · 3 a stream, 9 a week, they don't stack";
  }
  paintTomBtn();
  el('#slw-tom').onclick = function () {
    if (!(S.tomWarm > 0 && S.tomLeft > 0) || S.tomStage !== 'idle') return;
    S.tomStage = 'compose';
    el('#slw-tom-pop').innerHTML = '<div class="slw-tom-pop"><div class="hd"><b>🍅 TOSS A TOMATO</b><span class="wc" id="slw-twc">warm-up 0:' + String(S.tomWarm).padStart(2, '0') + '</span></div>' +
      '<span class="rules">No sub needed · ' + S.tomLeft + " left this stream · 9 a week max, they don't stack</span>" +
      '<div class="price"><span class="lb">' + TOM_PRICE + ' LB</span><span class="sp">set by the streamer<br>50% to the streamer · 50% to Loop</span></div>' +
      '<input type="text" maxlength="60" id="slw-tnote" placeholder="Pin a note to it — 60 letters max">' +
      '<div class="ft"><span class="cnt" id="slw-tcnt">0/60</span><div class="btns">' +
      '<button class="slw-tom-cancel" id="slw-tcancel">Cancel</button>' +
      '<button class="slw-tom-go" id="slw-tgo">TOSS! 🍅 · ' + TOM_PRICE + ' LB</button></div></div></div>';
    el('#slw-tnote').oninput = function () { el('#slw-tcnt').textContent = el('#slw-tnote').value.length + '/60'; };
    el('#slw-tcancel').onclick = function () { S.tomStage = 'idle'; el('#slw-tom-pop').innerHTML = ''; };
    el('#slw-tgo').onclick = function () {
      S.tomNote = el('#slw-tnote').value.slice(0, 60);
      el('#slw-tom-pop').innerHTML = '';
      S.tomLeft--; S.tomStage = 'fly'; paintTomBtn();
      var layer = el('#slw-tom-layer');
      layer.innerHTML = '<div class="slw-tom-fly"><span>🍅</span></div>';
      setTimeout(function () {
        S.tomStage = 'reveal';
        layer.innerHTML = '<div class="slw-tom-splat"><div class="blob"><div class="b1"></div><div class="d1"></div><div class="d2"></div><span class="tm">🍅</span></div></div>' + tomCard();
        setTimeout(function () {
          var sp = layer.querySelector('.slw-tom-splat');
          if (sp) sp.remove();
        }, 1500);
        setTimeout(function () { S.tomStage = 'idle'; S.tomNote = ''; layer.innerHTML = ''; }, 15000);
      }, 1150);
    };
  };
  function tomCard() {
    var note = S.tomNote.trim() || 'no note — just tomatoes';
    return '<div class="slw-tom-card"><div class="av"><div class="c">YO</div><span class="b">🍅</span></div>' +
      '<div class="tx"><span class="h">@you tossed a tomato</span><span class="n">“' + esc(note) + '”</span></div></div>';
  }

  /* settings menu */
  /* Mini player (owner call 2026-09-06): the stream (or replay) continues in the Loop-Kick Watch deck. */
  el('#slw-mini').onclick = function () {
    var h = root.querySelector('.slw-titleblk h1'); var title = h ? (h.textContent || '').replace(/\s+/g, ' ').trim() : 'StockMarketLoop Live';
    var item = null;
    if (P.mode === 'slot' && P.hlsUrl) {
      var isStream = /\.m3u8(\?|$)/i.test(P.hlsUrl);
      item = { kind: isStream ? 'live' : 'vod', id: (isStream ? 'live-' : 'replay-') + HANDLE, title: title, src: P.hlsUrl, url: location.href, creator: HANDLE, handle: HANDLE, time: (!isStream && P.video) ? (P.video.currentTime || 0) : 0 };
    } else if (P.mode === 'yt' && P.ytId) {
      item = { kind: 'live', id: 'yt-' + P.ytId, title: title, ytId: P.ytId, url: location.href, creator: HANDLE, handle: HANDLE, time: 0 };
    } else if (scheduledLive && scheduledLive.scheduled_at && Date.parse(scheduledLive.scheduled_at)) {
      /* Scheduled / starting soon: hand the Loop-Kick deck the thumbnail and start time so it shows the countdown */
      item = { kind: 'live', id: 'sched-' + (scheduledLive.id || HANDLE), title: title, poster: /^https:\/\//i.test(String(scheduledLive.thumbnail_url || '')) ? String(scheduledLive.thumbnail_url) : '', url: location.href, creator: HANDLE, handle: HANDLE, status: 'scheduled', startsAt: scheduledLive.scheduled_at, time: 0 };
    }
    if (!item) {
      /* Nothing is playing yet (offline, multi-screen): there is nothing to hand over, but the
         button must not go dead. Open the Loop-Kick phone and say why the stream is not in it (owner report 2026-09-19). */
      var mb = document.getElementById('slw-mini');
      if (mb) {
        var tip = document.createElement('span');
        tip.textContent = 'Nothing is playing yet — opening Loop-Kick';
        tip.style.cssText = 'position:fixed;visibility:hidden;white-space:nowrap;background:#0b1118;color:#e8f1f8;border:1px solid rgba(255,255,255,.18);border-radius:8px;padding:6px 10px;font:600 12px/1.2 system-ui,sans-serif;z-index:2147483000;pointer-events:none';
        root.appendChild(tip);   /* body.slw-on hides every other body child */
        var br = mb.getBoundingClientRect(), tw = tip.offsetWidth;
        tip.style.left = Math.max(8, Math.min(window.innerWidth - tw - 8, br.right - tw)) + 'px';
        tip.style.top = Math.max(8, br.top - tip.offsetHeight - 8) + 'px'; tip.style.visibility = 'visible';
        setTimeout(function () { if (tip.parentNode) tip.parentNode.removeChild(tip); }, 2600);
      }
      if (window.SMLLoopKick && window.SMLLoopKick.open) window.SMLLoopKick.open();
      else { var kb = document.getElementById('sml-hf-loop-kick'); if (kb) kb.click(); }
      return;
    }
    try { if (P.video) P.video.pause(); if (P.yt && P.yt.pauseVideo) P.yt.pauseVideo(); } catch (e) { /* nothing to pause */ }
    if (window.SMLLoopKick && window.SMLLoopKick.watch) window.SMLLoopKick.watch(item);
    else { var b = document.getElementById('sml-hf-loop-kick'); if (b) b.click(); }
  };
  el('#slw-gear').onclick = function () {
    S.vidSet = !S.vidSet;
    el('#slw-gear').classList.toggle('on', S.vidSet);
    if (!S.vidSet) { el('#slw-menu').innerHTML = ''; return; }
    var resList = [['Auto', 'adaptive'], ['1080p60', 'source'], ['720p60', ''], ['480p', ''], ['360p', '']];
    el('#slw-menu').innerHTML = '<div class="slw-menu"><div class="mh"><b>Settings</b><span>' + (window.__slwSrcNote || 'no source yet') + '</span></div>' +
      '<div class="sec"><span>QUALITY</span></div>' +
      resList.map(function (r, i) {
        return '<div class="row' + (i === S.res ? ' sel' : '') + '" data-res="' + i + '"><span class="ck">✓</span><span class="nm">' + r[0] + '</span><span class="nt">' + r[1] + '</span></div>';
      }).join('') +
      '<div class="sec bt"><span>PLAYBACK</span></div>' +
      '<div class="row2"><span class="l">Playback speed</span><span class="v on">1x</span></div>' +
      '<div class="row2"><span class="l">Captions</span><span class="v">CC off</span></div>' +
      '<div class="row2"><span class="l">Picture-in-picture</span><span class="v">PIP</span></div>' +
      '<div class="sec bt"><span>STREAM</span></div>' +
      '<div class="row2"><span class="l">Save stream</span><span class="v">⊕ Save</span></div>' +
      '<div class="row2"><span class="l">Embed stream</span><span class="v">&lt;/&gt;</span></div>' +
      '<div class="row2"><span class="l">Theater mode</span><span class="v">Off</span></div>' +
      '<div class="row2"><span class="l">Fullscreen</span><span class="v">⛶</span></div></div>';
    Array.prototype.forEach.call(root.querySelectorAll('.slw-menu .row'), function (n) {
      n.onclick = function () { S.res = +n.getAttribute('data-res'); S.vidSet = false; el('#slw-menu').innerHTML = ''; el('#slw-gear').classList.remove('on'); };
    });
  };

  /* tabs */
  function setTab(i) {
    S.tab = i;
    for (var p = 0; p < 5; p++) el('#slw-pane-' + p).style.display = p === i ? '' : 'none';
    Array.prototype.forEach.call(root.querySelectorAll('.slw-tab'), function (b) {
      b.classList.toggle('on', +b.getAttribute('data-tab') === i);
    });
  }
  Array.prototype.forEach.call(root.querySelectorAll('.slw-tab'), function (b) {
    b.addEventListener('click', function () { setTab(+b.getAttribute('data-tab')); });
  });
  setTab(0);

  /* chat interactions */
  var feedEl = el('#slw-feed');
  feedEl.addEventListener('mouseenter', function () { S.chatHold = true; });
  feedEl.addEventListener('mouseleave', function () { S.chatHold = false; });
  root.addEventListener('click', function (e) {
    var rm = e.target.closest && e.target.closest('[data-rm]');
    if (rm) {
      e.preventDefault(); e.stopPropagation();
      var rid = rm.getAttribute('data-rm'); rm.disabled = true; rm.textContent = '…';
      api('/sml-lcm/v1/room/' + CHAT_ROOM + '/message/' + encodeURIComponent(rid), { method: 'DELETE' }).then(function (res) {
        if (!res.ok) { rm.disabled = false; rm.textContent = '✕'; rm.title = (res.j && res.j.message) || 'Could not remove'; return; }
        S.msgs = S.msgs.filter(function (m) { return String(m.rawId) !== String(rid); });
        renderFeed();
        el('#slw-chat-empty').style.display = S.msgs.length ? 'none' : '';
      });
      return;
    }
    var th = e.target.closest && e.target.closest('[data-th]');
    if (th) {
      var rootMessage = S.msgs.filter(function (m) { return m.id === th.getAttribute('data-th'); })[0];
      if (rootMessage) {
        S.thread = rootMessage.id;
        renderThread();
        loadThread(rootMessage, true);
      }
    }
  });

  /* Demo/legacy voice-pass flow only.  Native voice owns this interaction in
     production and deliberately does not render these controls. */
  if (!NATIVE_VOICE) {
    el('#slw-vreq').onclick = function () {
      S.vStage = 'queued'; S.queuePos = 3; S.vWait = 3;
      el('#slw-vidle').style.display = 'none';
      el('#slw-vqueue').classList.add('show');
      el('#slw-qtier').textContent = TIERS[S.tier][0] + ' pass · ' + TIERS[S.tier][2] + 's';
    };
    el('#slw-vleave').onclick = function () {
      S.vStage = 'idle';
      el('#slw-vidle').style.display = '';
      el('#slw-vqueue').classList.remove('show');
    };
  }

  /* games */
  function paintTTT() {
    var b = el('#slw-ttt');
    b.innerHTML = S.ttt.map(function (m, i) {
      var win = S.tttLine.indexOf(i) >= 0;
      return '<button class="slw-cell' + (m === 'X' ? ' x' : m === 'O' ? ' o' : '') + (win ? ' win' : '') + '" data-cell="' + i + '" aria-label="Cell ' + (i + 1) + (m ? ', taken by ' + m : ', empty') + '">' + (m === 'X' ? '✕' : m === 'O' ? '◯' : '') + '</button>';
    }).join('');
    Array.prototype.forEach.call(b.children, function (c) {
      c.onclick = function () {
        var i = +c.getAttribute('data-cell');
        if (S.gView !== 'match' || S.tttDone || S.tttTurn !== 'X' || S.ttt[i]) return;
        S.ttt[i] = 'X'; S.tttTurn = 'O';
        var r = tttCheck();
        if (r) tttEnd(r); else { paintTTT(); paintTTTStatus(); tttAi(); }
      };
    });
    var yourTurn = S.tttTurn === 'X' && !S.tttDone;
    el('#slw-chipyou').classList.toggle('on', yourTurn);
    el('#slw-chipopp').classList.toggle('on', !yourTurn && !S.tttDone);
  }
  function tttCheck() {
    for (var li = 0; li < TTT_LINES.length; li++) {
      var L = TTT_LINES[li];
      if (S.ttt[L[0]] && S.ttt[L[0]] === S.ttt[L[1]] && S.ttt[L[1]] === S.ttt[L[2]]) return { w: S.ttt[L[0]], line: L };
    }
    if (S.ttt.every(function (x) { return x; })) return { w: 'draw', line: [] };
    return null;
  }
  var gameRecords = { you: [15, 3], tapereader: [9, 7] };
  function tttEnd(r) {
    S.tttDone = r.w; S.tttLine = r.line;
    paintTTT(); paintTTTStatus();
    el('#slw-tbtns').classList.add('show');
    if (S.endedSeq === S.matchSeq) return;
    S.endedSeq = S.matchSeq;
    if (r.w === 'draw') { gameNote('🤝', '@you and @tapereader drew at Tic-Tac-Toe · @you ' + gameRecords.you[0] + 'W–' + gameRecords.you[1] + 'L · @tapereader ' + gameRecords.tapereader[0] + 'W–' + gameRecords.tapereader[1] + 'L', 'm' + S.matchSeq + '-end'); return; }
    if (r.w === 'time') { gameNote('⏱', 'Time! The Tic-Tac-Toe match between @you and @tapereader was voided.', 'm' + S.matchSeq + '-end'); return; }
    var win = r.w === 'X' ? 'you' : 'tapereader', lose = r.w === 'X' ? 'tapereader' : 'you';
    gameRecords[win][0]++; gameRecords[lose][1]++;
    gameNote('🏁', '@' + win + ' beat @' + lose + ' at Tic-Tac-Toe · @you now ' + gameRecords.you[0] + 'W–' + gameRecords.you[1] + 'L · @tapereader ' + gameRecords.tapereader[0] + 'W–' + gameRecords.tapereader[1] + 'L', 'm' + S.matchSeq + '-end');
  }
  function paintTTTStatus() {
    var st = el('#slw-tstat');
    var yourTurn = S.tttTurn === 'X' && !S.tttDone;
    var t = S.tttDone === 'X' ? 'You win the match! 🏁' : S.tttDone === 'O' ? '@tapereader takes it.' : S.tttDone === 'draw' ? 'Draw — nobody blinked.' : S.tttDone === 'time' ? 'Time! Match void.' : (yourTurn ? 'Your move — place an ✕' : '@tapereader is thinking…');
    st.textContent = t;
    st.className = 'slw-ttt-status' + (S.tttDone === 'X' ? ' win' : S.tttDone === 'O' ? ' lose' : '');
    el('#slw-glive').textContent = t;
  }
  function tttAi() {
    setTimeout(function () {
      if (S.gView !== 'match' || S.tttDone || S.tttTurn !== 'O') return;
      var open = [], i;
      for (i = 0; i < 9; i++) if (!S.ttt[i]) open.push(i);
      var pick = -1, marks = ['O', 'X'];
      for (var mi = 0; mi < 2 && pick < 0; mi++) {
        for (var oi = 0; oi < open.length; oi++) {
          var t = S.ttt.slice(); t[open[oi]] = marks[mi];
          for (var li = 0; li < TTT_LINES.length; li++) {
            var L = TTT_LINES[li];
            if (t[L[0] ] && t[L[0]] === t[L[1]] && t[L[1]] === t[L[2]]) { pick = open[oi]; break; }
          }
          if (pick >= 0) break;
        }
      }
      if (pick < 0 && !S.ttt[4]) pick = 4;
      if (pick < 0) pick = open[Math.floor(Math.random() * open.length)];
      S.ttt[pick] = 'O'; S.tttTurn = 'X';
      var r = tttCheck();
      if (r) tttEnd(r); else { paintTTT(); paintTTTStatus(); }
    }, 700);
  }
  function startTTT() {
    S.matchSeq++;
    S.gView = 'match'; S.ttt = ['', '', '', '', '', '', '', '', '']; S.tttTurn = 'X'; S.tttDone = ''; S.tttLine = []; S.tttLeft = 30;
    el('#slw-glob').style.display = 'none';
    el('#slw-gwait').classList.remove('show');
    el('#slw-gmatch').classList.add('show');
    el('#slw-tbtns').classList.remove('show');
    paintTTT(); paintTTTStatus();
    gameNote('▦', '@you challenged @tapereader to Tic-Tac-Toe — 30-second match, live now', 'm' + S.matchSeq + '-start');
  }
  function gLobby() {
    S.gView = 'lobby';
    el('#slw-glob').style.display = '';
    el('#slw-gwait').classList.remove('show');
    el('#slw-gmatch').classList.remove('show');
  }
  Array.prototype.forEach.call(root.querySelectorAll('.slw-gcta, .slw-gjoin'), function (b) {
    b.onclick = function () {
      var i = +b.getAttribute('data-game');
      if (i === 0 && b.classList.contains('slw-gcta')) { startTTT(); return; }
      S.gView = 'wait'; S.gGame = i;
      el('#slw-glob').style.display = 'none';
      el('#slw-gmatch').classList.remove('show');
      el('#slw-gwait').classList.add('show');
      el('#slw-gwname').textContent = GAMES[i][0] + ' table created';
      var bg = el('#slw-gwbadge');
      bg.textContent = GAMES[i][1];
      bg.style.color = GAMES[i][2]; bg.style.background = GACC[GAMES[i][2]];
    };
  });
  el('#slw-gwback').onclick = gLobby;
  el('#slw-gback').onclick = gLobby;
  el('#slw-gforfeit').onclick = gLobby;
  el('#slw-tlobby').onclick = gLobby;
  el('#slw-trematch').onclick = startTTT;

  /* cam scenarios (admin switcher; absent for public viewers) */
  if (el('#slw-scene')) el('#slw-scene').onchange = function () {
    var v = el('#slw-scene').value;
    S.camScene = v;
    el('#slw-cam').classList.toggle('show', v !== 'idle');
    el('#slw-call').classList.toggle('show', v === 'call');
    el('#slw-dial').classList.toggle('show', v === 'dial');
    el('#slw-wait').classList.toggle('show', v === 'wait');
    el('#slw-tabs-plain').style.display = v === 'idle' ? '' : 'none';
  };

  /* qcard sparkline (deterministic series like the design) */
  /* DESK FOCUS carousel = the creator's chosen ticker(s) ONLY (populated from the live feed by
     setDeskTickers) — never a generic/global list. SIM (the standalone showcase) keeps the demo set. */
  var Q5 = SIM ? ['SPY', 'QQQ', 'NVDA', 'VIX', 'TSLA'] : [];
  var QI = { SPY: ['SPDR S&P 500 ETF Trust', 772.18, 0.42, '68.4M'], QQQ: ['Invesco QQQ Trust', 486.31, 0.61, '41.2M'], NVDA: ['NVIDIA Corporation', 128.44, -1.12, '108.7M'], VIX: ['CBOE Volatility Index', 14.82, -3.11, '—'], TSLA: ['Tesla, Inc.', 243.77, 2.04, '92.6M'] };
  var qSym = SIM ? 'SPY' : '', qHeard = 0;
  var QDOM = { SPY: 'ssga.com', QQQ: 'invesco.com', NVDA: 'nvidia.com', VIX: 'cboe.com', TSLA: 'tesla.com' };
  el('#slw-qdots').innerHTML = Q5.map(function (s2, i) { return '<button data-q="' + s2 + '"' + (i === 0 ? ' class="on"' : '') + ' title="$' + s2 + '"></button>'; }).join('');
  Array.prototype.forEach.call(root.querySelectorAll('#slw-qdots button'), function (b) {
    b.onclick = function () { qSym = b.getAttribute('data-q'); qHeard = S.tick; paintQ(); pollQuote(); pollHistory(); pollCompany(); };
  });
  /* Populate the desk carousel with ONLY the creator's chosen tickers (primary + related, from the live
     feed). Cleaned to A-Z, deduped, capped at 5, primary first. Empty list => no dots (never generic). */
  function setDeskTickers(list) {
    var next = [];
    for (var i = 0; i < (list || []).length && next.length < 5; i++) {
      var s = String(list[i] || '').toUpperCase().replace(/[^A-Z]/g, '');
      if (s && next.indexOf(s) < 0) next.push(s);
    }
    if(next.join(',')===Q5.join(','))return;
    Q5 = next;
    var host = el('#slw-qdots');
    if (host) {
      host.innerHTML = Q5.map(function (s2, i) { return '<button data-q="' + s2 + '"' + (i === 0 ? ' class="on"' : '') + ' title="$' + s2 + '"></button>'; }).join('');
      Array.prototype.forEach.call(root.querySelectorAll('#slw-qdots button'), function (b) {
        b.onclick = function () { qSym = b.getAttribute('data-q'); qHeard = S.tick; paintQ(); pollQuote(); pollHistory(); pollCompany(); };
      });
    }
    if (!Q5.length) return;
    qSym = Q5[0];
    paintQ(); pollQuote(); pollHistory(); pollCompany();
  }
  function series(sym) {
    var seed = 0, i;
    for (i = 0; i < sym.length; i++) seed = (seed * 31 + sym.charCodeAt(i)) % 997;
    var rnd = function () { seed = (seed * 137 + 71) % 997; return seed / 997 - 0.5; };
    var q = QI[sym] || [sym, 0, 0, '—'], up = q[2] >= 0, pts = [], v = 34;
    for (i = 0; i < 40; i++) { v += rnd() * 8 + (up ? -0.28 : 0.28); v = Math.max(6, Math.min(58, v)); pts.push(v); }
    return pts;
  }
  var QR = {}; /* real quote cache per symbol */
  var QH = {}; /* authoritative intraday bars per symbol */
  var QN = {}; /* authoritative company identity per symbol */
  function fmtVol(v) {
    if (v == null || v==='' || !Number.isFinite(Number(v))) return '—';
    v=Number(v);
    if (v >= 1e9) return (v / 1e9).toFixed(1) + 'B';
    if (v >= 1e6) return (v / 1e6).toFixed(1) + 'M';
    if (v >= 1e3) return (v / 1e3).toFixed(1) + 'K';
    return String(v);
  }
  var pendingQuotes=new Map();
  function pollQuote() {
    if (SIM || document.hidden || !qSym)return;
    var symbol=qSym;
    if(pendingQuotes.has(symbol))return pendingQuotes.get(symbol);
    var read=api('/sml/v1/quote?symbol='+encodeURIComponent(symbol)).then(function(res){
      var j=res.j || {};
      if(!res.ok || (j.symbol && String(j.symbol).toUpperCase()!==symbol) || !Number.isFinite(j.current))return;
      var prev=Number(j.previousClose || j.prevClose);
      if(j.percentChange!=null && String(j.percentChange).trim()!=='')j.percentChange=Number(j.percentChange);
      if(!Number.isFinite(j.percentChange))j.percentChange=prev>0?(j.current-prev)/prev*100:null;
      QR[symbol]=j;
      if(symbol===qSym)paintQ();
    }).catch(function(){}).finally(function(){pendingQuotes.delete(symbol);});
    pendingQuotes.set(symbol,read);return read;
  }
  function pollHistory() {
    if (SIM || document.hidden || !qSym) return;
    var requested = qSym;
    api('/sml/v1/history?symbol=' + encodeURIComponent(requested) + '&interval=1m&range=1d').then(function (res) {
      var bars = res.j && Array.isArray(res.j.bars) ? res.j.bars.filter(function (bar) {
        return bar && isFinite(Number(bar.c)) && isFinite(Number(bar.t));
      }) : [];
      if (bars.length < 2) return;
      QH[requested] = bars.slice(-180);
      if (requested === qSym) paintQ();
    }).catch(function () {});
  }
  function pollCompany() {
    if (SIM || document.hidden || !qSym || QN[qSym]) return;
    var requested = qSym;
    api('/sml/v1/company2?symbol=' + encodeURIComponent(requested)).then(function (res) {
      var company = res.j || {};
      if (!company.name) return;
      QN[requested] = company;
      if (requested === qSym) paintQ();
    }).catch(function () {});
  }
  function paintQLogo(sym, name) {
    var logo = el('#slw-qlogo');
    var img = el('#slw-qlogo-img');
    var fallback = el('#slw-qlogo-fallback');
    var company = QN[sym] || {};
    var website = String(company.website || '').match(/^https?:\/\/([^/]+)/i);
    var domain = QDOM[sym] || (website && website[1]);
    if (logo.getAttribute('data-symbol') === sym && logo.getAttribute('data-domain') === String(domain || '')) return;
    logo.setAttribute('data-symbol', sym);
    logo.setAttribute('data-domain', String(domain || ''));
    fallback.textContent = String(sym || 'ST').slice(0, 2);
    fallback.style.display = '';
    img.style.display = 'none';
    img.alt = (name || sym) + ' logo';
    img.onload = function () { img.style.display = 'block'; fallback.style.display = 'none'; logo.classList.add('has-logo'); };
    img.onerror = function () { img.style.display = 'none'; fallback.style.display = ''; logo.classList.remove('has-logo'); };
    img.src = domain
      ? 'https://www.google.com/s2/favicons?domain=' + encodeURIComponent(domain) + '&sz=128'
      : 'https://stockmarketloop-loop-kick.onrender.com/api/logo/' + encodeURIComponent(sym);
  }
  function paintRealSeries(sym, up) {
    var svg = root.querySelector('.slw-qcard svg');
    var axis = root.querySelector('.slw-qcard-x');
    var bars = QH[sym] || [];
    if (bars.length < 2) { svg.style.display = 'none'; axis.style.display = 'none'; return; }
    var closes = bars.map(function (bar) { return Number(bar.c); });
    var min = Math.min.apply(Math, closes), max = Math.max.apply(Math, closes);
    var span = Math.max(max - min, Math.abs(max || 1) * 0.001);
    var last = closes.length - 1;
    var xy = closes.map(function (value, i) {
      var x = last ? i * (440 / last) : 0;
      var y = 5 + ((max - value) / span) * 40;
      return x.toFixed(1) + ',' + y.toFixed(1);
    });
    var col = up ? '#61e33d' : '#ff3f45';
    el('#slw-qline').setAttribute('points', xy.join(' '));
    el('#slw-qline').style.stroke = col;
    el('#slw-qline').style.filter = 'drop-shadow(0 0 5px ' + col + ')';
    el('#slw-qfill').setAttribute('points', xy.join(' ') + ' 440,52 0,52');
    el('#slw-qfill').style.fill = col;
    var firstDate = new Date(Number(bars[0].t));
    var lastDate = new Date(Number(bars[last].t));
    var fmt = function (d) { return d.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }); };
    el('#slw-qstart').textContent = fmt(firstDate);
    el('#slw-qend').textContent = fmt(lastDate);
    svg.style.display = '';
    axis.style.display = '';
  }
  function paintQ() {
    var qi = QI[qSym] || [qSym + ' market data', 0, 0, '—'];
    var companyName = QN[qSym] && QN[qSym].name ? QN[qSym].name : qi[0];
    el('#slw-qsym').textContent = '$' + qSym;
    el('#slw-qname').textContent = companyName;
    paintQLogo(qSym, companyName);
    if (!SIM) {
      var r = QR[qSym];
      var pct=r && r.percentChange;
      var validPct=Number.isFinite(pct);
      var up2=validPct && pct>=0;
      root.querySelector('.slw-qcard').classList.toggle('down', validPct && !up2);
      el('#slw-qpx').textContent = r ? r.current.toFixed(2) : '—';
      var c2 = el('#slw-qchg');
      c2.textContent = validPct ? ((up2 ? '+' : '') + r.percentChange.toFixed(2) + '% ' + (up2 ? '▲' : '▼')) : '—';
      c2.className = 'c' + (validPct && !up2 ? ' dn' : '');
      el('#slw-qopen').textContent = r && Number.isFinite(r.open) ? Number(r.open).toFixed(2) : '—';
      el('#slw-qhigh').textContent = r && Number.isFinite(r.high) ? Number(r.high).toFixed(2) : '—';
      el('#slw-qlow').textContent = r && Number.isFinite(r.low) ? Number(r.low).toFixed(2) : '—';
      el('#slw-qvol').textContent = r ? fmtVol(r.volume) : '—';
      Array.prototype.forEach.call(root.querySelectorAll('#slw-qdots button'), function (b) {
        b.classList.toggle('on', b.getAttribute('data-q') === qSym);
      });
      paintRealSeries(qSym, up2 !== false);
      return;
    }
    var up = qi[2] >= 0, col = up ? '#00e07a' : '#ff4757';
    var drift = Math.sin(S.tick / 4) * 0.06;
    var px = qi[1] + drift;
    el('#slw-qpx').textContent = px.toFixed(2);
    var chg = el('#slw-qchg');
    chg.textContent = (up ? '+' : '') + qi[2].toFixed(2) + '% ' + (up ? '▲' : '▼');
    chg.className = 'c' + (up ? '' : ' dn');
    el('#slw-qopen').textContent = (px * (1 - qi[2] / 100)).toFixed(2);
    el('#slw-qhigh').textContent = (px * 1.004).toFixed(2);
    el('#slw-qlow').textContent = (px * 0.992).toFixed(2);
    el('#slw-qvol').textContent = qi[3];
    var ser = series(qSym);
    ser[39] = Math.max(6, Math.min(46, ser[39] + Math.sin(S.tick / 1.7) * 3));
    var xy = ser.map(function (v, i) { return (i * (440 / 39)).toFixed(1) + ',' + (v * 0.8).toFixed(1); });
    el('#slw-qline').setAttribute('points', xy.join(' '));
    el('#slw-qline').style.stroke = col;
    el('#slw-qline').style.filter = 'drop-shadow(0 0 4px ' + col + ')';
    el('#slw-qfill').setAttribute('points', xy.join(' ') + ' 440,52 0,52');
    el('#slw-qfill').style.fill = col;
    el('#slw-qheard').textContent = '🎙 Heard "' + qSym.toLowerCase() + '" in the stream audio ' + Math.max(0, S.tick - qHeard) + 's ago';
    Array.prototype.forEach.call(root.querySelectorAll('#slw-qdots button'), function (b) {
      b.classList.toggle('on', b.getAttribute('data-q') === qSym);
    });
  }
  paintQ();

  /* ---------- Phase 2: real player (slot playback → YouTube fallback → offline) ---------- */
  var P = { mode: 'none', yt: null, video: null, dur: 0, cur: 0, playing: false, muted: true, ytId: null, hlsUrl: null };
  function qs(name) { var m = location.search.match(new RegExp('[?&]' + name + '=([^&]+)')); return m ? decodeURIComponent(m[1]) : null; }
  /* `s` is WordPress' global search parameter.  Using it for a Live room made
     the canonical URL vulnerable to other site code normalizing it away.  New
     links use `room`; keep the `s` fallback only for a legacy page that has
     already loaded before the server-side normalizer can redirect it. */
  /* Clean URLs (/live/{handle}/{slug}-{streamid}/) carry no query string, so the server prints the resolved
     room as window.SML_LW_ROOM (mu-plugin 000-sml-clean-urls). It MUST win over location.search: without it a
     pretty URL would boot as the default room and send chat and paid Super Chats there. */
  var LW_ROOM = (window.SML_LW_ROOM && typeof window.SML_LW_ROOM === 'object') ? window.SML_LW_ROOM : {};
  /* ...and the clean path is parsed here too, so the room is right even if that tag is missing (a page cached
     before a deploy, an output buffer that dropped it). Same shape the server recognises; dots are stripped from
     the handle below exactly as the server's sanitize_key() does. */
  var LW_PATH = /^\/live\/([A-Za-z0-9._-]{1,60})\/(?:[A-Za-z0-9-]*-)?([A-Fa-f0-9]{16})\/?$/.exec(location.pathname) || [];
  var HANDLE = String(LW_ROOM.handle || qs('room') || qs('s') || LW_PATH[1] || 'grandmasterobi').replace(/[^A-Za-z0-9_-]/g, '');
  var STREAM_ID = String(LW_ROOM.stream || qs('stream') || LW_PATH[2] || '').replace(/[^A-Za-z0-9]/g, '').slice(0, 32);
  /* A creator can schedule many broadcasts. Chat, replies, moderation, Speak,
     and chat-generated arena notices belong to the immutable stream—not to a
     creator-wide room that leaks conversation into every later broadcast. */
  var CHAT_ROOM = STREAM_ID ? 'stream-' + STREAM_ID.toLowerCase() : HANDLE;
  /* Build share links from the resolved room identity, never from the current
     browser URL. This preserves the creator when WordPress, a cache buster, or
     another script normalizes /live/?room=... back to /live/. */
  function canonicalWatchUrl() {
    /* the server-resolved URL is the clean one once clean URLs are on; same origin only */
    try { if (LW_ROOM.url && new URL(LW_ROOM.url, location.origin).origin === location.origin) return new URL(LW_ROOM.url, location.origin).href; } catch (e) {}
    var watch = new URL('/live/', location.origin);
    watch.searchParams.set('room', HANDLE);
    if (STREAM_ID) watch.searchParams.set('stream', STREAM_ID);
    return watch.href;
  }
  var media = el('#slw-media'), ph = el('#slw-ph');
  /* A schedule is metadata only. It never claims a stream is live; the
     existing feeds endpoint remains the authority for actual playback. */
  var scheduledLive = null;
  var defaultBroadcastTitle = (root.querySelector('.slw-titleblk h1') || {}).textContent || 'StockMarketLoop Live';
  var defaultBroadcastEyebrow = (root.querySelector('.slw-titleblk .ep span') || {}).textContent || 'LIVE ON STOCKMARKETLOOP';
  var scheduledCountdownTimer = 0;
  var titleFitFrame = 0;

  function fitBroadcastTitle(value) {
    var block = root.querySelector('.slw-titleblk');
    var heading = block && block.querySelector('h1');
    if (!block || !heading) return;
    if (typeof value === 'string' && value.trim()) heading.textContent = value.trim();

    if (titleFitFrame) window.cancelAnimationFrame(titleFitFrame);
    titleFitFrame = window.requestAnimationFrame(function () {
      titleFitFrame = 0;
      var mobile = document.documentElement.classList.contains('sml-mobile') || window.innerWidth <= 720;
      var gutter = mobile ? 12 : 20;
      var maxSize = mobile ? 19 : 34;
      var minSize = mobile ? 14 : 20;
      var maxLines = mobile ? 3 : 2;
      var lineHeight = 1.05;
      var size = maxSize;

      block.style.left = gutter + 'px';
      block.style.right = gutter + 'px';
      block.style.maxWidth = 'none';
      heading.style.display = 'block';
      heading.style.webkitLineClamp = 'unset';
      heading.style.webkitBoxOrient = 'initial';
      heading.style.overflow = 'visible';
      heading.style.letterSpacing = '0';
      heading.style.lineHeight = String(lineHeight);
      heading.style.fontSize = size + 'px';

      while (size > minSize && heading.scrollHeight > Math.ceil(size * lineHeight * maxLines) + 1) {
        size -= 1;
        heading.style.fontSize = size + 'px';
      }
    });
  }

  window.addEventListener('resize', function () { fitBroadcastTitle(); });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { fitBroadcastTitle(); });

  /* click shield: clicks on the video toggle play through OUR controls */
  var shield = document.createElement('div');
  shield.style.cssText = 'position:absolute;inset:0;cursor:pointer;z-index:1';
  media.parentNode.insertBefore(shield, media.nextSibling);
  shield.addEventListener('click', function () { if (P.mode !== 'none' && P.mode !== 'multi') togglePlay(); });

  function phState(t1, t2) { ph.classList.remove('hide'); ph.parentNode.classList.remove('clear'); ph.querySelector('.t1').textContent = t1; ph.querySelector('.t2').textContent = t2; }
  function phHide() { ph.classList.add('hide'); ph.parentNode.classList.add('clear'); }
  function clearScheduledPlaceholder() {
    if (scheduledCountdownTimer) {
      window.clearInterval(scheduledCountdownTimer);
      scheduledCountdownTimer = 0;
    }
    ph.classList.remove('scheduled');
    ph.style.backgroundImage = '';
    ph.style.backgroundSize = '';
    ph.style.backgroundPosition = '';
    ph.querySelector('.t1').style.display = '';
    ph.querySelector('.t2').style.display = '';
  }
  function scheduledTicker(info) {
    var configured = String((info && info.ticker) || '').toUpperCase().replace(/[^A-Z0-9.\-]/g, '');
    var named = String((info && info.title) || '').toUpperCase().match(/\$([A-Z][A-Z0-9.\-]{0,14})\b/);
    /* The studio historically began new drafts on SPY. If a creator leaves that
       default in place but names another ticker in the stream title, the title
       is the better public context. An explicitly selected non-SPY ticker
       always wins. */
    if (named && (!configured || configured === 'SPY')) return named[1];
    return configured;
  }
  function scheduledCountdownText(value) {
    var starts = Date.parse(value || '');
    if (!starts) return { headline: 'SCHEDULED LIVE', detail: 'Starting soon · chat is open now' };
    var remaining = Math.max(0, starts - Date.now());
    var date = new Date(starts).toLocaleString(undefined, {
      weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit'
    });
    if (remaining <= 0) {
      return {
        headline: 'STARTING NOW',
        detail: 'Scheduled for ' + date + ' · video appears when the creator starts the broadcast'
      };
    }
    /* no running countdown (owner 2026-09-23): the start date and time are shown instead */
    return { headline: 'SCHEDULED LIVE', detail: 'Starts ' + date + ' · chat is open now' };
  }
  /* Control bar while a stream is scheduled: the start date and time (viewer's own time zone) instead of "STARTING SOON". */
  function paintScheduledClock(info) {
    var wrap = root.querySelector('.slw-clock'), num = el('#slw-clock');
    if (!wrap || !num) return;
    var at = Date.parse((info && info.scheduled_at) || '');
    var text = !at ? 'STARTING SOON'
      : (at <= Date.now() ? 'STARTING NOW'
        : 'STARTS ' + new Date(at).toLocaleString(undefined, { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit', timeZoneName: 'short' }).replace(/,/g, ' ·').replace(/ · (\d)/, ' · $1').toUpperCase());
    num.textContent = '';
    if (wrap.lastChild) wrap.lastChild.textContent = text;
  }
  function paintScheduledCountdown(info) {
    var copy = scheduledCountdownText(info && info.scheduled_at);
    phState(copy.headline, copy.detail);
    paintScheduledClock(info);
  }
  function scheduledStartText(value) {
    var at = Date.parse(value || '');
    if (!at) return 'Starting soon';
    return 'Starts ' + new Date(at).toLocaleString(undefined, { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
  }
  function paintCreatorIdentity(identity) {
    identity = identity || {};
    var name = String(identity.name || '').trim();
    var handle = String(identity.handle || HANDLE || '').replace(/^@/, '').trim();
    var avatar = String(identity.avatar || identity.photo || '').trim();
    if (name || handle) {
      var label = name || ('@' + handle);
      var suffix = name && handle ? ' · @' + handle : '';
      root.querySelector('.slw-titleblk .who .nm').textContent = label + suffix;
      var aboutName = root.querySelector('.slw-about-id .nm');
      aboutName.textContent = label;
      if (handle) {
        var small = document.createElement('small');
        small.textContent = ' · @' + handle;
        aboutName.appendChild(small);
      }
      var av = root.querySelector('.slw-avatar');
      av.style.backgroundImage = 'none';
      av.style.backgroundColor = '#0d1a15';
      av.textContent = (name || handle || 'SL').slice(0, 2).toUpperCase();
    }
    if (/^https:\/\//i.test(avatar)) {
      var avatarEl = root.querySelector('.slw-avatar');
      avatarEl.style.backgroundColor = '#0d1a15';
      avatarEl.style.backgroundImage = 'url("' + avatar.replace(/"/g, '%22') + '")';
      avatarEl.style.backgroundPosition = 'center';
      avatarEl.style.backgroundSize = 'cover';
      avatarEl.textContent = '';
    }
  }
  function paintScheduledAbout(info) {
    if (!info) return;
    var creator = info.creator || {};
    paintCreatorIdentity({
      name: creator.name || info.creator_name || '',
      handle: creator.handle || info.handle || HANDLE,
      avatar: creator.avatar || info.creator_avatar || ''
    });
    var description = String(info.description || '').trim();
    var desc = root.querySelector('.slw-about-desc');
    if (description) {
      desc.textContent = description;
      desc.style.display = '';
    } else {
      desc.textContent = '';
      desc.style.display = 'none';
    }
  }
  function showScheduledPlaceholder(info) {
    if (!info || !info.title) return false;
    if (P.mode !== 'none') teardown();
    clearScheduledPlaceholder();
    setPlaybackAvailable(false);
    setBroadcastState('scheduled');
    ph.classList.add('scheduled');
    if (info.thumbnail_url && /^https:\/\//i.test(String(info.thumbnail_url))) {
      ph.style.backgroundImage = 'linear-gradient(180deg,rgba(3,8,14,.14),rgba(3,8,14,.68)),url("' + String(info.thumbnail_url).replace(/"/g, '%22') + '")';
      ph.style.backgroundSize = 'cover';
      ph.style.backgroundPosition = 'center';
    }
    paintScheduledCountdown(info);
    /* The title block and scheduled control already carry this status. Keeping
       the centered placeholder copy visible makes long stream titles collide. */
    ph.querySelector('.t1').style.display = 'none';
    ph.querySelector('.t2').style.display = 'none';
    scheduledCountdownTimer = window.setInterval(function () { paintScheduledCountdown(info); }, 1000);
    fitBroadcastTitle(info.title);
    var eyebrow = root.querySelector('.slw-titleblk .ep span');
    if (eyebrow) eyebrow.textContent = 'SCHEDULED LIVE · STARTING SOON';
    paintScheduledAbout(info);
    var ticker = scheduledTicker(info);
    if (ticker) {
      qSym = ticker;
      qHeard = S.tick;
      paintQ();
      pollQuote();
      pollHistory();
      pollCompany();
    }
    setSourceNote('scheduled · chat is open');
    el('#slw-viewers').textContent = '—';
    return true;
  }
  var scheduledLoadPromise = null, scheduledRetryAt = 0, scheduledFailures = 0, liveReadBlockedUntil = 0;
  function retryDelay(response, failures) {
    var header = response && response.headers && response.headers.get('Retry-After');
    var seconds = header ? Number(header) : NaN;
    if (header && !isFinite(seconds)) { var date = Date.parse(header); if (isFinite(date)) seconds = Math.max(1, (date - Date.now()) / 1000); }
    var fallback = response && response.status === 429 ? 60000 : Math.pow(2, Math.min(5, failures)) * 5000;
    return Math.min(response && response.status === 429 ? 600000 : 120000, Math.max(5000, isFinite(seconds) ? seconds * 1000 : fallback));
  }
  function noteLiveReadLimit(response, failures) {
    if (!response || response.status !== 429) return;
    liveReadBlockedUntil = Math.max(liveReadBlockedUntil, Date.now() + retryDelay(response, failures) + 150);
    setSourceNote('live feed · reconnecting');
  }
  // A stalled read must not hold the entire desk open indefinitely.
  function timedFetch(url,options,ms) {
    var controller=new AbortController();
    var timer=setTimeout(function(){controller.abort();},ms);
    return fetch(url,Object.assign({},options,{signal:controller.signal})).then(function(r){
      return r.text().then(function(text){
        return {ok:r.ok,status:r.status,headers:r.headers,json:function(){return Promise.resolve().then(function(){return JSON.parse(text);});}};
      });
    }).finally(function(){clearTimeout(timer);});
  }
  function loadScheduledLive() {
    if (!HANDLE) return Promise.resolve(null);
    if (scheduledLoadPromise) return scheduledLoadPromise;
    if (Date.now() < scheduledRetryAt || Date.now() < liveReadBlockedUntil) return Promise.resolve(scheduledLive);
    var endpoint = '/wp-json/sml-scheduled-live/v1/creator/' + encodeURIComponent(HANDLE)
      + (STREAM_ID ? '/' + encodeURIComponent(STREAM_ID) : '');
    scheduledLoadPromise = timedFetch(endpoint, { credentials: 'same-origin', cache: 'no-store' },12000)
      .then(function (r) {
        if (!r.ok) {
          if (r.status === 404) { scheduledLive = null; scheduledFailures = 0; scheduledRetryAt = 0; }
          else { scheduledFailures += 1; scheduledRetryAt = Date.now() + retryDelay(r, scheduledFailures); noteLiveReadLimit(r, scheduledFailures); }
          return null;
        }
        scheduledFailures = 0; scheduledRetryAt = 0;
        return r.json();
      })
      .then(function (data) {
        if (data && data.id && (!STREAM_ID || String(data.id) === STREAM_ID)) scheduledLive = data;
        if (scheduledLive) paintScheduledAbout(scheduledLive);
        /* A public scheduled room is intentionally open before video starts. */
        paintComposer();
        return scheduledLive;
      })
      .catch(function () { scheduledFailures += 1; scheduledRetryAt = Date.now() + retryDelay(null, scheduledFailures); return scheduledLive; })
      .then(function (value) { scheduledLoadPromise = null; return value; });
    return scheduledLoadPromise;
  }
  function setSourceNote(n) { window.__slwSrcNote = n; var mh = root.querySelector('.slw-menu .mh span'); if (mh) mh.textContent = n; }
  function setPlaybackAvailable(available) {
    ['#slw-play', '#slw-vol'].forEach(function (selector) {
      var control = el(selector);
      if (!control) return;
      control.disabled = !available;
      control.setAttribute('aria-disabled', available ? 'false' : 'true');
      control.title = available ? '' : 'Playback is available when this stream starts.';
    });
  }
  function setBroadcastState(state) {
    var chip = root.querySelector('.slw-livechip > span:last-child');
    if (chip) chip.textContent = state === 'scheduled' ? 'SCHEDULED' : (state === 'offline' ? 'OFF AIR' : 'LIVE LOOP');
    var clock = root.querySelector('.slw-clock');
    if (clock) clock.lastChild.textContent = state === 'scheduled' ? ' / STARTING SOON' : (state === 'offline' ? ' / OFFLINE' : ' / LIVE');
    /* the nav ON AIR chip used to be a permanent red decoration (creator-studio styling shown to every viewer);
       it is a real indicator now — visible only while the broadcast is live (owner call 2026-09-14) */
    var onair = root.querySelector('.slw-onair');
    if (onair) onair.style.display = (state === 'scheduled' || state === 'offline') ? 'none' : '';
  }
  function paintPlayBtn() {
    var b = el('#slw-play');
    b.setAttribute('aria-label',P.playing?'Pause':'Play');
    b.textContent = P.playing ? '❚❚' : '▶';
    b.classList.toggle('play', !P.playing);
  }
  function paintVolBtn() {
    var v = el('#slw-vol');
    v.setAttribute('aria-label',P.muted?'Unmute':'Mute');
    v.className = 'slw-vol' + (P.muted ? ' muted' : '');
    v.innerHTML = P.muted ? '<span class="g">◂✕</span><span class="ml">MUTED · TAP FOR SOUND</span>' : '<span class="g">◂))</span><span class="bar"><i></i></span>';
  }
  function multiCmd(fn) {
    /* drive every screen: postMessage to YT iframes, direct to <video> */
    Array.prototype.forEach.call(media.querySelectorAll('.slw-scr'), function (sc) {
      var isMain = sc.classList.contains('main');
      var ifr = sc.querySelector('iframe'), v = sc.querySelector('video');
      fn(isMain, ifr, v);
    });
  }
  function ytPost(ifr, func, args) {
    if (ifr && ifr.contentWindow) ifr.contentWindow.postMessage(JSON.stringify({ event: 'command', func: func, args: args || [] }), '*');
  }
  function togglePlay() {
    if (P.mode === 'multi') {
      P.playing = !P.playing;
      multiCmd(function (isMain, ifr, v) { if (ifr) ytPost(ifr, P.playing ? 'playVideo' : 'pauseVideo'); if (v) { P.playing ? v.play().catch(function () {}) : v.pause(); } });
      paintPlayBtn(); return;
    }
    if (P.mode === 'yt' && P.yt) { P.playing ? P.yt.pauseVideo() : P.yt.playVideo(); }
    else if (P.mode === 'slot' && P.video) { if(P.playing)P.video.pause();
      else {var target=P.video;target.play().catch(function(){if(P.video===target)phState('PLAYBACK PAUSED','Tap play to resume');});} }
  }
  function toggleMute() {
    if (P.mode === 'multi') {
      P.muted = !P.muted;
      /* mute toggles the MAIN screen only — side screens stay muted by design */
      multiCmd(function (isMain, ifr, v) { if (!isMain) return; if (ifr) ytPost(ifr, P.muted ? 'mute' : 'unMute'); if (v) v.muted = P.muted; });
      MS.userSound = !P.muted; msPaintSound();
      paintVolBtn(); return;
    }
    if (P.mode === 'yt' && P.yt) { P.muted ? P.yt.unMute() : P.yt.mute(); P.muted = !P.muted; }
    else if (P.mode === 'slot' && P.video) { P.video.muted = !P.video.muted; P.muted = P.video.muted; }
    paintVolBtn();
  }
  /* real controls take over the sim buttons once a source mounts */
  el('#slw-play').onclick = function () {
    if (P.mode === 'none' && SIM) { /* local QA simulator only */
      S.playing = !S.playing;
      var b = el('#slw-play');
      b.textContent = S.playing ? '❚❚' : '▶';
      b.classList.toggle('play', !S.playing);
      if (S.playing) { S.mk = false; el('#slw-markers').style.display = 'none'; }
      return;
    }
    togglePlay();
  };
  el('#slw-vol').onclick = function () {
    if (P.mode === 'none' && SIM) {
      S.muted = !S.muted;
      el('#slw-vol').className = 'slw-vol' + (S.muted ? ' muted' : '');
      el('#slw-vol').innerHTML = S.muted ? '<span class="g">◂✕</span><span class="ml">MUTED</span>' : '<span class="g">◂))</span><span class="bar"><i></i></span>';
      return;
    }
    toggleMute();
  };
  // HLS timestamps can begin hours after zero. Seek within the latest contiguous live window.
  function seekWindow(v){
    var ranges=v.seekable;
    if(Number.isFinite(v.duration) && v.duration>0 && (!ranges || !ranges.length || ranges.start(0)===0))
      return {start:0,end:v.duration};
    if(!ranges || !ranges.length)return null;
    var index=ranges.length-1,start=ranges.start(index),end=ranges.end(index);
    return Number.isFinite(start)&&Number.isFinite(end)&&end>start?{start:start,end:end}:null;
  }
  function seekFraction(frac){
    if(!Number.isFinite(frac))return;
    frac=Math.min(1,Math.max(0,frac));
    if(P.mode==='yt' && P.yt && P.dur)P.yt.seekTo(frac*P.dur,true);
    if(P.mode!=='slot'||!P.video)return;
    var win=seekWindow(P.video);if(!win)return;
    var target=win.start+frac*(win.end-win.start);
    if(!Number.isFinite(P.video.duration)||win.start>0){
      var sync=P.hls && P.hls.liveSyncPosition;
      var edge=Number.isFinite(sync)&&sync>=win.start&&sync<win.end?sync:Math.max(win.start,win.end-1);
      target=Math.min(target,edge);
    }
    try{P.video.currentTime=target;}catch(e){setSourceNote('Playback window changed. Try again.');}
  }
  var progress=root.querySelector('.slw-prog'),edgeChip=root.querySelector('.slw-loopchip');
  progress.tabIndex=0;progress.setAttribute('role','slider');progress.setAttribute('aria-label','Playback position');
  progress.setAttribute('aria-valuemin','0');progress.setAttribute('aria-valuemax','100');progress.setAttribute('aria-valuenow','0');
  edgeChip.tabIndex=0;edgeChip.setAttribute('role','button');edgeChip.style.cursor='pointer';
  edgeChip.addEventListener('click',function(){seekFraction(1);});
  edgeChip.addEventListener('keydown',function(e){
    if(e.key==='Enter'||e.key===' '){e.preventDefault();edgeChip.click();}
  });
  progress.addEventListener('click',function(e){
    var r=progress.getBoundingClientRect();if(r.width>0)seekFraction((e.clientX-r.left)/r.width);
  });
  progress.addEventListener('keydown',function(e){
    var delta={ArrowLeft:-5,ArrowRight:5,ArrowDown:-5,ArrowUp:5}[e.key];
    if(!delta && e.key!=='Home' && e.key!=='End')return;
    e.preventDefault();
    if(!delta)return seekFraction(e.key==='End'?1:0);
    var win=P.mode==='slot'&&P.video?seekWindow(P.video):null;
    if(win)seekFraction((P.video.currentTime-win.start+delta)/(win.end-win.start));
    else if(P.dur)seekFraction((P.cur+delta)/P.dur);
  });

  function mountYT(id) {
    if (P.mode === 'yt' && P.ytId === id) return;
    teardown();
    clearScheduledPlaceholder();
    setPlaybackAvailable(true);
    setBroadcastState('live');
    P.mode = 'yt'; P.ytId = id;
    media.innerHTML = '<div id="slw-yt"></div>';
    phState('CONNECTING…', 'YouTube Live · ' + id);
    var boot = function () {
      P.yt = new YT.Player('slw-yt', {
        videoId: id,
        playerVars: { autoplay: 1, mute: 1, controls: 0, playsinline: 1, rel: 0, modestbranding: 1, enablejsapi: 1, origin: location.origin },
        events: {
          onReady: function () { phHide(); P.muted = true; paintVolBtn(); setSourceNote('source: YouTube Live'); el('#slw-viewers').textContent = '—'; },
          onStateChange: function (ev) {
            P.playing = ev.data === 1;
            paintPlayBtn();
          },
          onError: function () { teardown(); offline('The stream link did not load.'); }
        }
      });
    };
    if (window.YT && window.YT.Player) boot();
    else {
      window.onYouTubeIframeAPIReady = boot;
      if (!document.querySelector('script[src*="youtube.com/iframe_api"]')) {
        var s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; document.head.appendChild(s);
      }
    }
  }
  function mountSlot(url) {
    if (P.mode === 'slot' && P.hlsUrl === url) return;
    teardown();
    clearScheduledPlaceholder();
    setPlaybackAvailable(true);
    setBroadcastState('live');
    P.mode = 'slot'; P.hlsUrl = url;
    phState('CONNECTING…', 'Loop stream');
    var v = document.createElement('video');
    v.muted = true; v.autoplay = true; v.playsInline = true;
    media.innerHTML = ''; media.appendChild(v);
    P.video = v;
    v.addEventListener('playing', function () { if(P.video!==v)return; P.playing = true; phHide(); paintPlayBtn(); setSourceNote('source: Loop stream'); });
    v.addEventListener('pause', function () { if(P.video!==v)return; P.playing = false; paintPlayBtn(); });
    var stallTimer=0;
    function stalled(){
      if(stallTimer || v.paused || v.ended || v.seeking)return;
      var position=v.currentTime;
      stallTimer=setTimeout(function(){
        stallTimer=0;
        if(P.video!==v || v.paused || v.ended || document.hidden || v.seeking || v.currentTime!==position)return;
        phState('BUFFERING',navigator.onLine===false?'Waiting for a connection':'Waiting for video data');
        if(P.hls && recovered<2){recovered++;try{P.hls.startLoad(position);}catch(e){retryPlayer();}}
      },6000);
    }
    function clearStall(){clearTimeout(stallTimer);stallTimer=0;}
    v.addEventListener('waiting',stalled);v.addEventListener('stalled',stalled);
    v.addEventListener('playing',clearStall);v.addEventListener('pause',clearStall);
    var recovered=0;
    function retryPlayer(){
      if(P.video!==v)return;
      clearStall();teardown();
      phState('PLAYBACK INTERRUPTED','Checking the stream again…');
      setTimeout(function(){if(!document.hidden && P.mode==='none')pollFeeds();},5000);
    }
    v.addEventListener('error',retryPlayer);
    var isHls = /\.m3u8($|\?)/.test(url);
    if (isHls && !v.canPlayType('application/vnd.apple.mpegurl')) {
      var go = function () {
        if (P.video !== v) return; /* torn down while hls.js was still loading */
        if (window.Hls && window.Hls.isSupported()) { var h=new Hls(); P.hls=h;
          h.on(Hls.Events.ERROR,function(_,data){
            if(P.video!==v || P.hls!==h || !data || !data.fatal)return;
            if(++recovered>2){retryPlayer();return;}
            if(data.type===Hls.ErrorTypes.MEDIA_ERROR){try{h.recoverMediaError();}catch(e){retryPlayer();}}
            else if(data.type===Hls.ErrorTypes.NETWORK_ERROR)setTimeout(function(){if(P.hls===h){try{h.startLoad();}catch(e){retryPlayer();}}},1500*recovered);
            else retryPlayer();
          });
          try{h.loadSource(url);h.attachMedia(v);}catch(e){retryPlayer();} /* kept so teardown can free it */ }
        else v.src = url;
      };
      if (window.Hls) go();
      else { var hs = document.createElement('script'); hs.src = 'https://cdn.jsdelivr.net/npm/hls.js@1/dist/hls.min.js'; hs.onload = go; hs.onerror=retryPlayer; document.head.appendChild(hs); }
    } else v.src = url;
    P.muted = true; paintVolBtn();
  }
  function mountRecording(info) {
    if (!info || info.recording_status !== 'ready' || !/^https:\/\//i.test(String(info.recording_url || ''))) return false;
    mountSlot(String(info.recording_url));
    setBroadcastState('offline');
    setSourceNote('saved live replay');
    if (info.title) fitBroadcastTitle(info.title);
    var eyebrow = root.querySelector('.slw-titleblk .ep span');
    if (eyebrow) eyebrow.textContent = 'RECORDED LIVE · REPLAY';
    paintScheduledAbout(info);
    return true;
  }
  function teardown() {
    if (P.yt && P.yt.destroy) try { P.yt.destroy(); } catch (e) {}
    /* an hls.js instance left alive keeps downloading the ended stream */
    var old=P.video; P.video=null;
    if (P.hls) { var h=P.hls;P.hls=null;try { h.destroy(); } catch (e) {} }
    if(old && old.pause){try{old.pause();old.removeAttribute('src');old.load();}catch(e){}}
    P.yt = null; P.video = null; P.mode = 'none'; P.dur = 0; P.playing = false;
    media.innerHTML = '';
  }
  function offline(reason) {
    if (P.mode !== 'none') teardown();
    clearScheduledPlaceholder();
    setPlaybackAvailable(false);
    setBroadcastState('offline');
    setSourceNote('off air');
    el('#slw-clock').textContent = '—';
    fitBroadcastTitle(defaultBroadcastTitle);
    var eyebrow = root.querySelector('.slw-titleblk .ep span');
    if (eyebrow) eyebrow.textContent = defaultBroadcastEyebrow;
    phState('NOT LIVE RIGHT NOW', (reason ? reason + ' ' : '') + 'No stream video is available until the creator starts a live broadcast.');
    el('#slw-viewers').textContent = '—';
  }
  var ytResolved = null, ytResolving = false;
  function resolveYT() {
    var forced = qs('yt');
    if (forced) { mountYT(forced.replace(/[^A-Za-z0-9_-]/g, '')); return; }
    if (ytResolved) { mountYT(ytResolved); return; }
    if (ytResolving) return;
    ytResolving = true;
    /* the SEO watch page carries the host's current YouTube Live link — reuse it */
    fetch('/watch/', { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) {
      ytResolving = false;
      var m = t.match(/youtube\.com\/(?:live\/|watch\?v=|embed\/)([A-Za-z0-9_-]{8,14})/);
      if (m) {
        ytResolved = m[1];
        /* creator-pinned extra screens ride alongside the resolved primary */
        var extra = (typeof extraScreens === 'function') ? extraScreens() : [];
        if (extra.length) { mountMulti([{ kind: 'yt', id: m[1], label: 'SCREEN 1' }].concat(extra).slice(0, 3)); return; }
        mountYT(m[1]);
      }
      else offline('');
    }).catch(function () { ytResolving = false; offline(''); });
  }
  /* ---------- multi-screen (2–3 sources): one owns audio, tap a side screen to promote ---------- */
  var MS = { on: false, sources: [], mainIdx: 0, layout: 3, key: '' };
  var frameEl = root.querySelector('.slw-frame');
  var LAYOUTS = [3, 2, 1];
  function screenHTML(src, i, isMain) {
    var media = src.kind === 'yt'
      ? '<iframe src="https://www.youtube-nocookie.com/embed/' + esc(src.id) + '?autoplay=1&mute=' + (isMain && !P.muted ? 0 : 1) + '&controls=0&playsinline=1&rel=0&modestbranding=1&enablejsapi=1" allow="autoplay; encrypted-media; picture-in-picture" title="' + esc(src.label) + '"></iframe>'
      /* no src here: msAttachHls() gives every slot screen hls.js (only Safari plays .m3u8 from a bare src) and all start muted */
      : '<video data-hls="' + esc(src.url) + '" autoplay playsinline muted></video>';
    var sideClass = '';
    if (!isMain) { var sideN = 0; for (var k = 0; k < MS.sources.length; k++) { if (k === MS.mainIdx) continue; if (k === i) break; sideN++; } sideClass = sideN === 1 ? ' side2' : ' side1'; }
    return '<div class="slw-scr' + (isMain ? ' main' : sideClass) + '" data-scr="' + i + '">' + media +
      '<span class="tag">' + (isMain ? '<i></i>' : '') + esc(src.label) + '</span>' +
      '<span class="aud">' + (isMain && !P.muted ? '◂)) audio' : 'muted') + '</span>' +
      (isMain ? '<button type="button" class="slw-unmute" style="position:absolute;left:50%;bottom:16%;transform:translateX(-50%);z-index:6;padding:10px 18px;border-radius:999px;border:1px solid rgba(255,255,255,.35);background:rgba(8,12,18,.86);color:#fff;font:700 13px/1 inherit;letter-spacing:.4px;cursor:pointer;display:' + (P.muted ? 'block' : 'none') + '">TAP FOR SOUND</button>' : '') +
      (isMain ? '' : '<button class="promote" title="Watch this screen big"><span>WATCH BIG ↗</span></button>') + '</div>';
  }
  /* hls.js for every slot screen. Instances are tracked so a repaint, a removed screen or a feed that
     ends frees its downloads; MS.gen cancels an attach that was still waiting for the library. */
  function msDestroyHls() {
    (MS.hls || []).forEach(function (h) { try { h.destroy(); } catch (e) {} });
    MS.hls = [];
    MS.gen = (MS.gen || 0) + 1;
    Array.prototype.forEach.call(media.querySelectorAll('video[data-hls]'), function (v) { try { v.pause(); v.removeAttribute('src'); v.load(); } catch (e) {} });
  }
  function msWithHls(cb) {
    if (window.Hls) { cb(); return; }
    if (msWithHls.q) { msWithHls.q.push(cb); return; }
    msWithHls.q = [cb];
    var done = function () { var q = msWithHls.q || []; msWithHls.q = null; q.forEach(function (f) { f(); }); };
    var hs = document.createElement('script'); hs.src = 'https://cdn.jsdelivr.net/npm/hls.js@1/dist/hls.min.js'; hs.onload = done; hs.onerror = done; document.head.appendChild(hs);
  }
  function msPaintSound() {
    var main = media.querySelector('.slw-scr.main'); if (!main) return;
    var aud = main.querySelector('.aud'); if (aud) aud.textContent = P.muted ? 'muted' : '◂)) audio';
    var ub = main.querySelector('.slw-unmute'); if (ub) ub.style.display = P.muted ? 'block' : 'none';
  }
  function msAttachHls() {
    var gen = MS.gen;
    Array.prototype.forEach.call(media.querySelectorAll('video[data-hls]'), function (v) {
      var url = v.getAttribute('data-hls');
      var isMain = !!(v.parentNode && v.parentNode.classList.contains('main'));
      v.muted = !(isMain && !P.muted);
      var play = function () {
        var p = v.play();
        if (p && p.catch) p.catch(function () {
          /* the browser refused sound without a tap: fall back to muted and show TAP FOR SOUND again */
          if (v.muted) return;
          v.muted = true;
          if (isMain) { P.muted = true; MS.userSound = false; paintVolBtn(); msPaintSound(); }
          var p2 = v.play(); if (p2 && p2.catch) p2.catch(function () {});
        });
      };
      if (!/\.m3u8($|\?)/.test(url) || v.canPlayType('application/vnd.apple.mpegurl')) { v.src = url; play(); return; }
      msWithHls(function () {
        if (gen !== MS.gen) return; /* repainted or unmounted while hls.js was loading */
        if (window.Hls && window.Hls.isSupported()) {
          var h = new window.Hls(); h.loadSource(url); h.attachMedia(v);
          var recovered=false;
          h.on(window.Hls.Events.MANIFEST_PARSED, function(){if(gen===MS.gen)play();});
          h.on(window.Hls.Events.ERROR, function (ev, data) { if(gen!==MS.gen || !data || !data.fatal)return;
            if(!recovered){
              recovered=true;
              try{
                if(data.type===window.Hls.ErrorTypes.MEDIA_ERROR){h.recoverMediaError();return;}
                if(data.type===window.Hls.ErrorTypes.NETWORK_ERROR){h.startLoad();return;}
              }catch(e){}
            }
            setSourceNote('A screen lost its connection');
           });
          MS.hls.push(h);
        } else { v.src = url; play(); }
      });
    });
  }
  function mountMulti(sources) {
    /* phones never get three screens (same cap as the /live/{handle}/ slots page) */
    if (window.matchMedia && window.matchMedia('(max-width: 820px)').matches) sources = sources.slice(0, 2);
    var key = sources.map(function (s2) { return s2.kind + ':' + (s2.id || s2.url); }).join('|');
    if (MS.on && MS.key === key) return;
    teardown();
    P.mode = 'multi';
    setPlaybackAvailable(true);
    setBroadcastState('live');
    MS.on = true; MS.key = key; MS.sources = sources;
    /* every screen starts muted so autoplay is never blocked; once the viewer has tapped for sound it stays on across repaints */
    P.muted = !MS.userSound;
    if (MS.mainIdx >= sources.length) MS.mainIdx = 0;
    paintMulti();
    phHide();
    setSourceNote('source: ' + sources.length + '-screen stream');
    var lb = el('#slw-laybtn'); if (lb) { lb.classList.add('show'); lb.textContent = 'LAYOUT ' + MS.layout + '-UP'; }
    S.playing = true; P.playing = true; paintPlayBtn();
    paintVolBtn();
    /* the click shield must not sit over the promote buttons */
    shield.style.display = 'none';
  }
  var _unmountMultiExtra = function () { shield.style.display = ''; };
  function paintMulti() {
    frameEl.classList.add('multi', 'clear');
    frameEl.classList.remove('lay1', 'lay2', 'lay3');
    frameEl.classList.add('lay' + Math.min(MS.layout, MS.sources.length));
    msDestroyHls();
    media.innerHTML = MS.sources.map(function (s2, i) { return screenHTML(s2, i, i === MS.mainIdx); }).join('');
    msAttachHls();
    var unmuteBtn = media.querySelector('.slw-unmute');
    if (unmuteBtn) unmuteBtn.onclick = function () { if (P.muted) toggleMute(); };
    Array.prototype.forEach.call(media.querySelectorAll('.promote'), function (b) {
      b.onclick = function () {
        MS.mainIdx = +b.parentNode.getAttribute('data-scr');
        paintMulti();
      };
    });
  }
  function unmountMulti() {
    if (!MS.on) return;
    MS.on = false; MS.key = '';
    _unmountMultiExtra();
    frameEl.classList.remove('multi', 'lay1', 'lay2', 'lay3');
    var lb = el('#slw-laybtn'); if (lb) lb.classList.remove('show');
    msDestroyHls();
    media.innerHTML = '';
    P.mode = 'none';
  }
  /* layout cycle button rides in the control bar */
  (function () {
    var host = root.querySelector('.slw-ctl-l');
    if (!host) return;
    var b = document.createElement('button');
    b.className = 'slw-laybtn'; b.id = 'slw-laybtn'; b.textContent = 'LAYOUT 3-UP';
    host.appendChild(b);
    b.onclick = function () {
      var i = LAYOUTS.indexOf(MS.layout);
      MS.layout = LAYOUTS[(i + 1) % LAYOUTS.length];
      b.textContent = 'LAYOUT ' + MS.layout + '-UP';
      if (MS.on) paintMulti();
    };
  })();
  /* creator-pinned extra screens: media-library-free, stored as WP option via the orbit-style tag trick is
     overkill — for now ?screens=ytid1,ytid2 (admin testing) + slot playbacks; the settings UI lands with P7 */
  function extraScreens() {
    /* admins only (the loader prints window.SML_LW_ADMIN; absent = off): a shared link must not be able to put outside videos beside a creator's stream */
    if (!window.SML_LW_ADMIN) return [];
    var q2 = qs('screens');
    if (!q2) return [];
    return q2.split(',').map(function (x, i) { x = x.replace(/[^A-Za-z0-9_-]/g, ''); return x ? { kind: 'yt', id: x, label: 'SCREEN ' + (i + 2) } : null; }).filter(Boolean).slice(0, 2);
  }
  var _origTeardown = teardown;
  teardown = function () { unmountMulti(); _origTeardown(); };

  var feedPollPromise = null, feedRetryAt = 0, feedFailures = 0;
  function pollFeeds() {
    if (feedPollPromise) return feedPollPromise;
    if (Date.now() < feedRetryAt || Date.now() < liveReadBlockedUntil) return Promise.resolve(null);
    /* A permanent stream URL must never jump to a different, newer broadcast
       by the same creator. Once its recorder attaches a real replay asset,
       this page plays that asset; otherwise it remains the scheduled/off-air
       page for this exact stream. */
    if (STREAM_ID && scheduledLive && scheduledLive.recording_status === 'ready') {
      mountRecording(scheduledLive);
      return Promise.resolve(null);
    }
    feedPollPromise = timedFetch('/wp-json/sml-live/v1/feeds/' + HANDLE, { credentials: 'same-origin', cache: 'no-store' },12000)
      .then(function (r) {
        if (!r.ok) {
          feedFailures += 1;
          feedRetryAt = Date.now() + retryDelay(r, feedFailures);
          noteLiveReadLimit(r, feedFailures);
          /* Edge throttles and bot challenges are transient transport errors,
             not evidence that the room went offline. Keep the current player
             and scheduled placeholder intact until a successful poll. */
          return null;
        }
        feedFailures = 0; feedRetryAt = 0;
        return r.json();
      })
      .then(function (d) {
        if (!d) return;
        if(typeof d.live!=='boolean' || !Array.isArray(d.slots))throw Error('Invalid feed');
        var exactStream = !STREAM_ID || (scheduledLive && String(scheduledLive.id) === STREAM_ID && /^(scheduled|live)$/.test(String(scheduledLive.status || '')));
        if(exactStream && (Array.isArray(d.tickers) || d.ticker)){
          setDeskTickers(Array.isArray(d.tickers) && d.tickers.length?d.tickers:(d.ticker?[d.ticker]:[]));
        }
        var live = exactStream ? (d.slots || []).filter(function (s2) { return s2.live && s2.playback; }) : [];
        if (exactStream && (d.live || d.slots.some(function(s){return s.live;})) && !live.length) {
          setSourceNote('Waiting for playback URL');
          return;
        }
        var extra = extraScreens();
        /* multi-screen: 2+ live slots, or a primary + creator-pinned screens */
        if (live.length >= 2 || (live.length >= 1 && extra.length)) {
          var sources = live.slice(0, 3).map(function (s2, i) { return { kind: 'slot', url: s2.playback, label: 'SCREEN ' + (i + 1) }; });
          sources = sources.concat(extra).slice(0, 3);
          if (sources.length >= 2) { mountMulti(sources); return; }
        }
        if (MS.on) unmountMulti();
        var slot = live[0];
        if (slot) { mountSlot(slot.playback); return; }
        if (P.mode !== 'none') { teardown(); }
        if (showScheduledPlaceholder(scheduledLive)) return;
        offline('');
      })
      .catch(function () {
        feedFailures += 1; feedRetryAt = Date.now() + retryDelay(null, feedFailures);
        /* A failed poll must not tear down a working stream. */
      }).then(function (value) { feedPollPromise = null; return value; });
    return feedPollPromise;
  }
  if (window.SML_LW_FORCE_SIM) {
    setPlaybackAvailable(true);
    setBroadcastState('live');
    phState('LIVE STREAM', 'demo frame — the live page at stockmarketloop.com/live carries the real broadcast');
  } else {
    setPlaybackAvailable(false);
    setBroadcastState('offline');
    loadScheduledLive().then(pollFeeds);
    function updateSource(){
      if(!document.hidden && navigator.onLine!==false)loadScheduledLive().then(pollFeeds);
    }
    setInterval(updateSource,20000);
    window.addEventListener('online',function(){
      if(document.hidden)return;
      updateSource();beat();pollQuote();pollTape();pollChat(true);pollQA();
      if(G.mode==='lobby')loadLobby();else pollTable();
    });
    document.addEventListener('visibilitychange',updateSource);
  }
  /* real clock + progress once a source is mounted */
  setInterval(function () {
    if (P.mode === 'none') return;
    if (P.mode === 'multi') {
      /* multi: no single seekable timeline — show elapsed watch time, live-edge progress */
      MS.t = (MS.t || 0) + (P.playing ? 1 : 0);
      el('#slw-clock').textContent = hms(MS.t);
      el('#slw-elapsed').textContent = hms(MS.t);
      el('#slw-pfill').style.width = '96%';
      el('#slw-phead').style.left = '96%';
      return;
    }
    var cur = 0, dur = 0;
    if (P.mode === 'yt' && P.yt && P.yt.getCurrentTime) {
      cur = P.yt.getCurrentTime() || 0; dur = P.yt.getDuration() || 0;
      if (!SIM && !P.titleSet && P.yt.getVideoData) {
        var vd = P.yt.getVideoData();
        if (vd && vd.title) { fitBroadcastTitle(vd.title); P.titleSet = true; }
      }
    }
    else if(P.mode==='slot' && P.video){
      var win=seekWindow(P.video);
      cur=Math.max(0,(P.video.currentTime||0)-(win?win.start:0));dur=win?win.end-win.start:0;
    }
    P.cur = cur; P.dur = dur;
    el('#slw-clock').textContent = hms(Math.floor(cur));
    el('#slw-elapsed').textContent = hms(Math.floor(cur));
    if (dur > 0) {
      var pct=Math.max(0,Math.min(100,cur/dur*100));
      progress.setAttribute('aria-valuenow',String(Math.round(pct)));
      el('#slw-pfill').style.width = pct.toFixed(2) + '%';
      el('#slw-phead').style.left = pct.toFixed(2) + '%';
    }
  }, 1000);

  /* ---------- Phase 3: real chat + wallet + gates + Q&A ---------- */
  var NONCE = (window.wpApiSettings || {}).nonce || '';
  function api(path, opts) {
    opts = opts || {};
    opts.credentials = 'same-origin';
    opts.headers = opts.headers || {};
    if (NONCE) opts.headers['X-WP-Nonce'] = NONCE;
    if (opts.body && !opts.headers['Content-Type']) opts.headers['Content-Type'] = 'application/json';
    var read=!opts.method || opts.method==='GET';
    if(read && navigator.onLine===false)return Promise.resolve({ok:false,status:0,j:null});
    if(read && Date.now()<liveReadBlockedUntil) return Promise.resolve({ok:false,status:429,j:null});
    return timedFetch('/wp-json'+path,opts,read?10000:30000).then(function (r) {
      if(r.status===429)noteLiveReadLimit(r,1);
      return r.json().then(function (j) { return { ok: r.ok, status: r.status, j: j }; }, function () { return { ok: false, status: r.status, j: null }; });
    });
  }
  function relTime(s2) {
    var t = Date.parse(String(s2).replace(' ', 'T'));
    if (isNaN(t)) return 'now';
    var d = Math.max(0, (Date.now() - t) / 1000);
    if (d < 60) return 'now';
    if (d < 3600) return Math.floor(d / 60) + 'm';
    if (d < 86400) return Math.floor(d / 3600) + 'h';
    return Math.floor(d / 86400) + 'd';
  }
  if (!SIM) {
    root.classList.add('slw-real');           /* reply controls appear only after the thread API answers */
    el('#slw-tt').style.display = 'none';     /* top threads return when the room has them */
    root.querySelector('.slw-sent').style.display = 'none'; /* sentiment lands with the economy phase */
    el('#slw-chat-empty').style.display = '';
  }
  var seen = {}, chatCursor = '';
  loadEmotes();
  if (!SIM) {
    api('/sml-lcm/v1/room/' + CHAT_ROOM + '/me').then(function (res) {
      if (res.ok && res.j) { S.me = parseInt(res.j.uid || 0, 10) || 0; S.canMod = !!res.j.can_moderate; if (S.msgs.length) renderFeed(); }
    }).catch(function () {});
  }
  function mapMsg(m) {
    /* The shared live-chat API supplies the sender identity as `display_name`.
       Prefer it over legacy aliases so viewers see the person's actual
       StockMarketLoop name (rather than a generic "member" label). */
    var name = String(
      m.display_name || m.displayName || m.handle || m.username ||
      m.user_name || m.user || m.name || m.author || 'StockMarketLoop User'
    ).trim().replace(/^@/, '');
    if (!name) name = 'StockMarketLoop User';
    var text = String(m.message || m.text || m.body || '');
    var id='r'+encodeURIComponent(String(m.id!=null?m.id:(m.at||m.time||m.created||'')+name+text.slice(0,12))).replace(/'/g,'%27');
    return { sc: String(m.message_type || m.kind || '') === 'superchat', id: id, rawId: m.id, uid: parseInt(m.user_id || m.uid || 0, 10) || 0, ini: (m.initials || name.slice(0, 2)).toUpperCase(), h: name, tx: text, at: relTime(m.at || m.time || m.created || ''), replies: [], avatar: m.avatar || m.avatar_url || '' };
  }
  var threadCountsPending = false, threadCountsAt = 0;
  function refreshThreadCounts(force) {
    if (SIM || threadCountsPending) return;
    if (!force && Date.now() - threadCountsAt < 8500) return;
    var ids = S.msgs.filter(function (m) { return !m.sys && m.rawId != null; }).map(function (m) { return String(m.rawId); });
    if (!ids.length) return;
    threadCountsPending = true;
    threadCountsAt = Date.now();
    api('/sml-live-chat-threads/v1/room/' + CHAT_ROOM + '/threads?ids=' + encodeURIComponent(ids.join(','))).then(function (res) {
      var counts = res.ok && res.j && res.j.counts;
      if (!counts || typeof counts !== 'object') return;
      var becameAvailable = !S.threadAvailable;
      if (becameAvailable) {
        S.threadAvailable = true;
        root.classList.add('slw-threads-ready');
      }
      var changed = false;
      S.msgs.forEach(function (m) {
        if (m.rawId == null || counts[String(m.rawId)] == null) return;
        var next = parseInt(counts[String(m.rawId)], 10) || 0;
        if ((parseInt(m.replyCount, 10) || 0) !== next) { m.replyCount = next; changed = true; }
      });
      if (changed || becameAvailable) {
        if (S.thread) renderThread();
        else renderFeed();
      }
    }).catch(function () {}).then(function () { threadCountsPending = false; });
  }
  function loadThread(m, force) {
    if (SIM || !m || m.rawId == null || m.threadLoading) return;
    if (!force && m.threadLoaded) return;
    m.threadLoading = true;
    if (S.thread === m.id) renderThread();
    api('/sml-live-chat-threads/v1/room/' + CHAT_ROOM + '/message/' + encodeURIComponent(m.rawId) + '/replies').then(function (res) {
      if (!res.ok || !res.j) return;
      var list = Array.isArray(res.j.replies) ? res.j.replies : [];
      m.replies = list.map(mapReply);
      m.replyCount = m.replies.length;
      m.threadLoaded = true;
    }).catch(function () {}).then(function () {
      m.threadLoading = false;
      if (S.thread === m.id) renderThread();
      else renderFeed();
    });
  }
  var chatInFlight=false,chatAgain=false,chatFailures=0,chatNext=0;
  function pollChat(force) {
    if(chatInFlight){if(force===true)chatAgain=true;return;}
    if(Date.now()<chatNext)return;
    if (SIM || document.hidden || S.chatHold) return;
    /* full-window fetch + client dedupe — the `after` param's semantics are unverified,
       and 50 rows every 2.5s is a trivial payload */
    chatInFlight=true;
    return api('/sml-live-chat/v1/room/' + CHAT_ROOM + '/messages?limit=50').then(function (res) {
      if(!res.ok || !Array.isArray(res.j && (res.j.messages||res.j.items))) throw Error('Chat delayed');
      chatFailures=0;chatNext=0;
      var list = (res.j && (res.j.messages || res.j.items)) || [];
      var added = false, liveIds = {}, minId = Infinity;
      list.forEach(function (raw) { if (raw.id != null) { liveIds[String(raw.id)] = 1; var n = parseInt(raw.id, 10); if (n < minId) minId = n; } });
      /* a message that should be inside the server window but isn't any more was removed */
      if(list.some(function(row){return !row || typeof row!=='object';}))throw Error();
      var beforeN = S.msgs.length;
      if(list.length<50)minId=0;
      seen=Object.create(null);
      S.msgs = S.msgs.filter(function (m) { if (m.rawId == null || m.sys) return true; var n = parseInt(m.rawId, 10); if (!(n >= minId)) return true; return !!liveIds[String(m.rawId)]; });
      if (S.msgs.length !== beforeN) added = true;
      S.msgs.forEach(function(m){seen[m.id]=m;});
      list.slice(-24).forEach(function (raw) {
        var m = mapMsg(raw);
        if(seen[m.id] && seen[m.id].tx!==m.tx){seen[m.id].tx=m.tx;added=true;}
        if (seen[m.id]) return;
        seen[m.id] = m;
        S.msgs.push(m);
        added = true;
        if (raw.id != null) chatCursor = String(raw.id);
      });
      if (added) { S.msgs = S.msgs.slice(-24); renderFeed(); }
      el('#slw-chat-empty').style.display = S.msgs.length ? 'none' : '';
      refreshThreadCounts(added);
    }).catch(function () {
      chatNext=Date.now()+Math.min(30000,3000*Math.pow(2,chatFailures++));
    }).finally(function(){
      chatInFlight=false;
      if(chatAgain){chatAgain=false; pollChat();}
    });
  }
  /* composer: live gate states from the wallet */
  var gateState = null;
  /* Signed-out visitors can watch and read the chat, but joining needs an account. A 25% tint keeps the conversation
     visible underneath while a join card asks them to sign up or sign in (owner 2026-09-23). */
  function returnCookie() {
    try { document.cookie = 'sml_return_to=' + encodeURIComponent(location.pathname + location.search) + ';path=/;max-age=1800;SameSite=Lax'; } catch (e) { /* cookies off: they just land on the home page */ }
  }
  function paintChatLock() {
    var pane = el('#slw-pane-0'); if (!pane) return;
    var lock = pane.querySelector('.slw-lock');
    if (!gateState || gateState.loggedIn) { if (lock) lock.remove(); return; }
    if (lock && lock.getAttribute('data-before') !== String(!!scheduledLive)) { lock.remove(); lock = null; }   /* the schedule loads after the gates */
    if (!lock) {
      var back = encodeURIComponent(location.pathname + location.search);
      var before = !!scheduledLive;
      lock = document.createElement('div');
      lock.className = 'slw-lock';
      lock.setAttribute('data-before', String(before));
      lock.innerHTML = '<div class="slw-lock-card" role="dialog" aria-label="Join the live chat">' +
        '<span class="slw-lock-k"><i></i>' + (before ? 'CHAT IS OPEN · STREAM STARTS SOON' : 'LIVE CHAT') + '</span>' +
        '<b class="slw-lock-t">Join the conversation</b>' +
        '<span class="slw-lock-s">' + (before
          ? 'Get in early: chat with traders now, like the stream, and be here the second it goes live.'
          : 'Traders are talking right now. Ask questions, react to the calls and like the stream.') + '</span>' +
        '<a class="slw-lock-p" href="/register/?redirect_to=' + back + '">Sign up free</a>' +
        '<a class="slw-lock-a" href="/login/?redirect_to=' + back + '">I already have an account</a></div>';
      lock.addEventListener('click', function (e) { if (e.target.closest('a')) returnCookie(); });
      pane.style.position = 'relative';
      pane.appendChild(lock);
    }
    var feed = el('#slw-feed');
    if (feed) lock.style.top = feed.offsetTop + 'px';
  }
  function nudgeChatLock() {
    paintChatLock();
    var lock = el('#slw-pane-0 .slw-lock'); if (!lock) return;
    lock.classList.remove('nudge'); void lock.offsetWidth; lock.classList.add('nudge');
    try { lock.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } catch (e) { /* older browsers */ }
  }
  function paintComposer() {
    if (SIM) return;
    var row = el('#slw-gaterow'), input = el('#slw-cin'), btn = el('#slw-csend');
    var g = gateState;
    if (!g) { input.disabled = true; btn.disabled = true; return; }
    paintChatLock();
    if (!g.loggedIn) {
      row.style.display = '';
      row.innerHTML = 'Sign in to join live chat. <a href="/wp-login.php?redirect_to=' + encodeURIComponent(location.pathname + location.search) + '">Sign in</a>';
      input.disabled = true; btn.disabled = true; return;
    }
    /* Scheduling creates an open Watch Page room; Loop Bucks gates still apply
       to the normal non-scheduled Watch Page chat experience. */
    if (scheduledLive) {
      row.style.display = 'none';
      input.disabled = false; btn.disabled = false; return;
    }
    var c = g.chat;
    if (c && !c.open) {
      row.style.display = '';
      row.innerHTML = 'Live chat opens at ' + c.need + ' Loop Bucks — you’re ' + c.short + ' short. <span title="' + esc(c.why || '') + '">How to earn</span>';
      input.disabled = true; btn.disabled = true; return;
    }
    row.style.display = 'none';
    input.disabled = false; btn.disabled = false;
  }
  var sendBusy = false;
  function sendChat() {
    if (SIM || sendBusy) return;
    var input = el('#slw-cin'), v = input.value.trim();
    if (!v) return;
    sendBusy = true;
    el('#slw-csend').textContent = '…';
    var done = function (ok, msg) {
      sendBusy = false;
      el('#slw-csend').textContent = 'Send';
      if (ok) { if(input.value.trim()===v)input.value = ''; chatCursor = ''; pollChat(true); }
      else if (msg) {
        var row = el('#slw-gaterow');
        row.style.display = '';
        row.textContent = msg;
        setTimeout(function () { paintComposer(); }, 4000);
      }
    };
    var post = function (body) {
      return api('/sml-live-chat/v1/room/' + CHAT_ROOM + '/messages', { method: 'POST', body: JSON.stringify(body) });
    };
    /* `body` is the canonical shared-room field. Older room plugins are
       supported below only as a fallback while they are upgraded. */
    post({ body: v }).then(function (res) {
      if (res.ok) return done(true);
      /* field-name fallback for an older live-chat installation */
      if (res.j && res.j.code === 'sml_empty_message') {
        return post({ message: v }).then(function (r2) {
          if (r2.ok) return done(true);
          if(!r2.j || r2.j.code!=='sml_empty_message')return done(false,'Message unconfirmed. Check chat before retrying.');
          return post({ text: v }).then(function (r3) { done(r3.ok, r3.ok ? null : (r3.j && r3.j.message) || 'Message did not send — try again.'); });
        });
      }
      done(false, (res.j && res.j.message) || 'Message did not send — try again.');
    }).catch(function () { done(false, 'Message did not send — check your connection.'); });
  }
  el('#slw-csend').onclick = sendChat;
  /* ---------- Super Chat gift (owner calls 2026-09-10): Gift button left of the chat box → the creator's own Super Chat
     options (on/off, min–max Loop Bucks, message length) → MESSAGE gift at any amount in range, or SPEAK gift = a voice pass
     that puts the viewer on the creator's mic queue; every gift lands in chat as a highlighted superchat row ---------- */
  var GIFT = { open: false, opts: null, mode: 'message', amount: 0, tier: '', busy: false, note: '' };
  function giftRender() {
    var pop = el('#slw-giftpop'); if (!pop) return;
    if (!GIFT.open) { pop.hidden = true; return; }
    pop.hidden = false;
    var o = GIFT.opts;
    var head = function (extra) { return '<div class="gp-h"><b>🎁 Super Chat' + (o && o.creator ? ' for ' + esc(o.creator) : '') + '</b>' + (extra || '') + '<button type="button" class="gp-x" data-gift-close>✕</button></div>'; };
    if (!o) { pop.innerHTML = head() + '<div class="gp-note">Loading the creator\'s options…</div>'; return; }
    if (!o.logged_in) { pop.innerHTML = head() + '<div class="gp-note">Sign in to send a Super Chat. <a href="/wp-login.php?redirect_to=' + encodeURIComponent(location.pathname + location.search) + '">Sign in</a></div>'; return; }
    var st = o.settings || {}, bal = Number(o.balance || 0);
    if (st.enabled === false) { pop.innerHTML = head('<span class="gp-bal">' + bal.toLocaleString() + ' LB</span>') + '<div class="gp-note">This creator has Super Chat turned off for this stream.</div>'; return; }
    var tiers = o.tiers || [], quick = o.quick || [];
    if (!GIFT.amount) GIFT.amount = quick[0] || st.min || 0;
    if (!GIFT.tier) { var firstOk = tiers.filter(function (t) { return !t.locked; })[0]; GIFT.tier = firstOk ? firstOk.slug : ''; }
    var cur = tiers.filter(function (t) { return t.slug === GIFT.tier; })[0];
    var cost = GIFT.mode === 'voice' ? (cur ? cur.loop_bucks : 0) : GIFT.amount;
    var short = Math.max(0, cost - bal);
    var tabs = '<div class="gp-tabs"><button type="button" class="gp-tab' + (GIFT.mode === 'message' ? ' on' : '') + '" data-gift-mode="message">💬 Message Superchat</button><button type="button" class="gp-tab' + (GIFT.mode === 'voice' ? ' on' : '') + '" data-gift-mode="voice">🎤 Voice Super Chat</button></div>';
    var body;
    if (GIFT.mode === 'message') {
      body = '<div class="gp-lbl">AMOUNT · this creator takes ' + Number(st.min).toLocaleString() + '–' + Number(st.max).toLocaleString() + ' LB</div>' +
        '<div class="gp-amts">' + quick.map(function (v) { return '<button type="button" class="gp-amt' + (v === GIFT.amount ? ' on' : '') + '" data-gift-amt="' + v + '">' + Number(v).toLocaleString() + '</button>'; }).join('') +
        '<input class="gp-custom" id="slw-giftamt" type="number" min="' + st.min + '" max="' + st.max + '" step="1" value="' + GIFT.amount + '" aria-label="Custom amount"></div>';
    } else {
      var voiceOff = GIFT.opts && GIFT.opts.voice_enabled === false;
      body = '<div class="gp-lbl">HOW LONG · pick a length, send, then record in the Speak tab</div><div class="gp-tiers">' + (voiceOff ? '<div class="gp-note">This creator has Voice Super Chat turned off.</div>' : (tiers.length ? tiers.map(function (t) { var lv = t.level || null; return '<button type="button" class="gp-tier' + (t.slug === GIFT.tier ? ' on' : '') + (t.locked ? ' locked' : '') + '" data-gift-tier="' + esc(t.slug) + '"' + (t.locked ? ' disabled' : '') + '><b>' + (t.seconds || '') + ' seconds</b><span>' + Number(t.loop_bucks).toLocaleString() + ' LB' + (lv ? ' · <i style="display:inline-block;width:8px;height:8px;border-radius:50%;background:' + esc(lv.color) + ';vertical-align:middle"></i> ' + esc(lv.label) : '') + '</span></button>'; }).join('') : '<div class="gp-note">No voice lengths are set up for this stream.</div>')) + '</div>';
    }
    pop.innerHTML = head('<span class="gp-bal">' + bal.toLocaleString() + ' LB</span>') + tabs + body +
      '<input class="gp-msg" id="slw-giftmsg" maxlength="' + (st.message_limit || 200) + '" placeholder="' + (GIFT.mode === 'voice' ? 'What do you want to talk about? (optional)' : 'Your message to the creator (optional, ' + (st.message_limit || 200) + ' characters)') + '" value="' + esc(el('#slw-giftmsg')?el('#slw-giftmsg').value:((el('#slw-cin') && el('#slw-cin').value) || '')) + '">' +
      '<div class="gp-row"><button type="button" class="gp-send" data-gift-send' + (!cost || short > 0 || GIFT.busy ? ' disabled' : '') + '>' + (GIFT.busy ? 'Sending…' : (cost ? (GIFT.mode === 'voice' ? '🎤 Send Voice Super Chat · ' : 'Send Super Chat · ') + Number(cost).toLocaleString() + ' LB' : 'Pick an amount')) + '</button>' +
      (short > 0 ? '<a class="gp-top" href="' + esc(o.store_url || '/wallet/') + '">' + short.toLocaleString() + ' LB short · top up</a>' : '') + '</div>' +
      (GIFT.note ? '<div class="gp-note' + (GIFT.note.indexOf('!') === 0 ? ' bad' : '') + '">' + esc(GIFT.note.replace(/^!/, '')) + '</div>' : '') +
      '<div class="gp-fine">' + (GIFT.mode === 'voice' ? 'Pick a length and send. Then tap Record in the Speak tab — when you stop, your message goes to the creator, who listens privately first. If approved it plays on the stream with your Loop Bucks shown to everyone. Declined messages are refunded.' : 'Your gift and message show in the chat and on the creator\'s stream.') + '</div>';
  }
  function giftLoad() {
    api('/sml-superchat/v1/options?room_id=' + encodeURIComponent(CHAT_ROOM)).then(function (res) { GIFT.opts = res.j || { logged_in: false, tiers: [] }; giftRender(); }).catch(function () { GIFT.opts = { logged_in: false, tiers: [] }; giftRender(); });
  }
  function giftToggle(force) {
    GIFT.open = typeof force === 'boolean' ? force : !GIFT.open;
    GIFT.note = '';
    if (GIFT.open) giftLoad();
    giftRender();
  }
  function giftSend() {
    if (GIFT.busy) return;
    var msg = (el('#slw-giftmsg') && el('#slw-giftmsg').value.trim()) || '';
    /* A VOICE pass has to be bought in the room where it gets USED: the native Speak widget (its data-room is the
       creator's handle room) and the host's Voice Queue dock both work there. CHAT_ROOM is 'stream-{id}' on any URL
       that names a stream — which is every clean URL — so a pass bought there was invisible to the Speak tab and the
       host, then expired after 6h with no refund. Text gifts stay per-stream: they only post into that chat. */
    var nativeVoiceEl = document.getElementById('sml-lw-native-voice');
    var voiceRoom = (nativeVoiceEl && nativeVoiceEl.getAttribute('data-room')) || CHAT_ROOM;
    var body = { room_id: GIFT.mode === 'voice' ? voiceRoom : CHAT_ROOM, mode: GIFT.mode, message: msg };
    if (GIFT.mode === 'voice') { if (!GIFT.tier) return; body.tier = GIFT.tier; } else { if (!GIFT.amount) return; body.amount = GIFT.amount; }
    GIFT.busy = true; GIFT.note = ''; giftRender();
    api('/sml-superchat/v1/gift', { method: 'POST', body: JSON.stringify(body) }).then(function (res) {
      GIFT.busy = false;
      if(res.ok && (!res.j || typeof res.j!=='object' || res.j.ok===false))throw Error();
      if (!res.ok) { GIFT.note = '!' + ((res.j && res.j.message) || 'The gift did not go through.'); giftRender(); return; }
      var j = res.j || {};
      if (GIFT.opts && typeof j.balance === 'number') GIFT.opts.balance = j.balance;
      if (el('#slw-cin') && el('#slw-cin').value.trim()===msg)el('#slw-cin').value='';
      chatCursor = ''; pollChat(); loadWallet();
      if (j.mode === 'voice' && j.token) {
        /* recorded voice Super Chat (owner design 2026-09-15): nothing is live. The pass is bought; the Speak tab's
           native widget records the message, the host listens privately, then plays it on the stream or declines. */
        VC.tierSlug = GIFT.tier;
        GIFT.note = 'Sent! Now tap 🎙 Record in the Speak tab. When you stop, your message goes straight to the host.';
        giftRender();
        try { document.dispatchEvent(new CustomEvent('sml-voice-refresh')); } catch (e) {}
        var speakTab = root.querySelector('.slw-tab[data-tab="1"]'); if (speakTab) speakTab.click();
        setTimeout(function () { giftToggle(false); }, 2600);
        return;
      }
      GIFT.note = 'Gift sent — thank you!'; giftRender();
      setTimeout(function () { giftToggle(false); }, 1800);
    }).catch(function () { GIFT.busy = false; GIFT.note = '!Gift unconfirmed. Check your balance before trying again.'; giftRender(); });
  }
  if (el('#slw-gift')) el('#slw-gift').onclick = function () { giftToggle(); };
  document.addEventListener('click', function (e) {
    var pop = el('#slw-giftpop'); if (!pop || pop.hidden) return;
    if (e.target.closest('[data-gift-close]')) { giftToggle(false); return; }
    var md = e.target.closest('[data-gift-mode]'); if (md) { GIFT.mode = md.getAttribute('data-gift-mode'); GIFT.note = ''; giftRender(); return; }
    var am = e.target.closest('[data-gift-amt]'); if (am) { GIFT.amount = Number(am.getAttribute('data-gift-amt')); giftRender(); return; }
    var t = e.target.closest('[data-gift-tier]'); if (t) { GIFT.tier = t.getAttribute('data-gift-tier'); giftRender(); return; }
    if (e.target.closest('[data-gift-send]')) { giftSend(); return; }
    if (!e.target.closest('#slw-giftpop') && !e.target.closest('#slw-gift')) giftToggle(false);
  });
  document.addEventListener('input', function (e) {
    if (e.target && e.target.id === 'slw-giftamt') {
      var st = (GIFT.opts && GIFT.opts.settings) || {}; var v = Math.round(Number(e.target.value) || 0);
      GIFT.amount = Math.max(0, Math.min(Number(st.max || v), v));
      var btn = el('#slw-giftpop .gp-send'); var bal = Number((GIFT.opts && GIFT.opts.balance) || 0);
      var ok = GIFT.amount >= Number(st.min || 1) && GIFT.amount <= Number(st.max || GIFT.amount) && GIFT.amount <= bal;
      if (btn) { btn.disabled = !ok || GIFT.busy; btn.textContent = GIFT.amount ? 'Send gift · ' + GIFT.amount.toLocaleString() + ' LB' : 'Pick an amount'; }
      Array.prototype.forEach.call(document.querySelectorAll('#slw-giftpop .gp-amt'), function (b) { b.classList.toggle('on', Number(b.getAttribute('data-gift-amt')) === GIFT.amount); });
    }
  });
  el('#slw-cin').addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.isComposing && !e.repeat) sendChat(); });
  /* wallet chip + gates (Speak balance, chat gate, Play gate) */
  function loadWallet() {
    api('/sml-lb/v1/gates').then(function (res) {
      var g = res.j || {};
      /* a throttled/challenged reply (429/403 from the edge) is not "signed out": keep the last known
         gate and try again shortly, instead of showing "Sign in to join live chat" to a member */
      if (!res.ok || typeof g.loggedIn === 'undefined') {
        if (!loadWallet.retry) { loadWallet.retry = setTimeout(function () { loadWallet.retry = null; loadWallet(); }, 15000); }
        return;
      }
      clearTimeout(loadWallet.retry);loadWallet.retry=null;
      gateState = { loggedIn: !!g.loggedIn, chat: g.gates && g.gates.live_comment, games: g.gates && g.gates.games };
      paintComposer();
      if (S.thread) renderThread();
      var pg = el('#slw-pgate');
      if (gateState.games) {
        if (gateState.games.open) { pg.textContent = 'ACCESS UNLOCKED · HOLD 495+ LB'; }
        else {
          pg.textContent = 'HOLD ' + gateState.games.need + '+ LB TO UNLOCK · you’re ' + gateState.games.short + ' short';
          pg.style.color = '#ffb454'; pg.style.borderColor = '#3a2c12'; pg.style.background = '#150f05';
        }
      }
      if (!gateState.loggedIn) { el('#slw-bucks').textContent = '— LB'; return; }
      /* balance AFTER the gate resolves — the /me shape can't distinguish anon from broke */
      api('/sml-lb/v1/me').then(function (res2) {
        if (res2.j && typeof res2.j.balance === 'number') {
          el('#slw-bucks').textContent = res2.j.balance.toLocaleString() + ' LB';
          if (res2.j.rank) el('#slw-prank').innerHTML = 'Rank <b>#' + res2.j.rank + '</b> by Loop Bucks';
        }
      }).catch(function () {});
    }).catch(function () {});
  }
  /* Q&A tab on sml-engage */
  function renderQA(list) {
    var pane = el('#slw-pane-2');
    var rows = (list || []).map(function (q3) {
      var votes = q3.votes != null ? q3.votes : (q3.upvotes != null ? q3.upvotes : 0);
      var text = q3.text || q3.question || q3.body || '';
      var who = q3.who || q3.author || q3.handle || '';
      var st = String(q3.state || q3.status || 'QUEUED').toUpperCase();
      return '<div class="slw-q"><div class="vote"><span class="a">▲</span><span class="n">' + esc(String(votes)) + '</span></div><div class="bd"><span class="tx">' + esc(text) + '</span><div class="mt"><span class="who">' + esc(who) + '</span><span class="st ' + st.toLowerCase().replace(/[^a-z-]/g,'') + '">' + esc(st) + '</span></div></div></div>';
    }).join('');
    if (!rows) rows = '<div class="slw-chat-empty" style="display:block">No questions yet. Ask the first — the host answers between trades.</div>';
    var region=pane.querySelector('[data-questions]');
    if(region){
      if(region._rows!==rows){region.innerHTML=rows;region._rows=rows;}
      return;
    }
    pane.innerHTML = '<div data-questions>'+rows+'</div>' +
      '<div class="slw-q-comp"><input class="cin" id="slw-qin" type="text" maxlength="300" placeholder="Ask the desk a question" autocomplete="off"><button class="slw-send" id="slw-qsend">Ask</button></div>';
    pane.querySelector('[data-questions]')._rows=rows;
    el('#slw-qsend').onclick = askQ;
    el('#slw-qin').addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.isComposing && !e.repeat) askQ(); });
  }
  var qaEpoch=0,qaPending=false,qaAgain=false;
  function askQ(){
    var input=el('#slw-qin'),btn=el('#slw-qsend'),v=input.value.trim();
    if(!v || btn.disabled)return;
    btn.disabled=true;btn.textContent='Sending…';
    return api('/sml-engage/v1/ask/'+HANDLE,{method:'POST',body:JSON.stringify({question:v,text:v,message:v})}).then(function(res){
      if(!res.ok||!res.j||res.j.ok===false)throw Error();
      if(input.value.trim()===v)input.value='';
      qaEpoch++;pollQA(true);
    }).catch(function(){flashGate('Question unconfirmed. Check the list before retrying.');})
      .finally(function(){btn.disabled=false;btn.textContent='Ask';});
  }
  function pollQA(force) {
    if(SIM || document.hidden || (S.tab!==2 && !force))return;
    if(qaPending){if(force===true)qaAgain=true;return;}
    qaPending=true;
    var seq=qaEpoch;
    return api('/sml-engage/v1/live/'+HANDLE).then(function(res){
      if(seq===qaEpoch && res.ok && Array.isArray(res.j && res.j.questions))renderQA(res.j.questions);
    }).catch(function(){}).finally(function(){
      qaPending=false;
      if(qaAgain){qaAgain=false;pollQA(true);}
    });
  }
  if (!SIM) {
    renderQA([]);
    loadWallet();
    pollChat();
    setInterval(pollChat, 3000);
    setInterval(pollQA, 15000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { chatCursor = ''; pollChat(); loadWallet(); if (typeof pollTape === 'function') { pollTape(); pollQuote(); } } });
    Array.prototype.forEach.call(root.querySelectorAll('.slw-tab'), function (b) {
      b.addEventListener('click', function () { if (+b.getAttribute('data-tab') === 2) pollQA(true); });
    });
  }

  /* ---------- Phase 4: economy — real like, tomato API, share, presence ---------- */
  /* Likes belong to ONE stream (owner 2026-09-23: viewers can like a scheduled stream before it starts and the count stays).
     The reaction engine keys long_video by a BIGINT, so a stream (or, with no stream id, the creator's room) hashes to a stable
     number that every viewer computes identically. It used to be the shared /live/ page id 3540 for every stream, and the
     count was read from a response shape the engine never returns, so it always showed 0 and forgot your like on reload. */
  function likeHash(str) { var h = 0x811c9dc5, i; for (i = 0; i < str.length; i++) { h ^= str.charCodeAt(i); h = Math.imul(h, 16777619) >>> 0; } return h >>> 0; }
  function likeTarget(kind, key) { var k = kind + ':' + String(key).toLowerCase(); return 10000000000000 + likeHash(k) * 65536 + (likeHash(k.split('').reverse().join('')) & 0xffff); }
  var LIVE_PAGE_ID = STREAM_ID ? likeTarget('stream', STREAM_ID) : likeTarget('room', HANDLE);
  var likeCount = 0;
  function paintLikes() { el('#slw-likes').textContent = likeCount.toLocaleString(); el('#slw-like').classList.toggle('on', !!S.liked); }
  function loadLikes() {
    if (SIM) return;
    api('/sml-reactions/v1/summary?content_type=long_video&ids=' + LIVE_PAGE_ID).then(function (res) {
      var items = (res.j && res.j.items) || {};
      var it = items[LIVE_PAGE_ID] || items[String(LIVE_PAGE_ID)] || (Array.isArray(items) ? items[0] : null) || {};
      var counts = it.counts || {};
      likeCount = Number(counts.like != null ? counts.like : 0) || 0;
      S.liked = it.mine === 'like';
      paintLikes();
    }).catch(function () {});
  }
  if (!SIM) {
    el('#slw-likes').textContent = '0';
    el('#slw-likers').style.display = 'none';
    el('#slw-like').onclick = function () {
      if (gateState && !gateState.loggedIn) { nudgeChatLock(); return; }   /* signed out: pull the eye to the join card */
      var was = !!S.liked;
      S.liked = !was; likeCount = Math.max(0, likeCount + (was ? -1 : 1)); paintLikes();   /* instant, then the server's truth */
      api('/sml-reactions/v1/react', { method: 'POST', body: JSON.stringify({ content_type: 'long_video', content_id: LIVE_PAGE_ID, reaction: 'like' }) })
        .then(function (res) {
          if (res.ok) loadLikes();
          else {
            S.liked = was; likeCount = Math.max(0, likeCount + (was ? 1 : -1)); paintLikes();
            if (res.status === 401) { nudgeChatLock(); flashGate('Sign in to like the stream.'); }
          }
        }).catch(function () { S.liked = was; likeCount = Math.max(0, likeCount + (was ? 1 : -1)); paintLikes(); });
    };
    loadLikes();
  }
  function flashGate(msg) {
    var row = el('#slw-gaterow');
    row.style.display = '';
    row.textContent = msg;
    setTimeout(function () { paintComposer(); }, 4000);
  }
  /* tomato: real allowances + debit through the sml-lw API (deploys with the api snippet) */
  var TOM = { price: TOM_PRICE, open: false, left: 0, ready: false };
  function loadTomato() {
    if (SIM) return;
    api('/sml-lw/v1/tomato/state?handle=' + HANDLE).then(function (res) {
      if (!res.ok || !res.j || res.j.code) { paintTomReal(); return; } /* api snippet not pasted yet */
      TOM.ready = true;
      TOM.price = res.j.price || TOM_PRICE;
      TOM.open = !!res.j.open;
      TOM.left = res.j.leftStream || 0;
      TOM.leftWeek = res.j.leftWeek;
      TOM.loggedIn = !!res.j.loggedIn;
      paintTomReal();
    }).catch(function () { paintTomReal(); });
  }
  function paintTomReal() {
    if (SIM) return;
    var b = el('#slw-tom');
    if (!TOM.ready) {
      b.classList.add('off');
      el('#slw-tom-lbl').textContent = '';
      el('#slw-tom-ct').textContent = 'soon';
      b.title = 'Tomatoes arrive with the API snippet.';
      return;
    }
    b.classList.toggle('off', !TOM.open);
    el('#slw-tom-lbl').textContent = TOM.open ? 'Toss tomato' : '';
    el('#slw-tom-ct').textContent = TOM.open ? TOM.left + '/3' : (TOM.leftWeek === 0 ? '9/9 this week' : (TOM.loggedIn ? 'none left · 3 of 3 tossed' : 'sign in'));
    b.title = TOM.open ? '' : "3 a stream, 9 a week, they don't stack";
  }
  if (!SIM) {
    el('#slw-tom').onclick = function () {
      if (!TOM.ready || !TOM.open || S.tomStage !== 'idle') return;
      S.tomStage = 'compose';
      el('#slw-tom-pop').innerHTML = '<div class="slw-tom-pop"><div class="hd"><b>🍅 TOSS A TOMATO</b><span class="wc">' + TOM.left + ' left</span></div>' +
        '<span class="rules">No sub needed · ' + TOM.left + " left this stream · 9 a week max, they don't stack</span>" +
        '<div class="price"><span class="lb">' + TOM.price.toLocaleString() + ' LB</span><span class="sp">set by the streamer<br>50% to the streamer · 50% to Loop</span></div>' +
        '<input type="text" maxlength="60" id="slw-tnote" placeholder="Pin a note to it — 60 letters max">' +
        '<div class="ft"><span class="cnt" id="slw-tcnt">0/60</span><div class="btns">' +
        '<button class="slw-tom-cancel" id="slw-tcancel">Cancel</button>' +
        '<button class="slw-tom-go" id="slw-tgo">TOSS! 🍅 · ' + TOM.price.toLocaleString() + ' LB</button></div></div></div>';
      el('#slw-tnote').oninput = function () { el('#slw-tcnt').textContent = el('#slw-tnote').value.length + '/60'; };
      /* phones: the compose is a bottom sheet (css); lift it above the creator's Voice Queue dock and the
         admin tools bar, which are pinned to the same bottom edge (the TOSS button sat under the dock header) */
      if (document.documentElement.classList.contains('sml-mobile')) {
        var sheet = el('#slw-tom-pop').firstElementChild, lift = 8;
        ['.vcd', '.slw-banner'].forEach(function (sel) { var w = document.querySelector(sel); if (!w) return; var wr = w.getBoundingClientRect(); if (wr.height > 0 && wr.top > innerHeight * 0.5) lift = Math.max(lift, Math.round(innerHeight - wr.top) + 8); });
        if (sheet) sheet.style.bottom = lift + 'px';
      }
      el('#slw-tcancel').onclick = function () { S.tomStage = 'idle'; el('#slw-tom-pop').innerHTML = ''; };
      el('#slw-tgo').onclick = function () {
        var note = el('#slw-tnote').value.slice(0, 60);
        el('#slw-tgo').disabled = true;
        api('/sml-lw/v1/tomato', { method: 'POST', body: JSON.stringify({ handle: HANDLE, note: note }) }).then(function (res) {
          el('#slw-tom-pop').innerHTML = '';
          S.tomStage = 'idle';
          if (res.ok && res.j && res.j.ok) {
            TOM.left = res.j.leftStream; TOM.open = TOM.left > 0 && res.j.leftWeek > 0;
            paintTomReal();
            S.tomNote = note;
            playTomato(note);
            el('#slw-bucks').textContent = Number(res.j.balance).toLocaleString() + ' LB';
            pollChat();
          } else {
            flashGate((res.j && res.j.message) || 'The tomato did not fly — try again.');
          }
        }).catch(function () { el('#slw-tom-pop').innerHTML = ''; S.tomStage = 'idle'; flashGate('The tomato did not fly — check your connection.'); });
      };
    };
    loadTomato();
  }
  function playTomato(note) {
    var layer = el('#slw-tom-layer');
    layer.innerHTML = '<div class="slw-tom-fly"><span>🍅</span></div>';
    setTimeout(function () {
      layer.innerHTML = '<div class="slw-tom-splat"><div class="blob"><div class="b1"></div><div class="d1"></div><div class="d2"></div><span class="tm">🍅</span></div></div>' + tomCard();
      setTimeout(function () { var sp = layer.querySelector('.slw-tom-splat'); if (sp) sp.remove(); }, 1500);
      setTimeout(function () { layer.innerHTML = ''; S.tomNote = ''; }, 15000);
    }, 1150);
  }
  /* share: web-share / copy-link, morph animation preserved */
  if (!SIM) {
    el('#slw-share').onclick = function () {
      var url = canonicalWatchUrl();
      var heading = root.querySelector('.slw-titleblk h1');
      var title = heading && heading.textContent.trim() ? heading.textContent.trim() : 'Live on Stock Market Loop';
      var after = function () { S.shared = true; S.shareAnim = 0; paintShare(); el('#slw-share').querySelector('.slw-facepile') && (el('#slw-share').querySelector('.slw-facepile').style.display = 'none'); };
      if (navigator.share) navigator.share({ title: title, url: url }).then(after).catch(function () {});
      else if (navigator.clipboard) navigator.clipboard.writeText(url).then(function () { after(); flashGate('Stream link copied — paste it anywhere.'); });
    };
  }
  /* presence: heartbeat while watching; real viewer count.
     Each heartbeat also names the stream and says where this viewer came from (referrer host, campaign tag, the site
     surface they clicked from). The server keeps only the first one per viewer and turns it into the creator's
     "where views come from" (sml-live-insights); nothing personal is sent. */
  function surfaceOf(path) {
    if (path === '/' || path === '') return 'home';
    if (/^\/channel\//.test(path)) return 'channel';
    if (/^\/live(\/|$)/.test(path)) return 'live_hub';
    if (/^\/groups?\//.test(path)) return 'group';
    if (/^\/watch\//.test(path)) return 'video';
    if (/^\/q\//.test(path)) return 'qa';
    if (/^\/(tradingfloor|stock-chart)/.test(path)) return 'terminal';
    if (/^\/(stocks|options)\//.test(path)) return 'ticker';
    if (/^\/(n|letters)\//.test(path)) return 'letters';
    if (/^\/search/.test(path)) return 'search';
    return 'other';
  }
  function watchCtx() {
    var store = 'slw_ctx_' + (STREAM_ID || HANDLE), ctx = {};
    try { var saved = JSON.parse(sessionStorage.getItem(store) || 'null'); if (saved && typeof saved === 'object') return saved; } catch (e) { /* no storage */ }
    try {
      var q = new URLSearchParams(location.search);
      if (document.referrer) {
        var ru = new URL(document.referrer), rh = ru.hostname.replace(/^www\./, '');
        ctx.ref = rh;
        if (rh === location.hostname.replace(/^www\./, '')) ctx.surf = surfaceOf(ru.pathname);
      }
      ctx.utm = String(q.get('utm_source') || q.get('src') || q.get('ref') || '').toLowerCase().replace(/[^a-z0-9_-]/g, '').slice(0, 24);
      try { sessionStorage.setItem(store, JSON.stringify(ctx)); } catch (e) { /* ignore */ }
    } catch (e) { /* malformed referrer */ }
    return ctx;
  }
  var presencePending=null;
  function beat() {
    if(SIM || document.hidden || navigator.onLine===false || Date.now()<liveReadBlockedUntil)return;
    if(presencePending)return presencePending;
    function show(res){
      var n=res.ok && res.j && res.j.count;
      if(!Number.isInteger(n)||n<0)return false;
      el('#slw-viewers').textContent=n.toLocaleString();return true;
    }
    presencePending=api('/sml-lw/v1/presence',{method:'POST',body:JSON.stringify({handle:HANDLE,stream:STREAM_ID,ctx:watchCtx()})}).then(function(res){
      if(show(res)||!res.ok||document.hidden)return;
      return api('/sml-lw/v1/presence?handle='+HANDLE+(STREAM_ID?'&stream='+encodeURIComponent(STREAM_ID):'')).then(show);
    }).catch(function(){}).finally(function(){presencePending=null;});
    return presencePending;
  }
  if (!SIM) {
    beat();
    setInterval(beat,20000);
    window.addEventListener('pageshow',function(event){if(event.persisted)beat();});
    /* closing the page counts the viewer out at once (keepalive lets the request finish while the page unloads) */
    window.addEventListener('pagehide', function () {
      try {
        var h = { 'Content-Type': 'application/json' }; if (NONCE) h['X-WP-Nonce'] = NONCE;
        fetch('/wp-json/sml-lw/v1/presence', { method: 'POST', credentials: 'same-origin', keepalive: true, headers: h, body: JSON.stringify({ handle: HANDLE, stream: STREAM_ID, leave: 1 }) });
      } catch (e) { /* best effort */ }
    });
  }

  /* ---------- Phase 5: Speak tab on the real voice engine (sml-voice) ---------- */
  var VC = { elig: null, tierSlug: 'silver', busy: false, micStream: null, micRaf: 0 };
  function vErr(msg) {
    var b = el('#slw-vidle');
    var e2 = b.querySelector('.slw-verr');
    if (!e2) { e2 = document.createElement('div'); e2.className = 'slw-verr'; b.insertBefore(e2, b.firstChild); }
    e2.textContent = msg;
    setTimeout(function () { if (e2.parentNode) e2.parentNode.removeChild(e2); }, 6000);
  }
  function vForm(bodyObj, path) {
    var body = Object.keys(bodyObj).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(bodyObj[k]); }).join('&');
    return timedFetch('/wp-json' + path, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-WP-Nonce': NONCE }, body: body },20000)
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, status: r.status, j: j }; }, function () { return { ok: false, status: r.status, j: null }; }); });
  }
  function renderSpeakReal() {
    var e2 = VC.elig;
    if (!e2) return;
    /* tier rows from the live engine */
    var wrap = el('#slw-tiers');
    wrap.innerHTML = (e2.tiers || []).map(function (t) {
      var locked = !t.loop_bucks; /* sponsor tier: cash-priced, invite only */
      var on = t.slug === VC.tierSlug;
      var note = (t.priority ? 'Priority ' + t.priority : 'Standard queue') + (t.members_only ? ' · members only' : '');
      var cost = locked ? ('$' + Math.round((t.amount_cents || 0) / 100) + ' · invite only') : t.loop_bucks.toLocaleString() + ' LB';
      return '<div class="slw-tier' + (on ? ' on' : '') + (locked ? ' locked' : '') + '" data-slug="' + t.slug + '"><div class="l"><span class="dot"></span>' +
        '<div style="display:flex;flex-direction:column;gap:4px"><span class="nm">' + esc(t.label) + '</span><span class="nt">' + esc(note) + '</span></div></div>' +
        '<div class="r"><span class="pr">' + cost + '</span><span class="sc">' + t.seconds + 's on air</span></div></div>';
    }).join('');
    Array.prototype.forEach.call(wrap.children, function (n) {
      n.onclick = function () {
        var slug = n.getAttribute('data-slug');
        var t = (e2.tiers || []).filter(function (x) { return x.slug === slug; })[0];
        if (!t || !t.loop_bucks) return;
        VC.tierSlug = slug;
        renderSpeakReal();
      };
    });
    var t = (e2.tiers || []).filter(function (x) { return x.slug === VC.tierSlug; })[0];
    if (t) el('#slw-vreq').textContent = 'Request to speak · ' + t.loop_bucks.toLocaleString() + ' LB';
    /* stage */
    var idle = el('#slw-vidle'), qv = el('#slw-vqueue');
    if (e2.banned) { stopMic();idle.style.display = ''; qv.classList.remove('show'); vErr('You are blocked from the voice line' + (e2.ban_reason ? ': ' + e2.ban_reason : '.')); return; }
    if (e2.queue_position > 0) {
      idle.style.display = 'none';
      qv.classList.add('show');
      el('#slw-qpos').textContent = '#' + e2.queue_position;
      var tt = (e2.tiers || []).filter(function (x) { return x.slug === VC.tierSlug; })[0];
      el('#slw-qtier').textContent = (tt ? tt.label : 'Voice') + ' pass' + (tt ? ' · ' + tt.seconds + 's' : '');
      var key=String(e2.queue_id || VC.queueId || '');
      if(VC.micKey!==key){stopMic();VC.micKey=key;}
      var toggle=el('#slw-mic-toggle');
      if(!toggle){
        toggle=document.createElement('button');toggle.id='slw-mic-toggle';toggle.type='button';
        toggle.className='slw-gcta';qv.appendChild(toggle);
        toggle.onclick=function(){if(VC.micPending||VC.micStream)stopMic();else startMic();};
      }
      micLabel();
    } else {
      idle.style.display = '';
      qv.classList.remove('show');
      stopMic();
    }
  }
  function loadElig() {
    if(SIM || document.hidden)return;
    var seq=loadElig.seq=(loadElig.seq||0)+1;
    return api('/sml-voice/v1/eligibility?room_id='+CHAT_ROOM).then(function(res){
      if(seq!==loadElig.seq || !res.ok)return;
      if (res.j && typeof res.j.logged_in !== 'undefined') { VC.elig = res.j; renderSpeakReal(); }
    }).catch(function () {});
  }
  function buyAndRequest() {
    if (VC.busy || !VC.elig) return;
    if (!VC.elig.logged_in) { vErr('Sign in to request the mic.'); return; }
    VC.busy = true;
    el('#slw-vreq').disabled = true;
    var finish = function (msg) {
      VC.busy = false;
      el('#slw-vreq').disabled = false;
      if (msg) vErr(msg);
      loadElig();
    };
    /* reuse an unused pass when one exists, else buy the tier pass */
    var tok = (VC.elig.tokens || []).filter(function (x) { return (x.tier || x.slug) === VC.tierSlug && !x.used; })[0];
    var reqWith = function (token) {
      vForm({ room_id: CHAT_ROOM, token: token || '', pass: token || '' }, '/sml-voice/v1/request').then(function (res) {
        if(res.ok && res.j && res.j.queue_id){VC.queueId=res.j.queue_id;finish();}
        else finish((res.j && res.j.message) || 'The request did not go through.');
      }).catch(function () { finish('The request did not go through — check your connection.'); });
    };
    if (tok && (tok.token || tok.key || tok.id)) { reqWith(tok.token || tok.key || tok.id); return; }
    vForm({ room_id: CHAT_ROOM, tier: VC.tierSlug }, '/sml-voice/v1/superchat').then(function (res) {
      if (!res.ok) { finish((res.j && res.j.message) || 'Could not buy the pass.'); return; }
      var j = res.j || {};
      var token = j.token || j.pass || (j.pass_id != null ? j.pass_id : '') || (j.id != null ? j.id : '');
      loadWallet();
      if(!token){finish('Pass unconfirmed. Check your passes and balance before trying again.');return;}
      reqWith(token);
    }).catch(function () { finish('Pass unconfirmed. Check your passes and balance before trying again.'); });
  }
  function cancelVoice() {
    stopMic();
    vForm({ room_id: CHAT_ROOM, queue_id: (VC.elig && VC.elig.queue_id) || '' }, '/sml-voice/v1/cancel').then(function (res) { if(!res.ok)vErr('Check queue status. Cancellation unconfirmed.'); loadElig(); loadWallet(); }).catch(function(){vErr('Cancellation unconfirmed. Microphone off.');});
  }
  /* real mic meter + readiness */
  var micEpoch=0;
  function micLabel(){
    var btn=el('#slw-mic-toggle');
    if(btn)btn.textContent=VC.micPending?'Cancel microphone':VC.micStream?'Turn mic off':'Enable microphone';
  }
  window.addEventListener('pagehide',stopMic);
  document.addEventListener('visibilitychange',function(){if(document.hidden)stopMic();});
  function startMic() {
    if (VC.micPending || VC.micStream || document.hidden)return;
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia)return vErr('Microphone unavailable.');
    var epoch=++micEpoch;
    VC.micPending=true;micLabel();
    navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } }).then(function (stream) {
      if(epoch!==micEpoch){stream.getTracks().forEach(function(track){track.stop();});return;}
      VC.micPending=false;VC.micStream=stream;micLabel();
      stream.getTracks().forEach(function(track){track.onended=function(){if(epoch===micEpoch)stopMic();};});
      /* the server keys mic-ready by queue row; without queue_id the host never saw "mic ready" (fixed 2026-09-15) */
      var qid = (VC.elig && VC.elig.queue_id) || VC.queueId || 0;
      VC.micQid=qid;
      if (qid) vForm({ room_id: CHAT_ROOM, queue_id: qid, ready: 1 }, '/sml-voice/v1/mic-ready').then(function(res){if(!res.ok)throw Error();}).catch(function(){if(epoch===micEpoch){stopMic();vErr('Could not confirm mic readiness. Try again.');}});
      var ctx = new (window.AudioContext || window.webkitAudioContext)();
      VC.micCtx=ctx;
      var src = ctx.createMediaStreamSource(stream);
      var an = ctx.createAnalyser();
      an.fftSize = 64;
      src.connect(an);
      var data = new Uint8Array(an.frequencyBinCount);
      var bars = root.querySelectorAll('#slw-micbars i');
      var tick2 = function () {
        if (!VC.micStream) return;
        an.getByteFrequencyData(data);
        for (var i = 0; i < bars.length; i++) {
          var v = data[Math.floor(i * data.length / bars.length)] / 255;
          bars[i].style.height = (4 + v * 18).toFixed(1) + 'px';
        }
        VC.micRaf = requestAnimationFrame(tick2);
      };
      tick2();
    }).catch(function () {
      if(epoch!==micEpoch)return;stopMic();
      vErr('Your mic is blocked. Allow the microphone in your browser, then request again.');
    });
  }
  function stopMic() {
    micEpoch++;VC.micPending=false;
    var lastId=VC.micQid;VC.micQid=0;
    if(VC.micCtx){VC.micCtx.close().catch(function(){});VC.micCtx=null;}
    setTimeout(micLabel,0);
    if (VC.micRaf) cancelAnimationFrame(VC.micRaf);
    VC.micRaf = 0;
    if (VC.micStream) { VC.micStream.getTracks().forEach(function (t) { t.stop(); }); VC.micStream = null; }
    if(lastId)vForm({room_id:CHAT_ROOM,queue_id:lastId,ready:0},'/sml-voice/v1/mic-ready').catch(function(){});
  }
  /* "now playing" strip — every viewer sees whose Voice Super Chat is on the stream, the amount and its level
     (owner design 2026-09-15: the Loop Bucks sent show on screen for the entire stream) */
  function pollVoiceQueue() {
    if(SIM || document.hidden || pollVoiceQueue.pending)return;
    pollVoiceQueue.pending=true;
    var nativeRoom=document.getElementById('sml-lw-native-voice');
    var voiceRoom=(nativeRoom && nativeRoom.getAttribute('data-room'))||CHAT_ROOM;
    return api('/sml-voice/v1/now-playing?room_id=' + encodeURIComponent(voiceRoom)).then(function (res) {
      if(!res.ok || !res.j)return;
      var p=res.j.playing;
      clearTimeout(pollVoiceQueue.fast);
      var w = el('#slw-wait'); if (!w) return;
      if (p && p.until && p.until * 1000 > Date.now()) {
        var who = String(p.who || p.name || 'a viewer');
        var lv = p.level || {};
        w.querySelector('.tx').innerHTML = '<b>🔊 VOICE SUPER CHAT</b> · <b>' + esc(who) + '</b> · ' + Number(p.loop_bucks || 0).toLocaleString() + ' LB' + (lv.label ? ' · <span style="font-weight:800">' + esc(String(lv.label).toUpperCase()) + '</span>' : '') + (p.message ? ' — “' + esc(p.message) + '”' : '');
        w.querySelector('.av').textContent = who.replace(/^@/, '').slice(0, 2).toUpperCase();
        if (lv.color) { w.style.borderColor = lv.color; w.style.boxShadow = '0 0 0 1px ' + lv.color + ' inset, 0 10px 30px -10px ' + lv.color; w.querySelector('.av').style.background = lv.color; }
        w.classList.add('show');
        pollVoiceQueue.fast=setTimeout(function(){w.classList.remove('show');},Math.max(0,p.until*1000-Date.now()));
      } else {
        w.classList.remove('show');
        w.style.borderColor = ''; w.style.boxShadow = ''; w.querySelector('.av').style.background = '';
      }
    }).catch(function () {}).finally(function(){pollVoiceQueue.pending=false;});
  }
  if (!SIM && !NATIVE_VOICE) {
    el('#slw-vreq').onclick = buyAndRequest;
    el('#slw-vleave').onclick = function () { cancelVoice(); };
    loadElig();
    /* 2026-09-13: the page idled at ~3 requests/s and WordPress.com's edge answered with 429 then a 403
       bot challenge, which also blocked the games desk. Eligibility rarely changes; the queue can wait 12s. */
    setInterval(loadElig, 30000);
  }
  /* the now-playing strip is for every viewer, native voice widget or not (it used to live inside the
     non-native branch above, so the real page never polled it) */
  if (!SIM) {
    setInterval(pollVoiceQueue, 8000);
    pollVoiceQueue();
  }

  /* ---------- Phase 6: Play tab on the real games service (sml-games) ---------- */
  var G = { mode: 'lobby', tableId: 0, version: -1, game: '', practice: false, catalogue: [], pollT: 0 };
  var GLYPHS = { tictactoe: ['✕◯', '#00ff88'], connect4: ['●●', '#00ccff'], checkers: ['◉', '#ff7a45'], chess: ['♞', '#c7d6e3'], spades: ['♠', '#7d8cff'], blackjack: ['♣', '#ffb454'] };
  function sendArena(glyph, text, eid) {
    /* one deterministic poster per event id keeps the room single-voiced */
    if (!gateState || !gateState.loggedIn) return;
    api('/sml-live-chat/v1/room/' + CHAT_ROOM + '/messages', { method: 'POST', body: JSON.stringify({ message: glyph + ' ' + text }) }).then(function () { pollChat(); }).catch(function () {});
  }
  function renderLobbyReal(j) {
    G.catalogue = j.catalogue || [];
    var scoresYou = {};
    (j.scores || []).forEach(function (s2) { if (s2 && s2.game) scoresYou[s2.game] = s2; });
    el('#slw-glob').innerHTML =
      '<div class="slw-gtiles">' + G.catalogue.map(function (g) {
        var gl = GLYPHS[g.key] || ['▦', '#8fa3b5'];
        var rec = scoresYou[g.key];
        var recTx = rec ? ((rec.wins || 0) + 'W · ' + (rec.losses || 0) + 'L') : 'no matches yet';
        return '<div class="slw-gtile"><div class="top"><span class="slw-gbadge" style="color:' + gl[1] + ';background:' + (GACC[gl[1]] || '#0b1119') + ';text-shadow:0 0 8px ' + gl[1] + '66">' + gl[0] + '</span><span class="lv">' + g.seats + ' seats</span></div>' +
          '<span class="nm">' + esc(g.label) + '</span><span class="mt">' + esc(g.blurb || '') + '</span><span class="rec">' + recTx + '</span>' +
          '<button class="slw-gcta' + (g.key === 'tictactoe' ? ' primary' : '') + '" data-gkey="' + g.key + '">' + (g.key === 'tictactoe' ? 'Quick play' : 'Open a table') + '</button></div>';
      }).join('') + '</div>' +
      '<div class="slw-gopen"><div class="hd"><b>OPEN TABLES</b><span style="font:500 9px/1 \'IBM Plex Mono\',monospace;color:#5d7085">' + (j.tables || []).length + ' open</span></div>' +
      ((j.tables || []).filter(function (t) { return t.status === 'waiting'; }).map(function (t) {
        var gl = GLYPHS[t.game] || ['▦', '#8fa3b5'];
        var host = Object.values(t.players || {}).map(function (p) { return p && (p.handle || p.name); }).filter(Boolean)[0] || 'open seat';
        return '<div class="slw-gtable"><div class="l"><span class="bg" style="color:' + gl[1] + ';background:' + (GACC[gl[1]] || '#0b1119') + '">' + gl[0] + '</span><div class="bd"><span class="nm">' + esc(t.label || t.game) + ' · ' + (t.players || []).length + '/' + (t.seatCount || 2) + ' seats</span><span class="hs">@' + esc(String(host).replace(/^@/, '')) + '</span></div></div><button class="slw-gjoin" data-join="' + t.id + '">Join</button></div>';
      }).join('') || '<div class="slw-chat-empty" style="display:block">No open tables — start one and the room sees it.</div>') + '</div>';
    Array.prototype.forEach.call(el('#slw-glob').querySelectorAll('.slw-gcta'), function (b) {
      b.onclick = function () { startServerGame(b.getAttribute('data-gkey')); };
    });
    Array.prototype.forEach.call(el('#slw-glob').querySelectorAll('.slw-gjoin'), function (b) {
      b.onclick = function () { joinTable(+b.getAttribute('data-join')); };
    });
  }
  function loadLobby() {
    if (SIM || document.hidden || S.tab !== 4 || G.mode !== 'lobby') return;
    api('/sml-games/v1/lobby').then(function (res) { if (res.j && res.j.catalogue) renderLobbyReal(res.j); }).catch(function () {});
  }
  function gShow(view) {
    /* fold the creator's floating Voice Queue dock the first time a table's match view paints —
       every board (incl. the original chess painter) passes through here; the creator may re-open it */
    if (view === 'match' && G.tableId && G.dockFoldedFor !== G.tableId) {
      G.dockFoldedFor = G.tableId;
      try { var vcd = document.querySelector('.vcd'); if (vcd && !vcd.classList.contains('vc-collapsed')) { vcd.classList.add('vc-collapsed'); } } catch (e) {}
    }
    el('#slw-glob').style.display = view === 'lobby' ? '' : 'none';
    el('#slw-gwait').classList.toggle('show', view === 'wait');
    el('#slw-gmatch').classList.toggle('show', view === 'match');
    G.mode = view;
  }
  function startServerGame(key) {
    vFormG('/sml-games/v1/matchmake', { game: key }).then(function (res) {
      if (!res.ok) { gErr((res.j && res.j.message) || 'Could not open a table.'); return; }
      var t = (res.j && (res.j.table || res.j)) || {};
      if (t.id) { adoptTable(t); }
      else { api('/sml-games/v1/lobby').then(function (r2) {
        var mine = ((r2.j && r2.j.tables) || []).filter(function (x) { return x.yourSeat != null && x.yourSeat !== false; })[0];
        if (mine) adoptTable(mine); else gErr('The table did not open — try again.');
      }); }
    }).catch(function () { gErr('Could not reach the games desk.'); });
  }
  function joinTable(id) {
    vFormG('/sml-games/v1/tables/' + id + '/join', {}).then(function (res) {
      if (!res.ok) { gErr((res.j && res.j.message) || 'Could not join that table.'); return; }
      var joined=res.j && (res.j.table || res.j);
      if(!joined || String(joined.id)!==String(id))return gErr('Join unconfirmed. Check the table.');
      adoptTable(joined);
    }).catch(function(){gErr('Join unconfirmed. Check the table.');});
  }
  var gameWrites=new Set();
  function vFormG(path, bodyObj) {
    var key=/\/(matchmake|join)$/.test(path)?'seat':path;
    if(gameWrites.has(key))return Promise.resolve({ok:false,status:409,j:{message:'Action in progress.'}});
    gameWrites.add(key);
    var body = Object.keys(bodyObj).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(bodyObj[k]); }).join('&');
    return timedFetch('/wp-json' + path, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-WP-Nonce': NONCE }, body: body },20000)
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, status: r.status, j: j }; }, function () { return { ok: false, status: r.status, j: null }; }); }).finally(function(){gameWrites.delete(key);});
  }
  function gErr(msg) { el('#slw-glive').textContent = msg; flashGate(msg); }
  var tableEpoch=0,tablePending=null,tableNext=0,tableMisses=0;
  function resetTableRead(){if(GP)GP.moveBusy=false;tableEpoch++;tablePending=null;tableNext=0;tableMisses=0;}
  function adoptTable(t) {
    resetTableRead();
    chessSel = -1;
    G.tableId = t.id; G.game = t.game || G.game; G.version = -1; G.practice = false;
    clearInterval(G.pollT);
    G.pollT = setInterval(pollTable, 1500);
    paintTable(t);
    if(t.version!=null)G.version=t.version;
    pollTable();
  }
  var leaving=false;
  function leaveTable() {
    if(leaving)return;
    var id=G.tableId,epoch=tableEpoch,t=GP.lastT;
    if(id && !G.practice && t && t.status==='playing' && t.yourSeat && !window.confirm('Leaving now forfeits this game. Leave the table?'))return;
    function close(){
      gpStopWait();GP.lastT=null;
      resetTableRead();clearInterval(G.pollT);
      G.tableId=0;G.practice=false;gShow('lobby');loadLobby();
    }
    if(!id||G.practice||t && t.status==='finished'){close();return;}
    leaving=true;
    return vFormG('/sml-games/v1/tables/'+id+'/leave',{}).then(function(r){
      if(epoch!==tableEpoch)return;
      if(!r.ok || !r.j || r.j.ok!==true)throw Error();
      close();
    }).catch(function(){if(epoch===tableEpoch)gErr('Leave unconfirmed. Checking the table.');})
      .finally(function(){leaving=false;});
  }
  function pollTable() {
    if(!G.tableId || G.practice || document.hidden || tablePending || Date.now()<tableNext)return;
    var id=G.tableId,epoch=tableEpoch;
    tablePending=api('/sml-games/v1/tables/'+id+'?since='+G.version).then(function(res){
      if(epoch!==tableEpoch || G.tableId!==id)return;
      if(res.ok && res.j && res.j.unchanged && Number(res.j.version)===Number(G.version)){
        if(tableMisses)el('#slw-glive').textContent='Table connected';
        tableMisses=0;tableNext=0;return;
      }
      var t=res.j && (res.j.table||res.j);
      if(!res.ok || !t || String(t.id)!==String(id) || t.version==null || !Number.isInteger(Number(t.version)))throw Error('Table delayed');
      if(tableMisses)el('#slw-glive').textContent='Table connected';
      tableMisses=0;tableNext=0;
      if(Number(t.version)<=Number(G.version))return;
      paintTable(t); G.version=t.version;
    }).catch(function(){
      if(epoch!==tableEpoch)return;
      tableNext=Date.now()+Math.min(30000,1500*Math.pow(2,++tableMisses));
      el('#slw-glive').textContent='Table update delayed. Retrying without leaving.';
    }).finally(function(){if(epoch===tableEpoch)tablePending=null;});
    return tablePending;
  }
  function paintTable(t) {
    var st = t.status || 'waiting';
    if (st === 'waiting') {
      gShow('wait');
      el('#slw-gwname').textContent = (t.label || t.game || 'Table') + ' table created';
      var gl = GLYPHS[t.game] || ['▦', '#8fa3b5'];
      var bg = el('#slw-gwbadge');
      bg.textContent = gl[0]; bg.style.color = gl[1]; bg.style.background = GACC[gl[1]] || '#0b1119';
      var codeEl = el('#slw-gwait').querySelector('.code b');
      if (codeEl && t.joinCode) codeEl.textContent = t.joinCode;
      if (t.canStart) {
        var wrap = el('#slw-gwait');
        if (!wrap.querySelector('.slw-gstart')) {
          var sb = document.createElement('button');
          sb.className = 'slw-rematch slw-gstart';
          sb.textContent = 'Start the match';
          sb.onclick = function () { vFormG('/sml-games/v1/tables/' + G.tableId + '/start', {}).then(pollTable); };
          wrap.insertBefore(sb, wrap.querySelector('#slw-gwback'));
        }
      }
      return;
    }
    if (t.game === 'tictactoe') { resetMatchChrome(); gShow('match'); paintServerTTT(t); return; }
    if (t.game === 'chess') { resetMatchChrome(); paintServerChess(t); return; }
    /* remaining boards land next update — the table itself is live */
    gShow('wait');
    el('#slw-gwname').textContent = (t.label || t.game) + ' — match running';
    el('#slw-gwait').querySelector('.n').textContent = 'The board UI for this game lands in the next update. The table is live on the server.';
  }

  /* Restore the shared #slw-gmatch chrome to its Tic-Tac-Toe defaults before
     each match is painted — chess mutates the title, chips, #slw-ttt and adds
     #slw-chess, so a chess→TTT switch would otherwise leave the 3×3 board
     hidden behind a stale chess board. Each painter then sets only its own. */
  function resetMatchChrome() {
    var ttt = el('#slw-ttt'); if (ttt) ttt.style.display = '';
    var ch = el('#slw-chess'); if (ch) ch.style.display = 'none';
    ['#slw-c4', '#slw-ck', '#slw-sp', '#slw-bj'].forEach(function (id) { var b = el(id); if (b) b.style.display = 'none'; });
    var gm = el('#slw-gmatch');
    var title = gm && gm.querySelector('.slw-gmatch-h .l b'); if (title) title.textContent = 'Tic-Tac-Toe';
    var ym = el('#slw-chipyou') && el('#slw-chipyou').querySelector('.m'); if (ym) ym.textContent = '✕';
    var om = el('#slw-chipopp') && el('#slw-chipopp').querySelector('.m'); if (om) om.textContent = '◯';
    var clk = el('#slw-tclk'); if (clk) clk.style.display = '';
  }

  /* ---------- Chess board (server owns all legality; this is a thin, correct UI) ---------- */
  var CHESS_GLYPH = { K: '♚', Q: '♛', R: '♜', B: '♝', N: '♞', P: '♟' };
  var chessSel = -1;          // selected from-square (0..63, a8=0), -1 = none
  function chessBoardArr(t) {
    var raw = t.state && t.state.board;
    if (typeof raw === 'string') { try { raw = JSON.parse(raw); } catch (e) { raw = null; } }
    return Array.isArray(raw) ? raw : [];
  }
  function chessMyColor(t) { return (t.yourSeat === 2 || t.yourSeat === '2') ? 'b' : 'w'; } // seat 1 = white
  function chessPlaying(t) { return (t.yourSeat === 1 || t.yourSeat === 2 || t.yourSeat === '1' || t.yourSeat === '2') && !t.spectating; }
  function chessDone(t) {
    if(gpDone(t))return true;
    var r = t.state && t.state.result;
    if (r != null && r !== '') return true;
    return t.winner != null && t.winner !== 0 && t.winner !== '' && t.winner !== '0';
  }
  function renderChess(cb, t) {
    var board = chessBoardArr(t);
    var flip = chessMyColor(t) === 'b';            // my back rank at the bottom
    var last = (t.state && t.state.last) || [];
    var canPlay = chessPlaying(t) && t.yourTurn && !chessDone(t);
    var frag = document.createDocumentFragment();
    for (var r = 0; r < 8; r++) {
      for (var f = 0; f < 8; f++) {
        var idx = flip ? ((7 - r) * 8 + (7 - f)) : (r * 8 + f); // display cell -> board index
        var piece = board[idx] || '';
        var light = ((r + f) % 2 === 0);            // a8 (top-left, unflipped) is light
        var sq = document.createElement('button');
        sq.type = 'button';
        sq.className = 'slw-sq ' + (light ? 'lt' : 'dk') + (idx === chessSel ? ' sel' : '') + (last.indexOf(idx) > -1 ? ' last' : '');
        sq.setAttribute('data-sq', idx);
        if (piece) { sq.innerHTML = '<span class="pc ' + (piece.charAt(0) === 'w' ? 'wp' : 'bp') + '">' + (CHESS_GLYPH[piece.charAt(1)] || '') + '</span>'; }
        if (!canPlay) sq.disabled = true;
        (function (i) { sq.onclick = function () { chessClick(t, i); }; })(idx);
        frag.appendChild(sq);
      }
    }
    cb.innerHTML = '';
    cb.appendChild(frag);
  }
  function chessClick(t, idx) {
    if (!chessPlaying(t) || !t.yourTurn || chessDone(t)) return;
    var board = chessBoardArr(t);
    var mc = chessMyColor(t);
    var piece = board[idx] || '';
    if (chessSel === -1) {                          // pick up one of my pieces
      if (piece && piece.charAt(0) === mc) { chessSel = idx; renderChess(el('#slw-chess'), t); }
      return;
    }
    if (idx === chessSel) { chessSel = -1; renderChess(el('#slw-chess'), t); return; }   // tap again = drop
    if (piece && piece.charAt(0) === mc) { chessSel = idx; renderChess(el('#slw-chess'), t); return; } // reselect
    var from = chessSel, moving = board[from] || '';
    chessSel = -1;
    var toRank = 8 - ((idx / 8) | 0);
    if (moving.charAt(1) === 'P' && ((mc === 'w' && toRank === 8) || (mc === 'b' && toRank === 1))) {
      promptPromotion(t, from, idx);               // pawn reaching the last rank
    } else {
      submitChessMove(t, from, idx, null);
    }
  }
  function promptPromotion(t, from, to) {
    var cb = el('#slw-chess'); if (!cb) return;
    var mc = chessMyColor(t);
    var old = cb.querySelector('.slw-promo'); if (old) old.remove();
    var pk = document.createElement('div'); pk.className = 'slw-promo';
    ['q', 'r', 'b', 'n'].forEach(function (pp) {
      var b = document.createElement('button'); b.type = 'button';
      b.innerHTML = '<span class="pc ' + (mc === 'w' ? 'wp' : 'bp') + '">' + CHESS_GLYPH[pp.toUpperCase()] + '</span>';
      b.onclick = function () { pk.remove(); submitChessMove(t, from, to, pp); };
      pk.appendChild(b);
    });
    cb.appendChild(pk);
  }
  // The server owns legality; the client only names the move. The engine reads
  // move.from / move.to as INTEGER indices into state.board (0 = a8 … 63 = h1)
  // plus an optional move.promo (Q/R/B/N) — the very indices chessClick already
  // holds, since it reads the same board the server sent (no square-name
  // round-trip, no a8-vs-a1 ambiguity). vFormG posts x-www-form-urlencoded, so
  // the nested object goes as bracketed keys (move[from]=…) that the server
  // rebuilds into the `move` array.
  function submitChessMove(t, from, to, promote) {
    var body = { 'move[from]': from, 'move[to]': to };
    if (promote) body['move[promo]'] = promote;
    if(GP.lastT===t && t.yourTurn && !chessDone(t))gpMove(body);
  }
  function paintServerChess(t) {
    gShow('match');
    var gm = el('#slw-gmatch');
    var title = gm.querySelector('.slw-gmatch-h .l b'); if (title) title.textContent = 'Chess';
    el('#slw-tclk').style.display = 'none';
    var ttt = el('#slw-ttt'); if (ttt) ttt.style.display = 'none';   // hide the TTT grid
    var mc = chessMyColor(t);
    var youM = el('#slw-chipyou').querySelector('.m'); if (youM) youM.textContent = mc === 'w' ? '♔' : '♚';
    var oppM = el('#slw-chipopp').querySelector('.m'); if (oppM) oppM.textContent = mc === 'w' ? '♚' : '♔';
    var plist = t.players ? (Array.isArray(t.players) ? t.players : Object.keys(t.players).map(function (k) { return t.players[k]; })) : [];
    var me = (VC.elig && VC.elig.handle) || '';
    var opp = plist.filter(Boolean).map(function (p) { return p.handle || p.name; }).filter(function (h) { return h && h !== me; });
    el('#slw-chipopp').querySelector('.n').textContent = '@' + String(opp[opp.length - 1] || 'opponent').replace(/^@/, '');
    var wrap = gm.querySelector('.slw-ttt-wrap');
    var cb = el('#slw-chess');
    if (!cb) { cb = document.createElement('div'); cb.id = 'slw-chess'; cb.className = 'slw-chess'; wrap.insertBefore(cb, el('#slw-tstat')); }
    cb.style.display = '';
    renderChess(cb, t);
    var done = chessDone(t), stat = el('#slw-tstat');
    el('#slw-tbtns').classList.toggle('show', done);
    el('#slw-chipyou').classList.toggle('on', !!t.yourTurn && !done);
    el('#slw-chipopp').classList.toggle('on', !t.yourTurn && !done);
    if (done) {
      // Winner is a SEAT number (1/2), 0/''/null/'draw' = no winner = a draw
      // (covers repetition/fifty-move/insufficient/stalemate/agreement, whose
      // result strings share no common word). Coerce types — yourSeat/winner
      // can arrive as strings, as the rest of this block already assumes.
      var w = t.winner;
      var hasWinner = w != null && w !== 0 && w !== '0' && w !== '' && w !== 'draw';
      var meWon = w === 'you' || (hasWinner && String(w) === String(t.yourSeat));
      var draw = !hasWinner;
      var result = String((t.state && t.state.result) || '');
      var pretty = result.replace(/[_-]+/g, ' ');
      stat.textContent = draw ? ('Draw' + (result ? ' — ' + pretty : '.'))
        : (meWon ? 'You win the match! ♚'
          : (chessPlaying(t) ? 'They take it.' : ('Match over' + (result ? ' — ' + pretty : '') + '.')));
      stat.className = 'slw-ttt-status' + (meWon ? ' win' : (draw ? '' : (chessPlaying(t) ? ' lose' : '')));
      clearInterval(G.pollT);
      if (meWon) sendArena('♚', 'won a chess match in the arena', 'm' + G.tableId + '-end');
      api('/sml-games/v1/scores').then(function () {});
    } else {
      var chk = t.state && t.state.check;
      if (!chessPlaying(t)) { stat.textContent = 'Spectating — ' + (t.yourTurn ? '' : '') + (chk ? 'check on the board.' : 'live game.'); stat.className = 'slw-ttt-status'; }
      else if (t.yourTurn) { stat.textContent = chk ? 'You are in check — get your king to safety.' : 'Your move.'; stat.className = 'slw-ttt-status'; }
      else { stat.textContent = chk ? 'Check delivered — waiting on the other seat…' : 'Waiting on the other seat…'; stat.className = 'slw-ttt-status'; }
    }
  }
  if (!SIM) {
    /* rebind lobby/match chrome; practice bot stays available through the sim engine */
    el('#slw-gwback').onclick = leaveTable;
    el('#slw-gback').onclick = leaveTable;
    el('#slw-gforfeit').onclick = leaveTable;
    el('#slw-tlobby').onclick = leaveTable;
    el('#slw-trematch').onclick = function () { if (G.game) startServerGame(G.game); };
    Array.prototype.forEach.call(root.querySelectorAll('.slw-tab'), function (b) {
      b.addEventListener('click', function () { if (+b.getAttribute('data-tab') === 4) loadLobby(); });
    });
    // Only the room-scoped lobby refresh runs below.
  }

  /* ---------- Phase 7: public hardening — no sample content in real mode ---------- */
  var QUOTES_URL = 'https://stockmarketloop-loop-kick.onrender.com/api/quotes';
  function pollTape() {
    if (SIM || document.hidden || pollTape.pending) return;
    pollTape.pending=true;
    var syms = TAPE.map(function (q) { return q[0]; });
    return timedFetch(QUOTES_URL + '?symbols=' + encodeURIComponent(syms.join(',')), { cache: 'no-store' },10000).then(function (r) { return r.ok?r.json():null; }).then(function (d) {
      if (!d || !d.quotes) return;
      Array.prototype.forEach.call(root.querySelectorAll('.slw-tq[data-sym]'), function (cell) {
        var q = d.quotes[cell.getAttribute('data-sym')];
        if (!q) return;
        /* the Render service serves a flat {last,pct}; raw polygon nests lastTrade.p */
        var last = q.last != null ? q.last : (q.lastTrade && q.lastTrade.p);
        var pct = q.pct != null ? q.pct : q.todaysChangePerc;
        if (last != null && Number.isFinite(Number(last))) cell.querySelector('.p').textContent = Number(last).toFixed(2);
        if (pct != null && Number.isFinite(Number(pct))) {
          var c = cell.querySelector('.c');
          c.textContent = (pct >= 0 ? '+' : '') + Number(pct).toFixed(2) + '%';
          c.className = 'c' + (pct < 0 ? ' dn' : '');
        }
      });
    }).catch(function () {}).finally(function(){pollTape.pending=false;});
  }
  function hardenPublic() {
    if (SIM) return;
    /* sample-only modules go dark until their real sources exist */
    root.querySelector('.slw-pinned').style.display = 'none';               /* no pin backend yet */
    el('#slw-pmarks').style.display = 'none';                              /* sample chapter marks */
    root.querySelector('.slw-orbit-sec').style.display = 'none';           /* photos land with creator settings */
    /* qcard: real quote fields plus authoritative intraday history only */
    root.querySelector('.slw-qcard svg').style.display = 'none';
    root.querySelector('.slw-qcard-x').style.display = 'none';
    root.querySelector('.slw-vsync span:last-child').textContent = 'DESK FOCUS';
    el('#slw-qheard').textContent = '🎙 Tap a dot to switch the desk ticker';
    /* title block: real identity, no sample episode */
    root.querySelector('.slw-titleblk .ep span').textContent = 'LIVE FROM THE DESK';
    fitBroadcastTitle('Live on Stock Market Loop');
    root.querySelector('.slw-titleblk .who .nm').textContent = '';
    /* about card: real creator fills in; sample bio/followers/affiliates hidden */
    root.querySelector('.slw-about-desc').style.display = 'none';
    root.querySelector('.slw-affrow').style.display = 'none';
    el('#slw-sub').style.display = 'none';                                 /* follow backend lands with P7 settings */
    root.querySelector('.slw-about-id .fo').textContent = '';
    /* boost: live arena on the sml-lw boost routes */
    initBoostReal();
    /* phones: the control bar sits under the video (css top:100%); the frame reserves its real height */
    (function () {
      if (!document.documentElement.classList.contains('sml-mobile') || !window.ResizeObserver) return;
      var ctl = root.querySelector('.slw-ctl'), frame = root.querySelector('.slw-frame');
      if (!ctl || !frame) return;
      var fit = function () { frame.style.setProperty('--slw-ctl-h', ctl.offsetHeight + 'px'); };
      new ResizeObserver(fit).observe(ctl); fit();
    })();
    /* recommended: real uploads or nothing */
    loadRec();
    pollTape();
    pollQuote();
    pollHistory();
    pollCompany();
    setInterval(pollTape, 15000);
    setInterval(pollQuote, 15000);
    setInterval(pollHistory, 60000);
    // Desk symbols arrive with the playback poll.
  }
  function loadRec() {
    var mount = el('#slw-rec-rows');
    el('#slw-recmeta').textContent = '';
    /* Use the upload-studio rail because it resolves each video's public Loop
       Channel identity. The generic media feed can expose a private WordPress
       display name as `author`, which must never appear on public cards. */
    api('/sml-video-upload-studio/v1/rail').then(function (res) {
      var payload = res.j || {};
      var items = (payload.up_next || []).concat(payload.related || []);
      var complete = items.map(function (it) {
        return { title: it.title || '', url: it.watch_url || '', thumb: it.thumbnail || '', meta: it.creator || (it.handle ? '@' + it.handle : '') };
      }).filter(function (it) { return it.title && it.url && it.thumb && /^https:\/\//i.test(String(it.thumb)); }).slice(0, 5);
      if (!complete.length) throw new Error('empty');
      renderRecReal(complete);
    }).catch(function () {
      root.querySelector('.slw-rec').style.display = 'none';
    });
  }
  function renderRecReal(items) {
    items = (items || []).filter(function (v) { return v && v.title && v.url && v.thumb && /^https:\/\//i.test(String(v.thumb)); });
    if (!items.length) { root.querySelector('.slw-rec').style.display = 'none'; return; }
    el('#slw-rec-rows').innerHTML = items.map(function (v) {
      return '<a class="slw-rv" href="' + esc(v.url) + '" style="text-decoration:none"><div class="th"><div class="ar"></div><div class="ph" style="background-image:url(' + esc(v.thumb) + ');background-size:cover;background-position:center"></div></div>' +
        '<div class="bd"><span class="tt">' + esc(String(v.title).replace(/<[^>]*>/g, '')) + '</span><div class="mt"><span class="d"></span><span>' + esc(v.meta) + '</span></div></div></a>';
    }).join('');
  }
  /* real creator identity for the title + about blocks */
  function loadCreator() {
    if (SIM) return;
    api('/sml-live/v1/feeds/' + HANDLE).then(function (res) {
      if (scheduledLive) { paintScheduledAbout(scheduledLive); return; }
      var c = res.j && res.j.creator;
      if (!c) return;
      paintCreatorIdentity(c);
    }).catch(function () {});
    api('/sml-lb/v1/card/' + HANDLE).then(function (res) {
      if (scheduledLive) { paintScheduledAbout(scheduledLive); return; }
      var j = res.j || {};
      var url = (j.profile && j.profile.photo) || j.photo || j.avatar || (j.profile && j.profile.avatar) || '';
      var profile = j.profile || {};
      paintCreatorIdentity({ name: profile.name || '', handle: profile.handle || HANDLE, avatar: url });
      var bio = String(profile.bio || '').trim();
      var desc = root.querySelector('.slw-about-desc');
      if (bio) { desc.textContent = bio; desc.style.display = ''; }
    }).catch(function () {});
  }
  /* real orbit: creator images live in the MEDIA LIBRARY tagged by title prefix
     "sml-orbit-{handle}" — public wp/v2/media read, zero custom PHP needed.
     caption field = orbit caption, description field = optional link. */
  var ORB_TAG = 'sml-orbit-' + HANDLE;
  function orbStrip(s2) { var d = document.createElement('div'); d.innerHTML = s2 || ''; return (d.textContent || '').trim(); }
  function orbLink(s2) { var m = orbStrip(s2).match(/https:\/\/\S+/); return m ? m[0] : ''; }
  function orbFetch(creds) {
    var opts = { credentials: 'same-origin' };
    if (creds && NONCE) opts.headers = { 'X-WP-Nonce': NONCE };
    return fetch('/wp-json/wp/v2/media?search=' + encodeURIComponent(ORB_TAG) + '&per_page=30&_fields=id,title,caption,description,source_url', opts)
      .then(function (r) { return r.json(); })
      .then(function (list) {
        if (!Array.isArray(list)) return [];
        return list.filter(function (m) { return m && m.source_url && m.title && String(m.title.rendered || '').indexOf(ORB_TAG) === 0; })
          .sort(function (a, b) { return String(a.title.rendered).localeCompare(String(b.title.rendered)); })
          .slice(0, 5)
          .map(function (m) { return { id: m.id, img: m.source_url, title: orbStrip(m.caption && m.caption.rendered), sub: '', link: orbLink(m.description && m.description.rendered) }; });
      });
  }
  function loadOrbit() {
    if (SIM) return;
    orbFetch(false).then(function (items) {
      if (items.length) {
        buildOrbit(items);
        root.querySelector('.slw-orbit-sec').style.display = '';
      } else {
        root.querySelector('.slw-orbit-sec').style.display = 'none';
      }
    }).catch(function () {});
  }
  /* admin orbit manager: upload via wp/v2/media, save the list via sml-lw/v1/orbit */
  function openOrbMgr() {
    var mgr = [];
    var paint = function () {
      var box = el('#slw-omgr-list');
      box.innerHTML = mgr.map(function (m, i) {
        return '<div class="slw-orbmgr-row"><span class="th" style="background-image:url(' + esc(m.img) + ')"></span>' +
          '<input data-f="title" data-i="' + i + '" placeholder="caption (optional)" value="' + esc(m.title || '') + '">' +
          '<input data-f="link" data-i="' + i + '" placeholder="link https:// (optional)" value="' + esc(m.link || '') + '">' +
          '<button class="rm" data-i="' + i + '">✕</button></div>';
      }).join('') || '<span class="slw-orbmgr-note">No orbit images yet — add up to 5. Full image always shows, boxless, GIFs play.</span>';
      Array.prototype.forEach.call(box.querySelectorAll('input'), function (inp) {
        inp.oninput = function () { mgr[+inp.getAttribute('data-i')][inp.getAttribute('data-f')] = inp.value; };
      });
      Array.prototype.forEach.call(box.querySelectorAll('.rm'), function (b) {
        b.onclick = function () { var gone = mgr.splice(+b.getAttribute('data-i'), 1)[0]; if (gone && gone.id) removed.push(gone.id); paint(); };
      });
    };
    el('#slw-modal-mount').innerHTML = '<div class="slw-modal" id="slw-omgr"><div class="slw-modal-c">' +
      '<div class="slw-modal-h"><b>Orbit images</b><button class="slw-x" id="slw-omgr-x">Close ✕</button></div>' +
      '<div id="slw-omgr-list" style="display:flex;flex-direction:column;gap:8px;max-height:300px;overflow:auto"></div>' +
      '<div style="display:flex;gap:9px;align-items:center"><input type="file" id="slw-omgr-file" accept="image/*" style="color:#8fa3b5;font:400 11px/1 Archivo,sans-serif">' +
      '<span class="slw-orbmgr-note" id="slw-omgr-st"></span></div>' +
      '<div style="display:flex;gap:9px;justify-content:flex-end"><button class="slw-btn2" id="slw-omgr-x2">Cancel</button>' +
      '<button class="slw-rematch" id="slw-omgr-save">Save orbit</button></div></div></div>';
    var removed = [];
    orbFetch(true).then(function (items) { mgr = items; paint(); }).catch(function () { paint(); });
    var close = function () { el('#slw-modal-mount').innerHTML = ''; };
    el('#slw-omgr-x').onclick = close;
    el('#slw-omgr-x2').onclick = close;
    el('#slw-omgr-file').onchange = function () {
      var f = el('#slw-omgr-file').files[0];
      if (!f) return;
      if (mgr.length >= 5) { el('#slw-omgr-st').textContent = '5 is the max — remove one first.'; return; }
      el('#slw-omgr-st').textContent = 'Uploading…';
      var fd = new FormData();
      fd.append('file', f);
      fetch('/wp-json/wp/v2/media', { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': NONCE }, body: fd })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (!j || !j.source_url || !j.id) { el('#slw-omgr-st').textContent = (j && j.message) || 'Upload failed.'; return; }
          /* tag the attachment as an orbit slot — the public page finds it by this title */
          return fetch('/wp-json/wp/v2/media/' + j.id, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': NONCE }, body: JSON.stringify({ title: ORB_TAG + '-' + Date.now() }) })
            .then(function () { mgr.push({ id: j.id, img: j.source_url, title: '', sub: '', link: '' }); paint(); el('#slw-omgr-st').textContent = ''; });
        }).catch(function () { el('#slw-omgr-st').textContent = 'Upload failed — check your connection.'; });
      el('#slw-omgr-file').value = '';
    };
    el('#slw-omgr-save').onclick = function () {
      el('#slw-omgr-st').textContent = 'Saving…';
      var jobs = [];
      mgr.forEach(function (m) {
        if (!m.id) return;
        jobs.push(fetch('/wp-json/wp/v2/media/' + m.id, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': NONCE }, body: JSON.stringify({ caption: m.title || '', description: m.link || '' }) }));
      });
      /* removing a slot just untags the attachment — the file stays in the library */
      removed.forEach(function (id) {
        jobs.push(fetch('/wp-json/wp/v2/media/' + id, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': NONCE }, body: JSON.stringify({ title: 'orbit-removed-' + Date.now() }) }));
      });
      Promise.all(jobs).then(function () { close(); loadOrbit(); })
        .catch(function () { el('#slw-omgr-st').textContent = 'Save failed — check your connection.'; });
    };
  }
  if (el('#slw-orbbtn')) el('#slw-orbbtn').onclick = openOrbMgr;

  /* ---------- Boost Arena (real): rounds + tracked links + click-verified payouts ---------- */
  var BOOST = { d: null };
  /* share intent per platform index; null = copy-link mode */
  var INTENTS = [
    function (u, t) { return 'https://www.reddit.com/submit?url=' + encodeURIComponent(u) + '&title=' + encodeURIComponent(t); },
    function (u, t) { return 'https://twitter.com/intent/tweet?url=' + encodeURIComponent(u) + '&text=' + encodeURIComponent(t); },
    function (u) { return 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(u); },
    function (u, t) { return 'https://bsky.app/intent/compose?text=' + encodeURIComponent(t + ' ' + u); },
    function (u, t) { return 'https://www.threads.net/intent/post?text=' + encodeURIComponent(t + ' ' + u); },
    /* Stocktwits has no web compose intent (stocktwits.com/share is a member profile, the widgets endpoint is gone):
       the tracked link + title are copied and the composer page opens so the paste is one tap away (owner call 2026-09-09) */
    { paste: true, url: function () { return 'https://stocktwits.com/'; } },
    function (u) { return 'https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(u); },
    null, /* Moomoo — copy */
    null  /* Instagram — copy */
  ];
  function loadBoost() {
    if(SIM || document.hidden)return;
    loadBoost.last=Date.now();
    var request=loadBoost.seq=(loadBoost.seq||0)+1;
    return api('/sml-lw/v1/boost?handle='+HANDLE).then(function(res){
      if(request!==loadBoost.seq)return;
      if (res.ok && res.j && typeof res.j.open!=='undefined') { BOOST.d = res.j; renderBoostReal(); }
    }).catch(function () {});
  }
  function boostClock() {
    var d = BOOST.d;
    if (!d || !d.open) return '0:00';
    var left = Math.max(0, d.endsAt - Math.floor(Date.now() / 1000));
    return Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
  }
  function renderBoostReal() {
    if (SIM) return;
    var d = BOOST.d || { open: false };
    var pane = el('#slw-pane-3');
    var me = d.me || { shares: [], clicks: 0, lb: 0 };
    var head = '<div class="slw-boost-h"><div class="l"><div class="t"><b>⚡ BOOST ARENA</b><span class="live">LIVE ONLY</span></div>' +
      '<span class="sub">' + (d.open ? '+' + d.perShare + ' LB per verified share · winner +' + Number(d.winnerBonus).toLocaleString() + ' LB' : 'Share the stream, earn Loop Bucks') + '</span></div>' +
      '<div class="r"><span class="k">' + (d.open ? 'TIME LEFT' : (d.board ? 'ENDED' : '')) + '</span><span class="v' + (d.open ? '' : ' ended') + '" id="slw-bclk">' + boostClock() + '</span></div></div>';
    var over = (!d.open && d.winnerName) ? '<div class="slw-boost-over show"><b>ROUND OVER</b><span><b>' + esc(d.winnerName) + '</b> takes the bonus.</span></div>' : '';
    var body = '';
    if (d.open || (d.board && d.board.length)) {
      var poolDry = d.poolLeft != null && d.poolLeft < d.perShare;
      var plats = PLATS.map(function (p, i) {
        var done = me.shares.indexOf(i) >= 0 || me.shares.indexOf(String(i)) >= 0;
        var locked = !d.open;
        return '<button class="slw-plat' + (done ? ' done' : '') + '" data-bplat="' + i + '"' + (locked && !done ? ' style="opacity:.45;cursor:default"' : '') + '>' +
          '<span class="mk" style="color:' + p[2] + '">' + p[1] + '</span><span class="nm">' + p[0] + '</span>' +
          '<span class="st">' + (done ? '✓ SHARED' : (locked ? 'CLOSED' : (poolDry ? 'WINNER RACE' : '+' + d.perShare + ' LB'))) + '</span></button>';
      }).join('');
      var rows = (d.board || []).map(function (e, i) {
        return '<div class="slw-brow' + (i % 2 ? ' alt' : '') + '"><span class="rk' + (i === 0 ? ' top' : (i < 3 ? ' t3' : '')) + '">' + (i + 1) + '</span>' +
          '<span class="nm">' + esc(e.name) + '</span><span class="v">' + e.shares + '/9</span><span class="v w">' + Number(e.clicks).toLocaleString() + '</span><span class="lb">' + Number(e.lb).toLocaleString() + '</span></div>';
      }).join('') || '<div class="slw-chat-empty" style="display:block">No boosters yet — first share takes the lead.</div>';
      body = '<div class="slw-boost-share"><div class="hd"><b>SHARE TO EARN</b><span>' + me.shares.length + ' / 9</span></div>' +
        '<div class="slw-plats">' + plats + '</div>' +
        '<div class="slw-bstats"><div class="slw-bstat"><b>' + me.shares.length + '</b><span>SHARES</span></div>' +
        '<div class="slw-bstat"><b class="cy">' + Number(me.clicks).toLocaleString() + '</b><span>LINK CLICKS</span></div>' +
        '<div class="slw-bstat gold"><b>' + Number(me.lb).toLocaleString() + '</b><span>LB EARNED</span></div></div></div>' +
        (function () {
          /* live per-platform click analytics — server counts every tracked arrival by platform */
          var pl = d.platforms || {};
          var tot = 0, rows2 = [];
          PLATS.forEach(function (p, i) {
            var n = +(pl[i] || pl[String(i)] || 0);
            if (n > 0) { rows2.push([p[0], p[2], n]); tot += n; }
          });
          if (!tot) return '';
          rows2.sort(function (a, b) { return b[2] - a[2]; });
          return '<div class="slw-lead-h"><b>WHERE THE CLICKS COME FROM</b><div class="upd"><i></i><span>LIVE</span></div></div>' +
            '<div style="display:flex;flex-direction:column;gap:5px;padding:0 16px 10px">' + rows2.map(function (r2) {
              var pct = Math.round(r2[2] / tot * 100);
              return '<div style="display:flex;align-items:center;gap:8px"><span style="font:600 9px/1 Archivo,sans-serif;color:#c7d6e3;width:74px;flex:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(r2[0]) + '</span>' +
                '<span style="flex:1;height:5px;border-radius:3px;background:#1a2530;overflow:hidden"><i style="display:block;height:100%;width:' + pct + '%;background:' + r2[1] + '"></i></span>' +
                '<span style="font:600 9px/1 \'IBM Plex Mono\',monospace;color:#8fa3b5;width:52px;text-align:right;flex:none">' + r2[2].toLocaleString() + ' · ' + pct + '%</span></div>';
            }).join('') + '</div>';
        })() +
        '<div class="slw-lead-h"><b>LIVE LEADERBOARD</b><div class="upd"><i></i><span>UPDATING</span></div></div>' +
        '<div class="slw-lead-cols"><span>#</span><span>BOOSTER</span><span class="r">SHR</span><span class="r">CLK</span><span class="r">LB</span></div>' +
        rows +
        '<span class="slw-boost-fn">Loop Bucks land when someone actually opens your link — shares are verified by link tracking. Winner paid at round close.</span>';
    } else {
      body = '<div class="slw-chat-empty" style="display:block;padding:26px 16px">No Boost round is open. When the host starts one, verified shares pay out right here.</div>';
    }
    var adminCtl = '';
    if (ADMIN) {
      adminCtl = d.open
        ? '<div style="display:flex;gap:8px;padding:10px 16px 14px"><button class="slw-forfeit" id="slw-bclose" style="flex:1;padding:11px 0">Close the round &amp; pay the winner</button></div>'
        : '<div style="display:flex;gap:6px;align-items:center;padding:10px 16px 14px;flex-wrap:wrap">' +
          '<input id="slw-bmin" type="number" min="1" max="120" value="10" title="minutes" style="width:52px;border:1px solid #1c2833;border-radius:6px;padding:8px;background:#0b1119;color:#e6edf3;font:500 11px/1 \'IBM Plex Mono\',monospace">' +
          '<span style="font:400 9px/1 Archivo,sans-serif;color:#5d7085">min</span>' +
          '<input id="slw-bper" type="number" min="0" max="1000" value="250" title="LB per share" style="width:62px;border:1px solid #1c2833;border-radius:6px;padding:8px;background:#0b1119;color:#e6edf3;font:500 11px/1 \'IBM Plex Mono\',monospace">' +
          '<span style="font:400 9px/1 Archivo,sans-serif;color:#5d7085">LB/share</span>' +
          '<input id="slw-bwin" type="number" min="0" max="20000" value="5000" title="winner bonus" style="width:70px;border:1px solid #1c2833;border-radius:6px;padding:8px;background:#0b1119;color:#e6edf3;font:500 11px/1 \'IBM Plex Mono\',monospace">' +
          '<span style="font:400 9px/1 Archivo,sans-serif;color:#5d7085">winner</span>' +
          '<input id="slw-bpool" type="number" min="0" max="100000" value="5000" title="share pool — total LB set aside for share rewards" style="width:70px;border:1px solid #1c2833;border-radius:6px;padding:8px;background:#0b1119;color:#e6edf3;font:500 11px/1 \'IBM Plex Mono\',monospace">' +
          '<span style="font:400 9px/1 Archivo,sans-serif;color:#5d7085">pool</span>' +
          '<button class="slw-rematch" id="slw-bopen" style="flex:1;min-width:110px">⚡ Open a round</button>' +
          '<span style="flex-basis:100%;font:400 9px/1.5 Archivo,sans-serif;color:#5d7085">Funded from your Loop Bucks when the round opens (pool + winner) — whatever viewers do not earn comes back automatically.</span></div>';
    }
    /* the 10s poll repaints the pane; carry the host's typed round settings (and focus) across the repaint
       instead of resetting them to the defaults mid-typing (found on the phone 2026-09-13) */
    var keep = {}, focusId = document.activeElement && /^slw-b(min|per|win|pool)$/.test(document.activeElement.id) ? document.activeElement.id : '';
    ['slw-bmin', 'slw-bper', 'slw-bwin', 'slw-bpool'].forEach(function (id) { var f = el('#' + id); if (f) keep[id] = f.value; });
    var next=head+over+body+adminCtl;
    if(pane._boost===next && !pane.querySelector('button:disabled'))return;
    pane._boost=next;pane.innerHTML=next;
    Object.keys(keep).forEach(function (id) { var f = el('#' + id); if (f) f.value = keep[id]; });
    if (focusId && el('#' + focusId)) { try { el('#' + focusId).focus(); } catch (e) {} }
    Array.prototype.forEach.call(pane.querySelectorAll('[data-bplat]'), function (b) {
      b.onclick = function () { shareBoost(+b.getAttribute('data-bplat')); };
    });
    if (el('#slw-bopen')) el('#slw-bopen').onclick = function () {
      var ob = el('#slw-bopen'); if (ob.disabled) return; ob.disabled = true; ob.textContent = 'Opening\u2026';
      var vOr = function (id, dflt) { var v = el('#' + id).value; return v === '' ? dflt : +v; };
      vFormG('/sml-lw/v1/boost/open', { handle: HANDLE, minutes: vOr('slw-bmin', 10), per_share: vOr('slw-bper', 250), winner: vOr('slw-bwin', 5000), pool_lb: vOr('slw-bpool', 5000) }).then(function (res) { if (res && !res.ok) { boostToast((res.j && res.j.message) || 'Could not open the round.'); } loadBoost(); });
    };
    if (el('#slw-bclose')) el('#slw-bclose').onclick = function () {
      vFormG('/sml-lw/v1/boost/close', { handle: HANDLE }).then(function (res) { if (res && !res.ok) { boostToast((res.j && res.j.message) || 'Could not close the round.'); } loadBoost(); });
    };
  }
  /* boost feedback must be visible from tab 3: flashGate's row lives inside the Chat
     pane, which is display:none while the Boost tab is active */
  function boostToast(msg) {
    var t = document.createElement('div');
    t.textContent = msg;
    t.style.cssText = 'position:fixed;left:50%;bottom:84px;transform:translateX(-50%);z-index:2147483000;max-width:86vw;background:#0d1520;color:#e6edf3;border:1px solid #24405c;border-radius:10px;padding:11px 16px;font:500 12px/1.5 Archivo,sans-serif;box-shadow:0 12px 30px rgba(0,0,0,.5)';
    document.body.appendChild(t);
    setTimeout(function () { if (t.parentNode) { t.parentNode.removeChild(t); } }, 6000);
  }
  function shareBoost(i) {
    var d = BOOST.d;
    if (!d || !d.open) return;
    if (!gateState || !gateState.loggedIn) { boostToast('Sign in to boost the stream and earn Loop Bucks.'); return; }
    var UTM_MEDIUM = ['reddit', 'x', 'facebook', 'bluesky', 'threads', 'stocktwits', 'linkedin', 'moomoo', 'instagram'];
    vFormG('/sml-lw/v1/boost/share', { handle: HANDLE, platform: i }).then(function (res) {
      if (!res.ok || !res.j || !res.j.url) { boostToast((res.j && res.j.message) || 'Could not open the share.'); return; }
      /* GA4 (Site Kit) reads these on arrival — Realtime report shows the traffic live,
         full per-round campaign reports consolidate on Google's side */
      /* built with URL(): the old `+= '&utm_…'` assumed the link already had a '?', which a clean URL does not */
      try {
        var boostUrl = new URL(res.j.url, location.origin);
        boostUrl.searchParams.set('utm_source', 'boost');
        boostUrl.searchParams.set('utm_medium', UTM_MEDIUM[i]);
        boostUrl.searchParams.set('utm_campaign', 'boost-' + ((BOOST.d && BOOST.d.roundId) || 'round'));
        res.j.url = boostUrl.href;
      } catch (e) {
        res.j.url += (res.j.url.indexOf('?') === -1 ? '?' : '&') + 'utm_source=boost&utm_medium=' + UTM_MEDIUM[i] + '&utm_campaign=boost-' + encodeURIComponent((BOOST.d && BOOST.d.roundId) || 'round');
      }
      var intent = INTENTS[i];
      if (PASTE_PLATS[i]) {
        /* no web share composer on this platform: a loud helper composes the post WITH tickers, copies it and
           opens the platform from a fresh tap (owner call 2026-09-14) */
        boostPasteHelper(i, res.j.text, res.j.url);
      } else if (intent && !intent.paste) {
        window.open(intent(res.j.url, res.j.text), '_blank', 'noopener');
      } else if (navigator.clipboard) {
        navigator.clipboard.writeText(res.j.text + ' ' + res.j.url);
        boostToast('Your tracked link is copied — paste it on ' + PLATS[i][0] + '. LB lands when someone opens it.');
      }
      loadBoost();
    }).catch(function () {});
  }
  /* ---- paste helper for platforms without a share composer (Stocktwits · moomoo · Instagram) ---- */
  var PASTE_PLATS = {
    5: { name: 'Stocktwits', tickers: 4, btn: 'Open Stocktwits ↗', open: function () { return 'https://stocktwits.com/'; },
         why: 'Tag 4 tickers. Stocktwits shows your post in every ticker stream you tag — four cashtags, four crowds, more clicks on your link.' },
    7: { name: 'moomoo', keep: true, tickers: 1, btn: 'Connect to moomoo ↗', open: function (sym) { return 'https://www.moomoo.com/stock/' + encodeURIComponent(sym) + '-US/comments'; },
         why: 'This opens the $SYM comment section on moomoo — post it there with the ticker so the people already watching $SYM see your link.' },
    8: { name: 'Instagram', tickers: 1, btn: 'Open Instagram ↗', open: function () { return 'https://www.instagram.com/'; },
         why: 'Keep the ticker in the caption as a cashtag and a hashtag — Instagram search runs on tags, so $SYM #SYM pulls that crowd to your link.' }
  };
  var HOT_SYMS = [];
  function loadHotSyms() {
    if (HOT_SYMS.length) return;
    fetch('/wp-json/sml-hot-roller/v1/feed', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      HOT_SYMS = ((j && j.items) || []).filter(function (x) { return x && x.type === 'ticker' && x.symbol; }).map(function (x) { return String(x.symbol).toUpperCase(); });
    }).catch(function () {});
  }
  function boostTickers(n) {
    var base = String(typeof qSym !== 'undefined' && qSym ? qSym : 'SPY').toUpperCase();
    var out = [base];
    HOT_SYMS.concat(['SPY', 'QQQ', 'NVDA', 'TSLA']).forEach(function (s) { if (out.length < n && out.indexOf(s) < 0) out.push(s); });
    return out.slice(0, n);
  }
  function boostPasteHelper(i, title, url) {
    var P = PASTE_PLATS[i]; var syms = boostTickers(P.tickers); var sym = syms[0];
    var tags = syms.map(function (s) { return '$' + s; }).join(' ');
    if (i === 8) tags += ' #' + sym + ' #stocks #stockmarket';
    var post = title + ' ' + url + ' ' + tags;
    var keep = P.keep ? ' data-sml-brand-keep="1"' : '';
    var why = P.why.replace(/\$SYM/g, '$' + sym).replace(/#SYM/g, '#' + sym);
    /* mounted on BODY, not inside #sml-lw-root: the root is a z-index:1 stacking context, so anything inside it
       sits under the body-level Voice Queue dock (.vcd z 9999) and admin bar on phones */
    var pm = document.getElementById('slw-paste-mount');
    if (!pm) { pm = document.createElement('div'); pm.id = 'slw-paste-mount'; document.body.appendChild(pm); }
    var pq = function (q) { return pm.querySelector(q); };
    var closePaste = function () { pm.innerHTML = ''; };
    pm.innerHTML = '<div class="slw-modal slw-paste" id="slw-paste-modal"><div class="slw-modal-c">' +
      '<div class="slw-modal-h"><b' + keep + '>📋 Paste this on ' + P.name + '</b><button class="slw-x" id="slw-mx">Close ✕</button></div>' +
      '<div class="slw-paste-status warn" id="slw-pstat"' + keep + '>Copying your post…</div>' +
      '<textarea class="slw-paste-text" id="slw-ptext" rows="4" spellcheck="false"></textarea>' +
      '<div class="slw-tagrow" id="slw-ptags">' + syms.map(function (s) { return '<span class="slw-tag">$' + s + '</span>'; }).join('') + '</div>' +
      '<span class="slw-modal-t"' + keep + '>' + why + '</span>' +
      '<div class="slw-paste-btns"><button class="slw-x" id="slw-pcopy">Copy post</button><button class="slw-rematch" id="slw-popen"' + keep + '>' + P.btn + '</button></div>' +
      '<span class="fn">Loop Bucks land when someone opens your link — the tracking is in the link, so it pays from any platform.</span>' +
      '</div></div>';
    pq('#slw-ptext').value = post;
    function setStat(ok, msg) { var st = pq('#slw-pstat'); st.textContent = msg; st.classList.toggle('warn', !ok); }
    function copyPost() {
      var txt = pq('#slw-ptext').value, settled = false;
      /* the clipboard promise can hang when the tab is not focused: never leave the status on "Copying…" */
      var timer = setTimeout(function () { fail(); }, 1500);
      var done = function () { if (settled) return; settled = true; clearTimeout(timer); setStat(true, '✓ Copied — now paste it into your ' + P.name + ' post'); };
      var fail = function () { if (settled) return; settled = true; clearTimeout(timer); try { var ta = pq('#slw-ptext'); ta.focus(); ta.select(); if (document.execCommand('copy')) { setStat(true, '✓ Copied — now paste it into your ' + P.name + ' post'); return; } } catch (e) {} setStat(false, 'Tap “Copy post”, then paste it into your ' + P.name + ' post'); };
      try { if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(txt).then(done, fail); } else { fail(); } } catch (e) { fail(); }
    }
    copyPost();
    pq('#slw-pcopy').onclick = copyPost;
    pq('#slw-popen').onclick = function () { copyPost(); window.open(P.open(sym), '_blank', 'noopener'); };
    pq('#slw-mx').onclick = closePaste;
    pq('#slw-paste-modal').onclick = function (e) { if (e.target === pq('#slw-paste-modal')) closePaste(); };
  }
  function initBoostReal() {
    loadBoost();
    loadHotSyms();
    setInterval(function(){if(S.tab===3 || BOOST.d && BOOST.d.open || Date.now()-(loadBoost.last||0)>=60000)loadBoost();},10000);
    Array.prototype.forEach.call(root.querySelectorAll('.slw-tab'), function (b) {
      b.addEventListener('click', function () { if (+b.getAttribute('data-tab') === 3) loadBoost(); });
    });
    /* arrivals through a tracked link count as the verified click */
    var bcode = qs('b');
    if (bcode) {
      vFormG('/sml-lw/v1/boost/click', { code: bcode, handle: HANDLE }).catch(function () {});
    }
  }

  if (!SIM) { hardenPublic(); loadCreator(); loadOrbit(); }

  /* ===================== Games Plus (owner call 2026-09-10) =====================
     CPU players for every 2-player game (+ CPU partners in Spades), a visual lobby with seats, chat alerts
     when a table in THIS stream needs players, 20 s stream-first → site-wide matchmaking, and the Connect Four,
     Checkers and Spades boards (the server owns legality; these paint state and name moves). */
  var GP = { waitStart: 0, waitTick: 0, lastWide: 0, wideBusy: false, moveBusy: false, alerted: {}, ckSel: -1, spSel: '', lastT: null };
  function gpCtx() { return CHAT_ROOM; }
  function gpPlayers(t) { var p = t.players || {}; var out = []; var n = Math.max(2, t.seatCount || 2); for (var i = 1; i <= n; i++) out.push({ seat: i, p: p[i] || p[String(i)] || null }); return out; }
  function gpIsCpu(p) { return !!(p && (p.cpu || (Number(p.id) > 999999900 && Number(p.id) <= 999999908))); }
  function gpOpen(t) { return gpPlayers(t).filter(function (s2) { return !s2.p; }).length; }
  function gpDone(t) { return (t.status || '') === 'finished'; }
  function gpMeWon(t) { return gpDone(t) && Number(t.yourSeat)>0 && String(t.winner) === String(t.yourSeat); }
  function gpAlert(t, kind) {
    var open = gpOpen(t); if (!open || !t.id) return;
    var key = 'g' + t.id + '-' + kind; if (GP.alerted[key]) return; GP.alerted[key] = 1;
    sendArena('🎮', (kind === 'open' ? 'opened a ' : 'joined a ') + (t.label || t.game) + ' table — ' + open + ' seat' + (open === 1 ? '' : 's') + ' open. Tap ▦ Play to jump in!', key);
  }
  function gpStopWait() { clearInterval(GP.waitTick); GP.waitTick = 0; }
  function gpWaitMsg(t) {
    var e = Math.floor((Date.now() - GP.waitStart) / 1000);
    if (t.yourSeat !== 1) return 'Seated · waiting for the table to fill';
    if (t.canStart) return 'Everyone is here — start the match when you are ready';
    if (e < 20) return 'Looking for players in this stream · ' + (20 - e) + 's before we search every live stream';
    return 'Searching all live streams for players… you can also play vs CPU now';
  }
  function gpWide() {
    if (leaving || document.hidden || GP.wideBusy || !G.tableId || !G.game) return;
    var epoch=tableEpoch;
    GP.wideBusy = true; GP.lastWide = Date.now();
    vFormG('/sml-games-plus/v1/matchmake-wide', { game: G.game, table_id: G.tableId }).then(function (res) {
      GP.wideBusy = false;
      if(leaving || epoch!==tableEpoch || G.mode!=='wait')return;
      if (res.ok && res.j && res.j.found && res.j.table) { gErr('Matched with a player from another live stream!'); adoptTable(res.j.table); }
    }).catch(function () { GP.wideBusy = false; });
  }
  function gpStartWait(t) {
    gpStopWait();
    GP.waitTick = setInterval(function () {
      if (G.mode !== 'wait' || !G.tableId) { gpStopWait(); return; }
      var m = el('#slw-gwmsg'); if (m && GP.lastT) m.textContent = gpWaitMsg(GP.lastT);
      var e = (Date.now() - GP.waitStart) / 1000;
      if (e >= 20 && GP.lastT && GP.lastT.yourSeat === 1 && !GP.lastT.canStart && gpOpen(GP.lastT) > 0 && Date.now() - GP.lastWide > 10000) gpWide();
    }, 1000);
  }
  function gpCpu(mode) {
    if (!G.tableId) return;
    var epoch=tableEpoch;
    vFormG('/sml-games-plus/v1/tables/' + G.tableId + '/cpu', { mode: mode }).then(function (res) {
      if(epoch!==tableEpoch)return;
      if (!res.ok) { gErr((res.j && res.j.message) || 'Could not add a CPU player.'); return; }
      if(res.j && res.j.table)adoptTable(res.j.table);else pollTable();
    }).catch(function () { gErr('Could not reach the games desk.'); });
  }
  function gpSeatChip(s2, t) {
    var p = s2.p, me = p && t.yourSeat === s2.seat, team = t.game === 'spades' ? (s2.seat % 2 === 1 ? 'Team A' : 'Team B') : '';
    if (!p) return '<div class="slw-gseat empty"><span class="av"><i></i></span><b>Open seat</b><small>' + (team || 'waiting…') + '</small></div>';
    var av = gpIsCpu(p) ? '<span class="av cpu">🤖</span>' : (p.avatar ? '<span class="av" style="background-image:url(&quot;' + esc(p.avatar) + '&quot;)"></span>' : '<span class="av">' + esc(String(p.name || '?').slice(0, 2).toUpperCase()) + '</span>');
    return '<div class="slw-gseat' + (me ? ' me' : '') + (gpIsCpu(p) ? ' cpu' : '') + '">' + av + '<b>' + (me ? 'You' : esc(gpIsCpu(p) ? p.name : '@' + (p.handle || p.name))) + '</b><small>' + (team || (s2.seat === 1 ? 'host' : 'seat ' + s2.seat)) + '</small></div>';
  }
  function paintWait(t) {
    GP.lastT = t; gShow('wait');
    var w = el('#slw-gwait'); var gl = GLYPHS[t.game] || ['▦', '#8fa3b5']; var open = gpOpen(t); var host = t.yourSeat === 1;
    var acts = '';
    if (host && open > 0 && (t.seatCount || 2) === 2 && t.game !== 'blackjack') acts += '<button class="slw-rematch" data-gp-cpu="opponent">🤖 Play vs CPU now</button>';
    if (host && t.game === 'spades') { var seats = t.players || {}; if (!(seats[3] || seats['3'])) acts += '<button class="slw-rematch" data-gp-cpu="partner">🤖 CPU partner</button>'; if (open > 0) acts += '<button class="slw-btn2" data-gp-cpu="fill">🤖 Fill empty seats with CPUs</button>'; }
    if (t.canStart) acts += '<button class="slw-rematch slw-gstart" data-gp-start>Start the match</button>';
    w.innerHTML = '<span class="bg" style="color:' + gl[1] + ';background:' + (GACC[gl[1]] || '#0b1119') + '">' + gl[0] + '</span><b>' + esc(t.label || t.game) + ' · table #' + t.id + '</b>' +
      '<div class="slw-gseats">' + gpPlayers(t).map(function (s2) { return gpSeatChip(s2, t); }).join('') + '</div>' +
      '<span class="n" id="slw-gwmsg">' + esc(gpWaitMsg(t)) + '</span>' +
      (t.joinCode ? '<div class="code"><b>' + esc(t.joinCode) + '</b><button class="slw-btn2" style="padding:11px 12px;font-size:9px" data-gp-copy="' + esc(t.joinCode) + '">Copy code</button></div>' : '') +
      '<div class="slw-gwacts">' + acts + '<button class="slw-back" id="slw-gwback">' + (host ? 'Close table' : 'Leave table') + '</button></div>' +
      (t.game === 'spades' ? '<span class="n">Spades is 2 vs 2 — you and seat 3 are Team A. Two players can team up with CPU partners; everyone-for-themselves games need real players in every seat.</span>' : '');
    el('#slw-gwback').onclick = leaveTable;
    Array.prototype.forEach.call(w.querySelectorAll('[data-gp-cpu]'), function (b) { b.onclick = function () { gpCpu(b.getAttribute('data-gp-cpu')); }; });
    var st = w.querySelector('[data-gp-start]'); if (st) st.onclick = function () { vFormG('/sml-games/v1/tables/' + G.tableId + '/start', {}).then(pollTable); };
    var cp = w.querySelector('[data-gp-copy]'); if (cp) cp.onclick = function () { try { navigator.clipboard.writeText(cp.getAttribute('data-gp-copy')); cp.textContent = 'Copied'; } catch (e) {} };
    if (!GP.waitTick) gpStartWait(t);
  }
  /* ---- boards ---- */
  function gpHost(id) { var wrap = el('#slw-gmatch').querySelector('.slw-ttt-wrap'); var b = el(id); if (!b) { b = document.createElement('div'); b.id = id.slice(1); wrap.appendChild(b); } b.style.display = ''; return b; }
  function gpChrome(t, title, youMark, oppMark) {
    resetMatchChrome(); gShow('match');
    var gm = el('#slw-gmatch'); var tt = gm.querySelector('.slw-gmatch-h .l b'); if (tt) tt.textContent = title;
    el('#slw-tclk').style.display = 'none'; var ttt = el('#slw-ttt'); if (ttt) ttt.style.display = 'none';
    var ym = el('#slw-chipyou').querySelector('.m'); if (ym) ym.textContent = youMark; var om = el('#slw-chipopp').querySelector('.m'); if (om) om.textContent = oppMark;
    var opp = gpPlayers(t).filter(function (s2) { return s2.p && s2.seat !== t.yourSeat; }).map(function (s2) { return gpIsCpu(s2.p) ? '🤖 ' + s2.p.name : '@' + (s2.p.handle || s2.p.name); });
    el('#slw-chipopp').querySelector('.n').textContent = opp[0] || 'opponent';
    var done = gpDone(t); el('#slw-tbtns').classList.toggle('show', done);
    el('#slw-chipyou').classList.toggle('on', !!t.yourTurn && !done); el('#slw-chipopp').classList.toggle('on', !t.yourTurn && !done);
    if (done) { clearInterval(G.pollT); gpStopWait(); api('/sml-games/v1/scores').then(function () {}); }
  }
  function gpStatus(t, yourMoveText, waitText) {
    var stat = el('#slw-tstat'); var done = gpDone(t);
    if (done) { var won = gpMeWon(t), draw = Number(t.winner) === 0; stat.textContent = draw ? 'Draw — honours even.' : (won ? 'You win the match! 🏁' : (t.spectating ? 'Match over.' : 'They take it.')); stat.className = 'slw-ttt-status' + (won ? ' win' : draw ? '' : ' lose'); if (won) sendArena('🏁', 'won a ' + (t.label || t.game) + ' match in the arena', 'm' + G.tableId + '-end'); }
    else { stat.textContent = t.spectating ? 'Spectating — ' + (t.label || t.game) : (t.yourTurn ? yourMoveText : waitText); stat.className = 'slw-ttt-status'; }
  }
  function gpMove(body) {
    if (!G.tableId || GP.moveBusy) return Promise.resolve(false);
    var moveEpoch=tableEpoch;
    GP.moveBusy = true;
    body = body || {};
    if (body.version == null && G.version >= 0) body.version = G.version;
    return vFormG('/sml-games/v1/tables/' + G.tableId + '/move', body).then(function (res) {
      if(moveEpoch!==tableEpoch)return false;
      if (res.ok) { GP.spSel = ''; pollTable(); return true; }
      gErr((res.j && res.j.message) || 'Move refused.');
      if (res.status === 409) pollTable();
      return false;
    }).catch(function () { if(moveEpoch!==tableEpoch)return false;gErr('Could not send that move. Check the table and try again.'); return false; })
      .then(function (ok) { if(moveEpoch===tableEpoch)GP.moveBusy = false; return ok; });
  }
  /* Tic-Tac-Toe repainted: seat 1 = ✕, seat 2 = ◯; board 0 = empty; finished = status */
  function paintServerTTT(t) {
    gpChrome(t, 'Tic-Tac-Toe', t.yourSeat === 2 ? '◯' : '✕', t.yourSeat === 2 ? '✕' : '◯');
    var ttt = el('#slw-ttt'); ttt.style.display = '';
    var raw = (t.state && t.state.board) || []; var done = gpDone(t);
    ttt.innerHTML = [0, 1, 2, 3, 4, 5, 6, 7, 8].map(function (i) { var v = Number(raw[i] || 0); return '<button class="slw-cell' + (v === 1 ? ' x' : v === 2 ? ' o' : '') + '" data-scell="' + i + '">' + (v === 1 ? '✕' : v === 2 ? '◯' : '') + '</button>'; }).join('');
    Array.prototype.forEach.call(ttt.children, function (c) { c.onclick = function () { if (GP.lastT!==t || !t.yourTurn || done) return; var i = +c.getAttribute('data-scell'); if (Number(raw[i] || 0)) return; gpMove({ 'move[cell]': i }); }; });
    gpStatus(t, 'Your move — place ' + (t.yourSeat === 2 ? 'a ◯' : 'an ✕'), 'Waiting on the other seat…');
  };
  function paintServerC4(t) {
    gpChrome(t, 'Connect Four', t.yourSeat === 2 ? '🟡' : '🔴', t.yourSeat === 2 ? '🔴' : '🟡');
    var host = gpHost('#slw-c4'); var st = t.state || {}; var board = st.board || []; var rows = st.rows || 6, cols = st.cols || 7; var done = gpDone(t);
    var h = '<div class="slw-c4" style="grid-template-columns:repeat(' + cols + ',1fr)">';
    for (var r = 0; r < rows; r++) for (var c = 0; c < cols; c++) { var v = Number(board[r * cols + c] || 0); h += '<button class="slw-c4c' + (v === 1 ? ' p1' : v === 2 ? ' p2' : '') + '" data-col="' + c + '"' + (t.yourTurn && !done ? '' : ' disabled') + '><i></i></button>'; }
    host.innerHTML = h + '</div>';
    Array.prototype.forEach.call(host.querySelectorAll('[data-col]'), function (b) { b.onclick = function () { if (!t.yourTurn || done) return; gpMove({ 'move[col]': b.getAttribute('data-col') }); }; });
    gpStatus(t, 'Your move — drop a disc in a column', 'Waiting on the other seat…');
  }
  function paintServerCK(t) {
    gpChrome(t, 'Checkers', t.yourSeat === 2 ? '⚫' : '⚪', t.yourSeat === 2 ? '⚪' : '⚫');
    var host = gpHost('#slw-ck'); var st = t.state || {}; var board = st.board || []; var kings = (st.kings || []).map(Number); var done = gpDone(t); var flip = t.yourSeat === 2; var chain = Number(st.chain != null ? st.chain : -1);
    if (chain >= 0 && t.yourTurn) GP.ckSel = chain;
    var order = []; for (var i = 0; i < 64; i++) order.push(flip ? 63 - i : i);
    host.innerHTML = '<div class="slw-ck">' + order.map(function (i) { var v = Number(board[i] || 0); var dark = ((Math.floor(i / 8) + (i % 8)) % 2) === 1; return '<button class="slw-ckc' + (dark ? ' d' : ' l') + (GP.ckSel === i ? ' sel' : '') + '" data-i="' + i + '"' + (dark ? '' : ' disabled') + '>' + (v ? '<i class="' + (v === 1 ? 'p1' : 'p2') + (kings.indexOf(i) > -1 ? ' k' : '') + '">' + (kings.indexOf(i) > -1 ? '♔' : '') + '</i>' : '') + '</button>'; }).join('') + '</div>';
    Array.prototype.forEach.call(host.querySelectorAll('[data-i]'), function (b) { b.onclick = function () {
      if (!t.yourTurn || done) return; var i = +b.getAttribute('data-i'); var v = Number(board[i] || 0);
      if (v === t.yourSeat) { if (chain >= 0 && i !== chain) return; GP.ckSel = i; paintServerCK(t); return; }
      if (v === 0 && GP.ckSel >= 0) { var from = GP.ckSel; GP.ckSel = -1; gpMove({ 'move[from]': from, 'move[to]': i }); }
    }; });
    gpStatus(t, chain >= 0 ? 'Keep jumping with the same piece' : (GP.ckSel >= 0 ? 'Now tap the square to move to' : 'Your move — tap a piece, then a square'), 'Waiting on the other seat…');
  }
  var SUIT = { S: ['♠', '#e6edf3'], H: ['♥', '#ff5b6e'], D: ['♦', '#ff8f45'], C: ['♣', '#8fd0ff'] };
  function gpCard(c, extra) { var r = c.slice(0, -1), su = c.slice(-1); var sy = SUIT[su] || ['?', '#fff']; return '<span class="slw-card' + (extra || '') + '" data-card="' + esc(c) + '" style="color:' + sy[1] + '"><b>' + (r === 'T' ? '10' : esc(r)) + '</b><i>' + sy[0] + '</i></span>'; }
  function gpSpHandCard(c, legal, selected, enabled) {
    var r = c.slice(0, -1), su = c.slice(-1), sy = SUIT[su] || ['?', '#fff'];
    var cls = 'slw-card' + (legal ? ' ok' : (enabled ? ' dim' : '')) + (selected ? ' selected' : '');
    return '<button type="button" class="' + cls + '" data-sp-card="' + esc(c) + '" aria-label="' + esc((r === 'T' ? '10' : r) + ' of ' + ({S:'spades',H:'hearts',D:'diamonds',C:'clubs'}[su] || 'unknown')) + '" aria-pressed="' + (selected ? 'true' : 'false') + '"' + (legal ? '' : ' disabled') + ' style="color:' + sy[1] + '"><b>' + (r === 'T' ? '10' : esc(r)) + '</b><i>' + sy[0] + '</i></button>';
  }
  function gpSpLegal(st, hand) {
    var lead = st.leadSuit || ''; if (lead) { var f = hand.filter(function (c) { return c.slice(-1) === lead; }); return f.length ? f : hand; }
    if (!st.broken) { var ns = hand.filter(function (c) { return c.slice(-1) !== 'S'; }); return ns.length ? ns : hand; }
    return hand;
  }
  function paintServerSP(t) {
    gpChrome(t, 'Spades', '♠', '♠');
    var host = gpHost('#slw-sp'); var st = t.state || {}; var done = gpDone(t); var me = t.yourSeat || 1; var pl = t.players || {};
    var seatName = function (n) { var p = pl[n] || pl[String(n)]; return !p ? 'open' : (n === t.yourSeat ? 'You' : (gpIsCpu(p) ? '🤖 ' + p.name : '@' + (p.handle || p.name))); };
    var rel = function (k) { return ((me - 1 + k) % 4) + 1; }; // k=0 me, 1 left, 2 partner, 3 right
    var bids = st.bids || {}, won = st.won || {}, counts = st.counts || {}, trick = st.trick || {};
    var seatBox = function (n, pos) { return '<div class="slw-spseat ' + pos + (Number(t.turn) === n && !done ? ' turn' : '') + '"><b>' + esc(seatName(n)) + '</b><small>' + (n % 2 === 1 ? 'A' : 'B') + ' · bid ' + (bids[n] != null ? bids[n] : '–') + ' · won ' + (won[n] || 0) + ' · ' + (counts[n] != null ? counts[n] : '?') + ' cards</small>' + (trick[n] ? gpCard(String(trick[n]), ' played') : '<span class="slw-card slot"></span>') + '</div>'; };
    var hand = (st.hand_cards || []).map(String); var legal = t.yourTurn && st.phase === 'playing' ? gpSpLegal(st, hand) : [];
    if (!t.yourTurn || st.phase !== 'playing' || hand.indexOf(GP.spSel) < 0 || legal.indexOf(GP.spSel) < 0) GP.spSel = '';
    var selectedCard = GP.spSel;
    var bidUi = (st.phase === 'bidding' && t.yourTurn && !done) ? '<div class="slw-spbid"><span>Your bid:</span>' + [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13].map(function (b) { return '<button data-bid="' + b + '">' + (b === 0 ? 'Nil' : b) + '</button>'; }).join('') + '</div>' : '';
    host.innerHTML = '<div class="slw-sp"><div class="slw-spscore"><span>Team A <b>' + (st.scores && st.scores.A || 0) + '</b> · bags ' + (st.bags && st.bags.A || 0) + '</span><span>Hand ' + (st.hand || 1) + ' · ' + esc(st.phase || '') + '</span><span>Team B <b>' + (st.scores && st.scores.B || 0) + '</b> · bags ' + (st.bags && st.bags.B || 0) + '</span></div>' +
      '<div class="slw-sptable">' + seatBox(rel(2), 'top') + '<div class="slw-sprow">' + seatBox(rel(1), 'left') + '<div class="slw-spmid">' + (st.leadSuit ? 'Lead: ' + (SUIT[st.leadSuit] || ['?'])[0] : (st.phase === 'playing' ? 'Lead the trick' : '')) + '</div>' + seatBox(rel(3), 'right') + '</div>' + seatBox(rel(0), 'bottom') + '</div>' +
      bidUi + '<div class="slw-sphand">' + hand.map(function (c) { return gpSpHandCard(c, legal.indexOf(c) > -1, c === selectedCard, t.yourTurn && st.phase === 'playing'); }).join('') + '</div>' +
      (legal.length ? '<div class="slw-sp-confirm"><span>' + (selectedCard ? 'Selected ' + esc(selectedCard) + ' · confirm your play' : 'Tap a legal card, then confirm your play') + '</span><button type="button" class="slw-sp-play" data-sp-confirm' + (selectedCard && !GP.moveBusy ? '' : ' disabled') + '>' + (GP.moveBusy ? 'Sending…' : 'Play selected card') + '</button></div>' : '') + '</div>';
    Array.prototype.forEach.call(host.querySelectorAll('[data-bid]'), function (b) { b.onclick = function () { gpMove({ 'move[action]': 'bid', 'move[bid]': b.getAttribute('data-bid') }); }; });
    Array.prototype.forEach.call(host.querySelectorAll('[data-sp-card]'), function (c) { c.onclick = function () { if (GP.moveBusy) return; GP.spSel = c.getAttribute('data-sp-card') || ''; paintServerSP(t); }; });
    var playCard = host.querySelector('[data-sp-confirm]'); if (playCard) playCard.onclick = function () { if (!GP.spSel || legal.indexOf(GP.spSel) < 0 || GP.moveBusy) return; var pending = gpMove({ 'move[action]': 'play', 'move[card]': GP.spSel }); paintServerSP(t); pending.then(function () { if (GP.lastT===t && G.tableId===t.id) paintServerSP(t); }); };
    var myTeam = me % 2 === 1 ? 'A' : 'B', winTeam = Number(t.winner) === 1 ? 'A' : (Number(t.winner) === 2 ? 'B' : '');
    if (done) { var stat = el('#slw-tstat'); stat.textContent = winTeam ? (winTeam === myTeam ? 'Your team wins the game! 🏁' : 'Team ' + winTeam + ' takes it.') : 'Game over — a tie.'; stat.className = 'slw-ttt-status' + (winTeam === myTeam ? ' win' : ' lose'); if (winTeam === myTeam) sendArena('🏁', 'won a Spades game in the arena', 'm' + G.tableId + '-end'); }
    else gpStatus(t, st.phase === 'bidding' ? 'Your bid — how many tricks will you take?' : 'Your play — tap a highlighted card', st.phase === 'bidding' ? 'Waiting for bids…' : 'Waiting on ' + esc(seatName(Number(t.turn))) + '…');
  }
  /* ---- wire into the table flow ---- */
  function boardBJ(t) {
    var st = t.state || {};
    var d = st.dealer || { cards: [] };
    var h = '<div class="gp-dealer">Dealer' + (d.down ? '' : ' &middot; ' + (d.total | 0)) + '</div>';
    h += '<div class="slw-sphand">';
    (d.cards || []).forEach(function (c) { h += gpCard(c); });
    if (d.down) { h += '<span class="slw-card" aria-label="Hidden card">?</span>'; }
    h += '</div>';

    var order = st.order || [];
    order.forEach(function (seat) {
      var pl = (st.players || {})[seat] || (st.players || {})[String(seat)];
      if (!pl) { return; }
      var who = (t.players || {})[seat];
      var isYou = Number(seat) === t.yourSeat;
      h += '<div class="gp-dealer" style="text-transform:none;letter-spacing:0">'
         + esc(who ? who.name : 'Seat ' + seat) + (isYou ? ' (you)' : '')
         + ' &middot; <span style="color:#ffb454">' + (pl.chips | 0) + ' chips</span></div>';
      (pl.hands || []).forEach(function (hand, i) {
        var total = 0;
        h += '<div class="slw-sphand">';
        (hand.cards || []).forEach(function (c) { h += gpCard(c); });
        total = bjTotal(hand.cards || []);
        h += '<div class="gp-slot" style="align-self:center;padding-left:8px">' + total
           + (hand.result ? ' &middot; ' + esc(hand.result) : '')
           + (hand.payout ? ' (' + (hand.payout > 0 ? '+' : '') + hand.payout + ')' : '')
           + '</div></div>';
      });
    });

    if (st.phase === 'player' && t.yourTurn) {
      var me = (st.players || {})[t.yourSeat] || (st.players || {})[String(t.yourSeat)];
      var hand = me && me.hands[me.active | 0];
      var two = hand && (hand.cards || []).length === 2;
      var pair = two && bjPairKey(hand.cards[0]) === bjPairKey(hand.cards[1]);
      h += '<div class="gp-acts">'
         + '<button class="slw-gcta" data-bj="hit">Hit</button>'
         + '<button class="slw-gcta gp-ghost" data-bj="stand">Stand</button>'
         + (two ? '<button class="slw-gcta gp-ghost" data-bj="double">Double</button>' : '')
         + (pair && me.hands.length < 2 ? '<button class="slw-gcta gp-ghost" data-bj="split">Split</button>' : '')
         + '</div>';
    }
    if (st.phase === 'settled' && t.yourSeat && !gpDone(t)) {
      h += '<div class="gp-acts"><button class="slw-gcta" data-bj="again">Deal again</button></div>';
    }
    h += '<div class="gp-chiprow">Chips are for scorekeeping only &mdash; they have no cash value.</div>';
    return h;
  }

  function bjTotal(cards) {
    var total = 0, aces = 0;
    cards.forEach(function (c) {
      var r = c.slice(0, -1);
      if (r === 'A') { aces++; total += 11; }
      else if (r === 'T' || r === 'J' || r === 'Q' || r === 'K') { total += 10; }
      else { total += parseInt(r, 10); }
    });
    while (total > 21 && aces > 0) { total -= 10; aces--; }
    return total;
  }
  function bjPairKey(c) {
    var r = c.slice(0, -1);
    return (r === 'J' || r === 'Q' || r === 'K') ? 'T' : r;
  }

  function paintServerBJ(t) {
    gpChrome(t,'Blackjack','♠','♦');
    var host=gpHost('#slw-bj');
    el('#slw-chipopp').querySelector('.n').textContent='Dealer';
    el('#slw-tstat').textContent=gpDone(t)?'Game over':(t.state||{}).phase==='settled'?'Round complete':t.yourTurn?'Your turn':'Waiting for dealer';
    host.innerHTML=boardBJ(t);
    Array.prototype.forEach.call(host.querySelectorAll('[data-bj]'),function(btn){
      btn.onclick=function(){
        if(GP.lastT!==t || gpDone(t) || GP.moveBusy)return;
        gpMove({'move[action]':btn.getAttribute('data-bj')});
      };
    });
  }
  var gpPaintOrig = paintTable;
  paintTable = function (t) {
    /* a poll that started before Leave/forfeit must not repaint a table we already left */
    if (t && t.id && G.tableId && String(t.id) !== String(G.tableId)) return;
    if (t && t.id && !G.tableId) return;
    GP.lastT = t;
    var st = t.status || 'waiting';
    if (st === 'waiting') { paintWait(t); return; }
    gpStopWait();
    if (t.game === 'connect4') { paintServerC4(t); return; }
    if (t.game === 'checkers') { paintServerCK(t); return; }
    if (t.game === 'spades') { paintServerSP(t); return; }
    if(t.game==='blackjack'){paintServerBJ(t);return;}
    gpPaintOrig(t);
  };
  var gpAdoptOrig = adoptTable;
  adoptTable = function (t) {
    if ((t.status || 'waiting') === 'waiting') { if (!GP.lastT || GP.lastT.id !== t.id) GP.waitStart = Date.now(); }
    GP.ckSel = -1; GP.spSel = '';
    gpAdoptOrig(t);
    if ((t.status || 'waiting') === 'waiting' && t.id) gpAlert(t, t.yourSeat === 1 ? 'open' : 'join');
  };
  var gpLeaveOrig = leaveTable;
  leaveTable = gpLeaveOrig;
  startServerGame = function (key, opts) {
    vFormG('/sml-games/v1/matchmake', { game: key, context: 'video', context_id: gpCtx() }).then(function (res) {
      if (!res.ok) { gErr((res.j && res.j.message) || 'Could not open a table.'); return; }
      var t = (res.j && (res.j.table || res.j)) || {};
      if (!t.id) { gErr('The table did not open — try again.'); return; }
      adoptTable(t);
      if (opts && opts.cpu && (t.status || 'waiting') === 'waiting' && t.yourSeat === 1) gpCpu('opponent');
    }).catch(function () { gErr('Could not reach the games desk.'); });
  };
  function gpRenderWide(tables) {
    var lob = el('#slw-glob'); if (!lob) return;
    var old = lob.querySelector('.slw-gwide'); if (old) old.remove();
    var sec = document.createElement('div'); sec.className = 'slw-gopen slw-gwide';
    sec.innerHTML = '<div class="hd"><b>OPEN TABLES IN OTHER LIVE STREAMS</b><span style="font:500 9px/1 \'IBM Plex Mono\',monospace;color:#5d7085">' + tables.length + ' waiting</span></div>' +
      (tables.length ? tables.map(function (t) { var gl = GLYPHS[t.game] || ['▦', '#8fa3b5']; var host = gpPlayers(t).filter(function (s2) { return s2.p; }).map(function (s2) { return gpIsCpu(s2.p) ? '🤖' : '@' + (s2.p.handle || s2.p.name); }).join(', '); return '<div class="slw-gtable"><div class="l"><span class="bg" style="color:' + gl[1] + ';background:' + (GACC[gl[1]] || '#0b1119') + '">' + gl[0] + '</span><div class="bd"><span class="nm">' + esc(t.label || t.game) + ' · ' + (gpPlayers(t).length - gpOpen(t)) + '/' + gpPlayers(t).length + ' seats</span><span class="hs">' + esc(host || 'open') + ' · ' + esc(t.stream || 'another stream') + '</span></div></div><button class="slw-gjoin" data-join="' + t.id + '">Join</button></div>'; }).join('') : '<div class="slw-chat-empty" style="display:block">Nobody is waiting on another stream right now — tables opened here are matched site-wide after 20 seconds.</div>');
    lob.appendChild(sec);
    Array.prototype.forEach.call(sec.querySelectorAll('.slw-gjoin'), function (b) { b.onclick = function () { joinTable(+b.getAttribute('data-join')); }; });
  }
  function gpDecorateTiles() {
    Array.prototype.forEach.call(el('#slw-glob').querySelectorAll('.slw-gtile'), function (tile) {
      var cta = tile.querySelector('.slw-gcta'); if (!cta || tile.querySelector('.slw-gcpu')) return;
      var key = cta.getAttribute('data-gkey'); var g = (G.catalogue || []).filter(function (x) { return x.key === key; })[0];
      if (!g) return;
      if (g.seats === 2) { var b = document.createElement('button'); b.className = 'slw-gcta slw-gcpu'; b.textContent = '🤖 Play vs CPU'; b.onclick = function () { startServerGame(key, { cpu: true }); }; cta.insertAdjacentElement('afterend', b); }
      else if (key === 'spades') { var n = document.createElement('span'); n.className = 'slw-gnote'; n.textContent = '2 vs 2 · CPU partners available'; cta.insertAdjacentElement('afterend', n); }
    });
  }
  /* the original lobby refresh timer still calls the old loadLobby (it captured the function reference), so the
     decorations live in renderLobbyReal itself — every render, whichever caller, gets the CPU buttons + wide list */
  var gpRenderLobbyOrig = renderLobbyReal;
  renderLobbyReal = function (j) {
    /* the server sends scores as an object keyed by game; the original renderer expects an array and threw silently
       (the lobby never painted for anyone with a game record) — normalise before painting */
    if (j && j.scores && !Array.isArray(j.scores)) { j.scores = Object.keys(j.scores).map(function (k) { var v = j.scores[k] || {}; if (typeof v === 'object' && !v.game) v.game = k; return v; }); }
    try { gpRenderLobbyOrig(j); } catch (e) { gErr('Lobby paint failed: ' + e.message); return; }
    gpDecorateTiles(); gpRenderWide(GP.wide || []);
  };
  var lobbyPending=false;
  loadLobby = function () {
    if(SIM || document.hidden || S.tab!==4 || G.mode!=='lobby' || lobbyPending)return;
    lobbyPending=true;
    var room=gpCtx(),id=encodeURIComponent(room);
    function active(){return !document.hidden && G.mode==='lobby' && S.tab===4 && gpCtx()===room;}
    var local=api('/sml-games/v1/lobby?context=video&context_id='+id).then(function(r){
      if(!r.ok || !r.j || !r.j.catalogue)throw Error();
      if(active()){
        var live=el('#slw-glive');
        if(live.textContent.indexOf('Lobby delayed')===0)live.textContent='Lobby connected';
        renderLobbyReal(r.j);
      }
    }).catch(function(){if(active())el('#slw-glive').textContent='Lobby delayed. Retrying automatically.';});
    if(loadLobby.widePending)return local.finally(function(){lobbyPending=false;});
    loadLobby.widePending=true;
    var wide=api('/sml-games-plus/v1/wide?context_id='+id).then(function(r){
      if(!active() || !r.ok || !Array.isArray(r.j && r.j.tables))return;
      GP.wide=r.j.tables;gpRenderWide(GP.wide);
    }).catch(function(){});
    wide.finally(function(){loadLobby.widePending=false;});
    return local.finally(function(){lobbyPending=false;});
  };
  if (!SIM) setInterval(function () { if (S.tab === 4 && G.mode === 'lobby') loadLobby(); }, 8000);

  /* ---------- timers ---------- */
  renderFeed();
  setInterval(function () {
    S.tick++;
    if (S.playing) S.t++;
    if (SIM && P.mode === 'none') { /* local QA simulator only */
      S.viewers = Math.max(1200, S.viewers + Math.round((Math.random() - 0.42) * 14));
      el('#slw-clock').textContent = hms(S.t);
      el('#slw-elapsed').textContent = hms(S.t);
      el('#slw-viewers').textContent = S.viewers.toLocaleString();
      var pct = 62 + (S.t % 240) / 240 * 34;
      el('#slw-pfill').style.width = pct.toFixed(2) + '%';
      el('#slw-phead').style.left = pct.toFixed(2) + '%';
    }
    /* tomato warm-up */
    if (S.tomWarm > 0) {
      S.tomWarm--;
      var wc = el('#slw-twc');
      if (wc) wc.textContent = 'warm-up 0:' + String(S.tomWarm).padStart(2, '0');
      /* the warm-up belongs to the SIM compose only; in real mode this wiped a compose the viewer was
         typing in exactly 60s after page load (found on the phone 2026-09-13) */
      if (S.tomWarm === 0) { paintTomBtn(); if (SIM) { var pop = el('#slw-tom-pop'); if (S.tomStage === 'compose') { pop.innerHTML = ''; S.tomStage = 'idle'; } } }
    }
    /* share morph every ~60s for 3s */
    if (S.shareAnim > 0) { S.shareAnim--; if (S.shareAnim === 0) paintShare(); }
    else if (S.tick > 0 && S.tick % 60 === 20 && !S.shared) { S.shareAnim = 3; paintShare(); }
    /* affiliate flash every ~45s for 5s */
    if (S.affFlash > 0) { S.affFlash--; if (S.affFlash === 0) { el('#slw-aff0').classList.remove('flash'); el('#slw-aff1').classList.remove('flash'); } }
    else if (S.tick > 0 && S.tick % 45 === 0) { S.affFlash = 5; el('#slw-aff0').classList.add('flash'); el('#slw-aff1').classList.add('flash'); }
    /* about auto-flip: disclaimer 30s every 15min */
    var showingDisc = Math.abs(S.aboutDeg / 180) % 2 === 1;
    if (!showingDisc && S.tick > 0 && S.tick % 900 === 0) { S.aboutDeg += 180; S.aboutAuto = S.tick; paintFlip(); }
    else if (showingDisc && S.aboutAuto > 0 && S.tick - S.aboutAuto >= 30) { S.aboutDeg += 180; S.aboutAuto = 0; paintFlip(); }
    /* voice-synced qcard rotation every 9s — SIM only (real detection isn't built) */
    if (SIM && S.tick - qHeard >= 9) {
      var pool = Q5.filter(function (x) { return x !== qSym; });
      qSym = pool[Math.floor(Math.random() * pool.length)];
      qHeard = S.tick;
    }
    if (SIM) paintQ();
    /* orbit drift: one card every 5s */
    if (S.oPlaying && !S.oHover && !S.oLightbox && !document.hidden) {
      var step = 360 / N;
      S.oAngle += step / 5;
      S.oIdx = ((Math.round(S.oAngle / step) % N) + N) % N;
      orbitPaint(true);
    }
    /* ttt countdown */
    if (S.gView === 'match' && !S.tttDone && S.tttLeft > 0) {
      S.tttLeft--;
      var tc = el('#slw-tclk');
      tc.textContent = S.tttLeft + 's';
      tc.classList.toggle('warn', S.tttLeft <= 5);
      if (S.tttLeft <= 0) tttEnd({ w: 'time', line: [] });
    }
    /* real boost round clock */
    if (!SIM && BOOST.d && BOOST.d.open) {
      var bc = el('#slw-bclk');
      if (bc) {
        bc.textContent = boostClock();
        if (BOOST.d.endsAt - Math.floor(Date.now() / 1000) <= 0) loadBoost();
      }
    }
    /* boost countdown + rival drift (SIM demo) */
    if (S.aLeft > 0) {
      S.aLeft--;
      if (S.tick % 2 === 0) S.aRivals = S.aRivals.map(function (r) { return [r[0], r[1] + Math.floor(Math.random() * 9), r[2] + (Math.random() < 0.3 ? 1 : 0)]; });
      if (S.aShared.length > 0) {
        S.aImpr += Math.floor(Math.random() * 3 * S.aShared.length);
        S.aClicks += (Math.random() < 0.12 * S.aShared.length ? 1 : 0);
      }
      if (S.tab === 3) renderBoost();
      if (S.aLeft === 0) { renderPlats(); renderBoost(); }
    }
    /* voice queue sim */
    if (S.vStage === 'queued') {
      S.vWait--;
      if (S.vWait <= 0 && S.queuePos > 1) { S.queuePos--; S.vWait = 3; el('#slw-qpos').textContent = '#' + S.queuePos; }
    }
    /* mic bars */
    if (S.tab === 1) {
      Array.prototype.forEach.call(root.querySelectorAll('#slw-micbars i'), function (b, i) {
        b.style.height = (4 + Math.abs(Math.sin((S.tick * 1.6 + i * 0.9) / 1.4)) * 10).toFixed(1) + 'px';
      });
    }
    /* call banner counters */
    if (S.camScene === 'call' || S.camScene === 'dial') {
      var cv = (398 + (S.tick % 30)).toLocaleString();
      el('#slw-callv').textContent = cv; el('#slw-dialv').textContent = cv;
      el('#slw-dials').textContent = 4 + (S.tick % 22);
    }
    /* recommended pagination every 3min — SIM only (real rail is loadRec's) */
    if (SIM) {
      if (S.tick - S.recAt >= 180) {
        S.recPage = (S.recPage + 1) % 2; S.recAt = S.tick; renderRec();
      }
      var rl = Math.max(0, 180 - (S.tick - S.recAt));
      el('#slw-recmeta').textContent = (S.recPage + 1) + ' / 2 · Next 5 in ' + Math.floor(rl / 60) + ':' + String(rl % 60).padStart(2, '0');
    }
  }, 1000);

  /* SIM ONLY: sample chat cadence ~2.6s, hold on hover, no back-to-back repeats */
  var lastI = -1, lastTop = -1;
  setInterval(function () {
    if (!SIM) return;
    if (S.chatHold || S.thread !== null) return;
    var toThread = Math.random() < 0.3, i;
    do { i = Math.floor(Math.random() * POOL.length); } while (POOL.length > 1 && (i === lastI || (!toThread && i === lastTop)));
    lastI = i;
    if (!toThread) lastTop = i;
    var p = POOL[i];
    if (toThread && S.msgs.length) {
      var mi = Math.floor(Math.random() * S.msgs.length);
      if (!S.msgs[mi].sys) { S.msgs[mi].replies = (S.msgs[mi].replies || []).concat([{ ini: p[0], h: p[1], tx: p[2], at: 'now' }]); renderTop(); }
      return;
    }
    S.msgs.push({ id: 'm' + Date.now(), ini: p[0], h: p[1], tx: p[2], at: 'now', replies: [] });
    S.msgs = S.msgs.slice(-24);
    renderFeed();
  }, 2600);
})();
