const fs=require('fs'),assert=require('node:assert/strict'),path=require('path'),{chromium}=require('playwright')
const plugin='plugins/sml-video-upload-studio-v381/'
async function measure(browser,base,width){
 const candidate=base===null
 const read=file=>fs.readFileSync(path.join(base||path.join(__dirname,'../..'),file),'utf8')
 const p=await browser.newPage({viewport:{width,height:840},serviceWorkers:'block'})
 const errors=[]
 p.on('pageerror',e=>errors.push(e.message))
 await p.route('**/*',r=>r.fulfill(r.request().isNavigationRequest()?{contentType:'text/html',body:'<body><div id="sml-lw-root"></div></body>'}:{json:{live:false,slots:[],messages:[],tables:[],items:[],catalogue:[],scores:[]}}))
 const setup=async(s,hook)=>{
   await p.evaluate(()=>{window.tasks=[];window.setInterval=(fn,ms)=>tasks.push({fn,ms})})
   await p.addScriptTag({content:s.replace(/\}\)\(\);\s*$/,hook+'\n})();')})
   await p.waitForTimeout(140)
   assert.deepEqual(errors,[])
 }
 await p.goto('https://fixture.invalid/live/?room=demo')
 await setup(read(candidate?'js/live-watch.js':'live-watch.js'),'window.probe={renderQA,askQ,beat,pollChat,S,quote:s=>{qSym=s;return pollQuote()},setApi:x=>api=x};')
 const viewer=await p.evaluate(async()=>{
  const t=window.probe,flush=()=>new Promise(r=>setTimeout(r,1))
  let presence=0,boost=0,threads=0,asks=0,finish
  const calls=tasks.filter(c=>['beat','pollPresence','loadBoost'].includes(c.fn.name)||c.fn.toString().includes('loadBoost.last'))
  t.S.tab=0
  t.setApi(async(url,opt)=>{
   if(url.includes('/presence')){presence++;return {ok:true,j:{count:0}}}
   if(url.includes('/boost')){boost++;return {ok:true,j:{open:false}}}
   if(url.includes('/threads?'))threads++
   if(url.includes('/ask/')){asks++;return new Promise(r=>finish=r)}
   if(url.includes('/quote?'))return {ok:true,j:{current:110,previousClose:100}}
   return {ok:true,j:{questions:[],messages:[]}}
  })
  document.querySelector('#slw-viewers').textContent='9'
  const now=Date.now()
  for(let i=1;i<=60;i++){
   Date.now=()=>now+i*1000
   for(const c of calls)if(i*1000%c.ms===0)c.fn()
   await flush()
  }
  const viewers=document.querySelector('#slw-viewers').textContent
  const input=document.querySelector('#slw-qin');input.value='What changed?';input.focus();input.setSelectionRange(1,4)
  t.renderQA([{text:'another question'}])
  const draft=document.querySelector('#slw-qin')===input&&input.value==='What changed?'&&input.selectionEnd===4
  const current=document.querySelector('#slw-qin');current.value='First';t.askQ();t.askQ()
  current.value='Second';finish({ok:true,j:{ok:true}});await flush()
  const pendingDraft=document.querySelector('#slw-qin').value==='Second'
  await t.quote('SPY');await flush()
  const pct=document.querySelector('#slw-qchg').textContent
  t.S.msgs=[]
  let messages=[{id:11,message:'hello',name:'test'}]
  t.setApi(async url=>{if(url.includes('/threads?'))threads++;return {ok:true,j:{messages,counts:{}}}})
  for(let i=0;i<20;i++){Date.now=()=>now+61000+i*3000;await t.pollChat();await flush()}
  messages=[];await t.pollChat();await flush()
  return {presence,viewers,boost,threads,draft,asks,pendingDraft,pct,removed:t.S.msgs.length===0}
 })
 await p.goto('https://fixture.invalid/go-live/')
 await p.evaluate(()=>{window.smlGoLiveConfig={userId:7,trendingEndpoint:'/trending',chartEndpoint:'/chart',searchEndpoint:'/search'};document.body.innerHTML=['gl-setup','gl-middle','gl-rail','gl-steps','gl-autosave-label'].map(id=>'<div id="'+id+'"></div>').join('')})
 await setup(read(plugin+'golive-script.php').split(/<<<'SML\w+JS'\r?\n/)[1].split(/\r?\nSML\w+JS;/)[0],'window.probe={draft,loadQuote,loadMovers,setApi:x=>api=x,quote:()=>quote};')
 const creator=await p.evaluate(async()=>{
  const t=probe;let charts=0,names=0,valid=true;t.draft.ticker='SPY'
  t.setApi(async path=>{
   if(path==='/trending')return {tickers:['SPY','QQQ','IWM','NVDA'].map(symbol=>({symbol}))}
   if(path.startsWith('/search')){names++;return {results:[{symbol:'SPY',name:'Example'}]}}
   charts++;await new Promise(r=>setTimeout(r,5))
   return {bars:[{close:100},{close:valid?110:null}]}
  })
  for(let i=0;i<4;i++){if(!i)t.loadMovers();t.loadQuote('SPY');await new Promise(r=>setTimeout(r,25))}
  const result={charts,names}
  valid=false;t.loadQuote('SPY');await new Promise(r=>setTimeout(r,25))
  return {...result,delayed:t.quote()?.delayed===true&&t.quote().price===110}
 })
 assert.deepEqual(errors,[]);await p.close()
 return {...viewer,...creator}
}
;(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME_PATH})
 const rows=[]
 try{
 for(const width of [390,1440]){
 if(process.env.BASELINE)rows.push({width,version:'original',...await measure(browser,process.env.BASELINE,width)})
 const result=await measure(browser,null,width)
 rows.push({width,version:'candidate',...result})
 console.log(rows.at(-2),rows.at(-1))
 assert.deepEqual(result,{presence:3,viewers:'0',boost:1,threads:7,draft:true,asks:1,pendingDraft:true,pct:'+10.00% ▲',removed:true,charts:7,names:1,delayed:true})
 }
 if(process.env.BASELINE)fs.writeFileSync(__dirname+'/measurements.json',JSON.stringify(rows,null,2)+'\n')
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1})
