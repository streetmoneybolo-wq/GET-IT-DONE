# StockMarketLoop Go Live audit

Go Live release audit. Public /live/ returned HTTP 200. /go-live/ required sign-in. The browser runs used synthetic data, intercepted requests, Chromium at 390 and 1440 CSS pixels, and no production writes. The test loaded the scripts without production CSS. Width checks cover behavior, not visual alignment or real phones. The PHP templates and extracted scripts passed syntax checks. This is not a measured production speedup.

## Second pass using ten checks

|Check|What changed|Evidence and limits|
|---|---|---|
|1. Playback recovery|Bound fatal HLS retries, ignore replaced players, handle a stall and release old media.|Fake HLS fatal errors stopped after two recovery attempts on the current instance. No real video decoding was measured.|
|2. Time alignment and controls|Use the seekable live window, clamp to the live sync point, support keyboard navigation and expose accessible play and volume labels.|An artificial 3600–3720 second window landed at 3660 for midpoint, 3655 after Left and 3717 at live sync. A 600 second recording landed at 300.|
|3. Presence|Use the heartbeat response and only fetch a separate count if needed. Accept zero.|Old display held 9 when the server supplied zero. Candidate displayed 0.|
|4. Conversation state|Preserve the question editor and selection across refreshes. Separate a pending send from the next draft. Remove deleted chat rows from the retained window.|Two quick Ask actions produced one POST. Both draft checks and removal of the final deleted message passed.|
|5. Request scheduling|Slow inactive Boost checks and unchanged thread refreshes. Share in-flight reads. Resume on reconnect.|An unopened inactive Boost panel can take up to 60 seconds to discover a new round. Opening it checks immediately. Unchanged chat polls refresh reply counts about every nine seconds.|
|6. Market data integrity|Keep ticker responses scoped. Derive missing percentages only with a usable prior close. Mark delayed daily data and deduplicate overlapping mover history.|Out-of-order SPY/QQQ passed. Example current 110 and prior close 100 displayed +10%. Failed daily update retained the prior value with a delay flag.|
|7. Studio readiness|Separate encoder status from viewer playback, prevent an old key response from repainting the new state, report settings and storage failures.|Tested success and rejection of stream settings. Real encoder readiness remains unverified.|
|8. Device lifecycle|Release stale capture, separate fallback mic consent from queue entry and select a supported recording format.|Fake delayed camera, microphone and MP4 recorder passed. Native recorder and mobile permissions still need device testing.|
|9. Games and concurrency|Scope reads to a table version, reject late results, never leave on a failed read, free the local lobby from a slow remote list.|Six board rendering checks and failed reads passed. No server-side game or money state was changed.|
|10. Transaction integrity|Keep uncertain gift responses distinct from success, avoid a second pass request without a token, preserve separate chat drafts and block duplicate actions.|Only synthetic requests. A browser alone cannot guarantee exactly-once settlement. Validate transaction receipts and server idempotency before enabling real-money tests.|

## Request comparison

Read measurements.json for both widths. Run node compare.cjs with BASELINE pointing at the saved production snapshot directory containing live-watch.js and the plugins directory. Without BASELINE the candidate assertions run alone. These are deterministic counts from separate simulated scenarios. They exclude unrelated page traffic, media segments and actual network timing.

|Scenario|Original|Candidate|
|---|---:|---:|
|Presence over 60 seconds, heartbeat includes count|6|3|
|Closed Boost while Chat selected, 60 seconds|6|1|
|20 unchanged chat polls with one message, thread counts only|20|7|
|Four creator SPY refreshes plus one four-symbol mover batch, chart requests|8|7|
|Company lookups for four SPY refreshes|4|1|
|Combined operations above|44|19|

The candidate passed both browser suites at both widths, template lint, extracted JavaScript syntax checks and replay of the patch against the captured files. Server load, streaming latency and crash rate were not measured.

## What changed and what still needs verification

|Surface|Candidate and test evidence|Next production-like check|
|---|---|---|
|Studio setup, scene, audience, scheduling and dashboard|Rendered the creator steps, 41 distinct button markup variants per run. Checked negative and positive streaming settings responses. Held back false save messages. |Use a private scheduled room to verify audience permissions, thumbnail, overlay editor, group, cancellation and replay ownership.|
|Capture, OBS and recording|Discard late capture results, release tracks on stop, offer a stop preview control, guard double stop and select a supported recording format. Tested a late fake camera and MP4-only recorder.|Check iOS Safari, screen share ending, real file decoding, OBS reconnect and a long recording. Recording still buffers in memory.|
|Watch player and multi-screen|Bound reads, retain the player on a feed error, handle a secondary source, guard callbacks and limit HLS recovery. Concurrent feed checks gave one request per pair. Tested 503, invalid data, missing URL and secondary selection.|Real encoder to viewer latency, audio switching, adaptive bitrate stalls, captions and transition to a playable replay still need validation.|
|Market display|Removed duplicate initial feed lookup. Tested delayed SPY after QQQ and deduplicated the QQQ request. Tape requests have deadlines.|Measure quote age against the source on a live stream.|
|Chat, voice, Q&A, Boost|Both sets of viewer tabs opened. Creator send during polling, duplicate send prevention, newer draft preservation and delayed fallback mic cancellation passed. Fallback mic requires explicit activation.|Native voice is separate. Verify its permission lifecycle, moderation, slow mode, Q&A ordering, gift and refund accounting in sandbox. No paid actions tested.|
|Play and embedded games|One room lobby timer, independent cross-room display, guarded board updates and visible retry messages. HTTP 429, 503 and malformed reads did not issue Leave. Cancel and failed leave retained seat. Confirmed idle badge timer no longer duplicates open lobby read.|Use two independent accounts for simultaneous moves, reconnect, CPU, invite, rematch, draws and settlement. Server-side expiry and forfeit rules still apply.|
|Six boards|Checked chess and checkers 64 squares each, Connect Four 42, Spades board, Blackjack four actions on a pair, Tic-Tac-Toe empty and occupied cells, draw and double-tap. Reused existing Blackjack panel logic. Removed superseded Tic-Tac-Toe renderer.|Verify every legal move and end state with server fixtures. No live matches, wagers, chats or payments were initiated.|

## Highest-value next features

1. Add a private rehearsal that checks encoder heartbeat, actual first decoded frame, mic levels, permissions and viewer delay before the creator starts. Show the specific failed step and a retry control.
2. Keep a timestamped event timeline for creator calls, ticker changes, Q&A answers and game highlights. Jump the replay to that video time and show only quotes available then. Current sample chapter marks are hidden in real mode.
3. Offer a low-bandwidth mode with only the selected screen active, plus an explicit jump to live after reconnect. Track time to first frame, rebuffer seconds per watch hour and chat acknowledgement p95 by device before claiming improvement.
4. Add server receipts for high-impact actions so a lost response can be reconciled without a second charge or duplicate announcement.

## Reproduction and release

Run node test.cjs with Playwright available and CHROME_PATH pointing at Chromium. The test requires no login. production.patch targets the captured source, not the older tracked checkout. The release includes the three resulting source files. Recheck hashes before deployment, stage privately, refresh the pinned viewer script through the normal asset pipeline, then verify the delivered hash. Keep rollback copies outside the web root.

## Source inventory

Conditional and simulation hooks appear here as well. Presence does not prove activation.

### live-watch.js

Captured SHA256 ec929e163acbb8c3900b1482bc33c21405825add96241e3d1afa9b2d436eb347

Control attributes

before, bid, bj, bplat, card, cell, ch, col, domain, emo, flip, game, gift-amt, gift-close, gift-mode, gift-send, gift-tier, gkey, gp-copy, gp-cpu, gp-start, hls, id, join, oi, plat, questions, res, rm, room, scell, scr, slug, sml-brand-keep, sp-card, sp-confirm, sq, sym, symbol, tab, th, tier

Functions

active, adoptTable, api, askQ, avStyle, avatarExtra, beat, bjPairKey, bjTotal, boardBJ, boostClock, boostPasteHelper, boostTickers, boostToast, buildOrbit, buyAndRequest, cancelVoice, canonicalWatchUrl, cdnBase, chessBoardArr, chessClick, chessDone, chessMyColor, chessPlaying, clearScheduledPlaceholder, clearStall, close, closeLightbox, closeModal, copyPost, el, emo, emoPaint, esc, extraScreens, fitBroadcastTitle, flashGate, fmtVol, gErr, gLobby, gShow, gameNote, giftLoad, giftRender, giftSend, giftToggle, gpAlert, gpCard, gpChrome, gpCpu, gpCtx, gpDecorateTiles, gpDone, gpHost, gpIsCpu, gpMeWon, gpMove, gpOpen, gpPlayers, gpRenderWide, gpSeatChip, gpSpHandCard, gpSpLegal, gpStartWait, gpStatus, gpStopWait, gpWaitMsg, gpWide, hardenPublic, hms, initBoostReal, joinTable, leaveTable, likeHash, likeTarget, loadBoost, loadCreator, loadElig, loadEmotes, loadHotSyms, loadLikes, loadLobby, loadOrbit, loadRec, loadScheduledLive, loadThread, loadTomato, loadWallet, mapMsg, mapReply, micLabel, mountMulti, mountRecording, mountSlot, mountYT, msAttachHls, msDestroyHls, msPaintSound, msWithHls, msgHTML, multiCmd, noteLiveReadLimit, nudgeChatLock, offline, openLightbox, openModal, openOrbMgr, orbFetch, orbLink, orbStep, orbStrip, orbitPaint, paintChatLock, paintComposer, paintCreatorIdentity, paintFlip, paintLikes, paintMulti, paintPlayBtn, paintQ, paintQLogo, paintRealSeries, paintScheduledAbout, paintScheduledClock, paintScheduledCountdown, paintServerBJ, paintServerC4, paintServerCK, paintServerChess, paintServerSP, paintServerTTT, paintShare, paintTTT, paintTTTStatus, paintTable, paintTomBtn, paintTomReal, paintVolBtn, paintWait, phHide, phState, playTomato, pollChat, pollCompany, pollFeeds, pollHistory, pollQA, pollQuote, pollTable, pollTape, pollVoiceQueue, promptPromotion, qs, refreshThreadCounts, relTime, renderBoost, renderBoostReal, renderChess, renderFeed, renderLobbyReal, renderPlats, renderQA, renderRec, renderRecReal, renderSpeakReal, renderThread, renderTiers, renderTop, replyCount, resetMatchChrome, resetTableRead, resolveYT, retryDelay, retryPlayer, returnCookie, scheduledCountdownText, scheduledStartText, scheduledTicker, screenHTML, seekFraction, seekWindow, sendArena, sendChat, series, setBroadcastState, setDeskTickers, setPlaybackAvailable, setSourceNote, setStat, setTab, shareBoost, show, showScheduledPlaceholder, stalled, startMic, startServerGame, startTTT, stopMic, submitChessMove, surfaceOf, tabsHTML, tapeCells, teardown, threadMessage, threadPostAllowed, threadPostReason, timedFetch, toggleMute, togglePlay, tomCard, tttAi, tttCheck, tttEnd, unmountMulti, updateSource, vErr, vForm, vFormG, watchCtx, ytPost


### game-panel.php

Captured SHA256 96b1f3873d6af2251ddd94c2488ed710fb98e48f5fb2d3a60457e4d377e60d6a

Control attributes

back, bid, bj, card, cell, ch, col, gp, join, leave, open, play, promo, reconnect, resume, sq, stake, start, watch

Functions

act, api, backToLobby, bjPairKey, bjTotal, boardBJ, boardC4, boardCH, boardCK, boardSpades, boardTTT, cardFace, cardHtml, delayReads, esc, faceDown, fmt, guard, isPromotion, joinTable, leaveMatch, loadLobby, lockHtml, paintCount, pump, quickPlay, readStake, refreshBank, render, renderLobby, renderMatch, saveStake, seatChip, sendMove, sml_game_panel_assets, sml_game_panel_markup, sml_game_panel_script, sml_game_panel_styles, statusLine, stop, tick, toggle, watchTable


### golive-script.php

Captured SHA256 4b70835dad46b0c1c5f3db678e59976f31a43fc5c14f8623a474b69fb7badb51

Control attributes

action, adv, adv-toggle, app, audience, back, cancel, check, conn, copy-src, creator-chat-empty, creator-chat-feed, creator-chat-input, cs-live-view, cs-view, endlive, engage-toggle, engagement, field, go, golive, ingest, ingest-act, ingest-panel, input, live, manage-chat-overlay, manage-monetization, meter, monetization, money-close, money-feedback, money-form, more, movers, next, obs, obs-panel, orbit-enabled, orbit-file, orbit-link, orbit-pick, orbit-subtitle, orbit-title, overlay-close, overlay-copy, overlay-feedback, overlay-form, overlay-live-preview, overlay-position, overlay-stage, overlay-status, overlay-url, preview, quote, remove-related, scene, schedule, send-creator-chat, sml-voice-host-dock, step, tag-input, tags, test, ticker-name, toggle, tool

Functions

api, appLive, attachMeter, bindOverlayDrag, bindVideo, cardAudience, cardGroup, cardObs, cardOverlays, cardScene, cardSchedule, cardSetupMore, cardSources, cardThumb, cardTitle, clearSavedSetup, clearSetupIfServerHasScheduledStream, clock, closeChatOverlayEditor, closeMonetization, compact, connMarkup, constraints, consumeFreshSetupRequirement, copyText, creatorChatMarkup, creatorChatTime, dailyBars, defaults, endLive, ensureOverlayFont, esc, field, footer, goLive, grabFrame, groupName, healthRow, healthScore, icon, ingestPanelMarkup, levelRowsMarkup, levelsPayload, loadGroups, loadIngest, loadMonetizationSettings, loadMovers, loadQuote, loadStreamKey, mapCreatorChatMessage, markFreshSetupRequired, marketSession, membershipCategoryMarkup, membershipPayload, membershipPlan, membershipPlansMarkup, membershipValue, middleMarkup, money, moneyEnabled, moneyValue, moreButton, moreOpen, netInfo, normalizeOverlay, obsPanelMarkup, onClick, openChatOverlayEditor, openMonetization, orbitMarkup, overlayCheck, overlayDefaults, overlayField, overlayPlacement, overlayPositionButtons, overlayPreviewMarkup, overlayRgba, overlaySafeText, paintConn, paintIngestPanel, paintMovers, paintObsPanel, paintOverlayEditor, paintQuote, paintStepper, placeVoice, pollCreatorChat, railMarkup, readOverlayForm, readiness, recoverLive, refreshConn, refreshPreviewMarketData, removeShare, render, renderCreatorChat, resetNewStreamSetup, restore, save, saveIngest, saveMonetization, say, scheduleWatchPage, scheduledLiveEndpoint, scheduledStartInput, scheduledStartLabel, sendCreatorChat, sml_gl_intercept, sml_gl_render_page, sml_gl_script, spark, startCapture, startCreatorChat, startPolling, stepAudience, stepGoLive, stepHead, stepLiveDashboard, stepScene, stepSetup, stopCreatorChat, stopMeter, stopStream, sync, syncOrbitSettings, syncRoomMonetization, toggleRecording, tool, trackInfo, watchChatHandle, watchChatRoom, watchChatUrl, watchPageUrl
