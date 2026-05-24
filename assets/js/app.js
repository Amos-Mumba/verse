/* ─── Verse · app.js v4 ─────────────────────────────────────────────────── */
'use strict';
const $ = (s,p=document) => p.querySelector(s);
const $$ = (s,p=document) => [...p.querySelectorAll(s)];
const FALLBACK_IMG    = (window.VERSE?.fallbackImg    || '/assets/img/default-image.svg');
const FALLBACK_AVATAR = (window.VERSE?.fallbackAvatar || '/assets/img/avatar.svg');

/* ─── Toast ──────────────────────────────────────────────────────────────── */
function toast(msg,type='default'){
  const el=$('#toast'); if(!el) return;
  el.textContent=msg;
  el.className='toast show'+(type==='error'?' error-toast':'');
  clearTimeout(el._t); el._t=setTimeout(()=>el.classList.remove('show'),2800);
}

/* ─── Theme ──────────────────────────────────────────────────────────────── */
if(localStorage.theme) document.documentElement.dataset.theme=localStorage.theme;
document.addEventListener('click',e=>{
  if(e.target.closest('[data-theme-toggle]')){
    const t=document.documentElement.dataset.theme==='dark'?'':'dark';
    document.documentElement.dataset.theme=t; localStorage.theme=t;
  }
});

function renderPasswordToggle(btn, visible=false){
  btn.innerHTML = visible
    ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M14.12 14.12A3 3 0 0 1 9.88 9.88"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
    : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
}
$$('[data-password-toggle]').forEach(btn=>renderPasswordToggle(btn));
document.addEventListener('click',e=>{
  const btn=e.target.closest('[data-password-toggle]');
  if(!btn) return;
  const input=btn.closest('.password-wrap')?.querySelector('input');
  if(!input) return;
  const visible=input.type==='password';
  input.type=visible?'text':'password';
  btn.setAttribute('aria-label', visible?'Hide password':'Show password');
  renderPasswordToggle(btn,visible);
});

/* ─── Mobile sidebar ─────────────────────────────────────────────────────── */
document.addEventListener('click',e=>{
  if(e.target.closest('.mobile-menu-btn')){$('#sidebar')?.classList.toggle('open');$('#sidebarOverlay')?.classList.toggle('open');}
  if(e.target.matches('#sidebarOverlay')){$('#sidebar')?.classList.remove('open');$('#sidebarOverlay')?.classList.remove('open');}
});

/* ─── Global image fallback ──────────────────────────────────────────────── */
document.addEventListener('error',e=>{
  if(e.target.tagName!=='IMG') return;
  e.target.onerror=null;
  const isAvatar=e.target.classList.contains('profile-avatar')||e.target.classList.contains('author-avatar-sm')||e.target.style.borderRadius==='50%'||e.target.closest('.mini-user');
  const fb = isAvatar ? FALLBACK_AVATAR : FALLBACK_IMG;
  if(e.target.src!==fb) e.target.src=fb;
},true);

/* ─── Background image loader (data-bg-src) ─────────────────────────────── */
function loadBgSrc(el){
  if(el._bgLoading||!el.dataset.bgSrc) return; el._bgLoading=true;
  const src=el.dataset.bgSrc;
  const img=new Image();
  img.onload=()=>{el.style.backgroundImage=`url('${src}')`;el.style.backgroundSize='cover';el.style.backgroundPosition='center';el.removeAttribute('data-bg-src');};
  img.onerror=()=>{el.removeAttribute('data-bg-src');el._bgLoading=false;};
  img.src=src;
}
function applyBgImageFallback(root=document){$$('[data-bg-src]',root).forEach(loadBgSrc);}
applyBgImageFallback();
if(window.MutationObserver){
  new MutationObserver(ms=>ms.forEach(m=>m.addedNodes.forEach(n=>{
    if(n.nodeType!==1) return;
    if(n.dataset?.bgSrc) loadBgSrc(n);
    n.querySelectorAll?.('[data-bg-src]').forEach(loadBgSrc);
  }))).observe(document.body,{childList:true,subtree:true});
}

/* ─── Terms modal ────────────────────────────────────────────────────────── */
$('#acceptTermsBtn')?.addEventListener('click',async()=>{
  const btn=$('#acceptTermsBtn'); btn.disabled=true; btn.textContent='Saving…';
  await api('api/accept-terms',{}); $('#termsModal')?.classList.remove('open');
});

/* ─── Modal ──────────────────────────────────────────────────────────────── */
function openModal(html){
  const c=$('#modalContent'); if(!c) return;
  c.innerHTML=html; $('#modal')?.classList.add('open'); document.body.style.overflow='hidden';
}
function closeModal(){
  $('#modal')?.classList.remove('open'); document.body.style.overflow=''; stopSlowRead();
}
document.addEventListener('keydown',e=>{if(e.key==='Escape') closeModal();});
document.addEventListener('click',e=>{if(e.target.matches('#modal')||e.target.closest('[data-close-modal]')) closeModal();});

/* ─── API ────────────────────────────────────────────────────────────────── */
async function api(ep,data={}){
  const fd=new FormData(); fd.append('csrf',VERSE.csrf);
  Object.entries(data).forEach(([k,v])=>fd.append(k,v));
  const r=await fetch(VERSE.base+ep,{method:'POST',body:fd}); return r.json();
}

/* ─── Actions ────────────────────────────────────────────────────────────── */
async function handleLike(btn){
  const pid=btn.dataset.like; btn.disabled=true;
  try{
    const j=await api('api/like',{poem_id:pid});
    const span=btn.querySelector('.like-count'); if(span) span.textContent=j.count;
    btn.classList.toggle('liked',j.liked);
    const icon=btn.querySelector('.like-icon');
    if(icon) icon.innerHTML=j.liked?svgHeartFilled():svgHeartEmpty();
    toast(j.liked?'Loved ♡':'Removed');
  }catch{toast('Something went wrong','error');}
  btn.disabled=false;
}
async function handleBookmark(btn){
  const pid=btn.dataset.bookmark; btn.disabled=true;
  try{
    const j=await api('api/bookmark',{poem_id:pid});
    btn.classList.toggle('bookmarked',j.saved);
    const icon=btn.querySelector('.bm-icon');
    if(icon) icon.innerHTML=j.saved?svgBmFilled():svgBmEmpty();
    toast(j.saved?'Saved to bookmarks':'Removed from bookmarks');
  }catch{toast('Something went wrong','error');}
  btn.disabled=false;
}
async function handleReveal(btn){
  const pid=btn.dataset.reveal; btn.disabled=true;
  try{
    const j=await api('api/reveal-author',{poem_id:pid});
    const wrap=$('#blind'); if(!wrap) return;
    const av=j.avatar_url?`<img class="author-avatar-sm" src="${esc(j.avatar_url)}" alt="" onerror="this.onerror=null;this.src='${FALLBACK_AVATAR}'">`: '';
    const readsStr = j.reads != null ? ` · <span style="color:var(--muted);font-size:13px">${j.reads} reads</span>` : '';
    wrap.innerHTML=`<span class="author-revealed">${av}by <a href="${esc(j.profile_url)}">${esc(j.author_name)}</a>${readsStr}</span>`;
    // Read is tracked server-side inside api/reveal-author
  }catch{toast('Could not reveal author','error'); btn.disabled=false;}
}
async function handleFollow(btn){
  const tid=btn.dataset.follow; btn.disabled=true;
  try{
    const j=await api('api/follow',{target_id:tid});
    if(j.error){toast(j.error,'error'); btn.disabled=false; return;}
    $$(`[data-follow="${tid}"]`).forEach(b=>{
      b.classList.toggle('following',j.following);
      b.textContent=j.following?'Following':'Follow';
    });
    $$(`[data-follower-count-for="${tid}"]`).forEach(el=>{
      const target=el.querySelector('a')||el;
      const suffix=el.tagName==='SMALL'?' followers':'';
      target.textContent=(j.follower_count ?? target.textContent)+suffix;
    });
    if(j.following_count!=null && VERSE.userId){
      $$(`[data-following-count-for="${VERSE.userId}"]`).forEach(el=>{
        const target=el.querySelector('a')||el;
        target.textContent=j.following_count;
      });
    }
    toast(j.following?'Following':'Unfollowed');
  }catch{toast('Something went wrong','error');}
  btn.disabled=false;
}
function handleShare(btn){
  const link=location.origin+(btn.dataset.share||'');
  if(navigator.clipboard) navigator.clipboard.writeText(link).then(()=>toast('Link copied'));
  else{const t=document.createElement('textarea');t.value=link;document.body.appendChild(t);t.select();document.execCommand('copy');document.body.removeChild(t);toast('Link copied');}
}

/* ─── Publish draft ──────────────────────────────────────────────────────── */
document.addEventListener('click',async e=>{
  const pb=e.target.closest('[data-publish-draft]');
  if(pb){
    e.preventDefault(); pb.disabled=true; pb.textContent='Publishing…';
    const j=await api('api/draft/publish',{poem_id:pb.dataset.publishDraft});
    if(j.success) location.href=j.url; else{toast(j.message||'Error','error'); pb.disabled=false; pb.textContent='Publish';}
  }
});

/* ─── Comment reply system ───────────────────────────────────────────────── */
const commentForm = $('#commentForm');
const commentParentId = $('#commentParentId');
const replyBanner = $('#replyBanner');
const replyToName = $('#replyToName');
const cancelReply = $('#cancelReply');
const commentBody = $('#commentBody');

document.addEventListener('click',e=>{
  const rb=e.target.closest('[data-reply-to]');
  if(rb){
    e.preventDefault();
    const parentId=rb.dataset.replyTo;
    const userName=rb.dataset.replyUser;
    if(commentParentId) commentParentId.value=parentId;
    if(replyToName) replyToName.textContent=userName;
    if(replyBanner) replyBanner.style.display='block';
    commentBody?.focus();
  }
});
cancelReply?.addEventListener('click',()=>{
  if(commentParentId) commentParentId.value='';
  if(replyBanner) replyBanner.style.display='none';
});

// Live character counter for comment textarea
commentBody?.addEventListener('input',()=>{
  const cnt=$('#commentCharCount');
  if(cnt) cnt.textContent=commentBody.value.length;
});

/* ─── Modals ─────────────────────────────────────────────────────────────── */
function openLineModal(pid){
  openModal(`
    <h2>Add your line</h2>
    <p class="modal-sub">Write one final line. The poet will review it before it becomes permanent.</p>
    <form id="lineForm">
      <input type="hidden" name="poem_id" value="${esc(pid)}">
      <div class="field">
        <label class="field-label">Your fused line</label>
        <textarea name="line" maxlength="600" required placeholder="Write your line here…&#10;You may use line breaks." rows="5"></textarea>
        <div style="display:flex;justify-content:space-between;margin-top:6px">
          <span style="font-size:12px;color:var(--muted)"><span id="lineCharCount">0</span>/600</span>
        </div>
      </div>
      <div class="write-actions">
        <button type="button" class="btn ghost" data-close-modal>Cancel</button>
        <button type="submit" class="btn dark">Submit Line</button>
      </div>
    </form>`);
  const ta=$('textarea[name="line"]',$('#modal'));
  if(ta) ta.addEventListener('input',()=>{$('#lineCharCount').textContent=ta.value.length;});
}
function openEditCollabModal(cid,line){
  openModal(`
    <h2>Edit fused line</h2>
    <p class="modal-sub">Editing an approved line returns it to pending for re-approval.</p>
    <form id="editCollabForm">
      <input type="hidden" name="collab_id" value="${esc(cid)}">
      <div class="field"><textarea name="line" maxlength="600" required rows="5">${esc(line)}</textarea></div>
      <div class="write-actions">
        <button type="button" class="btn ghost" data-close-modal>Cancel</button>
        <button type="submit" class="btn dark">Save Changes</button>
      </div>
    </form>`);
}
function openReportModal(pid){
  openModal(`
    <h2>Report this poem</h2>
    <form id="reportForm">
      <input type="hidden" name="poem_id" value="${esc(pid)}">
      <div class="field"><label class="field-label">Reason</label>
        <select name="reason"><option>Inappropriate content</option><option>Hate speech</option><option>Spam</option><option>Copyright violation</option><option>Other</option></select>
      </div>
      <div class="write-actions">
        <button type="button" class="btn ghost" data-close-modal>Cancel</button>
        <button type="submit" class="btn dark">Submit Report</button>
      </div>
    </form>`);
}
function openCommentReportModal(cid){
  openModal(`
    <h2>Flag comment</h2>
    <p class="modal-sub">The Verse team will review this comment. The poet cannot remove it directly unless they wrote it.</p>
    <form id="commentReportForm">
      <input type="hidden" name="comment_id" value="${esc(cid)}">
      <div class="field"><label class="field-label">Reason</label>
        <select name="reason"><option>Harassment or abuse</option><option>Hate speech</option><option>Spam</option><option>Plagiarism or copyright issue</option><option>Other</option></select>
      </div>
      <div class="write-actions">
        <button type="button" class="btn ghost" data-close-modal>Cancel</button>
        <button type="submit" class="btn dark">Flag Comment</button>
      </div>
    </form>`);
}

/* ─── Form submissions ───────────────────────────────────────────────────── */
document.addEventListener('submit',async e=>{
  if(e.target.id==='lineForm'){
    e.preventDefault(); const btn=e.target.querySelector('[type=submit]');
    btn.disabled=true; btn.textContent='Submitting…';
    const j=await api('api/contribute',{poem_id:$('[name=poem_id]',e.target).value,line:$('[name=line]',e.target).value});
    toast(j.message,j.success?'default':'error');
    if(j.success) setTimeout(()=>{closeModal();location.reload();},1200);
    else{btn.disabled=false; btn.textContent='Submit Line';}
  }
  if(e.target.id==='editCollabForm'){
    e.preventDefault();
    const j=await api('api/collab/update',{collab_id:$('[name=collab_id]',e.target).value,line:$('[name=line]',e.target).value});
    toast(j.message,j.success?'default':'error');
    if(j.success){closeModal();setTimeout(()=>location.reload(),800);}
  }
  if(e.target.id==='reportForm'){
    e.preventDefault();
    const j=await api('api/report',{poem_id:$('[name=poem_id]',e.target).value,reason:$('[name=reason]',e.target).value});
    toast(j.message); closeModal();
  }
  if(e.target.id==='commentReportForm'){
    e.preventDefault();
    const j=await api('api/report',{comment_id:$('[name=comment_id]',e.target).value,reason:$('[name=reason]',e.target).value});
    toast(j.message,j.success?'default':'error'); closeModal();
  }
  if(e.target.id==='commentForm'){
    e.preventDefault();
    const ta=$('[name=body]',e.target),pid=$('[name=poem_id]',e.target).value;
    const parentId=($('[name=parent_id]',e.target)?.value||'');
    const btn=e.target.querySelector('[type=submit]');
    if(!ta.value.trim()) return; btn.disabled=true;
    const j=await api('api/comment',{poem_id:pid,body:ta.value,parent_id:parentId});
    if(j.success){
      appendComment(j.comment); ta.value='';
      if(commentParentId) commentParentId.value='';
      if(replyBanner) replyBanner.style.display='none';
      // Use accurate server count
      if(j.count!=null){const c1=$('#commentCount');if(c1)c1.textContent=j.count;const c2=$('#commentCount2');if(c2)c2.textContent=j.count;}
      const cc=$('#commentCharCount'); if(cc) cc.textContent='0';
    } else toast(j.message,'error');
    btn.disabled=false;
  }
});
function appendComment(c){
  const list=$('#commentsList'); if(!list) return;
  const div=document.createElement('div');
  div.className='comment-item'+(c.parent_id?' comment-reply':'');
  div.dataset.commentId=c.id;
  div.innerHTML=`<img src="${esc(c.avatar_url)}" alt="" onerror="this.onerror=null;this.src='${FALLBACK_AVATAR}'">
    <div class="comment-body-wrap">
      <div class="comment-header"><span class="comment-author">${esc(c.username)}</span><span class="comment-time">${esc(c.created_at)}</span>
        <button class="comment-del" data-del-comment="${esc(c.id)}">Delete</button>
      </div>
      <div class="comment-body">${esc(c.body)}</div>
    </div>`;
  if(c.parent_id){
    const parent=$(`[data-comment-id="${c.parent_id}"]`);
    if(parent){const bw=parent.querySelector('.comment-body-wrap'); if(bw) bw.appendChild(div);}
    else list.appendChild(div);
  } else {
    list.appendChild(div);
  }
  div.scrollIntoView({behavior:'smooth',block:'nearest'});
}

/* ─── Delete comment ─────────────────────────────────────────────────────── */
document.addEventListener('click',async e=>{
  const d=e.target.closest('[data-del-comment]');
  if(d){
    e.preventDefault(); if(!confirm('Delete this comment?')) return;
    const j=await api('api/comment/delete',{comment_id:d.dataset.delComment});
    if(j.success){d.closest('.comment-item')?.remove(); if(j.count!=null){const c1=$('#commentCount');if(c1)c1.textContent=j.count;const c2=$('#commentCount2');if(c2)c2.textContent=j.count;} toast('Deleted');}
  }
});

/* ─── Collab approve/reject ──────────────────────────────────────────────── */
document.addEventListener('click',async e=>{
  const ab=e.target.closest('[data-approve-collab]'),rb=e.target.closest('[data-reject-collab]');
  if(ab||rb){
    e.preventDefault(); const btn=ab||rb;
    const cid=btn.dataset.approveCollab||btn.dataset.rejectCollab;
    btn.disabled=true;
    const j=await api(ab?'api/collab/approve':'api/collab/reject',{collab_id:cid});
    toast(j.success?(ab?'Line approved!':'Line rejected'):(j.message||'Error'),j.success?'default':'error');
    if(j.success) setTimeout(()=>location.reload(),900); else btn.disabled=false;
  }
});

/* ─── Main click router ──────────────────────────────────────────────────── */
document.addEventListener('click',async e=>{
  const card=e.target.closest('[data-href]');
  if(card&&!e.target.closest('button,a,[data-like],[data-bookmark],[data-share],.dropdown-wrap')){location.href=card.dataset.href; return;}
  const likeBtn=e.target.closest('[data-like]'); if(likeBtn){e.preventDefault();e.stopPropagation();handleLike(likeBtn); return;}
  const bmBtn=e.target.closest('[data-bookmark]');  if(bmBtn){e.preventDefault();e.stopPropagation();handleBookmark(bmBtn); return;}
  const revBtn=e.target.closest('[data-reveal]');   if(revBtn){e.preventDefault();e.stopPropagation();handleReveal(revBtn); return;}
  const shBtn=e.target.closest('[data-share]');     if(shBtn){e.preventDefault();e.stopPropagation();handleShare(shBtn); return;}
  const flwBtn=e.target.closest('[data-follow]');   if(flwBtn){e.preventDefault();e.stopPropagation();handleFollow(flwBtn); return;}
  const lineBtn=e.target.closest('[data-line-modal]'); if(lineBtn){e.preventDefault();e.stopPropagation();openLineModal(lineBtn.dataset.lineModal); return;}
  const editC=e.target.closest('[data-edit-collab]');  if(editC){e.preventDefault();e.stopPropagation();openEditCollabModal(editC.dataset.editCollab,editC.dataset.collabLine||''); return;}
  const repBtn=e.target.closest('[data-report]');   if(repBtn){e.preventDefault();e.stopPropagation();openReportModal(repBtn.dataset.report); return;}
  const repCommentBtn=e.target.closest('[data-report-comment]'); if(repCommentBtn){e.preventDefault();e.stopPropagation();openCommentReportModal(repCommentBtn.dataset.reportComment); return;}
  const togBtn=e.target.closest('[data-toggle]');
  if(togBtn&&togBtn.dataset.toggle!=='#customMood'){e.preventDefault();$(togBtn.dataset.toggle)?.classList.toggle('hidden'); return;}
  if(e.target.matches('[data-preview]')){
    const title=$('[name=title]')?.value||'Untitled Poem',body=$('[name=body]')?.value||'';
    const align=$('[name=text_alignment]:checked')?.value||'left';
    openModal(`<h2>Preview</h2><h1 style="font:500 26px/1.2 var(--font-serif);margin:0 0 18px">${esc(title)}</h1><article class="poem-body align-${esc(align)}">${esc(body)}</article>`); return;
  }
  if(e.target.closest('[data-edit-profile]')){const tpl=$('#editProfileTpl'); if(tpl) openModal(tpl.innerHTML); return;}
  const slowBtn=e.target.closest('[data-slow]');
  if(slowBtn){
    e.preventDefault();
    let classified={};
    try{classified=JSON.parse(slowBtn.dataset.audioClassified||'{}');}catch(err){}
    startSlowRead(slowBtn.dataset.audio||'',slowBtn.dataset.audioType||'none',classified); return;
  }
  // Image URL hint in profile edit modal
  const coverInput=e.target.closest('[name=cover_image_url]');
  // Handled via input event
});
document.addEventListener('input',e=>{
  if(e.target.matches('[name=cover_image_url]')){
    const hint=document.getElementById('coverUrlHint'); if(!hint) return;
    const v=e.target.value.trim();
    if(v.includes('google.com/url')||v.includes('google.com/imgres')||v.includes('goo.gl')){
      hint.textContent='⚠ This is a Google redirect link. Please open the image in a new tab and copy the direct image address (.jpg/.png/.webp).';
      hint.style.color='var(--warning)';
    } else if(v&&!v.match(/\.(jpg|jpeg|png|webp|gif|avif)(\?.*)?$/i)){
      hint.textContent='Tip: For best results, use a direct image URL ending in .jpg, .png, or .webp.';
      hint.style.color='var(--muted)';
    } else {
      hint.textContent='';
    }
  }
  if(e.target.id==='imageUrlInput'){
    const hint=document.getElementById('imageUrlHint'); if(!hint) return;
    const v=e.target.value.trim();
    if(v.includes('google.com/url')||v.includes('google.com/imgres')){
      hint.textContent='⚠ Google redirect link detected. Open the image in a new tab and copy the direct URL.';
      hint.style.color='var(--warning)';
    } else { hint.textContent=''; }
  }
});

/* ─── Write page helpers ─────────────────────────────────────────────────── */
// Mood select: toggle custom mood fields when 'custom' chosen
const moodSelectEl = document.getElementById('moodSelect');
if (moodSelectEl) {
  moodSelectEl.addEventListener('change', () => {
    const cm = document.getElementById('customMood');
    if (cm) cm.classList.toggle('hidden', moodSelectEl.value !== 'custom');
  });
}
// "Create custom mood" link also sets select to custom and shows section
document.addEventListener('click', e => {
  if (e.target.matches('[data-toggle="#customMood"]')) {
    const cm = document.getElementById('customMood');
    if (cm && cm.classList.contains('hidden')) {
      cm.classList.remove('hidden');
      if (moodSelectEl) moodSelectEl.value = 'custom';
    } else if (cm) {
      cm.classList.add('hidden');
    }
    e.preventDefault();
  }
});
const poemInput=$('#poemInput');
if(poemInput){
  function updateWordCount(){
    const words=poemInput.value.trim()?poemInput.value.trim().split(/\s+/).length:0;
    const wc=$('#wordCount'); if(wc) wc.textContent=words+' words';
    poemInput.style.height='auto'; poemInput.style.height=poemInput.scrollHeight+'px';
  }
  poemInput.addEventListener('input',updateWordCount); updateWordCount();
}
// Audio type pills
const audioPills=$$('.audio-pill');
const audioHidden=$('#audioTypeHidden');
const audioUrlInput=$('#audioUrlInput');
const AUDIO_HINTS={none:'',file:'Paste a direct .mp3, .wav, .ogg, or .m4a file URL. Best sync quality.',soundcloud:'Paste a SoundCloud track URL. Good sync via Widget API.',youtube:'Paste a YouTube link. Requires user interaction to start.'};
const AUDIO_LABELS={file:'Audio file',soundcloud:'SoundCloud',youtube:'YouTube',none:'None'};
audioPills.forEach(pill=>{
  pill.addEventListener('click',e=>{
    e.preventDefault(); audioPills.forEach(p=>p.classList.remove('active')); pill.classList.add('active');
    const type=pill.dataset.audioType;
    if(audioHidden) audioHidden.value=type;
    const wrap=$('#audioInputWrap'); if(wrap) wrap.classList.toggle('hidden',type==='none');
    const hint=$('#audioHint'); if(hint) hint.textContent=AUDIO_HINTS[type]||'';
    if(type==='none'&&audioUrlInput) audioUrlInput.value='';
  });
});
if(audioUrlInput){
  let dt;
  audioUrlInput.addEventListener('input',()=>{
    clearTimeout(dt); dt=setTimeout(()=>{
      const v=audioUrlInput.value.trim();
      const type=detectAudioTypeJS(v);
      if(audioHidden) audioHidden.value=type;
      audioPills.forEach(p=>p.classList.toggle('active',p.dataset.audioType===type));
      const det=$('#audioDetected'),lbl=$('#audioDetectedLabel');
      if(v&&type!=='none'){if(det) det.style.display='flex'; if(lbl) lbl.textContent=(AUDIO_LABELS[type]||type)+' detected';}
      else if(det) det.style.display='none';
      const hint=$('#audioHint'); if(hint) hint.textContent=AUDIO_HINTS[type]||'';
    },400);
  });
}
// Image preview
const imageInput=$('#imageUrlInput'), imagePreview=$('#imagePreview'), imageWrap=$('#imagePreviewWrap');
if(imageInput){
  let it;
  imageInput.addEventListener('input',()=>{
    clearTimeout(it); it=setTimeout(()=>{
      const v=imageInput.value.trim();
      if(!v){if(imageWrap) imageWrap.style.display='none'; return;}
      if(v.includes('google.com/url')||v.includes('google.com/imgres')){if(imageWrap) imageWrap.style.display='none'; return;}
      if(imagePreview&&imageWrap){
        imagePreview.src=v;
        imagePreview.onload=()=>{imageWrap.style.display='block';};
        imagePreview.onerror=()=>{imageWrap.style.display='none';};
      }
    },500);
  });
}
function detectAudioTypeJS(url){
  if(!url) return 'none';
  const u=url.toLowerCase();
  if(u.includes('youtube.com')||u.includes('youtu.be')) return 'youtube';
  if(u.includes('soundcloud.com')) return 'soundcloud';
  if(/\.(mp3|wav|ogg|m4a|aac|flac)(\?|$)/.test(u)) return 'file';
  return 'none';
}

/* ─── Search ─────────────────────────────────────────────────────────────── */
const searchInput=$('#search');
if(searchInput){
  let st;
  function doSearch(){
    const u=new URL(location.href),q=searchInput.value.trim();
    if(q) u.searchParams.set('q',q); else u.searchParams.delete('q');
    fetch(u.toString()).then(r=>r.text()).then(html=>{
      const doc=new DOMParser().parseFromString(html,'text/html'),feed=doc.querySelector('#feed');
      if(feed) document.querySelector('#feed').innerHTML=feed.innerHTML;
    }).catch(()=>{});
  }
  searchInput.addEventListener('input',()=>{clearTimeout(st);st=setTimeout(doSearch,350);});
  searchInput.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();clearTimeout(st);doSearch();}});
}

/* ─── Tabs ───────────────────────────────────────────────────────────────── */
function initTabs(ta,pa){
  const tabs=$$(`[data-${ta}]`),panels=$$(`[data-${pa}]`); if(!tabs.length) return;
  tabs.forEach(tab=>tab.addEventListener('click',e=>{
    e.preventDefault(); const t=tab.dataset[camelize(ta)];
    tabs.forEach(tb=>tb.classList.toggle('active',tb.dataset[camelize(ta)]===t));
    panels.forEach(p=>p.classList.toggle('hidden',p.dataset[camelize(pa)]!==t));
  }));
}
function camelize(s){return s.replace(/-([a-z])/g,(_,c)=>c.toUpperCase());}
initTabs('profile-tab','tab-panel');
initTabs('unfinished-tab','unfinished-panel');
initTabs('community-tab','community-panel');

/* ─── Creator mood edit ──────────────────────────────────────────────────── */
$$('[data-mood-edit]').forEach(btn=>btn.addEventListener('click',e=>{
  e.preventDefault();
  const row=btn.closest('[data-mood-row]'),form=row?.querySelector('.mood-form');
  if(form){form.classList.toggle('hidden');btn.textContent=form.classList.contains('hidden')?'Edit':'Cancel';}
}));

/* ═══════════════════════════════════════════════════════════════════
   SLOW READ — Audio strategies: file → soundcloud → youtube → silent
   ═══════════════════════════════════════════════════════════════════ */
let _slowTimer=null,_slowAudio=null,_scWidget=null,_ytPlayer=null,_slowPaused=false,_slowIdx=0,_slowParts=[];
function stopSlowRead(){
  clearTimeout(_slowTimer);_slowTimer=null;
  if(_slowAudio){try{_slowAudio.pause();_slowAudio.src='';}catch(e){}_slowAudio=null;}
  if(_scWidget){try{_scWidget.pause();}catch(e){}_scWidget=null;}
  if(_ytPlayer){try{_ytPlayer.stopVideo();}catch(e){}_ytPlayer=null;}
  _slowPaused=false;_slowIdx=0;_slowParts=[];
}
function calcDelay(t){return Math.min(9000,Math.max(2500,1500+t.length*55));}
function showSlowLine(i){
  const el=$('#slowText'); if(!el) return;
  el.style.opacity='0';
  setTimeout(()=>{el.textContent=_slowParts[i]||'';el.style.opacity='1';},200);
  const prog=$('#slowProgress'); if(prog) prog.textContent=`${i+1} / ${_slowParts.length}`;
}
function scheduleNext(){
  clearTimeout(_slowTimer);
  if(!_slowPaused&&_slowIdx<_slowParts.length-1){
    _slowTimer=setTimeout(()=>{_slowIdx++;showSlowLine(_slowIdx);scheduleNext();},calcDelay(_slowParts[_slowIdx]));
  }
}
function beginReadingText(){showSlowLine(0);setTimeout(scheduleNext,calcDelay(_slowParts[0]));}
function pauseResume(){
  _slowPaused=!_slowPaused;
  const btn=$('#slowPause'); if(btn) btn.textContent=_slowPaused?'Resume':'Pause';
  if(_slowPaused){clearTimeout(_slowTimer);if(_slowAudio) try{_slowAudio.pause();}catch(e){} if(_scWidget) try{_scWidget.pause();}catch(e){} if(_ytPlayer) try{_ytPlayer.pauseVideo();}catch(e){}}
  else{scheduleNext();if(_slowAudio) try{_slowAudio.play().catch(()=>{});}catch(e){} if(_scWidget) try{_scWidget.play();}catch(e){} if(_ytPlayer) try{_ytPlayer.playVideo();}catch(e){}}
}
function showAudioReady(){
  const loader=$('#slowAudioLoader'); if(loader) loader.style.display='none';
  const btn=$('#startSoundBtn'); if(btn) btn.classList.remove('hidden');
}
function showAudioFallback(){
  const loader=$('#slowAudioLoader'); if(loader) loader.style.display='none';
  const btn=$('#startSoundBtn'); if(btn) btn.classList.add('hidden');
  const msg=$('#slowFallbackMsg'); if(msg) msg.classList.remove('hidden');
  const silentBtn=$('#silentContinueBtn');
  const timer=setTimeout(()=>beginReadingText(),3000);
  silentBtn?.addEventListener('click',()=>{clearTimeout(timer);beginReadingText();},{once:true});
}
function buildSlowModal(hasAudio,label){
  const audioSect=hasAudio?`<div id="slowAudioSection">
    <div id="slowAudioLoader" class="yt-loader"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><span>Loading ${esc(label)}…</span></div>
    <button id="startSoundBtn" class="btn dark yt-ready-btn hidden" style="margin-bottom:16px">▶ Start Slow Read with Sound</button>
    <div id="slowFallbackMsg" class="hidden" style="font-size:13px;color:var(--muted);margin-bottom:14px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:center">
      <span>Audio could not start.</span>
      <button id="silentContinueBtn" class="btn ghost sm">Continue silently</button>
    </div></div>`:'';
  return `<div class="slow-read-modal"><div class="slow-progress" id="slowProgress">1 / ${_slowParts.length}</div>${audioSect}<div class="slow-read-text" id="slowText" style="opacity:0"></div>
    <div class="slow-controls">
      <button id="slowPrev">← Prev</button><button id="slowPause">Pause</button><button id="slowNext">Next →</button><button id="slowExit">Exit</button>
    </div></div>`;
}
function wireSlowControls(){
  $('#slowPrev').onclick=()=>{_slowIdx=Math.max(0,_slowIdx-1);showSlowLine(_slowIdx);clearTimeout(_slowTimer);if(!_slowPaused) scheduleNext();};
  $('#slowNext').onclick=()=>{_slowIdx=Math.min(_slowParts.length-1,_slowIdx+1);showSlowLine(_slowIdx);clearTimeout(_slowTimer);if(!_slowPaused) scheduleNext();};
  $('#slowPause').onclick=pauseResume;
  $('#slowExit').onclick=()=>{stopSlowRead();closeModal();};
}
function startSlowRead(audioUrl,audioType,classified){
  const bodyEl=$('#poemBody'); if(!bodyEl) return;
  const raw=(bodyEl.innerText||bodyEl.textContent||'').trim();
  const stanzas=raw.split(/\n\s*\n/).map(s=>s.trim()).filter(Boolean);
  const lines=raw.split(/\n/).map(l=>l.trim()).filter(Boolean);
  _slowParts=stanzas.length>1?stanzas:lines.length>1?lines:[raw];
  if(!_slowParts.length){toast('Nothing to read'); return;}
  _slowIdx=0;_slowPaused=false;
  const hasAudio=audioUrl&&audioType&&audioType!=='none';
  openModal(buildSlowModal(hasAudio,AUDIO_LABELS[audioType]||'audio'));
  wireSlowControls();
  if(!hasAudio){beginReadingText(); return;}
  switch(audioType){
    case 'file':       initFileAudio(audioUrl); break;
    case 'soundcloud': initSoundCloud(audioUrl); break;
    case 'youtube':    initYouTube(audioUrl); break;
    default:           beginReadingText(); break;
  }
}
function initFileAudio(url){
  _slowAudio=new Audio(); _slowAudio.preload='auto'; _slowAudio.loop=true; _slowAudio.volume=0.28; _slowAudio.src=url;
  const to=setTimeout(()=>showAudioFallback(),8000);
  _slowAudio.addEventListener('canplay',()=>{clearTimeout(to);showAudioReady();$('#startSoundBtn').onclick=()=>{$('#startSoundBtn').classList.add('hidden');_slowAudio.play().then(()=>setTimeout(beginReadingText,400)).catch(()=>showAudioFallback());};},{once:true});
  _slowAudio.addEventListener('error',()=>{clearTimeout(to);showAudioFallback();},{once:true});
  _slowAudio.load();
}
function initSoundCloud(url){
  const embedUrl=`https://w.soundcloud.com/player/?url=${encodeURIComponent(url)}&auto_play=false&visual=false&buying=false&sharing=false&download=false&show_playcount=false&color=%23aaaaaa`;
  const ifr=document.createElement('iframe');
  ifr.id='scFrame';ifr.src=embedUrl;ifr.allow='autoplay';
  ifr.style='position:absolute;width:1px;height:1px;opacity:0;pointer-events:none;top:0;left:0';
  $('#modal')?.appendChild(ifr);
  const to=setTimeout(()=>showAudioFallback(),10000);
  function initWidget(){
    try{
      _scWidget=window.SC.Widget(ifr);
      _scWidget.bind(SC.Widget.Events.READY,()=>{
        clearTimeout(to);showAudioReady();
        $('#startSoundBtn').onclick=()=>{$('#startSoundBtn').classList.add('hidden');_scWidget.play();_scWidget.bind(SC.Widget.Events.PLAY,()=>setTimeout(beginReadingText,500));};
      });
      _scWidget.bind(SC.Widget.Events.ERROR,()=>{clearTimeout(to);showAudioFallback();});
    }catch(e){clearTimeout(to);showAudioFallback();}
  }
  if(window.SC){initWidget();}
  else{const s=document.createElement('script');s.src='https://w.soundcloud.com/player/api.js';s.onload=initWidget;s.onerror=()=>{clearTimeout(to);showAudioFallback();};document.head.appendChild(s);}
}
function initYouTube(url){
  const ytId=extractYtId(url); if(!ytId){showAudioFallback(); return;}
  const ifr=document.createElement('iframe');
  ifr.id='ytFrame';ifr.src=`https://www.youtube.com/embed/${ytId}?enablejsapi=1&autoplay=0&rel=0`;ifr.allow='autoplay';
  ifr.style='position:absolute;width:1px;height:1px;opacity:0;pointer-events:none;top:0;left:0';
  $('#modal')?.appendChild(ifr);
  const to=setTimeout(()=>showAudioFallback(),12000);
  function setup(){
    _ytPlayer=new YT.Player(ifr,{events:{
      onReady:()=>{clearTimeout(to);showAudioReady();$('#startSoundBtn').onclick=()=>{$('#startSoundBtn').classList.add('hidden');_ytPlayer.playVideo();};},
      onStateChange:ev=>{if(ev.data===YT.PlayerState.PLAYING) setTimeout(beginReadingText,400);},
      onError:()=>{clearTimeout(to);showAudioFallback();},
      onAutoplayBlocked:()=>showAudioFallback(),
    }});
  }
  if(window.YT&&YT.Player) setup();
  else{const s=document.createElement('script');s.src='https://www.youtube.com/iframe_api';s.onerror=()=>{clearTimeout(to);showAudioFallback();};document.head.appendChild(s);const prev=window.onYouTubeIframeAPIReady;window.onYouTubeIframeAPIReady=()=>{if(prev) prev();setup();};}
}
function extractYtId(url){const m=url.match(/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/);return m?m[1]:null;}

/* ─── SVG helpers ────────────────────────────────────────────────────────── */
function svgHeartEmpty(){return`<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>`;}
function svgHeartFilled(){return`<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>`;}
function svgBmEmpty(){return`<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>`;}
function svgBmFilled(){return`<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>`;}
function esc(str){return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');}
