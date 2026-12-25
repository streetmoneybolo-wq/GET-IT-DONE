<?php
/**
 * Go Live studio - client script and page renderer.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('sml_gl_script')) {
    function sml_gl_script() {
        return <<<'SMLGLJS'
(function () {
  var cfg = window.smlGoLiveConfig || {};
  // Some cached custom-page renderers insert the config script as inert HTML.
  // Recover the JSON before falling back so nonce, user and source URLs survive.
  if (!window.smlGoLiveConfig) {
    try {
      var inertConfigScript = Array.prototype.slice.call(document.scripts).find(function (script) {
        return (script.textContent || '').indexOf('window.smlGoLiveConfig=') >= 0;
      });
      var configText = inertConfigScript && (inertConfigScript.textContent || '').replace(/^\s*window\.smlGoLiveConfig=/, '').replace(/;\s*$/, '');
      var parsedConfig = configText ? JSON.parse(configText) : null;
      if (parsedConfig && typeof parsedConfig === 'object') { cfg = parsedConfig; }
    } catch (e) {}
  }
  // Keep the chat editor usable while an older cached page config expires.
  if (!cfg.nonce) {
    try {
      var configScript = Array.prototype.slice.call(document.scripts).find(function (script) {
        return (script.textContent || '').indexOf('window.smlGoLiveConfig=') >= 0;
      });
      var nonceMatch = configScript && (configScript.textContent || '').match(/"nonce":"([^"]+)"/);
      if (nonceMatch) { cfg.nonce = nonceMatch[1]; }
    } catch (e) {}
  }
  cfg.chatOverlayEndpoint = cfg.chatOverlayEndpoint || '/wp-json/sml-video-upload-studio/v1/chat-overlay-settings';
  cfg.chatOverlaySettings = cfg.chatOverlaySettings || {};
  cfg.chatOverlayFonts = cfg.chatOverlayFonts || ['Inter'];
  var content = document.getElementById('gl-setup');
  var middle = document.getElementById('gl-middle');
  var rail = document.getElementById('gl-rail');
  var stepper = document.getElementById('gl-steps');
  var autosave = document.getElementById('gl-autosave-label');
  if (!content) { return; }

  var KEY = 'sml-go-live-draft-v1';
  var FRESH_AFTER_SCHEDULE_KEY = 'sml-go-live-fresh-after-schedule-v1';
  var GROUP_KEY = 'sml-go-live-group-v1';
  var COMING = 'Coming soon - no backend for this yet';

  var STEPS = [
    { label: 'Name your stream', sub: 'Title and stock' },
    { label: 'Connect your video', sub: 'Your streaming app' },
    { label: 'Who can watch', sub: 'Audience, time, picture' },
    { label: 'Check and go live', sub: 'Start streaming' }
  ];
  var LAST = STEPS.length - 1;

  var AUDIENCES = [
    { key: 'public', label: 'Public', sub: 'Anyone can watch', icon: 'globe' },
    { key: 'unlisted', label: 'Unlisted', sub: 'Only people with the link', icon: 'eye' },
    { key: 'followers', label: 'Followers', sub: 'Only your followers', icon: 'user' },
    { key: 'subscribers', label: 'Subscribers', sub: 'Free subscribers only', icon: 'users' },
    { key: 'premium', label: 'Premium Members', sub: 'Paid members only', icon: 'star' },
    { key: 'group', label: 'Group Only', sub: 'Selected groups', icon: 'groups' }
  ];

  var ENGAGEMENT = [
    { key: 'chat', label: 'Live Chat', icon: 'chat' },
    { key: 'polls', label: 'Live Polls', icon: 'poll' },
    { key: 'emotes', label: 'Emotes', icon: 'smile' },
    { key: 'qa', label: 'Live Q&A', icon: 'help' },
    { key: 'viewers', label: 'Viewer Count', icon: 'eye' }
  ];

  var MONETIZATION = [
    { key: 'superchat', label: 'Super Chat', icon: 'chat' },
    { key: 'stickers', label: 'Super Stickers', icon: 'smile' },
    { key: 'memberships', label: 'Memberships', icon: 'star' },
    { key: 'affiliate', label: 'Affiliate Links', icon: 'link' }
  ];

  function defaults() {
    return {
      step: 0, wiz: 2, more: {}, advanced: false,
      title: '', description: '',
      category: 'Finance / Stock Market',
      contentType: 'Live Market Analysis',
      ticker: '', tickerName: '', related: [],
      thumbUrl: '',
      schedule: 'now', scheduleDate: '', scheduleTime: '',
      audience: 'public',
      groupId: 0, groupName: '',
      scene: 'camera',
      videoDeviceId: '', audioDeviceId: '',
      resolution: '1280x720', framerate: 30,
      echoCancel: true, noiseSuppress: true,
      engagement: { chat: true, polls: true, emotes: true, qa: true, viewers: true },
      monetization: { superchat: false, stickers: false, memberships: false, affiliate: false },
      orbitCards: Array.isArray(cfg.orbitSettings && cfg.orbitSettings.items) ? cfg.orbitSettings.items.slice(0, 3) : [],
      orbitEnabled: !!(cfg.orbitSettings && cfg.orbitSettings.enabled),
      live: null
    };
  }

  var draft = defaults();
  var stream = null;
  var recorder = null;
  var recordedChunks = [];
  var devices = { video: [], audio: [] };
  var groups = [];
  var quote = null;
  var movers = [];
  // Market cards update independently of the studio preview.  Never use a
  // full render for timed refreshes: that would replace <video>, detach the
  // active MediaStream and make the camera flash.
  var previewMarketRefreshTimer = null;
  var lastMoversRefreshAt = 0;
  var audioCtx = null, analyser = null, meterRaf = null;
  var pollTimer = null;
  var goBusy = false;   /* one Go Live request at a time: a second click while the first is on its way does nothing */
  var liveStats = { viewers: 0, startedAt: 0 };
  var moneySettings = cfg.monetizationSettings || null;
  var moneyCapabilities = { superchat: true, stickers: false, memberships: true, affiliate: true };
  var overlaySettings = normalizeOverlay(cfg.chatOverlaySettings || {});
  /* The dashboard and the Watch Page deliberately use one creator-handle room. */
  var creatorChat = { items: [], seen: {}, timer: null, busy: false, loaded: false };

  /* ---------------- utils ---------------- */

  /* A message on the page instead of a browser alert box: it does not stop the page, it reads as part of the studio, and it clears itself. */
  var sayTimer = null;
  function say(message) {
    var el = document.getElementById('gl-say');
    if (!el) { el = document.createElement('div'); el.id = 'gl-say'; el.setAttribute('role', 'alert'); el.setAttribute('aria-live', 'assertive'); document.body.appendChild(el); }
    el.textContent = String(message == null ? '' : message);
    el.classList.add('gl-say-on');
    window.clearTimeout(sayTimer);
    sayTimer = window.setTimeout(function () { el.classList.remove('gl-say-on'); }, 7000);
  }
  function copyText(value, done) {
    var ok = function () { if (done) { done(); } };
    var old = function () {
      try { var ta = document.createElement('textarea'); ta.value = value; ta.setAttribute('readonly', ''); ta.style.cssText = 'position:fixed;left:-9999px;top:0'; document.body.appendChild(ta); ta.select(); var worked = document.execCommand('copy'); ta.remove(); if (worked) { ok(); } else { say('Copy did not work in this browser. Select the text in the box and copy it by hand.'); } }
      catch (error) { say('Copy did not work in this browser. Select the text in the box and copy it by hand.'); }
    };
    if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(value).then(ok, old); } else { old(); }
  }

  function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function compact(n) {
    n = Number(n) || 0;
    if (n >= 1e6) { return (n / 1e6).toFixed(1).replace(/\.0$/, '') + 'M'; }
    if (n >= 1e3) { return (n / 1e3).toFixed(1).replace(/\.0$/, '') + 'K'; }
    return String(Math.round(n));
  }

  function clock(seconds) {
    seconds = Math.max(0, Math.floor(seconds));
    var h = Math.floor(seconds / 3600);
    var m = Math.floor((seconds % 3600) / 60);
    var s = seconds % 60;
    var pad = function (v) { return v < 10 ? '0' + v : String(v); };
    return (h ? h + ':' : '') + pad(m) + ':' + pad(s);
  }

  function money(v) {
    return Number(v).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function overlayDefaults() {
    return {
      enabled: false, position: 'bottom_left', x: 4, y: 64, width: 430,
      max_messages: 5, font_family: 'Inter', font_size: 18, font_weight: 600,
      text_color: '#f4f7fb', name_color: '#5eead4', accent_color: '#22d97a',
      background_color: '#07111c', background_opacity: 82, corner_radius: 16,
      padding: 14, message_gap: 8, animation: 'slide', display_seconds: 14,
      show_avatars: true, show_timestamps: false, show_badges: true,
      show_superchats: true, show_subscriber_count: false, auto_contrast: true, compact_mode: false, hide_links: false
    };
  }

  function normalizeOverlay(value) {
    var result = overlayDefaults();
    value = value && typeof value === 'object' ? value : {};
    Object.keys(result).forEach(function (key) {
      if (value[key] !== undefined && value[key] !== null) { result[key] = value[key]; }
    });
    return result;
  }

  function overlayRgba(hex, opacity) {
    var clean = String(hex || '#07111c').replace('#', '');
    var n = parseInt(clean, 16);
    if (!isFinite(n)) { n = 0x07111c; }
    return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + (Number(opacity) / 100) + ')';
  }

  function overlaySafeText(settings) {
    if (!settings.auto_contrast || Number(settings.background_opacity) < 45) { return settings.text_color; }
    var n = parseInt(String(settings.background_color || '#07111c').replace('#', ''), 16);
    var lum = ((((n >> 16) & 255) * 299) + (((n >> 8) & 255) * 587) + ((n & 255) * 114)) / 255000;
    return lum > .62 ? '#07111c' : '#f7fbff';
  }

  function overlayPlacement(settings) {
    var map = {
      top_left: [4, 4], top_center: [50, 4], top_right: [96, 4],
      middle_left: [4, 42], middle_right: [96, 42],
      bottom_left: [4, 64], bottom_center: [50, 64], bottom_right: [96, 64]
    };
    var point = settings.position === 'custom' ? [settings.x, settings.y] : (map[settings.position] || map.bottom_left);
    return {
      left: point[0],
      top: point[1],
      tx: point[0] === 50 ? -50 : (point[0] > 50 ? -100 : 0),
      ty: point[1] > 50 ? -100 : 0
    };
  }

  function ensureOverlayFont(font) {
    var id = 'sml-overlay-font-' + String(font).toLowerCase().replace(/[^a-z0-9]+/g, '-');
    if (document.getElementById(id)) { return; }
    var link = document.createElement('link');
    link.id = id;
    link.rel = 'stylesheet';
    link.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(String(font)).replace(/%20/g, '+') + ':wght@400;500;600;700;800&display=swap';
    document.head.appendChild(link);
  }

  function overlayPreviewMarkup(stage) {
    if (!overlaySettings.enabled && !stage) { return ''; }
    ensureOverlayFont(overlaySettings.font_family);
    var s = overlaySettings;
    var p = overlayPlacement(s);
    var avatar = cfg.avatar || cfg.defaultThumbnail || '';
    var samples = [
      { name: cfg.displayName || 'Host', text: 'Welcome to the live market breakdown.', badge: 'Host' },
      { name: 'MarketWatcher', text: '$NVDA is testing the key level now.', badge: '' },
      { name: 'TopSupporter', text: 'Great explanation - watching volume here.', badge: 'Super Chat' }
    ];
    var safeText = overlaySafeText(s);
    var rootStyle = 'left:' + p.left + '%;top:' + p.top + '%;transform:translate(' + p.tx + '%,' + p.ty + '%);'
      + 'width:min(' + Number(s.width) + 'px,92%);gap:' + Number(s.message_gap) + 'px;'
      + 'font-family:&quot;' + esc(s.font_family) + '&quot;,sans-serif;font-size:' + Number(s.font_size) + 'px;font-weight:' + Number(s.font_weight) + ';';
    return '<div class="gl-chat-overlay-preview" data-overlay-live-preview style="' + rootStyle + '">'
      + (s.show_subscriber_count ? '<div class="gl-overlay-subscriber-count">12,480 subscribers</div>' : '')
      + samples.slice(-Number(s.max_messages)).map(function (message, index) {
        var showAvatar = s.show_avatars && avatar;
        var isSuper = index === samples.length - 1;
        return '<article class="' + (showAvatar ? '' : 'no-avatar') + '" style="gap:' + (s.compact_mode ? 7 : 10) + 'px;padding:' + Number(s.padding)
          + 'px;border-radius:' + Number(s.corner_radius) + 'px;background:' + overlayRgba(s.background_color, s.background_opacity)
          + ';color:' + esc(safeText) + ';border-left:' + (isSuper ? '3px solid ' + esc(s.accent_color) : '0') + '">'
          + (showAvatar ? '<img src="' + esc(avatar) + '" width="' + (s.compact_mode ? 30 : 38) + '" height="' + (s.compact_mode ? 30 : 38) + '" alt="">' : '')
          + '<div><div><b style="color:' + esc(s.name_color) + '">' + esc(message.name) + '</b>'
          + (s.show_badges && message.badge ? '<small class="badge" style="color:' + esc(s.accent_color) + '">' + esc(message.badge) + '</small>' : '')
          + (s.show_timestamps ? '<small style="opacity:.7;margin-left:7px">9:42 PM</small>' : '') + '</div>'
          + '<p>' + esc(message.text) + '</p></div></article>';
      }).join('') + '</div>';
  }

  function icon(name, size) {
    var s = size || 18;
    var p = {
      globe: '<circle cx="12" cy="12" r="8.6"/><path d="M3.6 12h16.8M12 3.4c2.2 2.4 3.4 5.4 3.4 8.6S14.2 18.2 12 20.6c-2.2-2.4-3.4-5.4-3.4-8.6S9.8 5.8 12 3.4z"/>',
      eye: '<path d="M2.4 12S6 5.6 12 5.6 21.6 12 21.6 12 18 18.4 12 18.4 2.4 12 2.4 12z"/><circle cx="12" cy="12" r="2.8"/>',
      user: '<circle cx="12" cy="8.4" r="3.6"/><path d="M5 20c0-3.4 3.1-5.6 7-5.6s7 2.2 7 5.6"/>',
      users: '<circle cx="9" cy="8.4" r="3.4"/><path d="M3 19.4c0-3.1 2.7-5.2 6-5.2s6 2.1 6 5.2"/><path d="M16.4 5.6a3.4 3.4 0 0 1 0 6.4M17.6 14.6c2 .7 3.4 2.4 3.4 4.8"/>',
      star: '<path d="M12 3.8l2.6 5.3 5.8.8-4.2 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.6 9.9l5.8-.8z"/>',
      groups: '<circle cx="8.4" cy="9" r="3"/><circle cx="16" cy="9" r="3"/><path d="M3 18.6c0-2.6 2.4-4.2 5.4-4.2s5.4 1.6 5.4 4.2M15 14.6c3 0 6 1.6 6 4"/>',
      chat: '<path d="M20.4 12.4c0 3.9-3.8 7-8.4 7-1 0-2-.2-2.9-.5L4 20.4l1.6-4.2c-.8-1.1-1.3-2.4-1.3-3.8 0-3.9 3.8-7 8.4-7s7.7 3.1 7.7 7z"/>',
      poll: '<path d="M5 19V5M9.6 19v-7M14.2 19V8.6M18.8 19v-4.4M4 20.4h16"/>',
      smile: '<circle cx="12" cy="12" r="8.6"/><path d="M8.6 14.2a4.4 4.4 0 0 0 6.8 0M9.4 9.6h.01M14.6 9.6h.01"/>',
      help: '<circle cx="12" cy="12" r="8.8"/><path d="M9.6 9.6a2.5 2.5 0 1 1 3.3 2.4c-.6.2-.9.8-.9 1.4v.4M12 16.8h.01"/>',
      link: '<path d="M10.4 13.6a3.6 3.6 0 0 0 5.4.4l2.4-2.4a3.6 3.6 0 0 0-5.1-5.1l-1.4 1.3"/><path d="M13.6 10.4a3.6 3.6 0 0 0-5.4-.4l-2.4 2.4a3.6 3.6 0 0 0 5.1 5.1l1.4-1.3"/>',
      check: '<path d="M4.8 12.6l4.6 4.6L19.2 7"/>',
      checkCircle: '<circle cx="12" cy="12" r="8.8"/><path d="M8.2 12.4l2.6 2.6 5-5.2"/>',
      arrow: '<path d="M4.8 12h14.4M13.2 6l6 6-6 6"/>',
      back: '<path d="M19.2 12H4.8M10.8 6l-6 6 6 6"/>',
      cam: '<rect x="2.8" y="6" width="13" height="12" rx="2.4"/><path d="M16.4 11l4.8-3v8l-4.8-3z"/>',
      mic: '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.4 11.6a6.6 6.6 0 0 0 13.2 0M12 18.2V21"/>',
      screen: '<rect x="2.8" y="4.6" width="18.4" height="12.6" rx="2.4"/><path d="M8.4 20.4h7.2"/>',
      upload: '<path d="M12 15.6V4.4M8 8.4L12 4.4l4 4"/><path d="M4.4 15.2v3.2a1.6 1.6 0 0 0 1.6 1.6h12a1.6 1.6 0 0 0 1.6-1.6v-3.2"/>',
      frame: '<rect x="3" y="5" width="18" height="14" rx="2.4"/><circle cx="8.6" cy="10" r="1.6"/><path d="M4.2 17.4l4.8-4.6 3.4 3.2 3-2.8 4.4 4.2"/>',
      wand: '<path d="M4 20l9.6-9.6M15.2 4.2l.9 2.1 2.1.9-2.1.9-.9 2.1-.9-2.1-2.1-.9 2.1-.9zM19.4 12.6l.6 1.4 1.4.6-1.4.6-.6 1.4-.6-1.4-1.4-.6 1.4-.6z"/>',
      rocket: '<path d="M12.4 3.6c3.6 0 7 3.4 7 7 0 4.6-4.4 8.4-7 10-2.6-1.6-7-5.4-7-10 0-3.6 3.4-7 7-7z"/><circle cx="12.4" cy="10" r="2.2"/>',
      key: '<circle cx="8" cy="15" r="3.6"/><path d="M10.6 12.4L20 3M17.2 5.8l2 2M15 8l2 2"/>',
      rec: '<circle cx="12" cy="12" r="8.6"/><circle cx="12" cy="12" r="3.4" fill="currentColor"/>',
      test: '<circle cx="12" cy="12" r="8.6"/><path d="M12 7.6v8.8M7.6 12h8.8"/>',
      bell: '<path d="M18 15.5V10a6 6 0 1 0-12 0v5.5L4.5 18h15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>',
      stop: '<rect x="6" y="6" width="12" height="12" rx="2"/>',
      signal: '<path d="M4 18v-3M9.4 18V11M14.8 18V7M20.2 18V4"/>',
      clock: '<circle cx="12" cy="12" r="8.6"/><path d="M12 7v5.4l3.4 2"/>',
      settings: '<circle cx="12" cy="12" r="3.1"/><path d="M19.4 14.4a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-2.7 1.1v.2a2 2 0 1 1-4 0v-.1a1.6 1.6 0 0 0-2.8-1.1l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0-1.1-2.7h-.2a2 2 0 1 1 0-4h.1a1.6 1.6 0 0 0 1.1-2.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 2.7-1.1v-.2a2 2 0 1 1 4 0v.1a1.6 1.6 0 0 0 2.8 1.1l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0 1.1 2.7h.2a2 2 0 1 1 0 4h-.1a1.6 1.6 0 0 0-1.4 1z"/>'
    };
    return '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' + (p[name] || '') + '</svg>';
  }

  function api(url, options) {
    options = options || {};
    var headers = { 'Accept': 'application/json' };
    if (options.json) { headers['Content-Type'] = 'application/json'; }
    if (cfg.nonce) { headers['X-WP-Nonce'] = cfg.nonce; }
    var controller = new AbortController();
    var timeout = setTimeout(function(){controller.abort();}, options.body ? 120000 : (options.method ? 30000 : 12000));
    return fetch(url, {
      signal: controller.signal,
      method: options.method || 'GET',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: headers,
      body: options.json ? JSON.stringify(options.json) : options.body
    }).then(function (response) {
      return response.json().catch(function () { throw new Error('No confirmation received. Check the current status before retrying.'); }).then(function (payload) {
        if (!response.ok) {
          var error = new Error((payload && payload.message) || 'Request failed.');
          error.status = response.status;
          throw error;
        }
        if (!payload || typeof payload !== 'object' || payload.ok===false || payload.success===false) throw new Error('Unexpected response. Check the current status.');
        return payload;
      });
    }).finally(function(){clearTimeout(timeout);});
  }

  function save() {
    var copy = {};
    Object.keys(draft).forEach(function (k) {
      if (k === 'orbitCards') {
        copy[k] = (draft[k] || []).map(function (item) { return { url: item.url || '', title: item.title || '', subtitle: item.subtitle || '', link: item.link || '' }; });
      } else {
        copy[k] = draft[k];
      }
    });
    try {
      window.localStorage.setItem(KEY, JSON.stringify(copy));
      if (autosave) { autosave.textContent = 'Draft saved just now'; }
    } catch(error){if(autosave)autosave.textContent='Draft could not be saved on this device';}
  }

  function clearSavedSetup() {
    try { window.localStorage.removeItem(KEY); } catch (error) { /* storage blocked */ }
  }

  function markFreshSetupRequired() {
    clearSavedSetup();
    try { window.sessionStorage.setItem(FRESH_AFTER_SCHEDULE_KEY, '1'); } catch (error) { /* storage blocked */ }
  }

  function resetNewStreamSetup() {
    if (pollTimer) { window.clearInterval(pollTimer); pollTimer = null; }
    stopCreatorChat();
    stopStream();
    clearSavedSetup();
    draft = defaults();
    liveStats = { viewers: 0, startedAt: 0 };
    if (autosave) { autosave.textContent = 'New stream setup'; }
    render();
  }

  function consumeFreshSetupRequirement() {
    var required = false;
    try {
      required = window.sessionStorage.getItem(FRESH_AFTER_SCHEDULE_KEY) === '1';
      if (required) { window.sessionStorage.removeItem(FRESH_AFTER_SCHEDULE_KEY); }
    } catch(error){if(autosave)autosave.textContent='Draft could not be saved on this device';}
    if (!required) { return false; }
    resetNewStreamSetup();
    return true;
  }

  function clearSetupIfServerHasScheduledStream() {
    return api(scheduledLiveEndpoint() + '?_fresh_setup=' + Date.now())
      .then(function (payload) {
        var scheduled = payload && payload.scheduled_live;
        if (scheduled && scheduled.status === 'scheduled') {
          try { window.sessionStorage.removeItem(FRESH_AFTER_SCHEDULE_KEY); } catch (error) { /* storage blocked */ }
          resetNewStreamSetup();
          return true;
        }
        return false;
      })
      .catch(function () { return false; });
  }

  function syncOrbitSettings() {
    if (!cfg.orbitEndpoint) { return Promise.resolve(null); }
    var items = (draft.orbitCards || []).filter(function (item) { return item && item.url; }).slice(0, 3).map(function (item) {
      return { url: item.url, title: item.title || '', subtitle: item.subtitle || '', link: item.link || '' };
    });
    return api(cfg.orbitEndpoint, { method: 'POST', json: { enabled: !!draft.orbitEnabled && items.length > 0, items: items } });
  }

  function moneyEnabled(key) {
    if (!moneySettings) { return !!draft.monetization[key]; }
    var map = {
      superchat: 'superchat_enabled',
      stickers: 'stickers_enabled',
      memberships: 'memberships_enabled',
      affiliate: 'affiliate_enabled'
    };
    return !!moneySettings[map[key]];
  }

  function loadMonetizationSettings(openAfter) {
    if (!cfg.monetizationEndpoint) { return Promise.resolve(null); }
    return api(cfg.monetizationEndpoint).then(function (payload) {
      moneySettings = payload.settings || {};
      moneyCapabilities = payload.capabilities || moneyCapabilities;
      MONETIZATION.forEach(function (item) {
        draft.monetization[item.key] = moneyEnabled(item.key);
      });
      save();
      render();
      if (openAfter) { openMonetization(); }
      return payload;
    }).catch(function (error) {
      if (openAfter) { say('Could not load monetization settings: ' + error.message); }
      return null;
    });
  }

  /* Voice Super Chat prices + YouTube-style levels (owner design 2026-09-15) */
  var LEVEL_DEFAULTS = [[1, 'Blue', '#1e88e5'], [20, 'Cyan', '#00bcd4'], [50, 'Green', '#1de9b6'], [100, 'Yellow', '#ffca28'], [250, 'Orange', '#f57c00'], [500, 'Magenta', '#e91e63'], [1000, 'Red', '#e62117']];
  function levelRowsMarkup() {
    var levels = (moneySettings && Array.isArray(moneySettings.superchat_levels) && moneySettings.superchat_levels.length)
      ? moneySettings.superchat_levels
      : LEVEL_DEFAULTS.map(function (l) { return { min: l[0], label: l[1], color: l[2] }; });
    var rows = '';
    for (var i = 0; i < 10; i++) {
      var lv = levels[i] || { min: '', label: '', color: '#1e88e5' };
      rows += '<div class="gl-level-row" style="display:grid;grid-template-columns:1fr 1.4fr 64px;gap:8px;align-items:end">'
        + '<label>From LB<input type="number" name="level_min_' + i + '" min="1" max="1000000" value="' + esc(lv.min) + '" placeholder="' + (i < LEVEL_DEFAULTS.length ? LEVEL_DEFAULTS[i][0] : 'blank = unused') + '"></label>'
        + '<label>Level name<input name="level_label_' + i + '" maxlength="24" value="' + esc(lv.label) + '"></label>'
        + '<label>Color<input type="color" name="level_color_' + i + '" value="' + esc(lv.color || '#1e88e5') + '"></label></div>';
    }
    return '<div class="gl-wide" style="display:flex;flex-direction:column;gap:6px">' + rows + '</div>';
  }
  function levelsPayload(data) {
    var out = [];
    for (var i = 0; i < 10; i++) {
      var min = Number(data.get('level_min_' + i) || 0);
      if (!min) { continue; }
      out.push({ min: min, label: String(data.get('level_label_' + i) || '').trim(), color: String(data.get('level_color_' + i) || '#1e88e5') });
    }
    return out;
  }
  function moneyValue(key, fallback) {
    if (!moneySettings || moneySettings[key] === undefined || moneySettings[key] === null) {
      return fallback || '';
    }
    return moneySettings[key];
  }

  function membershipValue(category, key, fallback) {
    var section = moneySettings && moneySettings[category + '_membership'];
    if (!section || section[key] === undefined || section[key] === null) { return fallback; }
    return section[key];
  }

  function membershipPlan(category, slug) {
    var section = moneySettings && moneySettings[category + '_membership'];
    var plans = section && section.plans;
    return plans && plans[slug] ? plans[slug] : {};
  }

  function membershipPlansMarkup(category) {
    var plans = [
      ['month_1', '1 month', 'Required minimum'],
      ['month_3', '3 months', ''],
      ['month_6', '6 months', ''],
      ['year_1', '1 year', ''],
      ['lifetime', 'Lifetime', 'One-time access']
    ];
    return '<div class="gl-membership-plans"><div class="gl-membership-plan-head"><b>Duration</b><b>Offer</b><b>Price (USD)</b></div>'
      + plans.map(function (item) {
        var plan = membershipPlan(category, item[0]);
        var checked = item[0] === 'month_1' || !!plan.enabled;
        var dollars = Number(plan.price_cents || 0) / 100;
        return '<div class="gl-membership-plan">'
          + '<span><b>' + esc(item[1]) + '</b>' + (item[2] ? '<small>' + esc(item[2]) + '</small>' : '') + '</span>'
          + '<label class="gl-money-toggle"><input type="checkbox" name="' + category + '_plan_' + item[0] + '_enabled"'
          + (checked ? ' checked' : '') + (item[0] === 'month_1' ? ' disabled' : '') + '>Enabled</label>'
          + '<label class="gl-price-input"><span>$</span><input type="number" name="' + category + '_plan_' + item[0] + '_price" min="0.50" max="1000000" step="0.01" value="' + esc(dollars.toFixed(2)) + '"></label>'
          + '</div>';
      }).join('') + '</div>';
  }

  function membershipCategoryMarkup(category, title, description) {
    var isContent = category === 'content';
    var enabled = !!membershipValue(category, 'enabled', false);
    return '<section class="gl-money-module gl-membership-category' + (enabled ? ' is-active' : '') + '">'
      + '<div class="gl-money-module-head">' + icon(isContent ? 'cam' : 'users', 21) + '<span><b>' + esc(title) + '</b>'
      + '<small>' + esc(description) + '</small></span>'
      + '<label class="gl-money-toggle"><input type="checkbox" name="' + category + '_membership_enabled"' + (enabled ? ' checked' : '') + '>Enabled</label></div>'
      + '<div class="gl-money-fields"><label>Membership name<input name="' + category + '_membership_name" maxlength="80" value="'
      + esc(membershipValue(category, 'name', title)) + '"></label>'
      + '<label>Checkout URL<input type="url" name="' + category + '_membership_checkout_url" value="'
      + esc(membershipValue(category, 'checkout_url', '')) + '" placeholder="https://stockmarketloop.com/..."></label>'
      + '<label class="gl-wide">Public description<textarea name="' + category + '_membership_description" maxlength="400">'
      + esc(membershipValue(category, 'description', '')) + '</textarea></label></div>'
      + (isContent
        ? '<div class="gl-benefit-grid">'
          + '<label><input type="checkbox" name="content_members_only_live"' + (membershipValue('content', 'members_only_live', true) ? ' checked' : '') + '>Members-only live streams</label>'
          + '<label><input type="checkbox" name="content_members_only_videos"' + (membershipValue('content', 'members_only_videos', true) ? ' checked' : '') + '>Members-only videos</label>'
          + '<label><input type="checkbox" name="content_callin_credits_enabled"' + (membershipValue('content', 'callin_credits_enabled', false) ? ' checked' : '') + '>Include creator call-in credits</label>'
          + '<label>Credits per renewal<input type="number" name="content_callin_credits_per_renewal" min="1" max="100" value="' + esc(membershipValue('content', 'callin_credits_per_renewal', 1)) + '"></label>'
          + '<label>Seconds per credit<input type="number" name="content_callin_seconds_per_credit" min="15" max="300" step="5" value="' + esc(membershipValue('content', 'callin_seconds_per_credit', 30)) + '"></label>'
          + '<p class="gl-wide gl-credit-rule">Credits reset to this amount on every renewal. They never stack, transfer, or work in another creator&apos;s live room. Lifetime plans receive the allowance once.</p></div>'
        : '')
      + membershipPlansMarkup(category) + '</section>';
  }

  function closeMonetization() {
    var modal = document.getElementById('gl-money-modal');
    if (modal) { modal.remove(); }
  }

  function openMonetization() {
    if (!moneySettings) { loadMonetizationSettings(true); return; }
    closeMonetization();

    var modal = document.createElement('div');
    modal.id = 'gl-money-modal';
    modal.className = 'gl-money-modal';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-labelledby', 'gl-money-title');
    modal.innerHTML = '<div class="gl-money-dialog">'
      + '<div class="gl-money-head"><div><h2 id="gl-money-title">Manage Monetization</h2>'
      + '<p>Choose how this creator account earns during live streams. Changes become the default for new streams.</p></div>'
      + '<button type="button" class="gl-money-close" data-money-close aria-label="Close monetization settings">&times;</button></div>'
      + '<form class="gl-money-form" data-money-form>'
      + '<section class="gl-money-module' + (moneyEnabled('superchat') ? ' is-active' : '') + '">'
      + '<div class="gl-money-module-head">' + icon('chat', 21) + '<span><b>Super Chat</b>'
      + '<small>Viewers highlight messages with Loop Bucks. Payments are recorded in the live-room ledger.</small></span>'
      + '<label class="gl-money-toggle"><input type="checkbox" name="superchat_enabled"' + (moneyEnabled('superchat') ? ' checked' : '') + '>Enabled</label></div>'
      + '<div class="gl-money-fields"><label>Minimum Loop Bucks<input type="number" name="superchat_min_loop_bucks" min="1" max="1000" value="' + esc(moneyValue('superchat_min_loop_bucks', 5)) + '"></label>'
      + '<label>Maximum Loop Bucks<input type="number" name="superchat_max_loop_bucks" min="1" max="10000" value="' + esc(moneyValue('superchat_max_loop_bucks', 500)) + '"></label>'
      + '<label class="gl-wide">Message character limit<input type="number" name="superchat_message_limit" min="40" max="500" value="' + esc(moneyValue('superchat_message_limit', 200)) + '"></label></div></section>'
      + '<section class="gl-money-module' + (moneyValue('voice_enabled', true) ? ' is-active' : '') + '">'
      + '<div class="gl-money-module-head">' + icon('chat', 21) + '<span><b>Voice Super Chat</b>'
      + '<small>Viewers record a voice message. You listen privately in the Voice Queue; approve it and it plays on the stream with the amount shown to everyone. Set the price for each length.</small></span>'
      + '<label class="gl-money-toggle"><input type="checkbox" name="voice_enabled"' + (moneyValue('voice_enabled', true) ? ' checked' : '') + '>Enabled</label></div>'
      + '<div class="gl-money-fields"><label>15 seconds · Loop Bucks<input type="number" name="voice_price_15" min="1" max="100000" value="' + esc(moneyValue('voice_price_15', 500)) + '"></label>'
      + '<label>20 seconds · Loop Bucks<input type="number" name="voice_price_20" min="1" max="100000" value="' + esc(moneyValue('voice_price_20', 2000)) + '"></label>'
      + '<label>30 seconds · Loop Bucks<input type="number" name="voice_price_30" min="1" max="100000" value="' + esc(moneyValue('voice_price_30', 5000)) + '"></label></div></section>'
      + '<section class="gl-money-module is-active"><div class="gl-money-module-head">' + icon('chat', 21) + '<span><b>Super Chat levels</b>'
      + '<small>Like YouTube: the Loop Bucks amount decides the level. The level name and color show in chat and on the stream when a Super Chat plays. Leave a row blank to drop it.</small></span></div>'
      + '<div class="gl-money-fields">' + levelRowsMarkup() + '</div></section>'
      + '<section class="gl-money-module is-soon"><div class="gl-money-module-head">' + icon('smile', 21)
      + '<span><b>Super Stickers</b><small>Sticker purchasing is not active yet. This stays off until fulfillment and refund handling are connected.</small></span>'
      + '<label class="gl-money-toggle"><input type="checkbox" disabled>Unavailable</label></div></section>'
      + '<div class="gl-membership-intro"><b>Membership products</b><span>Content access and group access are separate products. Set each duration and price directly.</span></div>'
      + membershipCategoryMarkup('content', 'Content Membership', 'Sell members-only live streams and videos, with optional creator-specific call-in credits.')
      + membershipCategoryMarkup('server_group', 'Server / Group Membership', 'Sell access to a creator server or StockMarketLoop group separately from content access.')
      + '<section class="gl-money-module' + (moneyEnabled('affiliate') ? ' is-active' : '') + '">'
      + '<div class="gl-money-module-head">' + icon('link', 21) + '<span><b>Affiliate Link</b>'
      + '<small>Add one clearly disclosed sponsor or affiliate destination to the live watch experience.</small></span>'
      + '<label class="gl-money-toggle"><input type="checkbox" name="affiliate_enabled"' + (moneyEnabled('affiliate') ? ' checked' : '') + '>Enabled</label></div>'
      + '<div class="gl-money-fields"><label>Link label<input name="affiliate_label" maxlength="80" value="' + esc(moneyValue('affiliate_label', '')) + '" placeholder="Open my broker offer"></label>'
      + '<label>Destination URL<input type="url" name="affiliate_url" value="' + esc(moneyValue('affiliate_url', '')) + '" placeholder="https://"></label>'
      + '<label class="gl-wide">Disclosure<textarea name="affiliate_disclosure" maxlength="300">' + esc(moneyValue('affiliate_disclosure', 'I may earn a commission from qualifying purchases.')) + '</textarea></label></div></section>'
      + '<div class="gl-money-split"><span>Creator revenue share on monetized earnings</span><b>'
      + esc(moneyValue('creator_revenue_percent', 75)) + '% creator / ' + esc(moneyValue('platform_revenue_percent', 25)) + '% platform</b></div>'
      + '<div class="gl-money-feedback" data-money-feedback aria-live="polite"></div>'
      + '<div class="gl-money-actions"><button type="button" class="cs-btn" data-money-close>Cancel</button>'
      + '<button type="submit" class="cs-btn cs-btn-primary">Save Monetization</button></div></form></div>';

    document.body.appendChild(modal);
    var first = modal.querySelector('input:not([disabled])');
    if (first) { first.focus(); }
    modal.addEventListener('click', function (event) {
      if (event.target === modal || event.target.closest('[data-money-close]')) { closeMonetization(); }
    });
    modal.querySelector('[data-money-form]').addEventListener('submit', saveMonetization);
  }

  function membershipPayload(data, category) {
    var slugs = ['month_1', 'month_3', 'month_6', 'year_1', 'lifetime'];
    var plans = {};
    slugs.forEach(function (slug) {
      var dollars = Math.max(0, Number(data.get(category + '_plan_' + slug + '_price') || 0));
      plans[slug] = {
        enabled: slug === 'month_1' || data.has(category + '_plan_' + slug + '_enabled'),
        price_cents: Math.round(dollars * 100)
      };
    });
    var content = category === 'content';
    return {
      enabled: data.has(category + '_membership_enabled'),
      name: String(data.get(category + '_membership_name') || '').trim(),
      description: String(data.get(category + '_membership_description') || '').trim(),
      checkout_url: String(data.get(category + '_membership_checkout_url') || '').trim(),
      members_only_live: content && data.has('content_members_only_live'),
      members_only_videos: content && data.has('content_members_only_videos'),
      callin_credits_enabled: content && data.has('content_callin_credits_enabled'),
      callin_credits_per_renewal: content ? Number(data.get('content_callin_credits_per_renewal') || 1) : 0,
      callin_seconds_per_credit: content ? Number(data.get('content_callin_seconds_per_credit') || 30) : 30,
      plans: plans
    };
  }

  function saveMonetization(event) {
    event.preventDefault();
    var form = event.currentTarget;
    var feedback = form.querySelector('[data-money-feedback]');
    var submit = form.querySelector('[type="submit"]');
    var data = new FormData(form);
    var payload = {
      superchat_enabled: data.has('superchat_enabled'),
      superchat_min_loop_bucks: Number(data.get('superchat_min_loop_bucks') || 5),
      superchat_max_loop_bucks: Number(data.get('superchat_max_loop_bucks') || 500),
      superchat_message_limit: Number(data.get('superchat_message_limit') || 200),
      voice_enabled: data.has('voice_enabled'),
      voice_price_15: Number(data.get('voice_price_15') || 500),
      voice_price_20: Number(data.get('voice_price_20') || 2000),
      voice_price_30: Number(data.get('voice_price_30') || 5000),
      superchat_levels: levelsPayload(data),
      stickers_enabled: false,
      memberships_enabled: data.has('content_membership_enabled') || data.has('server_group_membership_enabled'),
      content_membership: membershipPayload(data, 'content'),
      server_group_membership: membershipPayload(data, 'server_group'),
      affiliate_enabled: data.has('affiliate_enabled'),
      affiliate_label: String(data.get('affiliate_label') || '').trim(),
      affiliate_url: String(data.get('affiliate_url') || '').trim(),
      affiliate_disclosure: String(data.get('affiliate_disclosure') || '').trim()
    };
    submit.disabled = true;
    submit.textContent = 'Saving...';
    feedback.className = 'gl-money-feedback';
    feedback.textContent = 'Saving creator monetization settings...';
    api(cfg.monetizationEndpoint, { method: 'POST', json: payload }).then(function (result) {
      moneySettings = result.settings || payload;
      MONETIZATION.forEach(function (item) { draft.monetization[item.key] = moneyEnabled(item.key); });
      save();
      feedback.textContent = 'Monetization settings saved.';
      submit.textContent = 'Saved';
      render();
      window.setTimeout(closeMonetization, 650);
    }).catch(function (error) {
      feedback.className = 'gl-money-feedback is-error';
      feedback.textContent = error.message;
      submit.disabled = false;
      submit.textContent = 'Save Monetization';
    });
  }

  function closeChatOverlayEditor() {
    var modal = document.getElementById('gl-chat-overlay-modal');
    if (modal) { modal.remove(); }
  }

  function overlayField(label, name, type, min, max, step) {
    var value = overlaySettings[name];
    return '<label class="gl-overlay-field">' + esc(label) + '<input type="' + esc(type) + '" name="' + esc(name) + '" value="' + esc(value)
      + '"' + (min !== '' ? ' min="' + esc(min) + '"' : '') + (max !== '' ? ' max="' + esc(max) + '"' : '')
      + (step !== '' ? ' step="' + esc(step) + '"' : '') + '></label>';
  }

  function overlayCheck(label, name) {
    return '<label><input type="checkbox" name="' + esc(name) + '"' + (overlaySettings[name] ? ' checked' : '') + '>' + esc(label) + '</label>';
  }

  function overlayPositionButtons() {
    var positions = [
      ['top_left', '↖'], ['top_center', '↑'], ['top_right', '↗'],
      ['middle_left', '←'], ['custom', '•'], ['middle_right', '→'],
      ['bottom_left', '↙'], ['bottom_center', '↓'], ['bottom_right', '↘']
    ];
    return '<div class="gl-position-grid">' + positions.map(function (item) {
      return '<button type="button" data-overlay-position="' + item[0] + '" class="' + (overlaySettings.position === item[0] ? 'gl-on' : '')
        + '" title="' + esc(item[0].replace(/_/g, ' ')) + '">' + item[1] + '</button>';
    }).join('') + '</div>';
  }

  function readOverlayForm(form) {
    var data = new FormData(form);
    var numbers = ['x', 'y', 'width', 'max_messages', 'font_size', 'font_weight', 'background_opacity', 'corner_radius', 'padding', 'message_gap', 'display_seconds'];
    var next = normalizeOverlay(overlaySettings);
    ['position', 'font_family', 'text_color', 'name_color', 'accent_color', 'background_color', 'animation'].forEach(function (key) {
      if (data.get(key) !== null) { next[key] = String(data.get(key)); }
    });
    numbers.forEach(function (key) { next[key] = Number(data.get(key) || next[key]); });
    ['enabled', 'show_avatars', 'show_timestamps', 'show_badges', 'show_superchats', 'show_subscriber_count', 'auto_contrast', 'compact_mode', 'hide_links'].forEach(function (key) {
      next[key] = data.has(key);
    });
    overlaySettings = normalizeOverlay(next);
  }

  function paintOverlayEditor(modal) {
    var stage = modal && modal.querySelector('[data-overlay-stage]');
    if (stage) {
      stage.innerHTML = '<div class="gl-overlay-stage-grid"></div>' + overlayPreviewMarkup(true);
      bindOverlayDrag(modal);
    }
    var status = document.querySelector('[data-overlay-status]');
    if (status) {
      status.textContent = overlaySettings.enabled ? 'On' : 'Off';
      status.className = overlaySettings.enabled ? '' : 'gl-off';
    }
  }

  function bindOverlayDrag(modal) {
    var stage = modal.querySelector('[data-overlay-stage]');
    var preview = stage && stage.querySelector('[data-overlay-live-preview]');
    if (!stage || !preview) { return; }
    preview.onpointerdown = function (event) {
      event.preventDefault();
      preview.setPointerCapture(event.pointerId);
      var move = function (moveEvent) {
        var rect = stage.getBoundingClientRect();
        overlaySettings.position = 'custom';
        overlaySettings.x = Math.max(0, Math.min(100, ((moveEvent.clientX - rect.left) / rect.width) * 100));
        overlaySettings.y = Math.max(0, Math.min(100, ((moveEvent.clientY - rect.top) / rect.height) * 100));
        var form = modal.querySelector('[data-overlay-form]');
        form.elements.position.value = 'custom';
        form.elements.x.value = overlaySettings.x.toFixed(1);
        form.elements.y.value = overlaySettings.y.toFixed(1);
        modal.querySelectorAll('[data-overlay-position]').forEach(function (button) {
          button.classList.toggle('gl-on', button.getAttribute('data-overlay-position') === 'custom');
        });
        var p = overlayPlacement(overlaySettings);
        preview.style.left = p.left + '%';
        preview.style.top = p.top + '%';
        preview.style.transform = 'translate(' + p.tx + '%,' + p.ty + '%)';
      };
      var done = function () {
        preview.removeEventListener('pointermove', move);
        preview.removeEventListener('pointerup', done);
        preview.removeEventListener('pointercancel', done);
      };
      preview.addEventListener('pointermove', move);
      preview.addEventListener('pointerup', done);
      preview.addEventListener('pointercancel', done);
    };
  }

  function openChatOverlayEditor() {
    closeChatOverlayEditor();
    var modal = document.createElement('div');
    modal.id = 'gl-chat-overlay-modal';
    modal.className = 'gl-money-modal';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.innerHTML = '<div class="gl-money-dialog gl-overlay-dialog">'
      + '<div class="gl-money-head"><div><h2>On-Screen Live Chat</h2><p>Design the live chat overlay, preview it, and use the signed browser source in OBS.</p></div>'
      + '<button type="button" class="gl-money-close" data-overlay-close aria-label="Close live chat overlay settings">&times;</button></div>'
      + '<form data-overlay-form><div class="gl-overlay-layout"><div class="gl-overlay-controls">'
      + '<section class="gl-overlay-section"><div class="gl-money-module-head" style="margin:0"><span><b>Show chat on stream</b><small>Only active, moderated messages are rendered.</small></span>'
      + '<label class="gl-money-toggle"><input type="checkbox" name="enabled"' + (overlaySettings.enabled ? ' checked' : '') + '>Enabled</label></div></section>'
      + '<section class="gl-overlay-section"><h3>Placement</h3><p>Choose a safe-area preset or drag the preview anywhere.</p><div class="gl-overlay-grid">'
      + '<div>' + overlayPositionButtons() + '<input type="hidden" name="position" value="' + esc(overlaySettings.position) + '"></div>'
      + '<div class="gl-overlay-grid">' + overlayField('Horizontal %', 'x', 'number', 0, 100, .1) + overlayField('Vertical %', 'y', 'number', 0, 100, .1) + '</div></div></section>'
      + '<section class="gl-overlay-section"><h3>Typography</h3><div class="gl-overlay-grid gl-three">'
      + '<label class="gl-overlay-field">Font<select name="font_family">' + (cfg.chatOverlayFonts || ['Inter']).map(function (font) {
        return '<option' + (overlaySettings.font_family === font ? ' selected' : '') + '>' + esc(font) + '</option>';
      }).join('') + '</select></label>'
      + overlayField('Size', 'font_size', 'number', 2, 72, 1)
      + '<label class="gl-overlay-field">Weight<select name="font_weight">' + [400, 500, 600, 700, 800].map(function (weight) {
        return '<option value="' + weight + '"' + (Number(overlaySettings.font_weight) === weight ? ' selected' : '') + '>' + weight + '</option>';
      }).join('') + '</select></label></div></section>'
      + '<section class="gl-overlay-section"><h3>Color &amp; surface</h3><div class="gl-overlay-grid gl-three">'
      + overlayField('Message text', 'text_color', 'color', '', '', '')
      + overlayField('User names', 'name_color', 'color', '', '', '')
      + overlayField('Accent', 'accent_color', 'color', '', '', '')
      + overlayField('Background', 'background_color', 'color', '', '', '')
      + overlayField('Opacity %', 'background_opacity', 'range', 0, 100, 1)
      + overlayField('Corners', 'corner_radius', 'number', 0, 40, 1) + '</div></section>'
      + '<section class="gl-overlay-section"><h3>Layout &amp; motion</h3><div class="gl-overlay-grid gl-three">'
      + overlayField('Width', 'width', 'number', 280, 760, 10)
      + overlayField('Messages', 'max_messages', 'number', 1, 12, 1)
      + overlayField('Display seconds', 'display_seconds', 'number', 3, 120, 1)
      + overlayField('Padding', 'padding', 'number', 6, 32, 1)
      + overlayField('Message gap', 'message_gap', 'number', 0, 24, 1)
      + '<label class="gl-overlay-field">Entrance<select name="animation">' + ['slide', 'fade', 'pop', 'none'].map(function (name) {
        return '<option value="' + name + '"' + (overlaySettings.animation === name ? ' selected' : '') + '>' + esc(name.charAt(0).toUpperCase() + name.slice(1)) + '</option>';
      }).join('') + '</select></label></div></section>'
      + '<section class="gl-overlay-section"><h3>Message intelligence</h3><div class="gl-overlay-checks">'
      + overlayCheck('Show avatars', 'show_avatars') + overlayCheck('Show timestamps', 'show_timestamps')
      + overlayCheck('Show role badges', 'show_badges') + overlayCheck('Highlight Super Chats', 'show_superchats')
      + overlayCheck('Show current subscriber count', 'show_subscriber_count')
      + overlayCheck('Automatic contrast protection', 'auto_contrast') + overlayCheck('Compact mode', 'compact_mode')
      + overlayCheck('Hide links from broadcast', 'hide_links') + '</div></section>'
      + '<div class="gl-overlay-source"><b>OBS Browser Source</b><p>Replace ROOM_ID automatically by starting a stream, then add this URL as a transparent 1920 x 1080 Browser Source.</p>'
      + '<div class="gl-overlay-copy"><input readonly data-overlay-url value="' + esc(String(cfg.chatOverlayUrl || '').replace('ROOM_ID', (draft.live && (draft.live.id || draft.live.room_id)) || 'ROOM_ID')) + '">'
      + '<button type="button" class="cs-btn" data-overlay-copy>Copy URL</button></div></div>'
      + '<div class="gl-overlay-feedback" data-overlay-feedback aria-live="polite"></div>'
      + '<div class="gl-money-actions"><button type="button" class="cs-btn" data-overlay-close>Cancel</button><button type="submit" class="cs-btn cs-btn-primary">Save Overlay</button></div>'
      + '</div><aside class="gl-overlay-stage-wrap"><div class="gl-overlay-stage" data-overlay-stage></div>'
      + '<div class="cs-tip" style="margin-top:12px">Drag the chat stack in the preview. Safe-area limits prevent it from leaving the video frame.</div></aside></div></form></div>';
    document.body.appendChild(modal);
    paintOverlayEditor(modal);

    var form = modal.querySelector('[data-overlay-form]');
    form.addEventListener('input', function () { readOverlayForm(form); paintOverlayEditor(modal); });
    form.addEventListener('change', function () { readOverlayForm(form); paintOverlayEditor(modal); });
    modal.addEventListener('click', function (event) {
      if (event.target === modal || event.target.closest('[data-overlay-close]')) { closeChatOverlayEditor(); return; }
      var position = event.target.closest('[data-overlay-position]');
      if (position) {
        overlaySettings.position = position.getAttribute('data-overlay-position');
        form.elements.position.value = overlaySettings.position;
        modal.querySelectorAll('[data-overlay-position]').forEach(function (button) {
          button.classList.toggle('gl-on', button === position);
        });
        paintOverlayEditor(modal);
        return;
      }
      if (event.target.closest('[data-overlay-copy]')) {
        var input = modal.querySelector('[data-overlay-url]');
        if (navigator.clipboard && input) {
          navigator.clipboard.writeText(input.value).then(function () {
            event.target.closest('[data-overlay-copy]').textContent = 'Copied';
          }).catch(function () {});
        }
      }
    });
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      readOverlayForm(form);
      var feedback = modal.querySelector('[data-overlay-feedback]');
      var submit = form.querySelector('[type="submit"]');
      feedback.textContent = 'Saving live chat overlay...';
      submit.disabled = true;
      api(cfg.chatOverlayEndpoint, { method: 'POST', json: overlaySettings }).then(function (payload) {
        overlaySettings = normalizeOverlay(payload.settings || overlaySettings);
        feedback.textContent = 'Overlay saved. Your preview and OBS source now use these settings.';
        submit.textContent = 'Saved';
        render();
        window.setTimeout(closeChatOverlayEditor, 800);
      }).catch(function (error) {
        feedback.className = 'gl-overlay-feedback is-error';
        feedback.textContent = error.message;
        submit.disabled = false;
        submit.textContent = 'Save Overlay';
      });
    });
  }

  function syncRoomMonetization() {
    if (!draft.live || !cfg.voiceSettingsEndpoint) { return Promise.resolve(); }
    var roomId = draft.live.id || draft.live.room_id || draft.live.roomId || '';
    if (!roomId) { return Promise.resolve(); }
    return api(cfg.voiceSettingsEndpoint, {
      method: 'POST',
      json: {
        room_id: String(roomId),
        text_chat_enabled: !!draft.engagement.chat,
        super_chat_enabled: moneyEnabled('superchat'),
        members_only: draft.audience === 'premium'
      }
    }).catch(function () { /* room can still continue if settings sync is delayed */ });
  }

  function restore() {
    var legacySteps = false;
    try {
      var stored = JSON.parse(window.localStorage.getItem(KEY) || 'null');
      if (stored && typeof stored === 'object') {
        Object.keys(defaults()).forEach(function (k) { if (stored[k] !== undefined) { draft[k] = stored[k]; } });
        legacySteps = stored.wiz !== 2;
      }
    } catch (error) { /* corrupt draft */ }
    // Drafts survive releases in the browser. Validate their shape before the
    // first render so an old value (for example a string in `related`) cannot
    // prevent the entire Go Live wizard from mounting.
    var fallback = defaults();
    [
      'title', 'description', 'category', 'contentType', 'ticker', 'tickerName',
      'thumbUrl', 'schedule', 'scheduleDate', 'scheduleTime', 'audience',
      'groupName', 'scene', 'videoDeviceId', 'audioDeviceId', 'resolution'
    ].forEach(function (key) {
      if (typeof draft[key] !== 'string') { draft[key] = fallback[key]; }
    });
    draft.step = Number.isFinite(Number(draft.step)) ? Math.floor(Number(draft.step)) : 0;
    /* a draft saved by the five-step studio: Setup, Scene, Settings, Audience, Go Live become Name, Connect, Connect, Who, Go */
    if (legacySteps) { draft.step = [0, 1, 1, 2, 3][Math.max(0, Math.min(4, draft.step))]; }
    draft.step = Math.max(0, Math.min(LAST, draft.step));
    draft.wiz = 2;
    draft.more = (draft.more && typeof draft.more === 'object' && !Array.isArray(draft.more)) ? draft.more : {};
    draft.advanced = !!draft.advanced;
    if (['now', 'later'].indexOf(draft.schedule) < 0) { draft.schedule = 'now'; }
    if (['camera', 'screen'].indexOf(draft.scene) < 0) { draft.scene = 'camera'; }
    draft.groupId = Number.isFinite(Number(draft.groupId)) ? Number(draft.groupId) : 0;
    draft.framerate = Number.isFinite(Number(draft.framerate)) ? Number(draft.framerate) : fallback.framerate;
    draft.related = Array.isArray(draft.related)
      ? draft.related.map(function (ticker) { return String(ticker || '').toUpperCase().replace(/[^A-Z]/g, ''); }).filter(Boolean).slice(0, 4)
      : [];
    draft.orbitCards = Array.isArray(draft.orbitCards)
      ? draft.orbitCards.filter(function (card) { return card && typeof card === 'object'; }).slice(0, 3)
      : [];
    draft.orbitEnabled = !!draft.orbitEnabled;
    draft.engagement = (draft.engagement && typeof draft.engagement === 'object')
      ? Object.assign({}, fallback.engagement, draft.engagement)
      : fallback.engagement;
    draft.monetization = (draft.monetization && typeof draft.monetization === 'object')
      ? Object.assign({}, fallback.monetization, draft.monetization)
      : fallback.monetization;
    draft.live = null;
  }

  /* ---------------- capture ---------------- */

  function stopMeter() {
    if (meterRaf) { window.cancelAnimationFrame(meterRaf); meterRaf = null; }
    if (audioCtx) { audioCtx.close().catch(function () {}); audioCtx = null; analyser = null; }
  }

  function attachMeter() {
    stopMeter();
    if (!stream || !stream.getAudioTracks().length) { return; }
    var Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) { return; }
    audioCtx = new Ctx();
    var source = audioCtx.createMediaStreamSource(stream);
    analyser = audioCtx.createAnalyser();
    analyser.fftSize = 512;
    source.connect(analyser);
    var buffer = new Uint8Array(analyser.frequencyBinCount);
    var tick = function () {
      if (!analyser) { return; }
      analyser.getByteTimeDomainData(buffer);
      var peak = 0;
      for (var i = 0; i < buffer.length; i += 1) {
        peak = Math.max(peak, Math.abs(buffer[i] - 128) / 128);
      }
      var bar = document.querySelector('[data-meter]');
      if (bar) { bar.style.width = Math.min(100, Math.round(peak * 140)) + '%'; }
      meterRaf = window.requestAnimationFrame(tick);
    };
    tick();
  }

  var captureEpoch = 0;
  window.addEventListener('pagehide', stopStream);
  function stopStream() {
    captureEpoch++;
    if(recorder && recorder.state!=='inactive')recorder.stop();
    var preview=document.querySelector('[data-preview]');
    if (preview) preview.srcObject=null;
    if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
    stopMeter();
  }

  function constraints() {
    var parts = String(draft.resolution).split('x');
    var video = {
      width: { ideal: Number(parts[0]) || 1280 },
      height: { ideal: Number(parts[1]) || 720 },
      frameRate: { ideal: Number(draft.framerate) || 30 }
    };
    if (draft.videoDeviceId) { video.deviceId = { exact: draft.videoDeviceId }; }
    var audio = {
      echoCancellation: !!draft.echoCancel,
      noiseSuppression: !!draft.noiseSuppress
    };
    if (draft.audioDeviceId) { audio.deviceId = { exact: draft.audioDeviceId }; }
    return { video: video, audio: audio };
  }

  function startCapture() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      say('This browser cannot access a camera.');
      return Promise.resolve(null);
    }
    stopStream();
    if (draft.scene==='screen' && !navigator.mediaDevices.getDisplayMedia) {
      say('Screen sharing is unavailable here. Choose a camera or use a supported desktop browser.');
      return Promise.resolve(null);
    }
    var epoch=captureEpoch;
    var request = draft.scene === 'screen'
      ? navigator.mediaDevices.getDisplayMedia({ video: true, audio: true })
      : navigator.mediaDevices.getUserMedia(constraints());

    return request.then(function (media) {
      if(epoch!==captureEpoch){media.getTracks().forEach(function(track){track.stop();});return [];}
      stream = media;
      media.getVideoTracks().forEach(function(track){
        track.addEventListener('ended',function(){ if(stream===media){stopStream();render();} },{once:true});
      });
      return navigator.mediaDevices.enumerateDevices().catch(function(){return [];});
    }).then(function (list) {
      if(epoch!==captureEpoch || !stream)return null;
      devices.video = list.filter(function (d) { return d.kind === 'videoinput'; });
      devices.audio = list.filter(function (d) { return d.kind === 'audioinput'; });
      var track = stream.getVideoTracks()[0];
      if (track && !draft.videoDeviceId) { draft.videoDeviceId = track.getSettings().deviceId || ''; }
      render();
      attachMeter();
      return stream;
    }).catch(function (error) {
      if(epoch!==captureEpoch)return null;
      stopStream();
      say('Camera or microphone unavailable: ' + error.message);
      render();
      return null;
    });
  }

  function bindVideo() {
    var el = document.querySelector('[data-preview]');
    if (!el) { return; }
    if (stream) {
      el.srcObject = stream;
      el.play().catch(function () {});
      el.classList.toggle('gl-no-mirror', draft.scene === 'screen');
    }
  }

  function trackInfo() {
    if (!stream) { return null; }
    var v = stream.getVideoTracks()[0];
    var a = stream.getAudioTracks()[0];
    var vs = v ? v.getSettings() : null;
    return {
      video: vs ? (vs.width || '?') + 'x' + (vs.height || '?') + (vs.frameRate ? ' / ' + Math.round(vs.frameRate) + 'fps' : '') : '',
      videoOk: !!v && v.readyState === 'live',
      audioOk: !!a && a.readyState === 'live' && !a.muted,
      audioLabel: a ? (a.label ? 'Good' : 'Connected') : ''
    };
  }

  function netInfo() {
    var c = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
    if (!c || !c.downlink) { return { ok: true, label: 'Unknown', mbps: 0 }; }
    var mbps = c.downlink;
    return {
      ok: mbps >= 5,
      warn: mbps >= 2 && mbps < 5,
      label: (mbps >= 5 ? 'Excellent' : (mbps >= 2 ? 'Fair' : 'Weak')) + ' (' + mbps.toFixed(0) + ' Mbps)',
      mbps: mbps
    };
  }

  function healthScore() {
    var t = trackInfo();
    var n = netInfo();
    /* what a viewer depends on: the connection and the streaming app. The camera test counts only while it is running. */
    var checks = [n.ok !== false, appLive()];
    if (stream) { checks.push(!!(t && t.videoOk), !!(t && t.audioOk)); }
    return Math.round((checks.filter(Boolean).length / checks.length) * 100);
  }

  /* ---------------- data ---------------- */

  function loadGroups() {
    api(cfg.groupsEndpoint + '?mine=1').then(function (payload) {
      var rows = [].concat(payload.mine || [], payload.trending || [], payload['new'] || [], payload.groups || []);
      var seen = {};
      groups = rows.filter(function (g) {
        if (!g || !g.id || seen[g.id]) { return false; }
        seen[g.id] = 1;
        return true;
      });
      /* THE DEFAULT GROUP. The list is what the site's discover feed returns (trending and new groups), not the creator's own
         memberships, and the first one used to be selected for everyone: a creator who had never joined it then got "You must be
         a member of this group" on Go Live. Now only a group the creator OWNS is ever chosen for them; their last choice is kept
         across streams; and choosing no group is a choice that stays. */
      var mineFirst = function (g) { return Number(g.owner_id) === Number(cfg.userId) ? 0 : 1; };
      groups.sort(function (a, b) { return mineFirst(a) - mineFirst(b); });
      var remembered = null;
      try { remembered = window.localStorage.getItem(GROUP_KEY); } catch (error) { /* storage blocked */ }
      if (!draft.live && !Number(draft.groupId)) {
        if (remembered === null) { var own = groups.filter(function (g) { return mineFirst(g) === 0; })[0]; if (own) { draft.groupId = Number(own.id); } }
        else if (Number(remembered) > 0) { draft.groupId = Number(remembered); }
      }
      var chosen = groups.filter(function (g) { return Number(g.id) === Number(draft.groupId); })[0];
      if (chosen) { draft.groupName = chosen.name; draft.groupNameFor = Number(chosen.id); }
      render();
    }).catch(function () { /* groups optional until Go Live */ });
  }

  var chartsPending=new Map(),moverRead=null,verifiedNames=new Map();
  function dailyBars(symbol){
    if(chartsPending.has(symbol))return chartsPending.get(symbol);
    var read=api(cfg.chartEndpoint+'/'+encodeURIComponent(symbol)+'?range=1Y&interval=1d')
      .then(function(payload){
        var rows=(payload.data||payload).bars;
        if(!Array.isArray(rows)||rows.length<2)throw Error('Missing bars');
        var values=rows.slice(-40).map(function(bar){return Number(bar && bar.close);});
        if(!values.slice(-2).every(function(n){return n>0 && Number.isFinite(n);}))throw Error('Missing close');
        return values.filter(function(n){return n>0 && Number.isFinite(n);});
      }).finally(function(){chartsPending.delete(symbol);});
    chartsPending.set(symbol,read);return read;
  }
  function loadMovers(){
    if(moverRead)return moverRead;
    moverRead=api(cfg.trendingEndpoint).then(function(payload){
      var rows=payload.tickers||payload.trending||payload.results||payload;
      if(!Array.isArray(rows))return;
      var names=Array.from(new Set(rows.map(function(r){return String(r && (r.symbol||r.ticker)||'').toUpperCase();}).filter(Boolean))).slice(0,4);
      var batch=names.map(function(symbol){return {symbol:symbol,pct:null};});
      movers=batch;paintMovers();
      return Promise.all(batch.map(function(m){
        return dailyBars(m.symbol).then(function(series){
          var prev=series[series.length-2];
          m.pct=(series[series.length-1]-prev)/prev*100;
          if(!paintMovers.scheduled)paintMovers.scheduled=requestAnimationFrame(function(){paintMovers.scheduled=null;paintMovers();});
        }).catch(function(){});
      }));
    }).catch(function(){}).finally(function(){moverRead=null;});
    return moverRead;
  }

  var quoteEpoch=0;
  function loadQuote(symbol) {
    var seq=++quoteEpoch;
    if(quote && quote.symbol!==symbol){quote=null;paintQuote();}
    if (!symbol) { quote=null;paintQuote();return; }
    var update=dailyBars(symbol).then(function(series){
        if(seq!==quoteEpoch || symbol!==draft.ticker)return;
        var last=series[series.length-1],prev=series[series.length-2];
        quote = {
          symbol: symbol,
          price: last,
          change: last - prev,
          pct: prev ? ((last - prev) / prev) * 100 : 0,
          series: series
        };
        paintQuote();
      })
      .catch(function () { if(seq===quoteEpoch && symbol===draft.ticker){
        if(quote && quote.symbol===symbol)quote.delayed=true;
        paintQuote();
      } });

    var known=verifiedNames.get(symbol);
    if(known && Date.now()<known.until && draft.tickerName===known.name)return update;
    api(cfg.searchEndpoint + '?q=' + encodeURIComponent(symbol))
      .then(function (payload) {
        if(seq!==quoteEpoch || symbol!==draft.ticker)return;
        var rows = payload.results || payload.tickers || payload || [];
        if (!Array.isArray(rows)) { return; }
        var hit = rows.filter(function (r) { return String(r.symbol || r.ticker || '').toUpperCase() === symbol; })[0];
        draft.tickerName = (hit && (hit.name || hit.company || hit.company_name)) || '';
        if(draft.tickerName)verifiedNames.set(symbol,{name:draft.tickerName,until:Date.now()+900000});
        save();
        var box = document.querySelector('[data-ticker-name]');
        if (box) {
          box.innerHTML = '<span>' + esc(draft.tickerName || 'Not recognized') + '</span>'
            + (draft.tickerName ? '<span class="gl-verified" style="margin-left:auto">' + icon('check', 14) + 'Verified</span>' : '');
        }
      })
      .catch(function () {});
  }

  function watchChatHandle() {
    return String(cfg.watchChatHandle || cfg.handle || '')
      .toLowerCase().replace(/[^a-z0-9_-]/g, '').slice(0, 60);
  }

  function watchPageUrl() {
    if (draft.live && draft.live.watch_url) { return String(draft.live.watch_url); }
    var handle = watchChatHandle();
    /* `s` is WordPress search and can be stripped by canonical redirects. */
    return '/live/' + (handle ? '?room=' + encodeURIComponent(handle) : '');
  }

  /* A scheduled stream owns its own chat room (stream-<id>): the same room its Watch Page uses. The studio used to
     read and write the handle room, so the creator and the viewers of a scheduled stream were in two different chats. */
  function watchChatRoom() {
    var own = (draft.live && draft.live.chat_room) ? String(draft.live.chat_room).toLowerCase().replace(/[^a-z0-9_-]/g, '').slice(0, 60) : '';
    return own || watchChatHandle();
  }

  function watchChatUrl() {
    var room = watchChatRoom();
    return room ? '/wp-json/sml-live-chat/v1/room/' + encodeURIComponent(room) + '/messages' : '';
  }

  function creatorChatTime(value) {
    var stamp = Date.parse(value || '');
    if (!stamp) { return 'now'; }
    var seconds = Math.max(0, Math.floor((Date.now() - stamp) / 1000));
    if (seconds < 60) { return 'now'; }
    if (seconds < 3600) { return Math.floor(seconds / 60) + 'm'; }
    if (seconds < 86400) { return Math.floor(seconds / 3600) + 'h'; }
    return Math.floor(seconds / 86400) + 'd';
  }

  function mapCreatorChatMessage(raw) {
    raw = raw || {};
    var id = String(raw.id != null ? raw.id : ((raw.created_at || raw.created || Date.now()) + '-' + (raw.user_id || '')));
    return {
      id: id,
      name: String(raw.display_name || raw.handle || raw.user || raw.name || 'Member').replace(/^@/, ''),
      message: String(raw.body || raw.message || raw.text || ''),
      created: raw.created_at || raw.created || raw.time || '',
      avatar: String(raw.avatar_url || raw.avatar || '')
    };
  }

  function renderCreatorChat() {
    var feed = document.querySelector('[data-creator-chat-feed]');
    var empty = document.querySelector('[data-creator-chat-empty]');
    if (!feed || !empty) { return; }
    var items = creatorChat.items.slice(-40);
    empty.style.display = items.length ? 'none' : '';
    var pinned = !feed.children.length || feed.scrollHeight-feed.scrollTop-feed.clientHeight<42;
    var previousTop=feed.scrollTop;
    var html = items.map(function (m) {
      var avatar = m.avatar && /^https:\/\//i.test(m.avatar)
        ? '<img src="' + esc(m.avatar) + '" alt="" style="width:24px;height:24px;border-radius:50%;object-fit:cover">'
        : '<span style="width:24px;height:24px;border-radius:50%;display:grid;place-items:center;background:#17314c;color:#9ce7c0;font-size:10px;font-weight:800">' + esc(m.name.slice(0, 2).toUpperCase()) + '</span>';
      return '<article style="display:grid;grid-template-columns:24px minmax(0,1fr);gap:8px;padding:8px 0;border-bottom:1px solid rgba(151,175,200,.10)">'
        + avatar + '<div style="min-width:0"><div style="display:flex;gap:7px;align-items:baseline"><b style="font-size:12px;color:#e6edf5">' + esc(m.name) + '</b><small style="font-size:10px;color:#7e92a8">' + esc(creatorChatTime(m.created)) + '</small></div>'
        + '<p style="margin:2px 0 0;color:#c6d2df;font-size:12.5px;line-height:1.4;overflow-wrap:anywhere">' + esc(m.message) + '</p></div></article>';
    }).join('');
    if(feed._lastChatHtml===html)return;
    feed._lastChatHtml=html;
    feed.innerHTML=html;
    feed.scrollTop=pinned ? feed.scrollHeight : previousTop;
  }

  function pollCreatorChat() {
    var url = watchChatUrl();
    if (!url || document.hidden || Date.now()<(creatorChat.retryAt||0)) return Promise.resolve();
    if(creatorChat.busy){creatorChat.again=true; return Promise.resolve();}
    var seq=creatorChat.epoch||0;
    creatorChat.busy = true;
    return api(url + '?limit=50')
      .then(function (payload) {
        if(seq!==(creatorChat.epoch||0) || url!==watchChatUrl())return;
        var list = payload.messages || payload.items;
        if(!Array.isArray(list))throw Error('No chat response');
        creatorChat.retryAt=0; creatorChat.failures=0;
        creatorChat.items = [];
        creatorChat.seen = {};
        list.forEach(function (raw) {
          var message = mapCreatorChatMessage(raw);
          if (!message.message || creatorChat.seen[message.id]) { return; }
          creatorChat.seen[message.id] = true;
          creatorChat.items.push(message);
        });
        creatorChat.loaded = true;
        renderCreatorChat();
      })
      .catch(function (e) {
        creatorChat.failures=(creatorChat.failures||0)+1;
        creatorChat.retryAt=Date.now()+(e.status===429?60000:Math.min(30000,2500*Math.pow(2,creatorChat.failures)));
      }).finally(function(){
        creatorChat.busy=false;
        if(creatorChat.again && creatorChat.timer){creatorChat.again=false;pollCreatorChat();}
      });
  }

  function startCreatorChat() {
    if (!watchChatUrl()) { return; }
    if (creatorChat.timer) { window.clearInterval(creatorChat.timer); }
    pollCreatorChat();
    creatorChat.timer = window.setInterval(pollCreatorChat, 2500);
  }

  function stopCreatorChat() {
    creatorChat.epoch=(creatorChat.epoch||0)+1;
    creatorChat.again=false; creatorChat.retryAt=0; creatorChat.items=[];creatorChat.loaded=false;
    if (creatorChat.timer) { window.clearInterval(creatorChat.timer); creatorChat.timer = null; }
  }

  function sendCreatorChat() {
    var input = document.querySelector('[data-creator-chat-input]');
    var url = watchChatUrl();
    var body = input ? input.value.trim() : '';
    if (!url || !body || creatorChat.sending) return;
    creatorChat.sending=true;
    var button = document.querySelector('[data-send-creator-chat]');
    if (button) { button.disabled = true; button.textContent = 'Sending…'; }
    /* `body` is the canonical server field. The Watch Page accepts message/text
       for compatibility, but the dashboard writes the native shape directly. */
    api(url, { method: 'POST', json: { body: body } })
      .then(function () { if (input && input.value.trim()===body && url===watchChatUrl()) input.value=''; pollCreatorChat(); })
      .catch(function (error) { say(error.message || 'Chat message could not be sent.'); })
      .then(function () {
        creatorChat.sending = false;
        if (button) { button.disabled = false; button.textContent = 'Send'; }
      });
  }

  function creatorChatMarkup() {
    var handle = watchChatHandle();
    if (!handle) {
      return '<section class="cs-card" style="margin-top:18px"><h3>Shared Watch Page Chat</h3><p class="cs-sub">Set a public profile handle before opening a live chat room.</p></section>';
    }
    return '<section class="cs-card" style="margin-top:18px"><div class="cs-head-row"><div><h3 style="margin-bottom:5px">Shared Watch Page Chat</h3><p class="cs-sub">Messages here and on your Watch Page are one live conversation.</p></div><a class="gl-btn-line" style="text-decoration:none;white-space:nowrap" target="_blank" rel="noopener" href="' + esc(watchPageUrl()) + '">Open Watch Page ↗</a></div>'
      + '<div data-creator-chat-feed style="max-height:260px;overflow:auto;margin-top:10px"></div><div data-creator-chat-empty style="padding:18px 0;color:#7e92a8;font-size:12.5px">Chat is open. Your viewers can start the conversation now.</div>'
      + '<div style="display:flex;gap:9px;margin-top:12px"><input data-creator-chat-input class="cs-input" maxlength="500" autocomplete="off" placeholder="Reply to viewers…"><button type="button" class="cs-btn cs-btn-primary" data-send-creator-chat>Send</button></div></section>';
  }

  function refreshPreviewMarketData() {
    // Do not spend market-data requests while the tab is not visible, and do
    // not refresh the setup preview once a room is already live.
    if (document.hidden || (draft.step === LAST && draft.live)) { return; }

    // These functions only update their own data containers.  In particular,
    // this routine must not call render(), middleMarkup(), or bindVideo().
    if (draft.ticker) { loadQuote(draft.ticker); }

    // The mover rail is less time-sensitive; refreshing it once a minute
    // avoids repeatedly fanning out multiple chart requests.
    var now = Date.now();
    if (now - lastMoversRefreshAt >= 60000) {
      lastMoversRefreshAt = now;
      loadMovers();
    }
  }

  function spark(values, w, h) {
    if (!values || !values.length) { return ''; }
    var min = Math.min.apply(null, values);
    var max = Math.max.apply(null, values);
    var span = (max - min) || 1;
    var pts = values.map(function (v, i) {
      var x = (i / (values.length - 1 || 1)) * w;
      var y = h - 3 - ((v - min) / span) * (h - 8);
      return x.toFixed(1) + ',' + y.toFixed(1);
    });
    var up = values[values.length - 1] >= values[0];
    var color = up ? '#22d97a' : '#ff566e';
    return '<svg viewBox="0 0 ' + w + ' ' + h + '" preserveAspectRatio="none">'
      + '<polyline points="' + pts.join(' ') + '" fill="none" stroke="' + color + '" stroke-width="2" stroke-linejoin="round"/></svg>';
  }

  function paintQuote() {
    var host = document.querySelector('[data-quote]');
    if (!host) { return; }
    if (!quote) { host.style.display = 'none'; return; }
    host.style.display = '';
    host.innerHTML = '<b>' + esc(quote.symbol) + '</b>'
      + '<div class="gl-price">$' + money(quote.price) + '</div>'
      + '<div class="gl-chg' + (quote.change < 0 ? ' gl-down' : '') + '">' + (quote.change >= 0 ? '+' : '') + money(quote.change) + ' (' + (quote.change >= 0 ? '+' : '') + quote.pct.toFixed(2) + '%)</div>'
      + '<div class="gl-session"><i></i>' + (quote.delayed?'Delayed · last daily bar':'Latest daily bar') + '</div>'
      + spark(quote.series, 220, 44);
  }

  function marketSession() {
    var now = new Date();
    var utcHour = now.getUTCHours() + now.getUTCMinutes() / 60;
    var open = 13.5;
    var close = 20;
    if (utcHour >= open && utcHour < close) { return 'Market Open'; }
    if (utcHour >= 9 && utcHour < open) { return 'Pre-Market'; }
    if (utcHour >= close && utcHour < 24) { return 'After Hours'; }
    return 'Closed';
  }

  function paintMovers() {
    var host = document.querySelector('[data-movers]');
    if (!host) { return; }
    if (!movers.length) { host.innerHTML = ''; return; }
    host.innerHTML = '<span class="gl-movers-label">Top movers to watch:</span>'
      + movers.map(function (m) {
        var pct = m.pct == null ? '' : '<em class="' + (m.pct < 0 ? 'gl-down' : '') + '">' + (m.pct >= 0 ? '+' : '') + m.pct.toFixed(2) + '%</em>';
        return '<span class="gl-mover">' + esc(m.symbol) + pct + '</span>';
      }).join('');
  }

  /* ---------------- middle column ---------------- */

  function middleMarkup() {
    var t = trackInfo();
    var n = netInfo();
    var value = healthScore();
    var c = 2 * Math.PI * 34;
    var color = value >= 75 ? '#22d97a' : (value >= 40 ? '#e0a336' : '#ff566e');
    var quality = value >= 75 ? 'Excellent' : (value >= 40 ? 'Fair' : 'Not ready');
    var qcls = value >= 75 ? '' : (value >= 40 ? ' gl-warn' : ' gl-bad');

    var html = '<section class="cs-card gl-m-preview"><div class="cs-head-row" style="margin-bottom:14px"><h3>Camera and microphone test</h3>'
      + '<span class="gl-badge-q' + qcls + '">' + icon('checkCircle', 15) + esc(quality) + icon('signal', 15) + '</span></div>'
      + '<div class="gl-media"><video data-preview playsinline muted autoplay></video>'
      + (stream ? '' : '<div class="gl-media-empty">' + icon('cam', 30) + '<div>This checks your camera and microphone on this computer.<br>Viewers do not see this test. Your streaming app sends the video.</div>'
        + '<button class="cs-btn cs-btn-primary" data-action="start-preview" style="height:40px">Start the camera test</button></div>')
      + '<div class="gl-quote" data-quote style="display:none"></div>'
      + overlayPreviewMarkup(false) + '</div>'
      + (stream ? '<button class="gl-btn-line" data-action="stop-preview">Stop preview &amp; release mic</button>' : '')
      + '<div class="gl-movers" data-movers></div></section>';

    html += '<section class="cs-card gl-m-health"><h3 style="margin-bottom:14px">Stream Health</h3><div class="gl-health"><div>'
      + healthRow('Video', t && t.videoOk, t && t.video ? t.video : 'No camera', 'cam')
      + healthRow('Audio', t && t.audioOk, t && t.audioOk ? (t.audioLabel || 'Good') : 'No microphone', 'mic')
      + healthRow('Internet', n.ok, n.label, 'signal', n.warn)
      + healthRow('Streaming app', appLive(), appLive() ? 'Connected' : 'Waiting', 'settings', false, 'app')
      + '<div class="gl-meter"><i data-meter></i></div></div>'
      + '<div class="gl-gauge"><svg viewBox="0 0 84 84" style="width:84px;height:84px;margin:0 auto">'
      + '<circle cx="42" cy="42" r="34" fill="none" stroke="#1b2634" stroke-width="7"/>'
      + '<circle cx="42" cy="42" r="34" fill="none" stroke="' + color + '" stroke-width="7" stroke-linecap="round" stroke-dasharray="' + c.toFixed(1) + '" stroke-dashoffset="' + (c * (1 - value / 100)).toFixed(1) + '" transform="rotate(-90 42 42)"/>'
      + '<text x="42" y="40" text-anchor="middle" fill="#e6edf5" font-size="18" font-weight="800">' + value + '%</text>'
      + '<text x="42" y="55" text-anchor="middle" fill="' + color + '" font-size="10" font-weight="700">' + esc(quality) + '</text></svg>'
      + '<small>' + esc(appLive() ? 'Your video is reaching us.' : 'Press Start Streaming in your app.') + '</small></div></div></section>';

    html += '<section class="cs-card gl-m-tools"><h3 style="margin-bottom:14px">Quick Tools</h3><div class="gl-tools">'
      + tool('test', 'Test Stream', stream ? 'Preview running' : 'Run a test', 'test', false)
      + tool('record', recorder ? 'Stop Recording' : 'Start Recording', recorder ? 'Recording locally' : 'Record locally', 'rec', !stream, !!recorder)
      // The RTMP details live in Stream Settings.  This used to be a permanent
      // disabled "No RTMP server" placeholder even when an ingest URL and key
      // were present, which made a healthy live setup look broken.
      + tool('key', 'Stream Key', streamKey && streamKey.configured ? 'View OBS connection' : 'Set up RTMP server', 'key', false, !!(streamKey && streamKey.configured))
      + tool('alerts', 'Alerts', 'Manage alerts', 'bell', true)
      + tool('polls', 'Polls', 'Create poll', 'poll', true)
      + tool('chat', 'Live Chat Overlay', overlaySettings.enabled ? 'Shown on stream' : 'Configure on-screen chat', 'chat', false, overlaySettings.enabled)
      + '</div></section>';

    html += '<div class="cs-tip gl-m-tip">' + icon('star', 18) + '<div><b>Pro Tip:</b> Running a test preview helps ensure everything looks and sounds perfect for your audience.</div></div>';
    return html;
  }

  function healthRow(label, ok, value, ico, warn, tag) {
    var cls = ok ? '' : (warn ? ' gl-warn' : ' gl-off');
    var mark = ok ? icon('checkCircle', 16) : icon('clock', 16);
    return '<div class="gl-health-row"' + (tag ? ' data-' + tag : '') + '><i class="' + cls.trim() + '">' + mark + '</i><span>' + esc(label) + '</span>'
      + '<b class="' + (ok ? '' : (warn ? 'gl-warn' : 'gl-muted')) + '">' + esc(value) + '</b></div>';
  }

  function tool(key, label, sub, ico, disabled, active) {
    return '<button class="gl-tool' + (active ? ' gl-on' : '') + '" data-tool="' + key + '"'
      + (disabled ? ' disabled title="' + (key === 'test' ? 'Start the preview first' : COMING) + '"' : '') + '>'
      + icon(ico, 19) + '<span><b>' + esc(label) + '</b><small>' + esc(sub) + '</small></span></button>';
  }

  /* ---------------- right rail ---------------- */

  function railMarkup() {
    var html = '<section class="cs-card gl-r-aud"><h3 style="margin-bottom:8px">Audience</h3>'
      + AUDIENCES.map(function (a) {
        var on = draft.audience === a.key;
        return '<button class="gl-choice' + (on ? ' gl-on' : '') + '" data-audience="' + a.key + '">'
          + '<span class="gl-choice-ico">' + icon(a.icon, 18) + '</span>'
          + '<span><b>' + esc(a.label) + '</b><small>' + esc(a.sub) + '</small></span><span class="gl-dot"></span></button>';
      }).join('') + '</section>';

    html += '<div class="gl-r-head"><b>Optional extras</b><span>You can skip all of these.</span></div><section class="cs-card gl-r-eng"><h3 style="margin-bottom:8px">Engagement Tools</h3>'
      + ENGAGEMENT.map(function (e) {
        var on = !!draft.engagement[e.key];
        return '<button class="gl-switchrow" data-engagement="' + e.key + '">' + icon(e.icon, 17)
          + '<b>' + esc(e.label) + '</b><em class="' + (on ? '' : 'gl-off') + '">' + (on ? 'On' : 'Off') + '</em></button>';
      }).join('')
      + '<button class="gl-btn-line" style="margin-top:12px" data-engage-toggle>Customize Tools</button>'
      + '<div id="ge-root"></div></section>';

    html += '<section class="cs-card gl-r-money"><h3 style="margin-bottom:8px">Monetization</h3>'
      + MONETIZATION.map(function (m) {
        var available = moneyCapabilities[m.key] !== false;
        var on = available && moneyEnabled(m.key);
        var state = available ? (on ? 'On' : 'Off') : 'Soon';
        return '<button class="gl-switchrow gl-money-row" data-monetization="' + m.key + '"'
          + (!available ? ' aria-disabled="true" title="This monetization method is not connected yet."' : '') + '>'
          + icon(m.icon, 17) + '<b>' + esc(m.label) + '</b><em class="gl-money-status '
          + (available ? (on ? '' : 'gl-off') : 'gl-soon') + '">' + state + '</em></button>';
      }).join('')
      + '<a class="gl-btn-line" style="margin-top:12px" id="manage-monetization" href="'
      + esc(cfg.monetizationUrl || '?monetization=1#manage-monetization') + '" data-manage-monetization>'
      + icon('settings', 16) + 'Manage Monetization</a></section>';

    var last = draft.step >= LAST;
    if (!draft.live) {
      html += '<button class="cs-btn ' + (last ? 'cs-btn-gold' : 'cs-btn-primary') + ' cs-btn-wide gl-r-next" data-' + (last ? 'golive' : 'next') + (last && goBusy ? ' disabled' : '') + '>'
        + (last ? (draft.schedule === 'later' ? 'Schedule and open chat ' : 'Go Live Now ') + icon('rocket', 18) : 'Next: ' + esc(STEPS[Math.min(LAST, draft.step + 1)].label) + icon('arrow', 18)) + '</button>';
    }
    return html;
  }

  /* ---------------- steps ---------------- */

  function orbitMarkup() {
    var cards = draft.orbitCards || [];
    var slots = [];
    for (var i = 0; i < 3; i += 1) {
      var item = cards[i] || {};
      var image = item.preview || item.url || '';
      slots.push(''
        + '<article style="border:1px solid #203246;border-radius:12px;padding:12px;background:rgba(7,15,25,.72);min-width:0">'
        + '<div style="aspect-ratio:16/10;border-radius:9px;overflow:hidden;background:#07111c;display:grid;place-items:center;margin-bottom:10px">'
        + (image ? '<img src="' + esc(image) + '" alt="Orbit image ' + (i + 1) + '" style="width:100%;height:100%;object-fit:cover">' : '<span style="color:#7e92a8;font-size:12px">Orbit image ' + (i + 1) + '</span>')
        + '</div><button type="button" class="gl-btn-line" data-orbit-pick="' + i + '" style="width:100%;margin-bottom:8px">' + (item.url ? 'Replace image' : 'Upload image') + '</button>'
        + '<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-orbit-file="' + i + '" hidden>'
        + '<input class="cs-input" maxlength="80" data-orbit-title="' + i + '" value="' + esc(item.title || '') + '" placeholder="Card title" style="margin-bottom:8px">'
        + '<input class="cs-input" maxlength="120" data-orbit-subtitle="' + i + '" value="' + esc(item.subtitle || '') + '" placeholder="Short call to action" style="margin-bottom:8px">'
        + '<input class="cs-input" type="url" data-orbit-link="' + i + '" value="' + esc(item.link || '') + '" placeholder="Double-click destination URL">'
        + '<small style="display:block;color:#7e92a8;margin-top:7px">Single click enlarges; double-click opens the link.</small></article>');
    }
    return '<section class="cs-card"><div class="cs-head-row"><div><h3 style="margin-bottom:5px">3D Orbit Photos <span style="font-size:11px;color:#22d97a">OPTIONAL</span></h3><p class="cs-sub">Add up to three linked images for the live watch page. This is separate from your thumbnail and overlays.</p></div>'
      + '<label class="gl-switchrow" style="width:auto;padding:8px 0;border:0"><input type="checkbox" data-orbit-enabled' + (draft.orbitEnabled ? ' checked' : '') + '> <b>Show on live page</b></label></div>'
      + '<div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:14px">' + slots.join('') + '</div>'
      + '<div style="display:flex;justify-content:space-between;gap:10px;align-items:center;margin-top:12px;flex-wrap:wrap"><small style="color:#7e92a8">Maximum 3 images. HTTPS links only. Existing stream settings remain unchanged.</small><button type="button" class="gl-btn-line" data-action="save-orbit">Save orbit setup</button></div></section>';
  }

  /* ================= STEP BY STEP (owner, 2026-11-15) =================
     The owner asked for Go Live to be steps a beginner can follow, not everything on one page. Four steps, one job each:
       0 Name your stream      the title and the stock
       1 Connect your video    the two things to paste into the streaming app, and a live check that we can see it
       2 Who can watch         audience, time, picture; optional extras beside it
       3 Check and go live     a checklist with a Fix button on every missing item, then one button
     Only the current step is on screen (the preview, tools and side rail appear on the step that uses them). SHOW ALL TOOLS puts
     every panel back at once for a creator who wants the old console. Each card below is the same control as before; only where
     it sits changed. WHAT IS TRUE AND NOW SAID: the camera on this page is a test on this computer. Video reaches viewers from a
     streaming app (OBS) through the Server and Stream Key, so that is the step the wizard walks through, and going live no longer
     asks for a browser camera or a host group (the server made the group optional on 2026-09-19; the studio still demanded it). */

  var wizNote = '';
  function stepHead(index, text) {
    return '<div class="gl-wiz-head"><span>Step ' + (index + 1) + ' of ' + STEPS.length + '</span><h2>' + esc(STEPS[index].label) + '</h2><p>' + text + '</p>'
      + (wizNote ? '<div class="cs-warn-box gl-wiz-note" role="alert">' + icon('help', 18) + '<div>' + esc(wizNote) + '</div></div>' : '') + '</div>';
  }
  function moreOpen(key) { return !!(draft.more && draft.more[key]); }
  function moreButton(key, label) {
    return '<button type="button" class="gl-more-btn" data-more="' + key + '" aria-expanded="' + moreOpen(key) + '">' + esc(label) + '<i>' + (moreOpen(key) ? '&minus;' : '+') + '</i></button>';
  }

  function cardTitle() {
    return '<section class="cs-card"><div class="cs-field"><label>Stream title <span class="gl-req">*</span><span class="cs-count">' + draft.title.length + '/100</span></label>'
      + '<input class="cs-input" data-field="title" maxlength="100" value="' + esc(draft.title) + '" placeholder="Pre-Market Breakdown: NVDA Key Levels, News &amp; What to Watch">'
      + '<div class="cs-hint">This is the headline people see before they click.</div></div>'
      + '<div class="cs-field" style="margin-bottom:0"><label>Main stock <span style="font-weight:400;color:#8798ac">(optional)</span></label>'
      + '<div class="gl-ticker-row">'
      + '<input class="cs-input" data-field="ticker" value="' + esc(draft.ticker) + '" placeholder="NVDA" style="text-transform:uppercase">'
      + '<div class="gl-resolved" data-ticker-name><span>' + esc(draft.tickerName || (draft.ticker ? 'Looking up...' : 'Type a ticker symbol')) + '</span>'
      + (draft.tickerName ? '<span class="gl-verified" style="margin-left:auto">' + icon('check', 14) + 'Verified</span>' : '') + '</div>'
      + '<button class="cs-edit" style="height:44px" data-action="refresh-ticker">Refresh</button></div>'
      + '<div class="cs-hint">Shows the live price on your stream and helps people find it.</div></div></section>';
  }
  function cardSetupMore() {
    return '<section class="cs-card"><div class="cs-field"><label>Description</label>'
      + '<textarea class="cs-area" data-field="description" maxlength="5000" placeholder="Join me for a pre-market analysis, key support &amp; resistance levels, options activity, and the biggest catalysts to watch today.">' + esc(draft.description) + '</textarea></div>'
      + '<div class="cs-row">'
      + '<div class="cs-field"><label>Category</label><select class="cs-select" data-field="category">'
      + ['Finance / Stock Market', 'Education', 'News & Politics', 'Entertainment'].map(function (o) {
        return '<option' + (draft.category === o ? ' selected' : '') + '>' + esc(o) + '</option>';
      }).join('') + '</select></div>'
      + '<div class="cs-field"><label>Content Type</label><select class="cs-select" data-field="contentType">'
      + ['Live Market Analysis', 'Trade Alerts', 'Q&A Session', 'Education Session', 'Market Recap'].map(function (o) {
        return '<option' + (draft.contentType === o ? ' selected' : '') + '>' + esc(o) + '</option>';
      }).join('') + '</select></div></div>'
      + '<div class="cs-field" style="margin-bottom:0"><label>Related tickers (up to 4)</label>'
      + '<div class="cs-tags" data-tags="related">'
      + draft.related.map(function (t, i) { return '<span class="cs-tag">' + esc(t) + '<button data-remove-related="' + i + '">&times;</button></span>'; }).join('')
      + '<input data-tag-input="related" placeholder="AMD" style="text-transform:uppercase"></div><div class="cs-hint">Type a symbol and press Enter.</div></div></section>';
  }
  function cardThumb() {
    return '<section class="cs-card"><h3 style="margin-bottom:6px">Cover picture <span style="font-weight:400;font-size:12.5px;color:#8798ac">(required for public streams and schedules)</span></h3>'
      + '<p class="cs-sub">People see this before your video starts.</p><div class="gl-thumb-row">'
      + '<div class="gl-thumb-art">' + (draft.thumbUrl ? '<img src="' + esc(draft.thumbUrl) + '" alt="">' : 'No picture yet') + '</div>'
      + '<div class="gl-thumb-side"><p>Best size: 1280x720<br>Up to 50MB &middot; animated GIFs keep moving</p>'
      + '<button class="gl-btn-line" data-action="pick-thumb">' + icon('upload', 17) + 'Upload a picture</button>'
      + '<button class="gl-btn-line" data-action="grab-frame"' + (stream ? '' : ' disabled title="Start the camera test first"') + '>' + icon('frame', 17) + 'Use a camera frame</button>'
      + '</div></div><input type="file" accept="image/jpeg,image/png,image/webp,image/gif" hidden data-input="thumb"></section>';
  }
  function cardSchedule() {
    return '<section class="cs-card"><h3 style="margin-bottom:12px">When</h3>'
      + '<div style="display:flex;gap:22px;flex-wrap:wrap;align-items:center">'
      + [['now', 'Go live now'], ['later', 'Schedule for later']].map(function (o) {
        return '<button class="gl-choice' + (draft.schedule === o[0] ? ' gl-on' : '') + '" style="width:auto;padding:8px 0;border:0" data-schedule="' + o[0] + '">'
          + '<span class="gl-dot" style="margin:0"></span><b style="font-size:13.5px">' + esc(o[1]) + '</b></button>';
      }).join('') + '</div>'
      + (draft.schedule === 'later'
        ? '<div class="cs-row" style="margin-top:14px"><input type="date" class="cs-input" data-field="scheduleDate" value="' + esc(draft.scheduleDate) + '">'
          + '<input type="time" class="cs-input" data-field="scheduleTime" value="' + esc(draft.scheduleTime) + '"></div>'
          + '<div class="cs-hint">Your Watch Page and chat open right away so people can gather. Video starts when you do.</div>'
        : '')
      + '</section>';
  }
  function cardAudience() {
    return '<section class="cs-card"><h3 style="margin-bottom:8px">Who can watch</h3>'
      + AUDIENCES.map(function (a) {
        var on = draft.audience === a.key;
        return '<button class="gl-choice' + (on ? ' gl-on' : '') + '" data-audience="' + a.key + '">'
          + '<span class="gl-choice-ico">' + icon(a.icon, 18) + '</span>'
          + '<span><b>' + esc(a.label) + '</b><small>' + esc(a.sub) + '</small></span><span class="gl-dot"></span></button>';
      }).join('') + '</section>';
  }
  function cardGroup() {
    return '<section class="cs-card"><h3 style="margin-bottom:6px">Also show it in a group <span style="font-weight:400;font-size:12.5px;color:#8798ac">(optional)</span></h3>'
      + '<p class="cs-sub">Your stream always plays on your Watch Page. Pick a group only if you also want it announced there.</p>'
      + '<div class="cs-field" style="margin-bottom:0"><select class="cs-select" data-field="groupId">'
      + '<option value="0">No group, just my Watch Page</option>'
      + (Number(draft.groupId) && !groups.some(function (g) { return Number(g.id) === Number(draft.groupId); }) ? '<option value="' + esc(draft.groupId) + '" selected>' + esc(groupName()) + '</option>' : '')
      + groups.map(function (g) {
          return '<option value="' + esc(g.id) + '"' + (Number(draft.groupId) === Number(g.id) ? ' selected' : '') + '>' + esc(g.name) + (Number(g.owner_id) === Number(cfg.userId) ? ' (yours)' : '') + '</option>';
        }).join('') + '</select>'
      + '<div class="cs-hint">You must be a member of a group to go live in it. <a style="color:#2b6cff" href="' + esc(cfg.groupsUrl) + '">Browse groups</a></div></div></section>';
  }

  function stepSetup() {
    var html = stepHead(0, 'For public streams, write a title of 30+ characters and a description of 150+ characters.')
      + cardTitle()
      + cardSetupMore()
      + footer('Start over', 'Next: connect your video', true);
    return html;
  }

  function cardScene() {
    return '<section class="cs-card"><h3 style="margin-bottom:6px">What to test</h3>'
      + '<p class="cs-sub">Pick what the test shows.</p><div class="gl-scene-grid">'
      + [['camera', 'Camera', 'Your webcam'],
         ['screen', 'Screen', 'A chart or window']].map(function (o) {
        var art = o[0] === 'camera' ? '<i style="inset:12% 22%"></i>' : '<i style="inset:10%"></i>';
        return '<button class="gl-scene' + (draft.scene === o[0] ? ' gl-on' : '') + '" data-scene="' + o[0] + '">'
          + '<div class="gl-scene-art">' + art + '</div><b>' + esc(o[1]) + '</b><small>' + esc(o[2]) + '</small></button>';
      }).join('') + '</div></section>';
  }
  function cardSources() {
    return '<section class="cs-card"><h3 style="margin-bottom:6px">Camera and microphone</h3><p class="cs-sub">Choose which ones the test uses.</p>'
      + '<div class="cs-row">'
      + '<div class="cs-field"><label>Camera</label><select class="cs-select" data-field="videoDeviceId">'
      + (devices.video.length
        ? devices.video.map(function (d) { return '<option value="' + esc(d.deviceId) + '"' + (draft.videoDeviceId === d.deviceId ? ' selected' : '') + '>' + esc(d.label || 'Camera') + '</option>'; }).join('')
        : '<option value="">Start the test to list cameras</option>') + '</select></div>'
      + '<div class="cs-field"><label>Microphone</label><select class="cs-select" data-field="audioDeviceId">'
      + (devices.audio.length
        ? devices.audio.map(function (d) { return '<option value="' + esc(d.deviceId) + '"' + (draft.audioDeviceId === d.deviceId ? ' selected' : '') + '>' + esc(d.label || 'Microphone') + '</option>'; }).join('')
        : '<option value="">Start the test to list microphones</option>') + '</select></div>'
      + '</div>'
      + '<div class="cs-row">'
      + '<div class="cs-field"><label>Resolution</label><select class="cs-select" data-field="resolution">'
      + ['640x360', '854x480', '1280x720', '1920x1080'].map(function (o) {
        return '<option' + (draft.resolution === o ? ' selected' : '') + '>' + esc(o) + '</option>';
      }).join('') + '</select></div>'
      + '<div class="cs-field"><label>Frame rate</label><select class="cs-select" data-field="framerate">'
      + [24, 30, 60].map(function (o) {
        return '<option value="' + o + '"' + (Number(draft.framerate) === o ? ' selected' : '') + '>' + o + ' fps</option>';
      }).join('') + '</select></div></div>'
      + '<button class="gl-switchrow" data-toggle="echoCancel">' + icon('mic', 17) + '<b>Echo cancellation</b>'
      + '<em class="' + (draft.echoCancel ? '' : 'gl-off') + '">' + (draft.echoCancel ? 'On' : 'Off') + '</em></button>'
      + '<button class="gl-switchrow" data-toggle="noiseSuppress">' + icon('signal', 17) + '<b>Noise suppression</b>'
      + '<em class="' + (draft.noiseSuppress ? '' : 'gl-off') + '">' + (draft.noiseSuppress ? 'On' : 'Off') + '</em></button>'
      + '<div class="cs-label" style="margin-top:16px">Microphone level (speak to see it move)</div><div class="gl-meter"><i data-meter></i></div>'
      + '<button class="gl-btn-line" style="width:auto;padding:0 20px;margin-top:14px" data-action="start-preview">' + icon('cam', 17) + (stream ? 'Restart the test with these' : 'Start the camera test') + '</button>'
      + (stream ? '<button class="gl-btn-line" data-action="stop-preview">Stop preview &amp; release mic</button>' : '')
      + '</section>';
  }
  function cardOverlays() {
    return '<section class="cs-card"><h3 style="margin-bottom:6px">On-screen extras</h3><p class="cs-sub">Put a live price card or the chat on top of your video.</p>'
      + '<button class="gl-switchrow" data-action="refresh-ticker">' + icon('signal', 17) + '<b>Live price card' + (draft.ticker ? ' - $' + esc(draft.ticker) : '') + '</b>'
      + '<em class="' + (quote ? '' : 'gl-off') + '">' + (quote ? 'On' : 'No ticker') + '</em></button>'
      + '<a class="gl-switchrow" id="chat-overlay" href="' + esc(cfg.chatOverlayEditorUrl || '?chat_overlay=1#chat-overlay') + '" data-manage-chat-overlay>'
      + icon('chat', 17) + '<b>Chat on screen</b><em data-overlay-status class="' + (overlaySettings.enabled ? '' : 'gl-off') + '">'
      + (overlaySettings.enabled ? 'On' : 'Off') + '</em></a></section>';
  }

  /* is the streaming app's video arriving? painted in place, so a timed check never rebuilds the page (and never blinks the camera test) */
  function appLive() { return !!(!streamKeyError && streamKey && streamKey.is_live); }
  function connMarkup() {
    if (streamKeyError) { return '<div class="gl-conn gl-conn-bad">' + icon('help', 18) + '<div><b>We could not check your stream.</b><span>' + esc(streamKeyError) + '</span></div><button class="gl-btn-line" data-action="check-conn">Check again</button></div>'; }
    if (!streamKey) { return '<div class="gl-conn">' + icon('clock', 18) + '<div><b>Checking...</b></div></div>'; }
    if (appLive()) { return '<div class="gl-conn gl-conn-ok">' + icon('checkCircle', 18) + '<div><b>We can see your video.</b><span>Your streaming app is connected. You are ready for the next step.</span></div></div>'; }
    return '<div class="gl-conn gl-conn-wait">' + icon('clock', 18) + '<div><b>Waiting for your streaming app.</b><span>Press Start Streaming in the app. This turns green by itself within a few seconds.</span></div>'
      + '<button class="gl-btn-line" data-action="check-conn">Check again</button></div>';
  }
  function paintConn() {
    var hosts = document.querySelectorAll('[data-conn]');
    var html=connMarkup();
    for(var i=0;i<hosts.length;i++){if(hosts[i]._conn!==html){hosts[i]._conn=html;hosts[i].innerHTML=html;}}
    var row = document.querySelector('.gl-health-row[data-app]');
    if (row) { row.outerHTML = healthRow('Streaming app', appLive(), appLive() ? 'Connected' : 'Waiting', 'settings', false, 'app'); }
    var vid = document.querySelector('[data-live="video"]');
    if (vid) { vid.textContent = appLive() ? 'Encoder connected' : 'Waiting for your app'; }
    var check = document.querySelector('.gl-check[data-check="app"]');
    if (check && check.classList.contains('cs-warn') === appLive()) { render(); }
  }
  var connPending=null;
  function refreshConn() {
    if(connPending)return connPending;
    if (!cfg.streamKeyEndpoint) { return Promise.resolve(); }
    var rev=keyRevision;
    return connPending=api(cfg.streamKeyEndpoint).then(function (d) {
      if(rev!==keyRevision)return;
      if(!d || !d.key)throw Error('Missing encoder status');
      if (d && d.key) {
        if (streamKey) { streamKey.is_live = !!d.key.is_live; streamKey.last_used_at = d.key.last_used_at; streamKey.configured = d.key.configured; }
        else { streamKey = d.key; }
        streamKeyError = '';
      }
      paintConn();
    }).catch(function () {
      if(rev!==keyRevision)return;
      streamKeyError='Encoder status unavailable. Retrying automatically.';paintConn();
      document.querySelectorAll('[data-action="check-conn"]').forEach(function(btn){
        btn.disabled=false;btn.textContent='Retry connection';
      }); }).finally(function(){connPending=null;});
  }

  function cardObs() {
    return '<section class="cs-card gl-obs-guide"><h3 style="margin-bottom:6px">Send your video</h3>'
      + '<p class="cs-sub">Your video comes from a free streaming app on your computer. Do these three things once and you are set for every stream.</p>'
      + '<ol class="gl-ol"><li><b>Get the app.</b> <span>Most streamers use OBS Studio. It is free.</span> <a class="gl-link" href="https://obsproject.com/download" target="_blank" rel="noopener">Download OBS</a></li>'
      + '<li><b>Paste these two things into it.</b> <span>In OBS open Settings, then Stream. Set Service to Custom. Copy each box below and paste it in.</span>'
      + '<div data-obs-panel style="margin-top:12px">' + obsPanelMarkup() + '</div></li>'
      + '<li><b>Press Start Streaming in the app.</b> <span>Then look here:</span><div data-conn style="margin-top:10px">' + connMarkup() + '</div></li></ol></section>';
  }

  function stepScene() {
    var html = stepHead(1, 'Connect the app that sends your video. If you have streamed here before, just press Start Streaming in your app.')
      + cardObs()
      + moreButton('video', 'Test my camera and microphone, on-screen extras (optional)')
      + (moreOpen('video') ? cardScene() + cardSources() + cardOverlays() : '');
    if (cfg.isAdmin) {
      html += moreButton('admin', 'Video server settings (admin only)')
        + (moreOpen('admin') ? '<section class="cs-card"><p class="cs-sub">Paste the three values the installer printed, then switch it on. Every streamer picks these up immediately.</p>'
          + '<div data-ingest-panel>' + ingestPanelMarkup() + '</div></section>' : '');
    }
    html += footer('Back', 'Next: who can watch');
    return html;
  }

  /* ---------------- OBS / RTMP stream key ---------------- */

  var streamKey = null;
  var streamKeyError = '';
  var keyRevealed = false;

  var keyRevision=0;
  function loadStreamKey(reveal) {
    var rev=++keyRevision;
    return api(cfg.streamKeyEndpoint + (reveal ? '?reveal=1' : ''))
      .then(function (d) {
        if(rev!==keyRevision)return;
        if(!d || !d.key)throw Error('Encoder status unavailable.');
        streamKey = d.key;
        streamKeyError = '';
        keyRevealed = !!(d.key && d.key.stream_key);
        paintObsPanel();
        paintConn();
        return d;
      })
      .catch(function (e) {
        if(rev!==keyRevision)return;
        streamKeyError = e.message;
        paintObsPanel();
        paintConn();
      });
  }

  function paintObsPanel() {
    var host = document.querySelector('[data-obs-panel]');
    if (host) { host.innerHTML = obsPanelMarkup(); }
  }

  function field(label, value, action, hint) {
    return '<div class="cs-field" style="margin-bottom:14px"><label>' + esc(label) + '</label>'
      + '<div style="display:flex;gap:8px">'
      + '<input class="cs-input" readonly value="' + esc(value) + '" data-copy-src>'
      + (action || '')
      + '</div>' + (hint ? '<div class="cs-hint">' + hint + '</div>' : '') + '</div>';
  }

  function obsPanelMarkup() {
    if (streamKeyError) {
      return '<div class="cs-warn-box">' + icon('help', 18) + '<div>' + esc(streamKeyError) + '</div></div>';
    }
    if (!streamKey) {
      return '<div class="cs-hint">Loading your stream key...</div>';
    }

    var html = '';

    if (!streamKey.configured) {
      html += '<div class="cs-warn-box" style="margin-bottom:14px">' + icon('help', 18)
        + '<div>No ingest server is connected yet, so OBS has nowhere to publish. '
        + 'Your key below is already valid and will start working the moment an ingest URL is set.</div></div>';
    }

    html += field('Server', streamKey.ingest_url || 'Not set yet',
      '<button class="gl-btn-line" style="width:auto;padding:0 16px" data-obs="copy-server">Copy</button>',
      'Paste this into the box called Server.');

    html += field('Stream Key',
      keyRevealed && streamKey.stream_key ? streamKey.stream_key : streamKey.masked_key,
      '<button class="gl-btn-line" style="width:auto;padding:0 16px" data-obs="'
        + (keyRevealed ? 'copy-key' : 'reveal') + '">' + (keyRevealed ? 'Copy' : 'Reveal') + '</button>'
      + '<button class="gl-btn-line" style="width:auto;padding:0 16px" data-obs="rotate">Reset</button>',
      'Paste this into the box called Stream Key. Treat it like a password: anyone with it can stream as you. Reset makes a new one and switches the old one off.');

    if (streamKey.playback_url) {
      html += field('Playback URL', streamKey.playback_url,
        '<button class="gl-btn-line" style="width:auto;padding:0 16px" data-obs="copy-playback">Copy</button>',
        'Where viewers watch. Filled in automatically by your ingest provider.');
    }

    html += '<details class="gl-obs-tips"><summary>Best picture settings for OBS (optional)</summary><div class="cs-hint" style="margin-top:8px;line-height:1.7">'
      + (streamKey.last_used_at ? 'Last time your app connected: ' + esc(streamKey.last_used_at) + ' UTC<br>' : '')
      + 'Output mode Advanced &middot; Encoder x264 or NVENC &middot; Rate control CBR<br>'
      + 'Bitrate 4500 Kbps for 1080p30, 6000 for 1080p60 &middot; Keyframe interval 2s<br>'
      + 'Audio 128 Kbps &middot; 48 kHz stereo</div></details>';

    // Live video slot picker paints itself in here. Declared as part of this
    // markup so it survives the panel repainting.
    html += '<div id="sc-root"></div>';

    return html;
  }

  /* ---------------- admin: ingest server settings ---------------- */

  var ingest = null;

  function loadIngest() {
    if (!cfg.isAdmin) { return Promise.resolve(); }
    return api(cfg.rtmpSettingsEndpoint)
      .then(function (d) { ingest = d.settings || {}; paintIngestPanel(); })
      .catch(function () { /* non-admin or not reachable */ });
  }

  function paintIngestPanel() {
    var host = document.querySelector('[data-ingest-panel]');
    if (host) { host.innerHTML = ingestPanelMarkup(); }
  }

  function ingestPanelMarkup() {
    if (!ingest) { return '<div class="cs-hint">Loading ingest settings...</div>'; }
    var on = !!ingest.enabled;

    return '<div class="cs-row">'
      + '<div class="cs-field"><label>Server URL</label>'
      + '<input class="cs-input" data-ingest="ingest_url" value="' + esc(ingest.ingest_url || '') + '"'
      + ' placeholder="rtmp://live.stockmarketloop.com/live"></div>'
      + '<div class="cs-field"><label>Playback template</label>'
      + '<input class="cs-input" data-ingest="playback_template" value="' + esc(ingest.playback_template || '') + '"'
      + ' placeholder="https://live.stockmarketloop.com/hls/{key}/index.m3u8"></div>'
      + '</div>'
      + '<div class="cs-field"><label>Auth secret'
      + (ingest.auth_secret_set ? '<span class="cs-count" style="color:#22d97a">set</span>' : '') + '</label>'
      + '<div style="display:flex;gap:8px">'
      + '<input class="cs-input" data-ingest="auth_secret" value="" placeholder="'
      + (ingest.auth_secret_set ? 'Saved - type to replace' : 'Paste the secret the installer printed') + '">'
      + '<button class="gl-btn-line" style="width:auto;padding:0 16px" data-ingest-act="generate">Generate</button>'
      + '</div><div class="cs-hint">Must match the secret in your nginx on_publish URL. '
      + 'Without it, anyone who can reach your site can flip a stream live.</div></div>'
      + '<div class="cs-row"><div class="cs-field"><label>Provider</label>'
      + '<select class="cs-select" data-ingest="provider">'
      + ['generic', 'nginx', 'cloudflare', 'mux'].map(function (p) {
          return '<option value="' + p + '"' + (ingest.provider === p ? ' selected' : '') + '>' + p + '</option>';
        }).join('') + '</select></div>'
      + '<div class="cs-field"><label>Status</label>'
      + '<button class="gl-switchrow" style="margin-top:4px" data-ingest-act="toggle">'
      + icon('signal', 17) + '<b>Ingest enabled</b>'
      + '<em class="' + (on ? '' : 'gl-off') + '">' + (on ? 'On' : 'Off') + '</em></button></div></div>'
      + '<button class="cs-btn cs-btn-primary" style="height:42px" data-ingest-act="save">Save ingest settings</button>';
  }

  function saveIngest(patch) {
    if(saveIngest.pending)return Promise.resolve(false);
    saveIngest.pending=true;
    var body = patch || {};
    document.querySelectorAll('[data-ingest]').forEach(function (el) {
      var key = el.getAttribute('data-ingest');
      if (key === 'auth_secret' && !el.value) { return; }   // blank means keep
      body[key] = el.value;
    });
    return api(cfg.rtmpSettingsEndpoint, { method: 'POST', json: body })
      .then(function (d) {
        if(!d || !d.settings)throw Error('Streaming settings were not confirmed.');
        ingest=d.settings;
        paintIngestPanel();
        loadStreamKey(false);return true;
      })
      .catch(function (e) { say(e.message);return false; }).finally(function(){saveIngest.pending=false;});
  }

  function stepAudience() {
    var html = stepHead(2, 'Choose who can watch and when. Public streams need a cover picture.')
      + cardAudience() + cardSchedule() + cardThumb() + cardGroup()
      + footer('Back', 'Next: check and go live');
    return html;
  }

  function stepGoLive() {
    if (draft.live) { return stepLiveDashboard(); }
    var ready = readiness();
    var isScheduled = draft.schedule === 'later';
    var blocked = ready.filter(function (r) { return !r.ok && !r.soft; }).length;
    var html = stepHead(3, blocked ? 'Almost there. Fix what is marked below, then go live.' : (isScheduled ? 'Everything is in place. Schedule it when you are ready.' : (appLive() ? 'Everything is in place. Press the button when you are ready.' : 'You can go live now. Your video joins as soon as your streaming app starts.')))
      + '<section class="cs-card"><h3 style="margin-bottom:10px">Checklist</h3>'
      + ready.map(function (r) {
        return '<div class="cs-check gl-check' + (r.ok ? '' : ' cs-warn') + '" data-check="' + r.key + '"><i>' + icon(r.ok ? 'check' : 'clock', 16) + '</i><div><b>' + esc(r.label) + '</b>'
          + (r.note ? '<small>' + esc(r.note) + '</small>' : '') + '</div>'
          + (!r.ok && r.fix != null ? '<button class="gl-btn-line gl-fix" data-go="' + r.fix + '">' + esc(r.fixLabel || 'Fix') + '</button>' : (!r.ok && r.href ? '<a class="gl-btn-line gl-fix" href="' + esc(r.href) + '">Fix</a>' : '')) + '</div>';
      }).join('') + '</section>';

    html += '<section class="cs-card"><h3 style="margin-bottom:14px">Your stream</h3><dl class="cs-def">'
      + '<dt>Title</dt><dd>' + esc(draft.title || '—') + '</dd>'
      + '<dt>Main stock</dt><dd>' + esc(draft.ticker ? '$' + draft.ticker + (draft.tickerName ? ' - ' + draft.tickerName : '') : '—') + '</dd>'
      + '<dt>Who can watch</dt><dd>' + esc((AUDIENCES.filter(function (a) { return a.key === draft.audience; })[0] || {}).label || '') + '</dd>'
      + '<dt>When</dt><dd>' + esc(isScheduled && draft.scheduleDate ? draft.scheduleDate + ' ' + draft.scheduleTime : 'Now') + '</dd>'
      + '<dt>Group</dt><dd>' + esc(groupName() || 'None, just my Watch Page') + '</dd>'
      + '<dt>Watch Page</dt><dd>' + (watchChatHandle() ? '<a style="color:#2b6cff" href="' + esc(watchPageUrl()) + '" target="_blank" rel="noopener">' + esc(watchPageUrl()) + '</a>' : 'Set a public profile handle first') + '</dd>'
      + '</dl></section>';

    html += '<div class="cs-actions"><button class="cs-btn" data-back>' + icon('back', 18) + 'Back</button>'
      + '<button class="cs-btn cs-btn-gold" data-golive' + (blocked || goBusy ? ' disabled' : '') + '>' + (goBusy ? 'Starting...' : (isScheduled ? 'Schedule and open chat' : 'Go Live Now')) + ' ' + icon('rocket', 18) + '</button></div>';
    return html;
  }

  function stepLiveDashboard() {
    if (draft.live && draft.live.status === 'scheduled') {
    var scheduled = !!(draft.live && draft.live.status === 'scheduled');
    var startLabel = scheduledStartLabel(draft.live && draft.live.scheduled_at);
    return '<div class="gl-live-banner"><span class="gl-live-dot"></span>'
      + '<div><b>' + (scheduled ? 'WATCH PAGE OPEN' : 'LIVE') + '</b><span style="display:block">' + esc(draft.title) + '</span></div>'
      + '<button class="cs-btn" style="margin-left:auto;border-color:rgba(255,86,110,.4);color:#ff566e" data-endlive>' + icon('stop', 17) + (scheduled ? 'Cancel scheduled stream' : 'Close Watch Page') + '</button></div>'
      + '<section class="cs-card" style="margin-top:18px"><h3 style="margin-bottom:14px">' + (scheduled ? 'Scheduled stream' : 'Live status') + '</h3><div class="gl-live-stats">'
      + '<div class="gl-stat"><small>' + icon('clock', 14) + (scheduled ? 'Scheduled for' : 'Opened') + '</small><b data-live="scheduled" style="font-size:16px;line-height:1.35">' + esc(startLabel) + '</b></div>'
      + '<div class="gl-stat"><small>' + icon('chat', 14) + 'Shared chat</small><b style="font-size:16px">Open now</b></div>'
      + '<div class="gl-stat"><small>' + icon('cam', 14) + 'Video</small><b style="font-size:16px">' + (scheduled ? 'Waiting to start' : 'Check Watch Page') + '</b></div>'
      + '</div>'
      + '<div class="cs-hint" style="margin-top:14px">Your Watch Page is available now. It shows your thumbnail or GIF until the real stream reports live; this control does not pretend the video is live before then.</div></section>'
      + creatorChatMarkup();
    }

    var elapsed = liveStats.startedAt ? Math.floor((Date.now() - liveStats.startedAt) / 1000) : 0;
    return '<div class="gl-live-banner"><span class="gl-live-dot"></span>'
      + '<div><b>LIVE</b><span style="display:block">' + esc(draft.title) + '</span></div>'
      + '<button class="cs-btn" style="margin-left:auto;border-color:rgba(255,86,110,.4);color:#ff566e" data-endlive>' + icon('stop', 17) + 'End stream</button></div>'
      + '<section class="cs-card" style="margin-top:18px"><h3 style="margin-bottom:14px">Live stats</h3><div class="gl-live-stats">'
      + '<div class="gl-stat"><small>' + icon('clock', 14) + 'Elapsed</small><b data-live="elapsed">' + clock(elapsed) + '</b></div>'
      + '<div class="gl-stat"><small>' + icon('users', 14) + 'Viewers</small><b data-live="viewers">' + compact(liveStats.viewers) + '</b></div>'
      + '<div class="gl-stat"><small>' + icon('cam', 14) + 'Video</small><b data-live="video" style="font-size:16px">' + (appLive() ? 'Encoder connected' : 'Waiting for your app') + '</b></div>'
      + '</div>'
      + '<div data-conn style="margin-top:14px">' + connMarkup() + '</div>'
      + '<div class="cs-hint" style="margin-top:14px">Your Watch Page is open: <a style="color:#2b6cff" href="' + esc(watchPageUrl()) + '" target="_blank" rel="noopener">' + esc(watchPageUrl()) + '</a>.'
      + (Number(draft.groupId) ? ' It is also announced in <b>' + esc(groupName()) + '</b>.' : '') + ' To stop, press End stream here, then Stop Streaming in your app.</div></section>' + creatorChatMarkup();
  }

  function groupName() {
    var id = Number(draft.groupId);
    if (!id) { return ''; }
    var hit = groups.filter(function (g) { return Number(g.id) === id; })[0];
    if (hit) { return hit.name; }
    /* the draft's saved name only counts if it was saved for THIS id — otherwise a stale name from a
       previously picked group showed under the wrong id (2026-09-15) */
    if (draft.groupName && Number(draft.groupNameFor) === id) { return draft.groupName; }
    return 'Group #' + id;
  }

  function readiness() {
    var scheduled = draft.schedule === 'later';
    var rows = [
      { key: 'title', label: 'Your stream has a title', ok: !!draft.title.trim(), note: draft.title.trim() ? '' : 'Add one on step 1', fix: 0 },
      { key: 'handle', label: 'Your Watch Page is set up', ok: !!watchChatHandle(), note: watchChatHandle() ? '@' + watchChatHandle() : 'Set a public handle in your profile first', href: cfg.profileUrl || '' }
    ];
    if (draft.audience === 'public') {
      var clean = function(v) { return String(v || '').replace(/[\s\u200b]+/g,' ').trim(); };
      var title = clean(draft.title), desc = clean(draft.description);
      rows[0].ok = Array.from(title).length >= 30;
      rows[0].note = rows[0].ok ? '' : 'Use at least 30 characters on step 1';
      rows.push({key:'description', label:'Describe what viewers will learn', ok:Array.from(desc).length >= 150 && desc.toLowerCase() !== title.toLowerCase(), note:'150+ characters on step 1', fix:0});
      if (!scheduled) rows.push({key:'thumb',label:'Public cover picture',ok:!!draft.thumbUrl,note:'Upload on step 3',fix:2});
    }
    if (scheduled) {
      var when = Date.parse(scheduledStartInput());
      rows.push({ key: 'when', label: 'A start date and time in the future', ok: !!(draft.scheduleDate && draft.scheduleTime && when > Date.now()), note: draft.scheduleDate && draft.scheduleTime ? (when > Date.now() ? '' : 'That time has already passed') : 'Pick both on step 3', fix: 2 });
      rows.push({ key: 'thumb', label: 'A cover picture', ok: !!draft.thumbUrl, note: draft.thumbUrl ? '' : 'People see this until your video starts', fix: 2 });
    } else {
      /* never a wall: the page and chat can open first and the video joins when the app starts */
      rows.push({ key: 'app', label: 'Your streaming app is sending video', ok: appLive(), soft: true, note: appLive() ? '' : 'Not yet. You can still go live now: your page opens and the video appears when you press Start Streaming in your app.', fix: 1, fixLabel: 'Connect' });
    }
    return rows;
  }

  function footer(backLabel, nextLabel, isCancel) {
    return '<div class="cs-actions"><button class="cs-btn" data-' + (isCancel ? 'cancel' : 'back') + '>'
      + (isCancel ? '' : icon('back', 18)) + esc(backLabel) + '</button>'
      + '<button class="cs-btn cs-btn-primary" data-next>' + esc(nextLabel) + icon('arrow', 18) + '</button></div>';
  }

  /* ---------------- go live ---------------- */

  function scheduledStartLabel(value) {
    var at = Date.parse(value || '');
    if (!at) { return 'Starts when you begin streaming'; }
    return new Date(at).toLocaleString(undefined, { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
  }

  function scheduledStartInput() {
    return draft.schedule === 'later' && draft.scheduleDate && draft.scheduleTime
      ? draft.scheduleDate + 'T' + draft.scheduleTime
      : '';
  }

  function scheduledLiveEndpoint() {
    return '/wp-json/sml-scheduled-live/v1/creator';
  }

  function scheduleWatchPage() {
    var blocked = readiness().filter(function (r) { return !r.ok && !r.soft; });
    if (blocked.length) { say('Still needed: ' + blocked[0].label + '.'); return; }
    if (goBusy) { return; }
    goBusy = true; render();

    api(scheduledLiveEndpoint(), {
      method: 'POST',
      json: {
        mode: draft.schedule === 'later' ? 'later' : 'now',
        starts_at: scheduledStartInput(),
        title: draft.title,
        description: draft.description,
        ticker: draft.ticker,
        tickers: [draft.ticker].concat(draft.related || []).filter(Boolean),
        visibility: draft.audience,
        thumbnail_url: draft.thumbUrl
      }
    }).then(function (payload) {
      if (!payload || !payload.scheduled_live) { throw new Error('The scheduled Watch Page was not created.'); }
      draft.live = payload.scheduled_live;
      if (!draft.live.watch_url) { draft.live.watch_url = watchPageUrl(); }
      liveStats.startedAt = Date.parse(draft.live.scheduled_at || '') || Date.now();
      liveStats.viewers = 0;
      // The scheduled stream now belongs to the server-backed Creator
      // Dashboard. Do not preserve its title, description, thumbnail, date or
      // options as the next Go Live draft.
      markFreshSetupRequired();
      goBusy = false;
      render();
      startCreatorChat();
      startPolling();
    }).catch(function (error) {
      goBusy = false; render();
      say('Could not open the scheduled Watch Page: ' + error.message);
    });
  }

  function goLive() {
    if (draft.schedule === 'later') { scheduleWatchPage(); return; }
    var blocked = readiness().filter(function (r) { return !r.ok && !r.soft; });
    if (blocked.length) { say('Still needed: ' + blocked[0].label + '.'); return; }
    if (goBusy) { return; }
    goBusy = true; render();

    api(cfg.liveStartEndpoint, {
      method: 'POST',
      json: {
        group_id: Number(draft.groupId) || 0,
        kind: draft.scene === 'screen' ? 'screen' : 'video',
        title: draft.title,
        description: draft.description,
        ticker: draft.ticker,
        tickers: [draft.ticker].concat(draft.related || []).filter(Boolean),
        visibility: draft.audience,
        thumbnail_url: draft.thumbUrl
      }
    }).then(function (payload) {
      draft.live = payload.room || payload || {};
      liveStats.startedAt = Date.now();
      liveStats.viewers = 0;
      goBusy = false;
      draft.step = LAST;
      save();
      render();
      syncRoomMonetization();
      startCreatorChat();
      startPolling();
    }).catch(function (error) {
      goBusy = false; render();
      say('Could not go live: ' + error.message);
    });
  }

  var endBusy = false;
  function endLive() {
    if (endBusy) { return; }
    var scheduled = !!(draft.live && draft.live.status === 'scheduled');
    var request;
    if (scheduled) {
      /* name the stream being ended: without stream_id the server cancels "the current" one, which can be a different stream */
      var endId = String((draft.live && draft.live.id) || '').replace(/[^A-Za-z0-9]/g, '');
      request = api(scheduledLiveEndpoint() + (endId ? '?stream_id=' + encodeURIComponent(endId) : ''), { method: 'DELETE' });
    } else {
      request = api(cfg.liveStopEndpoint, { method: 'POST', json: { group_id: Number(draft.groupId) } });
    }
    endBusy = true;
    /* Both routes answer OK when the stream or room is already gone, so a failure here is real (connection, expired
       sign-in). It used to be swallowed and the studio showed "ended" while the Watch Page stayed live. */
    request.then(function () {
      endBusy = false;
      stopStream();
      draft.live = null;
      if (pollTimer) { window.clearInterval(pollTimer); pollTimer = null; }
      stopCreatorChat();
      save();
      render();
    }, function (error) {
      endBusy = false;
      say((scheduled ? 'Could not cancel the scheduled stream: ' : 'Could not end the stream: ')
        + ((error && error.message) || 'the request failed') + ' It is still open. Try again, or reload this page if it keeps failing.');
    });
  }

  function startPolling() {
    if (pollTimer) { window.clearInterval(pollTimer); }
    if (draft.live && draft.live.status === 'scheduled') { return; }
    var session=draft.live, pending=false;
    pollTimer = window.setInterval(function () {
      if(pending || document.hidden || !session || session!==draft.live)return;
      pending=true;
      var elapsedEl = document.querySelector('[data-live="elapsed"]');
      if (elapsedEl) { elapsedEl.textContent = clock(Math.floor((Date.now() - liveStats.startedAt) / 1000)); }
      api(cfg.liveRoomsEndpoint + '?group_id=' + encodeURIComponent(Number(draft.groupId) || 0))
        .then(function (payload) {
          if(session!==draft.live || !Array.isArray(payload.rooms))return;
          var rooms = payload.rooms;
          /* only the creator's own room counts: another host's room in the same group is not this stream's audience */
          var mine = rooms.filter(function (r) { return Number(r.host_id || r.owner_id || 0) === Number(cfg.userId); })[0];
          var count=mine && (mine.viewer_count!=null?mine.viewer_count:mine.viewers!=null?mine.viewers:mine.count);
          if(count==null || count==='' || !Number.isInteger(Number(count)) || Number(count)<0)return;
          liveStats.viewers=Number(count);
          var el = document.querySelector('[data-live="viewers"]');
          if (el) { el.textContent = compact(liveStats.viewers); }
        })
        .catch(function () { /* Keep last valid count. */ }).finally(function(){pending=false;});
    }, 5000);
  }

  /* ---------------- render ---------------- */

  function paintStepper() {
    if (!stepper) { return; }
    stepper.innerHTML = STEPS.map(function (step, index) {
      var done = index < draft.step;
      var active = index === draft.step;
      var cls = done ? 'cs-done' : (active ? 'cs-active' : '');
      var dot = done ? '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.6l4.6 4.6L19 7"/></svg>' : String(index + 1);
      return '<button class="cs-step ' + cls + '" aria-current="' + (active?'step':'false') + '" data-go="' + index + '"><span class="cs-step-dot">' + dot + '</span>'
        + '<span><b>' + esc(step.label) + '</b><small>' + esc(done ? 'Completed' : step.sub) + '</small></span></button>'
        + (index < STEPS.length - 1 ? '<span class="cs-step-line"></span>' : '');
    }).join('')
      + '<button class="gl-adv-toggle" data-adv-toggle aria-pressed="' + !!draft.advanced + '" title="' + (draft.advanced ? 'Go back to one step at a time' : 'Show every panel at once, as the studio used to') + '">' + (draft.advanced ? 'Simple steps' : 'Show all tools') + '</button>';
  }

  function render() {
    var body;
    if (draft.live) { draft.step = LAST; }
    if (draft.step === 3) { body = stepGoLive(); }
    else if (draft.step === 2) { body = stepAudience(); }
    else if (draft.step === 1) { body = stepScene(); }
    else { body = stepSetup(); }
    /* which panels are on screen is decided by these three attributes and the stylesheet: every panel is still in the page, so the
       tools that mount into them (polls, video slots, chat overlay, voice dock) find what they always found */
    var shell = content.parentNode;
    if (shell && shell.setAttribute) {
      shell.setAttribute('data-step', draft.live ? 'live' : String(draft.step));
      shell.setAttribute('data-adv', draft.advanced ? '1' : '0');
      shell.setAttribute('data-test', stream || moreOpen('video') ? '1' : '0');
    }

    if (window.smlVoiceHostDockBeforeRender) { window.smlVoiceHostDockBeforeRender(); }
    content.innerHTML = body;
    middle.innerHTML = middleMarkup();
    rail.innerHTML = railMarkup();
    paintStepper();
    bindVideo();
    paintQuote();
    paintMovers();
    if (draft.live) { startCreatorChat(); } else { stopCreatorChat(); }
    if (window.smlVoiceHostDockAfterRender) { window.smlVoiceHostDockAfterRender(); }
  }

  /* ---------------- events ---------------- */

  function onClick(event) {
    var target = event.target;

    var go = target.closest('[data-go]');
    if (target.closest('[data-adv-toggle]')) { draft.advanced = !draft.advanced; save(); render(); return; }
    var more = target.closest('[data-more]');
    if (more) { var mk = more.getAttribute('data-more'); draft.more = draft.more || {}; draft.more[mk] = !draft.more[mk]; save(); render(); return; }
    var toTop = function () { try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (error) { window.scrollTo(0, 0); } };
    var needTitle = function () {
      wizNote = 'Type a title for your stream first.'; draft.step = 0; save(); render();
      var box = document.querySelector('[data-field="title"]'); if (box) { box.focus(); }
    };
    if (go) {
      if (draft.live) { return; }   /* while live the studio stays on the live screen */
      var want = Math.max(0, Math.min(LAST, Number(go.getAttribute('data-go')) || 0));
      if (want > 0 && !draft.title.trim()) { needTitle(); return; }
      wizNote = ''; draft.step = want; save(); render(); toTop(); return;
    }
    if (target.closest('[data-next]')) {
      if (!draft.title.trim()) { needTitle(); return; }
      wizNote = ''; draft.step = Math.min(LAST, draft.step + 1); save(); render(); toTop(); return;
    }
    if (target.closest('[data-back]')) { wizNote = ''; draft.step = Math.max(0, draft.step - 1); save(); render(); toTop(); return; }
    if (target.closest('[data-cancel]')) {
      if (window.confirm('Start over? This clears the title and everything else you set for this stream.')) {
        try { window.localStorage.removeItem(KEY); } catch (error) { /* ignore */ }
        wizNote = ''; stopStream(); draft = defaults(); render();
      }
      return;
    }
    if (target.closest('[data-golive]')) { goLive(); return; }
    if (target.closest('[data-endlive]')) { endLive(); return; }
    if (target.closest('[data-send-creator-chat]')) { sendCreatorChat(); return; }

    var audience = target.closest('[data-audience]');
    if (audience) { draft.audience = audience.getAttribute('data-audience'); save(); render(); return; }

    var engagement = target.closest('[data-engagement]');
    if (engagement) {
      var ek = engagement.getAttribute('data-engagement');
      draft.engagement[ek] = !draft.engagement[ek];
      save(); render(); return;
    }

    var manageMoney = target.closest('[data-manage-monetization],[data-monetization]');
    if (manageMoney) {
      if (manageMoney.getAttribute('aria-disabled') === 'true') { return; }
      event.preventDefault();
      openMonetization();
      return;
    }

    if (target.closest('[data-manage-chat-overlay]')) {
      event.preventDefault();
      openChatOverlayEditor();
      return;
    }

    var toggle = target.closest('[data-toggle]');
    if (toggle) {
      var tk = toggle.getAttribute('data-toggle');
      draft[tk] = !draft[tk];
      save(); render();
      if (stream) { startCapture(); }
      return;
    }

    var scene = target.closest('[data-scene]');
    if (scene && !scene.disabled) {
      draft.scene = scene.getAttribute('data-scene');
      save(); render();
      if (stream) { startCapture(); }
      return;
    }

    var schedule = target.closest('[data-schedule]');
    if (schedule && !schedule.disabled) { draft.schedule = schedule.getAttribute('data-schedule'); save(); render(); return; }

    var removeRelated = target.closest('[data-remove-related]');
    if (removeRelated) { draft.related.splice(Number(removeRelated.getAttribute('data-remove-related')), 1); save(); render(); return; }

    var action = target.closest('[data-action]');
    if (action && !action.disabled) {
      var kind = action.getAttribute('data-action');
      if (kind === 'stop-preview') { stopStream(); render(); return; }
      if (kind === 'start-preview') { startCapture(); }
      else if (kind === 'check-conn') { action.disabled = true; action.textContent = 'Checking...'; refreshConn(); }
      else if (kind === 'refresh-ticker') { loadQuote(draft.ticker); }
      else if (kind === 'pick-thumb') { var input = document.querySelector('[data-input="thumb"]'); if (input) { input.click(); } }
      else if (kind === 'save-orbit') {
        syncOrbitSettings().then(function () { say('Orbit setup saved for your live pages.'); }).catch(function (error) { say(error.message || 'Orbit setup could not be saved.'); });
      }
      else if (kind === 'grab-frame') { grabFrame(); }
      return;
    }

    var orbitPick = target.closest('[data-orbit-pick]');
    if (orbitPick) {
      var orbitInput = document.querySelector('[data-orbit-file="' + orbitPick.getAttribute('data-orbit-pick') + '"]');
      if (orbitInput) { orbitInput.click(); }
      return;
    }

    var ing = target.closest('[data-ingest-act]');
    if (ing) {
      var iop = ing.getAttribute('data-ingest-act');
      if (iop === 'generate') {
        var bytes = new Uint8Array(32);
        window.crypto.getRandomValues(bytes);
        var secret = Array.prototype.map.call(bytes, function (b) {
          return ('0' + b.toString(16)).slice(-2);
        }).join('');
        var box = document.querySelector('[data-ingest="auth_secret"]');
        if (box) { box.value = secret; }
        say('Secret generated. Put this same value in your nginx on_publish URL, then Save.');
      } else if (iop === 'toggle') {
        saveIngest({ enabled: !(ingest && ingest.enabled) });
      } else if (iop === 'save') {
        saveIngest({}).then(function (saved) { if(!saved)return; say('Streaming settings saved.');
          window.setTimeout(function () { paintIngestPanel(); }, 1400); });
      }
      return;
    }

    var obs = target.closest('[data-obs]');
    if (obs) {
      var op = obs.getAttribute('data-obs');
      if (op === 'reveal') {
        loadStreamKey(true);
      } else if (op === 'rotate') {
        if (window.confirm('Reset your stream key? OBS will stop publishing until you paste the new one.')) {
          api(cfg.streamKeyRotateEndpoint, { method: 'POST', json: {} })
            .then(function (d) { streamKey = d.key; keyRevealed = true; paintObsPanel(); })
            .catch(function (e) { say(e.message); });
        }
      } else {
        var value = op === 'copy-server' ? (streamKey && streamKey.ingest_url)
          : op === 'copy-playback' ? (streamKey && streamKey.playback_url)
          : (streamKey && streamKey.stream_key);
        if (op === 'copy-key' && !value) { loadStreamKey(true); say('Press Reveal first, then Copy.'); return; }
        if (value) {
          copyText(value, function () {
            obs.textContent = 'Copied';
            window.setTimeout(function () { paintObsPanel(); }, 1400);
          });
        } else { say('There is nothing to copy yet.'); }
      }
      return;
    }

    var tool = target.closest('[data-tool]');
    if (tool && !tool.disabled) {
      var tkey = tool.getAttribute('data-tool');
      if (tkey === 'test') { startCapture(); }
      else if (tkey === 'record') { toggleRecording(); }
      else if (tkey === 'key') { if (!draft.live) { draft.step = 1; save(); render(); } }
      else if (tkey === 'chat') { openChatOverlayEditor(); }
      return;
    }
  }

  function grabFrame() {
    var video = document.querySelector('[data-preview]');
    if (!video || !video.videoWidth) { say('Start the camera preview first.'); return; }
    var canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);
    canvas.toBlob(function (blob) {
      if (!blob) { return; }
      var form = new FormData();
      form.append('kind', 'photo');
      form.append('purpose', 'thumbnail');
      form.append('media', blob, 'stream-frame.png');
      api(cfg.uploadEndpoint, { method: 'POST', body: form })
        .then(function (payload) { draft.thumbUrl = payload.url || ''; save(); render(); })
        .catch(function (error) { say(error.message); });
    }, 'image/png');
  }

  function toggleRecording() {
    if (recorder) {
      if(recorder.state!=='inactive')recorder.stop();
      return;
    }
    if (!stream || !window.MediaRecorder) { say('Start the preview first.'); return; }
    recordedChunks = [];

    // If a SuperChat caller is on the line, record the mixed bus so their
    // voice is in the output rather than only in the host's headphones.
    var target = stream;
    if (window.smlVoiceMix) {
      try {
        window.smlVoiceMix.attachHostStream(stream);
        var mixed = window.smlVoiceMix.outputStream();
        if (mixed && window.smlVoiceMix.hasCaller()) {
          target = new MediaStream(
            stream.getVideoTracks().concat(mixed.getAudioTracks())
          );
        }
      } catch (error) { /* fall back to the raw stream */ }
    }

    try {
      var type=['video/webm','video/mp4'].find(function(m){return MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(m);});
      recorder=type?new MediaRecorder(target,{mimeType:type}):new MediaRecorder(target);
    } catch (error) {
      say('Local recording is not supported in this browser.');
      return;
    }
    recorder.ondataavailable = function (event) { if (event.data && event.data.size) { recordedChunks.push(event.data); } };
    recorder.onstop = function () {
      var mime=recorder.mimeType || (recordedChunks[0] && recordedChunks[0].type) || type || 'video/webm';
      var blob=new Blob(recordedChunks,{type:mime});
      recordedChunks=[];recorder=null;
      if(!blob.size){say('No video was recorded. Check the preview and try again.');render();return;}
      var url = URL.createObjectURL(blob);
      var a = document.createElement('a');
      a.href = url;
      a.download = 'stockmarketloop-stream-' + Date.now() + (/mp4/i.test(mime)?'.mp4':'.webm');
      a.click();
      window.setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
      recorder = null;
      render();
    };
    recorder.onerror=function(){say('Recording interrupted. Check your saved clip.');};
    try{recorder.start(2000);}catch(error){recorder=null;say('Could not start recording. Check your camera and microphone.');return;}
    render();
  }

  [content, middle, rail].forEach(function (host) { host.addEventListener('click', onClick); });
  if (stepper) { stepper.addEventListener('click', onClick); }

  content.addEventListener('input', function (event) {
    var orbitTitle = event.target.getAttribute('data-orbit-title');
    var orbitSubtitle = event.target.getAttribute('data-orbit-subtitle');
    var orbitLink = event.target.getAttribute('data-orbit-link');
    if (orbitTitle !== null || orbitSubtitle !== null || orbitLink !== null) {
      var orbitIndex = Number(orbitTitle !== null ? orbitTitle : (orbitSubtitle !== null ? orbitSubtitle : orbitLink));
      draft.orbitCards[orbitIndex] = draft.orbitCards[orbitIndex] || {};
      if (orbitTitle !== null) { draft.orbitCards[orbitIndex].title = event.target.value; }
      if (orbitSubtitle !== null) { draft.orbitCards[orbitIndex].subtitle = event.target.value; }
      if (orbitLink !== null) { draft.orbitCards[orbitIndex].link = event.target.value; }
      save();
      return;
    }
    if (event.target.matches('[data-orbit-enabled]')) {
      draft.orbitEnabled = !!event.target.checked;
      save();
      return;
    }
    var field = event.target.getAttribute('data-field');
    if (!field) { return; }
    if (field === 'ticker') {
      draft.ticker = event.target.value.toUpperCase().replace(/[^A-Z]/g, '');
      draft.tickerName='';quote=null;quoteEpoch++;paintQuote();
      var tickerLabel=document.querySelector('[data-ticker-name]');if(tickerLabel)tickerLabel.textContent='';
      save();
      window.clearTimeout(window.__glTickerTimer);
      window.__glTickerTimer = window.setTimeout(function () { loadQuote(draft.ticker); }, 500);
      return;
    }
    draft[field] = event.target.value;
    save();
    if (field === 'title' && wizNote && draft.title.trim()) { wizNote = ''; var note = document.querySelector('.gl-wiz-note'); if (note) { note.remove(); } }
    var counter = event.target.parentNode.querySelector('.cs-count');
    if (counter) { counter.textContent = event.target.value.length + '/100'; }
  });

  content.addEventListener('change', function (event) {
    var orbitFile = event.target.getAttribute('data-orbit-file');
    if (orbitFile !== null && event.target.files && event.target.files[0]) {
      var orbitIndex = Number(orbitFile);
      var file = event.target.files[0];
      if (!/^image\//i.test(file.type || '') || file.size > 20 * 1024 * 1024) {
        say('Orbit cards accept images up to 20 MB each.');
        return;
      }
      draft.orbitCards[orbitIndex] = draft.orbitCards[orbitIndex] || {};
      draft.orbitCards[orbitIndex].preview = URL.createObjectURL(file);
      draft.orbitCards[orbitIndex].uploading = true;
      render();
      var orbitForm = new FormData();
      orbitForm.append('kind', 'photo');
      orbitForm.append('purpose', 'orbit');
      orbitForm.append('media', file, file.name);
      api(cfg.uploadEndpoint, { method: 'POST', body: orbitForm }).then(function (payload) {
        draft.orbitCards[orbitIndex].url = payload.url || '';
        draft.orbitCards[orbitIndex].preview = '';
        draft.orbitCards[orbitIndex].uploading = false;
        save();
        return syncOrbitSettings();
      }).then(function () { render(); }).catch(function (error) {
        draft.orbitCards[orbitIndex].uploading = false;
        say(error.message || 'Orbit image upload failed.');
        render();
      });
      return;
    }
    var field = event.target.getAttribute('data-field');
    if (field) {
      draft[field] = field === 'framerate' || field === 'groupId' ? Number(event.target.value) : event.target.value;
      if (field === 'groupId') {
        var hit = groups.filter(function (g) { return Number(g.id) === Number(draft.groupId); })[0];
        draft.groupName = hit ? hit.name : '';
        draft.groupNameFor = hit ? Number(hit.id) : 0;
        try { window.localStorage.setItem(GROUP_KEY, String(Number(draft.groupId) || 0)); } catch (error) { /* storage blocked */ }
      }
      save();
      if (field === 'videoDeviceId' || field === 'audioDeviceId') { startCapture(); }
      else { render(); }
      return;
    }
    if (event.target.getAttribute('data-input') === 'thumb' && event.target.files[0]) {
            var __thumbFile = event.target.files[0];
            if (__thumbFile && (!/^image\/(jpeg|png|webp|gif)$/i.test(__thumbFile.type || '') || __thumbFile.size > 50 * 1024 * 1024)) {
                say('Thumbnails must be a JPEG, PNG, WebP, or GIF file no larger than 50 MB.');
                event.target.value = '';
                return;
            }
      var form = new FormData();
      form.append('kind', 'photo');
      form.append('purpose', 'thumbnail');
      form.append('media', event.target.files[0], event.target.files[0].name);
      api(cfg.uploadEndpoint, { method: 'POST', body: form })
        .then(function (payload) { draft.thumbUrl = payload.url || ''; save(); render(); })
        .catch(function (error) { say(error.message); });
    }
  });

  content.addEventListener('keydown', function (event) {
    if (event.target.getAttribute('data-creator-chat-input') !== null) {
      if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendCreatorChat();
      }
      return;
    }
    if (event.target.getAttribute('data-tag-input') !== 'related') { return; }
    if (event.key !== 'Enter' && event.key !== ',') { return; }
    event.preventDefault();
    var value = event.target.value.toUpperCase().replace(/[^A-Z]/g, '');
    if (value && draft.related.length < 4 && draft.related.indexOf(value) === -1) { draft.related.push(value); }
    event.target.value = '';
    save(); render();
  });

  var saveBtn = document.getElementById('gl-save-draft');
  if (saveBtn) {
    saveBtn.addEventListener('click', function () {
      save();
      saveBtn.textContent = 'Draft saved';
      window.setTimeout(function () { saveBtn.textContent = 'Save Draft'; }, 1600);
    });
  }
  var previewBtn = document.getElementById('gl-preview');
  if (previewBtn) {
    previewBtn.addEventListener('click', function () {
      /* the camera test lives on step 2: open it there so the picture is on screen (it used to start a camera nobody could see) */
      if (!draft.live && !draft.advanced) { draft.more = draft.more || {}; draft.more.video = true; draft.step = 1; save(); render(); }
      startCapture();
    });
  }

  // Creator Dashboard swaps views without reloading the page. Consume the
  // one-time reset before it reveals Go Live, so browser history/bfcache can
  // never resurrect the stream that was just scheduled.
  document.addEventListener('click', function (event) {
    if (event.target.closest('[data-cs-live-view],[data-cs-view="live"]')) {
      consumeFreshSetupRequirement();
    }
  }, true);
  window.addEventListener('pageshow', function () {
    if (location.hash !== '#creator-dashboard') { consumeFreshSetupRequirement(); }
  });

  window.addEventListener('beforeunload', function () {
    if (previewMarketRefreshTimer) { window.clearInterval(previewMarketRefreshTimer); }
    stopCreatorChat();
    stopStream();
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && document.getElementById('gl-money-modal')) { closeMonetization(); }
  });

  /* A RELOAD WHILE LIVE. The draft never keeps the live room (it could be stale), so a refresh used to drop the creator back into
     setup with no End stream button while the room stayed open. The server is asked for the creator's own active room and, when
     there is one, the live screen is put back. */
  function recoverLive() {
    if (!cfg.liveRoomsEndpoint || !cfg.userId) { return Promise.resolve(false); }
    var ids = Number(draft.groupId) ? [Number(draft.groupId), 0] : [0];
    var look = function (i) {
      if (i >= ids.length) { return Promise.resolve(false); }
      return api(cfg.liveRoomsEndpoint + '?group_id=' + ids[i]).then(function (payload) {
        var mine = ((payload && payload.rooms) || []).filter(function (r) { return Number(r.host_id || r.owner_id || 0) === Number(cfg.userId) && String(r.kind || '') !== 'voice'; })[0];
        if (!mine) { return look(i + 1); }
        if (draft.live) { return true; }
        draft.live = mine; draft.groupId = Number(mine.group_id) || 0;
        if (!draft.title && mine.title) { draft.title = String(mine.title); }
        var began = Date.parse(String(mine.started_at || '').replace(' ', 'T') + (/[zZ]|[+-]\d\d:?\d\d$/.test(String(mine.started_at || '')) ? '' : 'Z'));
        liveStats.startedAt = began && began < Date.now() ? began : Date.now();
        draft.step = LAST; render(); startCreatorChat(); startPolling();
        return true;
      }).catch(function () { return look(i + 1); });
    };
    return look(0);
  }

  restore();
  render();
  recoverLive();
  /* the streaming app's connection, checked every ten seconds on the steps that show it; painted in place, never a full render */
  window.setInterval(function () {
    if (document.hidden) { return; }
    if (draft.live || draft.step === 1 || draft.step === LAST || draft.advanced) { refreshConn(); }
  }, 10000);
  // Also catches streams scheduled before this release. The server record is
  // authoritative; if it exists, the browser must not reuse its old setup as
  // the next stream draft.
  clearSetupIfServerHasScheduledStream();
  if (cfg.openMonetization) { openMonetization(); }
  if (cfg.openChatOverlay) { openChatOverlayEditor(); }
  loadMonetizationSettings(false);
  loadGroups();
  loadMovers();
  loadStreamKey(false);
  loadIngest();
  if (draft.ticker) { loadQuote(draft.ticker); }
  // Timed data refreshes deliberately leave the camera preview in place.
  // Keeping the DOM node stable prevents recurring MediaStream flashes.
  previewMarketRefreshTimer = window.setInterval(refreshPreviewMarketData, 15000);
})();
SMLGLJS;
    }
}

if (!function_exists('sml_gl_render_page')) {
    function sml_gl_render_page() {
        $config = sml_gl_config();

        status_header(200);
        nocache_headers();
        header('Content-Type: text/html; charset=' . get_bloginfo('charset'));

        echo '<!doctype html><html ' . get_language_attributes() . '><head>';
        echo '<meta charset="' . esc_attr(get_bloginfo('charset')) . '">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<meta name="robots" content="noindex,nofollow">';
        echo '<title>Go Live - Creator Studio - ' . esc_html(get_bloginfo('name')) . '</title>';
        echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
        echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">';
        echo '<style>' . sml_cs_styles() . sml_gl_styles() . sml_vus_dashboard_styles() . '
@media(max-width:1200px){
#gl-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr)) auto;gap:4px;padding:6px 10px}
#gl-steps .cs-step-line,#gl-steps small{display:none}
#gl-steps .cs-step{gap:6px;text-align:left;min-height:44px;min-width:0;white-space:normal}
#gl-steps .cs-step b{display:block;font-size:12px;line-height:1.25;overflow-wrap:anywhere}
#gl-steps .cs-step-dot{width:26px;height:26px;font-size:13px}
#gl-steps .gl-adv-toggle{margin:0;min-height:44px;padding:0 8px}
}
@media(max-width:740px){
#gl-steps{grid-template-columns:repeat(2,minmax(0,1fr)) minmax(58px,18%);gap:2px 5px;padding:4px 8px}
#gl-steps .gl-adv-toggle{grid-column:3;grid-row:1/3;white-space:normal;height:auto;padding:6px 3px;line-height:1.25}
}
</style></head><body>';

        if (!is_user_logged_in()) {
            echo '<div class="cs-gate"><h1>Sign in to go live</h1><p>Live streaming runs inside your groups, so you need an account before you can start a broadcast.</p>';
            echo '<a class="cs-btn cs-btn-primary" href="' . esc_url($config['loginUrl']) . '">Sign in to continue</a></div></body></html>';
            exit;
        }

        echo '<div class="cs-shell">';

        sml_cs_render_sidebar('live', true);

        echo '<div class="cs-main">';
        echo '<header class="cs-top"><div class="cs-crumb">Creator Studio<span>/</span><b>Go Live</b></div>';
        echo '<div class="cs-autosave"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 12.4l2.6 2.6L16 9.6"/></svg>';
        echo '<span id="gl-autosave-label">Draft saves as you type</span></div>';
        echo '<button class="cs-top-btn" id="gl-save-draft">Save Draft</button>';
        echo '<button class="cs-top-btn" id="gl-preview"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2.4 12S6 5.6 12 5.6 21.6 12 21.6 12 18 18.4 12 18.4 2.4 12 2.4 12z"/><circle cx="12" cy="12" r="2.8"/></svg>Preview</button>';
        echo '<a class="cs-top-btn" href="' . esc_url(home_url('/creator-studio/')) . '"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="8.8"/><path d="M9.6 9.6a2.5 2.5 0 1 1 3.3 2.4c-.6.2-.9.8-.9 1.4v.4M12 16.8h.01"/></svg>Help</a>';
        echo '<a class="cs-avatar" href="' . esc_url($config['profileUrl']) . '"><img src="' . esc_url($config['avatar']) . '" alt="">';
        echo '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#8798ac" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9.5l6 5.5 6-5.5"/></svg></a>';
        echo '</header>';

        sml_vus_dashboard_markup(true);
        echo '<nav class="cs-steps" id="gl-steps"></nav>';
        echo '<div class="gl-body"><div class="gl-col" id="gl-setup"></div><div class="gl-col" id="gl-middle"></div>';
        echo '<div class="gl-col gl-rail" id="gl-rail"></div></div>';
        echo '</div></div>';

        echo '<script>window.smlGoLiveConfig=' . wp_json_encode($config) . ';window.smlCreatorDashboardConfig=' . wp_json_encode(sml_vus_dashboard_config()) . ';</script>';
        echo '<script>' . sml_gl_script() . '</script>';
        echo '<script>' . sml_vus_dashboard_script() . '</script>';
        echo '<script>(function(){var moving=false;function removeShare(){var n=document.getElementById("sml-live-share");if(!n){return;}n.remove();}function placeVoice(){if(moving){return;}var slot=document.querySelector("[data-sml-voice-host-dock]"),dock=document.querySelector(".vcd");if(!slot||!dock||dock.parentNode===slot){return;}moving=true;slot.innerHTML="";slot.appendChild(dock);dock.classList.add("vcd-inline");moving=false;}function sync(){removeShare();placeVoice();}sync();if(!window.MutationObserver){return;}var o=new MutationObserver(sync);if(document.documentElement){o.observe(document.documentElement,{childList:true,subtree:true});}})();</script>';

        // SuperChat voice call-in dock for the host.
        if (function_exists('sml_voice_print_host_dock') && apply_filters('sml_voice_host_dock_on_go_live', false)) { // owner call 2026-09-09: the Voice Queue dock lives on the live watch page (creator only), not here
            sml_voice_print_host_dock( $config['watchChatHandle'] );
        }

        // How many live video slots viewers get. Sits under the OBS panel,
        // which is where the stream keys already are.
        if (function_exists('sml_slots_print_control')) {
            sml_slots_print_control();
        }

        // Poll and Q&A builder behind the Customize Tools button.
        if (function_exists('sml_engage_print_studio')) {
            sml_engage_print_studio();
        }

        echo '</body></html>';
        exit;
    }
}

if (!function_exists('sml_gl_intercept')) {
    function sml_gl_intercept() {
        if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }
        $path = trim((string) wp_parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
        if ($path !== 'go-live') {
            return;
        }
        if (isset($_GET['mode']) || isset($_GET['classic'])) {
            return;
        }
        sml_gl_render_page();
    }
}
add_action('template_redirect', 'sml_gl_intercept', 0);
