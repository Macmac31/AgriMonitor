// StudyGame-style effects: icons, bottom nav, theme reveal, scroll bar, card spotlight.
(function(){
var H=document.documentElement,nav=document.getElementById('nav'),
reduced=matchMedia('(prefers-reduced-motion:reduce)').matches;
var P={'/':'M3 11l9-8 9 8M5 10v10h14V10','/weather':'M7 18a4 4 0 010-8 6 6 0 0111.5 1.5A3.5 3.5 0 0118 18z',
'/crops':'M12 21v-9M12 12C12 7 8 5 4 5c0 5 3 7 8 7zM12 12c0-4 3-7 8-7 0 5-3 7-8 7z','/records':'M6 3h9l4 4v14H6zM9 11h7M9 15h7',
'/alerts':'M6 16V10a6 6 0 0112 0v6l2 2H4zM10 21h4','/reports':'M5 21V11M12 21V4M19 21v-7','/map':'M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15',
'/assistant':'M4 5h16v11H9l-5 4z','more':'M4 7h16M4 12h16M4 17h16'};
function icon(k){return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="'+P[k]+'"/></svg>'}
function icons(){[].forEach.call(nav.children,function(a){var k=a.getAttribute('href').slice(1);if(!a.querySelector('svg')&&P[k])a.insertAdjacentHTML('afterbegin',icon(k))})}

var bn=document.createElement('nav');bn.className='bnav';bn.setAttribute('aria-label','Quick navigation');
bn.innerHTML=[['/','Home'],['/weather','Weather'],['/crops','Crops'],['/records','Records'],['/assistant','AI']].map(function(x){return '<a href="#'+x[0]+'">'+icon(x[0])+x[1]+'</a>'}).join('')+'<button type="button">'+icon('more')+'More</button>';
document.body.appendChild(bn);
bn.querySelector('button').onclick=function(){document.body.classList.toggle('open')};
function mark(){var b='/'+(location.hash.slice(2).split('/')[0]||'');b={'/crop':'/crops','/addcrop':'/crops','/add':'/records'}[b]||b;
[].forEach.call(bn.querySelectorAll('a'),function(a){a.classList.toggle('on',a.getAttribute('href')==='#'+b)})}
addEventListener('hashchange',mark);mark();
new MutationObserver(icons).observe(nav,{childList:true});icons();

var tt=document.createElement('button');tt.className='tt';tt.type='button';
function set(t){H.dataset.theme=t;tt.textContent=t==='dark'?'☀':'☾';tt.setAttribute('aria-label',t==='dark'?'Switch to light mode':'Switch to dark mode')}
var saved;try{saved=localStorage.getItem('agri:theme')}catch(e){}
set(saved||(matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light'));
tt.onclick=function(){var t=H.dataset.theme==='dark'?'light':'dark';try{localStorage.setItem('agri:theme',t)}catch(e){}
if(reduced||!document.startViewTransition)return set(t);
var r=tt.getBoundingClientRect(),x=r.left+r.width/2,y=r.top+r.height/2;
document.startViewTransition(function(){set(t)}).ready.then(function(){
H.animate({clipPath:['circle(0 at '+x+'px '+y+'px)','circle('+Math.hypot(Math.max(x,innerWidth-x),Math.max(y,innerHeight-y))+'px at '+x+'px '+y+'px)']},{duration:650,easing:'ease-in-out',pseudoElement:'::view-transition-new(root)'})})};
document.querySelector('.top').appendChild(tt);

var bar=document.createElement('div');bar.id='sgp';document.body.appendChild(bar);
addEventListener('scroll',function(){var y=scrollY,max=H.scrollHeight-innerHeight;bar.style.transform='scaleX('+(max>0?Math.min(1,y/max):0)+')';document.querySelector('.top').classList.toggle('scrolled',y>20)},{passive:true});
document.addEventListener('pointermove',function(e){var c=e.target.closest&&e.target.closest('.stat');if(!c)return;var r=c.getBoundingClientRect();c.style.setProperty('--x',e.clientX-r.left+'px');c.style.setProperty('--y',e.clientY-r.top+'px')});
})();
