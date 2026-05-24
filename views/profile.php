<?php
$user   = current_user();
$cover  = $profile['cover_image_url'] ?? '';
$avatar = $profile['avatar_url'] ?: url('assets/img/avatar.svg');
$showFollowers = isset($_GET['followers']);
$showFollowing = isset($_GET['following']);
$fallback = url('assets/img/avatar.svg');
?>
<section class="profile-page">

  <!-- Cover -->
  <div class="cover-image"<?= $cover && $cover !== '__google_redirect__' ? ' data-bg-src="'.e($cover).'"' : '' ?>></div>

  <!-- Head -->
  <div class="profile-head">
    <img class="profile-avatar" src="<?= e($avatar) ?>" alt="<?= e($profile['username']) ?>"
         onerror="this.onerror=null;this.src='<?= $fallback ?>'">
    <div class="profile-info">
      <h1><?= e($profile['username']) ?></h1>
    </div>
    <div class="profile-actions">
      <?php if ($isOwner): ?>
      <a class="btn dark" href="<?= url('write') ?>">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Write
      </a>
      <button class="btn ghost" data-edit-profile>Edit</button>
      <form method="post" action="<?= url('logout') ?>" style="display:inline">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <button type="submit" class="btn ghost">Log out</button>
      </form>
      <?php elseif ($user): ?>
      <a class="btn ghost" href="<?= url('messages/'.e($profile['id'])) ?>">Message</a>
      <button class="btn follow-btn <?= $following ? 'following' : '' ?>" data-follow="<?= $profile['id'] ?>">
        <?= $following ? 'Following' : 'Follow' ?>
      </button>
      <?php endif; ?>
    </div>
  </div>

  <p class="bio-text"><?= e($profile['bio'] ?: 'Words, silence, and everything in between.') ?></p>

  <!-- Stats — clickable follower/following counts -->
  <div class="profile-stats">
    <div class="stat-item"><b><?= count($poems) ?></b><span>Poems</span></div>
    <div class="stat-item">
      <b id="followerCount" data-follower-count-for="<?= (int)$profile['id'] ?>"><a href="<?= url('profile/'.$profile['id'].'?followers=1') ?>" style="color:inherit;text-decoration:none"><?= (int)$profile['followers'] ?></a></b>
      <span>Followers</span>
    </div>
    <div class="stat-item">
      <b data-following-count-for="<?= (int)$profile['id'] ?>"><a href="<?= url('profile/'.$profile['id'].'?following=1') ?>" style="color:inherit;text-decoration:none"><?= (int)$profile['following'] ?></a></b>
      <span>Following</span>
    </div>
  </div>

  <!-- Followers / Following overlay list -->
  <?php if ($showFollowers || $showFollowing): ?>
  <div class="follow-list-panel">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
      <h3 style="font:600 16px var(--font-serif);margin:0"><?= $showFollowers ? 'Followers' : 'Following' ?></h3>
      <a href="<?= url('profile/'.$profile['id']) ?>" class="icon-btn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </a>
    </div>
    <?php $list = $showFollowers ? $followersList : $followingList; ?>
    <?php if (empty($list)): ?>
    <p style="color:var(--muted);font-size:13.5px">Nobody here yet.</p>
    <?php else: ?>
    <?php foreach ($list as $fu): ?>
    <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border-soft)">
      <a href="<?= url('profile/'.$fu['id']) ?>">
        <img src="<?= e($fu['avatar_url'] ?: url('assets/img/avatar.svg')) ?>" alt=""
             onerror="this.onerror=null;this.src='<?= url('assets/img/avatar.svg') ?>'"
             style="width:36px;height:36px;border-radius:50%;object-fit:cover">
      </a>
      <div style="flex:1">
        <a href="<?= url('profile/'.$fu['id']) ?>" style="font-weight:600;font-size:14px;text-decoration:none;color:var(--text)"><?= e($fu['username']) ?></a>
        <?php if ($fu['bio']): ?><p style="font-size:12px;color:var(--muted);margin:2px 0 0"><?= e(mb_substr($fu['bio'],0,50)) ?></p><?php endif; ?>
      </div>
      <?php if ($user && $user['id'] != $fu['id']): ?>
      <button class="btn sm follow-btn <?= is_following((int)$fu['id']) ? 'following' : '' ?>" data-follow="<?= $fu['id'] ?>">
        <?= is_following((int)$fu['id']) ? 'Following' : 'Follow' ?>
      </button>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- Tabs -->
  <nav class="tabs" style="margin:0 0 20px">
    <button class="active" data-profile-tab="poems">Poems</button>
    <?php if ($isOwner): ?>
    <button data-profile-tab="drafts">Drafts <?php if(count($drafts)>0): ?><span style="background:var(--muted);color:var(--bg);border-radius:99px;padding:1px 6px;font-size:10px;margin-left:4px"><?= count($drafts) ?></span><?php endif; ?></button>
    <button data-profile-tab="bookmarks">Bookmarks</button>
    <button data-profile-tab="activity">Activity</button>
    <?php endif; ?>
  </nav>

  <!-- Published poems -->
  <div data-tab-panel="poems">
    <?php if (empty($poems)): ?>
    <div class="empty-state">
      <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      <h3>No poems yet</h3>
      <?php if ($isOwner): ?><a class="btn dark" href="<?= url('write') ?>" style="margin-top:14px;display:inline-flex">Write your first poem</a><?php endif; ?>
    </div>
    <?php else: ?>
    <div class="poem-list">
      <?php foreach ($poems as $p): ?>
      <a class="poem-row" href="<?= url('poem/'.$p['id']) ?>">
        <?= thumb_div($p, 'poem-row-thumb') ?>
        <div class="poem-row-info">
          <b><?= e($p['title'] ?: 'Untitled Poem') ?></b>
          <small><?= date('M j, Y', strtotime($p['created_at'])) ?> · <?= e($p['custom_mood_label'] ?: ucfirst($p['mood'])) ?></small>
        </div>
        <div class="poem-row-like">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline;vertical-align:middle"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          <?= (int)$p['like_count'] ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Drafts tab -->
  <?php if ($isOwner): ?>
  <div data-tab-panel="drafts" class="hidden">
    <?php if (empty($drafts)): ?>
    <div class="empty-state">
      <h3>No drafts</h3><p>Start writing and save a draft.</p>
      <a class="btn dark" href="<?= url('write') ?>" style="margin-top:14px;display:inline-flex">Write a poem</a>
    </div>
    <?php else: ?>
    <div class="poem-list">
      <?php foreach ($drafts as $p): ?>
      <div class="poem-row" style="cursor:default">
        <?= thumb_div($p, 'poem-row-thumb') ?>
        <div class="poem-row-info">
          <b><?= e($p['title'] ?: 'Untitled Draft') ?></b>
          <small>Saved <?= ago($p['updated_at']) ?> · <?= e($p['custom_mood_label'] ?: ucfirst($p['mood'])) ?></small>
        </div>
        <div style="display:flex;gap:6px;align-items:center;flex-shrink:0">
          <a class="btn sm ghost" href="<?= url('poem/'.$p['id'].'/edit') ?>">Edit</a>
          <button class="btn sm dark" data-publish-draft="<?= $p['id'] ?>">Publish</button>
          <form method="post" action="<?= url('poem/'.$p['id'].'/delete') ?>" onsubmit="return confirm('Delete this draft permanently?')">
            <input type="hidden" name="csrf" value="<?= csrf() ?>">
            <button type="submit" class="btn sm danger">Delete</button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Bookmarks -->
  <div data-tab-panel="bookmarks" class="hidden">
    <?php if (empty($bookmarks)): ?>
    <div class="empty-state">
      <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
      <h3>No bookmarks yet</h3><p>Save poems as you read them.</p>
    </div>
    <?php else: ?>
    <div class="poem-list">
      <?php foreach ($bookmarks as $p): ?>
      <a class="poem-row" href="<?= url('poem/'.$p['id']) ?>">
        <?= thumb_div($p, 'poem-row-thumb') ?>
        <div class="poem-row-info">
          <b><?= e($p['title'] ?: 'Untitled Poem') ?></b>
          <small><?= e($p['custom_mood_label'] ?: ucfirst($p['mood'])) ?> · <?= ago($p['created_at']) ?></small>
        </div>
        <div class="poem-row-like">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline;vertical-align:middle"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          <?= (int)$p['like_count'] ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Activity -->
  <div data-tab-panel="activity" class="hidden">
    <?php if (empty($activity)): ?>
    <div class="empty-state">
      <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
      <h3>No activity yet</h3><p>Likes, follows, and collabs will appear here.</p>
    </div>
    <?php else: ?>
    <div class="poem-list">
      <?php foreach ($activity as $item): ?>
      <div class="activity-item">
        <img src="<?= e($item['actor_avatar'] ?? url('assets/img/avatar.svg')) ?>" alt=""
             onerror="this.onerror=null;this.src='<?= url('assets/img/avatar.svg') ?>'">
        <div>
          <div class="activity-text">
            <?php if ($item['type'] === 'creator_warning'): ?>
            <span style="color:var(--warning)">⚠ <?= e($item['message']) ?></span>
            <?php else: ?>
            <b><?= e($item['actor']) ?></b> <?= e($item['message']) ?>
            <?php if ($item['poem_id']): ?> · <a href="<?= url('poem/'.$item['poem_id']) ?>" style="color:var(--muted)">view</a><?php endif; ?>
            <?php endif; ?>
          </div>
          <span class="activity-time"><?= ago($item['created_at']) ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

</section>

<!-- Edit profile modal template -->
<?php if ($isOwner): ?>
<template id="editProfileTpl">
  <h2>Edit Profile</h2>
  <p class="modal-sub">Update your name, bio, and photos.</p>
  <form method="post" action="<?= url('profile/update') ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <div class="field"><label class="field-label">Avatar photo</label><input type="file" name="avatar" accept="image/*" style="padding:8px"></div>
    <div class="field">
      <label class="field-label">Cover image</label>
      <span class="field-hint">Upload or paste a direct image URL (.jpg .png .webp)</span>
      <input type="file" name="cover" accept="image/*" style="padding:8px;margin-bottom:8px">
      <input type="url" name="cover_image_url" placeholder="https://…/image.jpg" value="<?= e($profile['cover_image_url'] ?? '') ?>">
      <div id="coverUrlHint" style="font-size:12px;color:var(--muted);margin-top:6px"></div>
    </div>
    <div class="field"><label class="field-label">Username</label><input name="username" value="<?= e($profile['username']) ?>" maxlength="40" required></div>
    <div class="field"><label class="field-label">Bio</label><textarea name="bio" rows="3" maxlength="400" placeholder="Tell readers about yourself…"><?= e($profile['bio'] ?? '') ?></textarea></div>
    <div class="write-actions">
      <button type="button" class="btn ghost" data-close-modal>Cancel</button>
      <button type="submit" class="btn dark">Save Profile</button>
    </div>
  </form>
</template>
<?php endif; ?>
