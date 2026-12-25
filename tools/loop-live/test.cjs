const fs=require('fs'),assert=require('node:assert/strict'),{chromium}=require('playwright')
const src=f=>fs.readFileSync(__dirname+'/../../'+f,'utf8')
const php=f=>src('plugins/sml-video-upload-studio-v381/'+f+'.php').split(/<<<'SML\w+JS'\r?\n/)[1].split(/\r?\nSML\w+JS;/)[0]
const games=['tictactoe','connect4','checkers','chess','spades','blackjack']
async function run(b,width){
 const p=await b.newPage({viewport:{width,height:800},serviceWorkers:'block'})
 const errors=[]
 p.on('pageerror',e=>errors.push(e.stack))
 await p.route('**/*',r=>r.fulfill(r.request().isNavigationRequest()?{contentType:'text/html',body:'<body><div id="sml-lw-root"></div></body>'}:{json:{messages:[],slots:[],tables:[],live:false,items:[],scores:[],catalogue:games.map(key=>({key,label:key,seats:2}))}}))
 await p.goto('https://fixture.invalid/live/?room=demo')
 const inject=async(s,hook)=>p.addScriptTag({content:s.replace(/\}\)\(\);\s*$/,hook+'\n})();')})
 await inject(src('js/live-watch.js'),'window.test={mountSlot,teardown,P,seekFraction,seekWindow,QR,quote:s=>{qSym=s;return pollQuote()},G,GP,paintTable,pollFeeds,unblock:()=>{feedRetryAt=0;liveReadBlockedUntil=0},setMount:f=>mountSlot=f,adoptTable,pollTable,leaveTable,resetTableRead,stopMic,startMic,timedFetch,setApi:x=>api=x,setPost:x=>vFormG=x};')
 if(errors.length)throw Error(errors[0])
 assert.equal(await p.locator('.slw-tab').count(),10)
 for(const tab of await p.locator('.slw-tab').all())await tab.evaluate(btn=>btn.click())
 await p.waitForTimeout(200)
 if(errors.length)throw Error(errors[0])
 assert.equal(await p.locator('.slw-gtile').count(),6)
 await p.evaluate(async games=>{
 const t=window.test,ok=(b,msg)=>{if(!b)throw Error(msg)}
 const table={id:22,version:4,game:'blackjack',status:'playing',yourSeat:1,yourTurn:true,players:{1:{name:'Viewer'}},state:{phase:'player',order:[1],dealer:{down:true,cards:['2S']},players:{1:{hands:[{cards:['AS','AD']}]}}}}
 let reads=0,writes=0,reply
 t.setApi(()=>{reads++;return new Promise(r=>reply=r)})
 t.setPost(()=>{writes++;return Promise.resolve({ok:false})})
 t.adoptTable(table)
 ok(document.querySelectorAll('[data-bj]').length===4,'blackjack actions')
 t.pollTable();ok(reads===1,'parallel table reads')
 const wait=()=>new Promise(r=>setTimeout(r,10))
 reply({ok:false,status:429});await wait()
 ok(t.G.tableId===22&&!writes,'429 auto-leave')
 for(const res of [{ok:false,status:503},{ok:true,j:{}},{ok:true,j:{unchanged:true,version:4}}]){
 t.resetTableRead();let run=t.pollTable();reply(res);await run;ok(t.G.tableId===22&&!writes,'auto-leave')}
 window.confirm=()=>false;await t.leaveTable();ok(!writes,'cancel')
 window.confirm=()=>true;await t.leaveTable();ok(writes===1&&t.G.tableId===22,'failed leave')
 let run=t.pollTable();t.resetTableRead();t.G.tableId=33;reply({ok:true,j:{...table,version:7}});await run
 ok(t.G.version===4,'late table mutation')
 t.G.tableId=22;clearInterval(t.G.pollT)
 for(const [game,selector,count] of [['chess','#slw-chess button',64],['connect4','#slw-c4 button',42],['checkers','#slw-ck button',64],['spades','#slw-sp .slw-sp',1],['tictactoe','[data-scell]',9]]){
  const state=game==='spades'?{phase:'bidding',hand:1,counts:{},bids:{},won:{},scores:{}}:{board:Array(game==='tictactoe'?9:64).fill(game==='chess'?'':0)}
  const sample={...table,game,state,winner:0}
  t.paintTable(sample)
  ok(document.querySelectorAll(selector).length===count,game+' '+document.querySelectorAll(selector).length)
  if(game==='tictactoe'){
   const first=document.querySelector(selector)
   ok(!first.textContent&&document.querySelector('#slw-tstat').textContent.includes('Your move'),'empty board')
   let actions=[]
   t.setPost((path,data)=>{actions.push(data);return Promise.resolve({ok:true})})
   first.click();first.click();await wait()
   ok(actions.length===1&&actions[0].version===4&&actions[0]['move[cell]']===0,'one move')
   t.paintTable({...sample,state:{board:[1,2,0,0,0,0,0,0,0]}})
   ok(document.querySelector('#slw-ttt').textContent==='✕◯','both seats')
   t.paintTable({...sample,status:'finished',yourTurn:false})
   ok(document.querySelector('#slw-tstat').textContent.includes('Draw'),'draw')
  }
 }
 const saved={...t.P}
 const video={duration:Infinity,currentTime:0,seekable:{length:2,start:i=>i?3600:30,end:i=>i?3720:60}}
 Object.assign(t.P,{mode:'slot',video,hls:{liveSyncPosition:3717}})
 t.seekFraction(.5);ok(video.currentTime===3660,'live window midpoint')
 const key=k=>document.querySelector('.slw-prog').dispatchEvent(new KeyboardEvent('keydown',{key:k}))
 key('ArrowLeft');ok(video.currentTime===3655,'keyboard rewind')
 key('Home');ok(video.currentTime===3600,'home')
 key('End');ok(video.currentTime===3717,'live sync')
 video.duration=600;video.seekable.length=0
 t.seekFraction(.5);ok(video.currentTime===300,'replay midpoint')
 Object.assign(t.P,saved)
 HTMLMediaElement.prototype.canPlayType=()=>""
 let recoveries=0,destroyed=0
 window.Hls=class {
 static Events={ERROR:'error'}
 static ErrorTypes={MEDIA_ERROR:'media',NETWORK_ERROR:'network'}
 static isSupported(){return true}
 on(event,fn){this.error=fn}
 recoverMediaError(){recoveries++}
 loadSource(){}
 attachMedia(){}
 destroy(){destroyed++}
 }
 t.mountSlot('https://fixture.invalid/video.m3u8')
 const firstHls=t.P.hls
 firstHls.error(null,{fatal:true,type:'media'})
 t.mountSlot('https://fixture.invalid/second.m3u8')
 firstHls.error(null,{fatal:true,type:'media'})
 ok(recoveries===1&&destroyed===1,'old HLS error')
 const active=t.P.hls
 for(let i=0;i<3;i++)active.error(null,{fatal:true,type:'media'})
 ok(recoveries===3&&destroyed===2&&t.P.mode==='none','bounded HLS')
 const network=window.fetch;let mounted=[],feedCount=0
 t.setMount(url=>mounted.push(url))
 for (const [body,status] of [[{live:false,slots:[{live:false},{live:true,playback:'secondary'}]},200],[{live:true,slots:[]},200],[{},503],[{},200]]){
  window.fetch=async()=>{feedCount++;return new Response(JSON.stringify(body),{status})}
  t.unblock();await Promise.all([t.pollFeeds(),t.pollFeeds()])
 }
 ok(feedCount===4&&mounted.join()==='secondary','feed count '+feedCount+' mount '+mounted)
 window.fetch=network
 let requests={}
 t.setApi(path=>new Promise(resolve=>{requests[path.split('=')[1]]=resolve}))
 const spy=t.quote('SPY'),qqq=t.quote('QQQ')
 ok(t.quote('QQQ')===qqq,'duplicate quote')
 requests.QQQ({ok:true,j:{current:400}});await qqq
 requests.SPY({ok:true,j:{current:500}});await spy
 ok(t.QR.SPY.current===500&&t.QR.QQQ.current===400,'cross ticker')
 let stopped=0,deliver
 Object.defineProperty(navigator,'mediaDevices',{configurable:true,value:{getUserMedia:()=>new Promise(r=>deliver=r)}})
 t.startMic();t.stopMic();deliver({getTracks:()=>[{stop:()=>stopped++}]});await wait();ok(stopped===1,'late mic')
 const old=window.fetch;window.fetch=(u,o)=>new Promise((_,fail)=>o.signal.onabort=()=>fail(Error('aborted')))
 await t.timedFetch('/slow',{},10).then(()=>ok(false,'unbounded'),e=>ok(e.message==='aborted','timeout'));window.fetch=old
 },games)
 await p.goto('https://fixture.invalid/go-live/')
 await p.evaluate(()=>{window.smlGoLiveConfig={userId:7};document.body.innerHTML=['gl-setup','gl-middle','gl-rail','gl-steps','gl-autosave-label'].map(id=>'<div id="'+id+'"></div>').join('')})
 await inject(php('golive-script'),'window.test={readiness,render,saveIngest,LAST,toggleRecording,stream:x=>stream=x,startCapture,stopStream,draft,creatorChat,sendCreatorChat,pollCreatorChat,setApi:x=>{api=x;watchChatUrl=()=>"/test"}};')
 await p.waitForTimeout(120)
 if(errors.length)throw Error(errors[0])
 console.log(width,'creator buttons',await p.locator('button').count())
 const controls=await p.evaluate(async()=>{
 const t=window.test;let deliver,stopped=0
 const initial={...t.draft}
 Object.assign(t.draft,{step:0,audience:'public',schedule:'now',title:'SPY',description:'',thumbUrl:''})
 t.render()
 if(!document.querySelector('textarea[data-field="description"]'))throw Error('hidden description')
 const missing=()=>t.readiness().filter(x=>['title','description','thumb'].includes(x.key)&&!x.ok).length
 if(missing()!==3)throw Error('public details gate missing')
 Object.assign(t.draft,{title:'Tracking SPY options into the closing auction',description:'We review the intraday levels and options volume. '.repeat(4),thumbUrl:'https://example.org/thumb.jpg'})
 if(missing())throw Error('valid stream blocked')
 t.draft.schedule='later'
 if(missing())throw Error('scheduled stream metadata rejected')
 Object.assign(t.draft,initial)
 Object.defineProperty(navigator,'mediaDevices',{configurable:true,value:{getUserMedia:()=>new Promise(r=>deliver=r)}})
 const inventory=new Set()
 for(let step=0;step<=t.LAST;step++){
  t.draft.step=step;t.render()
  document.querySelectorAll('button').forEach(el=>inventory.add(el.outerHTML.split('>')[0].replace(/class="[^"]*"/,'').replace(/style="[^"]*"/,'')))
 }
 t.draft.step=0;t.render()
 t.draft.scene='camera'
 const req=t.startCapture();t.stopStream();deliver({getTracks:()=>[{stop:()=>stopped++}]});await req
 if(stopped!==1)throw Error('late camera')
 const input=document.createElement('input');input.dataset.creatorChatInput='';document.body.prepend(input)
 let posts=0,done,reply
 t.creatorChat.busy=false;t.creatorChat.retryAt=0
 t.setApi((u,o)=>new Promise(r=>{if(o&&o.method==='POST'){posts++;done=r}else reply=r}))
 const pending=t.pollCreatorChat();input.value='first';t.sendCreatorChat();t.sendCreatorChat()
 if(posts!==1)throw Error('send count '+posts)
 input.value='second';done({});await Promise.resolve();reply({messages:[]});await pending
 if(input.value!=='second'||t.creatorChat.sending)throw Error('lost draft')
 t.setApi(()=>Promise.reject(Error('offline')))
 if(await t.saveIngest({})!==false)throw Error('false saved')
 t.setApi(()=>Promise.resolve({ok:true,settings:{}}))
 if(await t.saveIngest({})!==true)throw Error('real saved')
 let saved='',stops=0
 window.MediaRecorder=class {
 static isTypeSupported(type){return type==='video/mp4'}
 constructor(stream,opts){this.mimeType=opts.mimeType}
 start(){this.state='recording'}
 stop(){stops++;this.state='inactive';this.ondataavailable({data:new Blob(['video'])});setTimeout(()=>this.onstop(),1)}
 }
 HTMLAnchorElement.prototype.click=function(){saved=this.download}
 t.stream(new MediaStream())
 t.toggleRecording();t.toggleRecording();t.toggleRecording()
 await new Promise(r=>setTimeout(r,30))
 if(stops!==1||!saved.endsWith('.mp4'))throw Error('mp4 stop '+stops+' '+saved)
 t.stopStream()
 return inventory.size
 })
 if(errors.length)throw Error(errors[0])
 await p.goto('https://fixture.invalid/panel/')
 await p.evaluate(()=>{window.requestIdleCallback=fn=>window.warm=fn;window.smlGameCfg={base:'/games',context:'video',contextId:22,nonce:'fixture'};document.body.innerHTML='<div id="sml-game-panel" data-open="0"><button data-gp="toggle"></button><span data-gp="count"></span><div data-gp="body"></div></div>'})
 await inject(php('game-panel'),'window.panel={tick,toggle,stop};')
 await p.evaluate(async()=>{
  let reads=0;window.fetch=async()=>{reads++;return new Response(JSON.stringify({tables:[],catalogue:[],scores:{}}))}
  window.panel.toggle();window.panel.tick();await new Promise(r=>setTimeout(r,30))
  window.warm();window.panel.toggle();window.panel.tick();window.panel.stop()
  if(reads!==1)throw Error('panel reads '+reads)
 })
 if(errors.length)throw Error(errors[0])
 console.log('distinct creator button markup',controls);await p.close()
 console.log(width,'PASS')
}
;(async()=>{const b=await chromium.launch({executablePath:process.env.CHROME_PATH});try{for(const w of [390,1440])await run(b,w)}finally{await b.close()}})().catch(e=>{console.error(e);process.exitCode=1})
