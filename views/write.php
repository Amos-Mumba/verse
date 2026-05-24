<?php
$editing     = isset($poem) && !empty($poem['id']);
$form        = $poem ?? [];
$action      = $editing ? url('poem/'.$poem['id'].'/update') : url('poems');
$moodKeys    = ['love','longing','grief','joy','rage','peace','wonder','silence','fear'];
$curMood     = $form['mood'] ?? '';
$curAudio    = $form['audio_url'] ?? '';
$curAudioType= $form['audio_type'] ?? 'none';
$curAlign    = $form['text_alignment'] ?? 'left';
$fallback    = url('assets/img/default-image.svg');
$started_at  = $started_at ?? ($_SESSION['poem_started_at'] ?? time());
?>
<div class="write-page">
  <div class="write-head">
    <h1><?= $editing ? 'Edit poem' : 'Write a new poem' ?></h1>
    <a class="btn ghost" href="<?= $editing ? url('poem/'.$poem['id']) : url('me') ?>">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>Cancel
    </a>
  </div>

  <?php if (!empty($error)): ?><div class="error-msg"><?= e($error) ?></div><?php endif; ?>
  <?php if (!empty($originality_warning)): ?>
  <div class="originality-warning">
    <b>Originality check</b>
    <p><?= e($originality_warning) ?></p>
    <?php if (!empty($originality_notes)): ?>
    <ul><?php foreach ($originality_notes as $note): ?><li><?= e($note) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <label class="check-label">
      <input type="checkbox" name="originality_confirmed" value="1" form="poemWriteForm" required>
      <span>I confirm this is my own original writing and I want to publish it.</span>
    </label>
  </div>
  <?php endif; ?>

  <form method="post" action="<?= $action ?>" id="poemWriteForm">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <input type="hidden" name="started_at" value="<?= (int)$started_at ?>">

    <div class="field">
      <label class="field-label">Title <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
      <input name="title" maxlength="120" placeholder="e.g. The Rain Remembered" value="<?= e($form['title'] ?? '') ?>">
    </div>

    <div class="field">
      <label class="field-label">Your poem</label>
      <textarea name="body" id="poemInput" class="poem-input" required minlength="5" placeholder="Start writing..."><?= e($form['body'] ?? '') ?></textarea>
      <div class="word-count"><span id="wordCount">0 words</span></div>
    </div>

    <div class="field">
      <label class="field-label">Poem alignment</label>
      <div class="segmented alignment-control">
        <?php foreach (['left'=>'Left','center'=>'Center','right'=>'Right','justify'=>'Justified'] as $val=>$label): ?>
        <label>
          <input type="radio" name="text_alignment" value="<?= $val ?>" <?= $curAlign===$val?'checked':'' ?>>
          <span><?= $label ?></span>
        </label>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="two">
      <div class="field">
        <label class="field-label">Ink Mood</label>
        <span class="field-hint">The emotional colour of this poem.</span>
        <select name="mood" id="moodSelect">
          <option value="">Select a mood</option>
          <?php foreach ($moodKeys as $m): ?>
          <option value="<?= $m ?>" <?= $curMood===$m?'selected':'' ?>><?= ucfirst($m) ?></option>
          <?php endforeach; ?>
          <option value="custom" <?= ($editing&&$curMood&&!in_array($curMood,$moodKeys))?'selected':'' ?>>✦ Custom mood…</option>
        </select>
        <button type="button" class="link-btn" style="margin-top:10px" data-toggle="#customMood">+ Create custom mood</button>
      </div>
      <div class="field">
        <label class="field-label">Poem image <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
        <span class="field-hint">Direct image URL: .jpg .png .webp — no Google links.</span>
        <input name="custom_mood_image_url" id="imageUrlInput" placeholder="https://.../image.jpg" value="<?= e($form['custom_mood_image_url'] ?? '') ?>">
        <div id="imageUrlHint" style="font-size:12px;margin-top:5px"></div>
        <div id="imagePreviewWrap" style="margin-top:8px;display:<?= (!empty($form['custom_mood_image_url']) && $form['custom_mood_image_url']!=='__google_redirect__') ? 'block' : 'none' ?>">
          <img id="imagePreview" src="<?= ($form['custom_mood_image_url']??'')=='__google_redirect__'?'':e($form['custom_mood_image_url']??'') ?>" alt="Preview"
               style="width:100%;height:80px;object-fit:cover;border-radius:6px;border:1px solid var(--border)"
               onerror="this.closest('#imagePreviewWrap').style.display='none'">
        </div>
      </div>
    </div>

    <!-- Custom mood -->
    <div id="customMood" class="two <?= (!empty($form['custom_mood_label'])&&!in_array($curMood,$moodKeys))?'':'hidden' ?>">
      <div class="field">
        <label class="field-label">Custom mood name</label>
        <input name="custom_mood_label" placeholder="Soft Ache, Quiet Storm..." value="<?= e($form['custom_mood_label'] ?? '') ?>">
      </div>
      <div class="field">
        <label class="field-label">Mood colour</label>
        <input type="color" name="custom_mood_color" value="<?= e($form['custom_mood_color'] ?? '#b68d7a') ?>" style="height:46px;padding:6px">
      </div>
    </div>

    <!-- Audio -->
    <div class="field audio-section">
      <label class="field-label">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline;vertical-align:middle;margin-right:5px"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        Add Sound for Slow Read <span style="font-weight:400;color:var(--muted)">(optional)</span>
      </label>
      <p style="font-size:12.5px;color:var(--muted);margin:0 0 12px;line-height:1.6">
        Paste a direct audio link, SoundCloud link, or YouTube link.<br>
        <b>For best synchronisation, use a direct MP3 link.</b>
      </p>
      <div class="audio-type-pills">
        <button type="button" class="audio-pill <?= $curAudio===''?'active':'' ?>" data-audio-type="none">None</button>
        <button type="button" class="audio-pill <?= $curAudioType==='file'?'active':'' ?>" data-audio-type="file">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/></svg>Audio file
        </button>
        <button type="button" class="audio-pill <?= $curAudioType==='soundcloud'?'active':'' ?>" data-audio-type="soundcloud">SoundCloud</button>
        <button type="button" class="audio-pill <?= $curAudioType==='youtube'?'active':'' ?>" data-audio-type="youtube">YouTube</button>
      </div>
      <div id="audioInputWrap" class="<?= $curAudio===''?'hidden':'' ?>" style="margin-top:12px">
        <input type="hidden" name="audio_type" id="audioTypeHidden" value="<?= e($curAudioType) ?>">
        <input name="audio_url" id="audioUrlInput" placeholder="Paste your link here…" value="<?= e($curAudio) ?>">
        <div id="audioDetected" style="font-size:12px;color:var(--success);margin-top:5px;display:<?= $curAudio?'flex':'none' ?>;align-items:center;gap:5px">
          <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
          <span id="audioDetectedLabel"><?= $curAudio ? audio_type_label($curAudioType) : '' ?> detected</span>
        </div>
        <div id="audioHint" style="font-size:12px;color:var(--muted);margin-top:6px;line-height:1.55"></div>
      </div>
    </div>

    <!-- Archive letter -->
    <div class="field">
      <label class="field-label">Archive Letter <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
      <span class="field-hint">Sealed for 30 days, then revealed to readers.</span>
      <textarea name="archive_letter" rows="3" placeholder="What does this poem mean to you?"><?= e($letter['letter_body'] ?? '') ?></textarea>
    </div>

    <?php if (!$editing): ?>
    <div class="field">
      <label class="check-label">
        <input type="checkbox" name="unfinished" value="1">
        <span>
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline;vertical-align:middle"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
          Send to The Unfinished Room — invite one reader to add a final line
        </span>
      </label>
    </div>
    <?php endif; ?>

    <div class="write-actions">
      <button class="btn ghost" type="button" data-preview>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>Preview
      </button>
      <?php if (!$editing): ?>
      <button class="btn ghost" name="status" value="draft">Save draft</button>
      <?php endif; ?>
      <button class="btn dark" name="status" value="published"><?= $editing ? 'Save changes' : 'Publish' ?></button>
    </div>
  </form>
</div>
