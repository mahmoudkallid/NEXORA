// NEXORA Owner: interactive adaptation of the original Neon Lamp Login Form.
// Uses the user's original SVG markup/CSS, sound synthesizer and color schemes.
// Vanilla browser APIs replace GSAP/Draggable to avoid external CDN dependency.
document.addEventListener('DOMContentLoaded', () => {
 'use strict';
 const body=document.body;
 const bead=document.getElementById('cordBead');
 const cord=document.getElementById('elasticCord');
 const shade=document.getElementById('shadeAssembly');
 const svg=document.querySelector('.lamp-svg');
 const card=document.getElementById('loginCard');
 const soundButton=document.getElementById('soundToggle');
 const onIcon=soundButton.querySelector('.sound-on');
 const offIcon=soundButton.querySelector('.sound-off');
 const form=document.getElementById('login');
 const eye=document.getElementById('eyeToggle');
 const pin=document.getElementById('ownerPin');
 const error=document.getElementById('loginError');
 const reduced=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 let lampOn=false,soundEnabled=true,isDragging=false,startPointer=null;
 let x=245,y=300,animToken=0,audioCtx=null;
 const REST_X=245,REST_Y=300,ANCHOR_Y=212,MAX_Y=420;
 const themes={
  amber:{fill:'255, 205, 120',glow:'255, 185, 80'},
  cyan:{fill:'140, 245, 255',glow:'0, 240, 255'},
  rose:{fill:'255, 160, 200',glow:'255, 51, 133'},
  mint:{fill:'160, 255, 200',glow:'0, 230, 118'},
  moonlight:{fill:'220, 235, 255',glow:'200, 220, 255'}
 };
 let theme='amber';

 function initAudio(){
  if(!soundEnabled)return;
  const Audio=window.AudioContext||window.webkitAudioContext;
  if(!Audio)return;
  if(!audioCtx)audioCtx=new Audio();
  if(audioCtx.state==='suspended')audioCtx.resume().catch(()=>{});
 }
 function tone(type,freq,endFreq,volume,length,offset=0){
  if(!soundEnabled)return;
  try{
   initAudio();if(!audioCtx)return;
   const now=audioCtx.currentTime+offset;
   const osc=audioCtx.createOscillator(),gain=audioCtx.createGain();
   osc.type=type;osc.frequency.setValueAtTime(freq,now);
   osc.frequency.exponentialRampToValueAtTime(endFreq,now+length);
   gain.gain.setValueAtTime(Math.max(0.001,volume),now);
   gain.gain.exponentialRampToValueAtTime(.001,now+length);
   osc.connect(gain);gain.connect(audioCtx.destination);
   osc.start(now);osc.stop(now+length+.001);
  }catch(e){console.warn('Neon lamp audio unavailable:',e);}
 }
 function pluck(pullDist,turnedOn){
  tone('triangle',480+Math.min(260,pullDist*3),140,.4,.14);
  if(pullDist>=32){
   tone('sine',turnedOn?1800:1500,320,.35,.05,.02);
   if(turnedOn)tone('sine',120,120,.06,.3,.05);
  }
 }
 soundButton.addEventListener('click',()=>{
  soundEnabled=!soundEnabled;
  onIcon.classList.toggle('hidden',!soundEnabled);
  offIcon.classList.toggle('hidden',soundEnabled);
  soundButton.setAttribute('aria-pressed',String(soundEnabled));
  if(soundEnabled)initAudio();
 });
 document.querySelectorAll('.color-dot-btn').forEach(btn=>btn.addEventListener('click',()=>{
  const c=btn.dataset.color;
  if(c===theme)return;
  document.querySelectorAll('.color-dot-btn').forEach(b=>b.classList.toggle('active',b===btn));
  theme=c;body.dataset.color=c;
  tone('sine',880,1320,.12,.06);
  if(lampOn&&!reduced){
   const beam=document.querySelector('.svg-light-beam');
   [beam,document.querySelector('.ambient-glow')].forEach(el=>el.animate([{opacity:.65},{opacity:1}],{duration:450,easing:'ease-out'}));
  }
 }));
 function renderCord(bx,by,offset=0){
  x=bx;y=by;
  bead.setAttribute('transform',`translate(${bx} ${by})`);
  const mx=(245+bx)/2+offset,my=(ANCHOR_Y+by)/2;
  cord.setAttribute('d',`M 245 ${ANCHOR_Y} Q ${mx} ${my} ${bx} ${by}`);
  const ratio=Math.max(1,(by-ANCHOR_Y)/(REST_Y-ANCHOR_Y));
  cord.setAttribute('stroke-width',String(Math.max(1.6,2.6/Math.sqrt(ratio))));
 }
 function light(on){
  lampOn=on;body.dataset.on=String(on);
  document.getElementById('cordBead').setAttribute('aria-pressed',String(on));
  if(on&&!reduced){
   card.animate([{opacity:0,transform:'translateY(24px) scale(.96)'},{opacity:1,transform:'translateY(0) scale(1)'}],{duration:500,easing:'cubic-bezier(.2,.7,.2,1)'});
   card.querySelectorAll('.card-header,.form-group,.owner-hint,.submit-btn,.owner-home').forEach((el,i)=>{
    el.animate([{opacity:0,transform:'translateY(14px)'},{opacity:1,transform:'translateY(0)'}],{duration:450,delay:60+i*40,easing:'ease-out',fill:'backwards'});
   });
  }
 }
 function rebound(fromX,fromY){
  const token=++animToken;
  if(reduced){renderCord(REST_X,REST_Y);shade.style.transform='';return;}
  const start=performance.now();
  const dur=1100;
  const render=(time)=>{
   if(token!==animToken)return;
   const t=Math.min(1,(time-start)/dur);
   const decay=Math.exp(-6*t);
   const wave=Math.cos(17*t);
   const bx=REST_X+(fromX-REST_X)*decay*wave;
   const by=REST_Y+(fromY-REST_Y)*decay*wave;
   renderCord(bx,by,((fromX-REST_X)*.4+(fromY-REST_Y)*.3)*decay*Math.sin(30*t));
   shade.style.transform=`rotate(${(1-t)*1.8*Math.sin(11*t)}deg)`;
   shade.style.transformOrigin='215px 175px';
   if(t<1)requestAnimationFrame(render);
   else{renderCord(REST_X,REST_Y);shade.style.transform='';}
  };
  requestAnimationFrame(render);
 }
 function release(rx,ry){
  const d=Math.max(0,ry-REST_Y);
  if(d>=32)light(!lampOn);
  pluck(d,lampOn);
  rebound(rx,ry);
 }
 function toSvgCoords(ev){
  const m=svg.getScreenCTM();
  if(!m)return{x:REST_X,y:REST_Y};
  const p=new DOMPoint(ev.clientX,ev.clientY).matrixTransform(m.inverse());
  return{x:p.x,y:p.y};
 }
 bead.setAttribute('role','button');bead.setAttribute('tabindex','0');
 bead.setAttribute('aria-label','اسحب الحبل أو اضغط Enter لتشغيل وإطفاء المصباح');
 bead.setAttribute('aria-pressed','false');
 bead.addEventListener('pointerdown',e=>{
  if(e.button!==0)return;
  ++animToken;isDragging=true;startPointer={x:e.clientX,y:e.clientY};
  initAudio();bead.setPointerCapture(e.pointerId);e.preventDefault();
 });
 bead.addEventListener('pointermove',e=>{
  if(!isDragging)return;
  const p=toSvgCoords(e);
  const nx=Math.max(REST_X-45,Math.min(REST_X+45,p.x));
  const ny=Math.max(REST_Y,Math.min(MAX_Y,p.y));
  renderCord(nx,ny);
  shade.style.transform=`rotate(${(ny-REST_Y)/120*1.8}deg)`;
  shade.style.transformOrigin='215px 175px';
 });
 bead.addEventListener('pointerup',e=>{
  if(!isDragging)return;
  isDragging=false;
  const tapped=Math.hypot(e.clientX-startPointer.x,e.clientY-startPointer.y)<8;
  if(tapped){renderCord(REST_X,REST_Y+50);release(REST_X,REST_Y+50);}
  else release(x,y);
 });
 bead.addEventListener('pointercancel',()=>{isDragging=false;rebound(x,y);});
 bead.addEventListener('keydown',e=>{
  if(e.key==='Enter'||e.key===' '){e.preventDefault();initAudio();renderCord(REST_X,REST_Y+50);release(REST_X,REST_Y+50);}
 });
 renderCord(REST_X,REST_Y);

 // Original template's luminous floating room dust, retained across five themes.
 const canvas=document.getElementById('dustCanvas'),ctx=canvas.getContext('2d');
 let W=1,H=1;
 function resize(){W=canvas.width=window.innerWidth;H=canvas.height=window.innerHeight;}
 window.addEventListener('resize',resize);resize();
 const particles=Array.from({length:reduced?12:60},()=>({
  x:Math.random()*W,y:Math.random()*H,r:Math.random()*2+.6,
  vx:(Math.random()-.4)*.35,vy:-Math.random()*.4-.15,
  a:Math.random()*.6+.2,speed:Math.random()*.03+.01,p:Math.random()*Math.PI
 }));
 function draw(){
  ctx.clearRect(0,0,W,H);
  for(const p of particles){
   if(!reduced){p.x+=p.vx;p.y+=p.vy;p.p+=p.speed;}
   if(p.y<0)p.y=H;if(p.x<0)p.x=W;if(p.x>W)p.x=0;
   const alpha=(Math.sin(p.p)*.3+.7)*p.a*(lampOn?1:.08);
   ctx.beginPath();ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
   ctx.fillStyle=`rgba(${themes[theme].fill}, ${alpha})`;
   ctx.fill();
  }
  if(!reduced)requestAnimationFrame(draw);
 }
 draw();

 eye.addEventListener('click',()=>{
  const show=pin.type==='password';pin.type=show?'text':'password';
  eye.textContent=show?'إخفاء':'إظهار';eye.setAttribute('aria-pressed',String(show));
 });
 const formStage=document.querySelector('.form-stage');
 formStage.addEventListener('pointermove',e=>{
  if(!lampOn||reduced||e.pointerType==='touch')return;
  const rect=formStage.getBoundingClientRect();
  const dx=(e.clientX-rect.left-rect.width/2)/rect.width;
  const dy=(e.clientY-rect.top-rect.height/2)/rect.height;
  card.style.transform=`perspective(900px) rotateX(${-dy*9}deg) rotateY(${dx*9}deg)`;
 });
 formStage.addEventListener('pointerleave',()=>{card.style.transform='';});

 form.addEventListener('submit',e=>{
  e.preventDefault();error.textContent='';
  if(!lampOn){light(true);return;}
  if(!form.reportValidity())return;
  window.dispatchEvent(new Event('nexora:owner-submit'));
 });
 if(window.NexoraOwnerState && window.NexoraOwnerState.mode!=='login')light(true);
});
