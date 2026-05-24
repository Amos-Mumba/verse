<?php $user = current_user(); $fb = url('assets/img/avatar.svg'); ?>
<section class="chat-shell">
  <header class="chat-header">
    <a href="<?= url('messages') ?>" class="btn ghost sm">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>Back
    </a>
    <img src="<?= e($other['avatar_url'] ?: $fb) ?>" alt="" onerror="this.onerror=null;this.src='<?= $fb ?>'">
    <div class="chat-header-info">
      <a href="<?= url('profile/'.$other['id']) ?>"><?= e($other['username']) ?></a>
      <?php if (!empty($other['suspended'])): ?><span class="chat-status suspended">Account unavailable</span><?php else: ?><span class="chat-status online">Online</span><?php endif; ?>
    </div>
  </header>

  <div id="messageThread" class="chat-thread">
    <?php foreach ($thread as $m): $mine = $m['sender_id'] == $user['id']; ?>
    <div class="chat-message <?= $mine ? 'mine' : 'theirs' ?>">
      <?php if (!$mine): ?><img src="<?= e($m['avatar_url'] ?: $fb) ?>" alt="" onerror="this.onerror=null;this.src='<?= $fb ?>'"><?php endif; ?>
      <div class="chat-bubble">
        <p><?= e($m['body']) ?></p>
        <time><?= ago($m['created_at']) ?></time>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($thread)): ?>
    <div class="chat-empty">
      <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      <h3>No messages yet</h3>
      <p>Say hello to <?= e($other['username']) ?>.</p>
    </div>
    <?php endif; ?>
  </div>

  <form id="msgForm" class="chat-form">
    <input type="hidden" name="receiver_id" value="<?= $other['id'] ?>">
    <div class="chat-input-wrap">
      <textarea name="body" id="msgBody" rows="1" maxlength="2000" placeholder="Type a message..." <?= !empty($other['suspended'])?'disabled':'' ?>></textarea>
      <button type="submit" class="btn dark" id="msgSendBtn" <?= !empty($other['suspended'])?'disabled':'' ?>>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
        <span class="send-label">Send</span>
      </button>
    </div>
  </form>
</section>
<script>
const t = document.getElementById('messageThread');
if (t) t.scrollTop = t.scrollHeight;
const msgForm = document.getElementById('msgForm');
const msgBody = document.getElementById('msgBody');
const msgSendBtn = document.getElementById('msgSendBtn');
msgForm?.addEventListener('submit', async e => {
  e.preventDefault();
  if (!msgBody.value.trim()) return;
  msgSendBtn.disabled = true;
  msgSendBtn.innerHTML = '<span style="display:inline-flex;gap:6px;align-items:center"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>Sending…</span>';
  const fd = new FormData();
  fd.append('csrf', VERSE.csrf);
  fd.append('receiver_id', msgForm.querySelector('[name=receiver_id]').value);
  fd.append('body', msgBody.value);
  try {
    const r = await fetch(VERSE.base + 'api/message/send', {method:'POST', body:fd});
    const j = await r.json();
    if (j.success) {
      const div = document.createElement('div');
      div.className = 'chat-message mine';
      div.innerHTML = `<div class="chat-bubble"><p>${String(j.message.body).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]))}</p><time>just now</time></div>`;
      t.appendChild(div);
      t.scrollTop = t.scrollHeight;
      msgBody.value = '';
      msgBody.style.height = 'auto';
    } else {
      toast(j.message || 'Failed to send', 'error');
    }
  } catch(e) {
    toast('Something went wrong', 'error');
  }
  msgSendBtn.disabled = false;
  msgSendBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg><span class="send-label">Send</span>';
});
msgBody?.addEventListener('input', () => {
  msgBody.style.height = 'auto';
  msgBody.style.height = Math.min(msgBody.scrollHeight, 160) + 'px';
});
</script>
