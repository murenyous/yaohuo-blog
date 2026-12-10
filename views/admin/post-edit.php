<?php
/**
 * 后台：写/编辑文章
 */
$isEdit = $postId > 0;
$title = $post['title'] ?? '';
$content = $post['content'] ?? '';
$format = $post['format'] ?? 'markdown';
$summary = $post['summary'] ?? '';
$status = $post['status'] ?? 'published';
$categoryId = (int) ($post['category_id'] ?? 0);
$isTop = (int) ($post['is_top'] ?? 0);
$allowComment = (int) ($post['allow_comment'] ?? 1);
$pubValue = !empty($post['published_at']) ? date('Y-m-d\TH:i', strtotime($post['published_at'])) : date('Y-m-d\TH:i');
$cover = $post['cover'] ?? '';
?>
<form id="postForm" class="editor-form" method="post" action="<?= e(admin_url('posts/save')) ?>" enctype="multipart/form-data" data-id="<?= (int) $postId ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $postId ?>">
  <input type="hidden" name="format" id="formatInput" value="<?= e($format) ?>">

  <div class="banner" id="autosaveBanner" hidden>
    <span><?= icon('clock') ?>发现 <b data-draft-time></b> 的自动保存草稿</span>
    <button type="button" class="btn btn-sm btn-primary" data-draft-restore>恢复</button>
    <button type="button" class="btn btn-sm" data-draft-discard>丢弃</button>
  </div>

  <div class="editor-layout" id="editorLayout">
    <div class="editor-main">
      <div class="editor-card" style="padding:14px 18px">
        <input id="postTitle" class="editor-title-input" type="text" name="title" value="<?= e($title) ?>" placeholder="文章标题…" required>
        <div class="editor-foot" style="padding-bottom:0">
          <span id="wordCount">0 字</span>
          <span class="autosave-state" id="autosaveState">Ctrl + S 保存 · Ctrl + Enter 发布</span>
        </div>
      </div>

      <div class="editor-card" style="padding:0">
        <div class="editor-toolbar">
          <button type="button" class="tool-btn" data-cmd="bold" title="加粗"><b>B</b></button>
          <button type="button" class="tool-btn" data-cmd="italic" title="斜体"><i>I</i></button>
          <button type="button" class="tool-btn" data-cmd="h2" title="小标题">H2</button>
          <span class="tool-sep"></span>
          <button type="button" class="tool-btn" data-cmd="list" title="列表">☰</button>
          <button type="button" class="tool-btn" data-cmd="quote" title="引用">❝</button>
          <button type="button" class="tool-btn" data-cmd="code" title="代码块">&lt;/&gt;</button>
          <button type="button" class="tool-btn" data-cmd="link" title="链接"><?= icon('link') ?></button>
          <button type="button" class="tool-btn" data-insert-image title="插入图片"><?= icon('photo') ?></button>
          <span class="tool-sep"></span>
          <div class="filter-tabs" style="padding:2px">
            <button type="button" data-mode="markdown" class="is-active" style="padding:4px 10px;border:0;background:transparent;border-radius:99px;font-size:12px;font-weight:600">Markdown</button>
            <button type="button" data-mode="html" style="padding:4px 10px;border:0;background:transparent;border-radius:99px;font-size:12px;font-weight:600">富文本</button>
          </div>
          <button type="button" class="btn btn-sm" id="previewBtn" style="margin-left:auto">预览</button>
        </div>
        <div class="editor-body">
          <textarea id="mdEditor" name="content" spellcheck="false" placeholder="开始写作…"><?= e($content) ?></textarea>
          <div id="htmlEditor" class="prose editor-preview" contenteditable="true" hidden><?= $format === 'html' ? $content : '' ?></div>
          <div class="prose editor-preview" id="previewPane"></div>
        </div>
      </div>

      <div class="editor-foot" style="padding:8px 4px">
        <span class="admin-muted">支持 Markdown 语法；插入的图片会上传到 uploads/</span>
      </div>
    </div>

    <aside class="editor-side">
      <div class="editor-card">
        <div class="field-block">
          <span class="field-label">发布状态</span>
          <select class="select" name="status">
            <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>发布</option>
            <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>草稿</option>
            <option value="private" <?= $status === 'private' ? 'selected' : '' ?>>私密</option>
          </select>
        </div>
        <div class="field-block" style="margin-top:12px">
          <span class="field-label">发布时间</span>
          <input class="input" type="datetime-local" name="published_at" value="<?= e($pubValue) ?>">
        </div>
        <div class="field-block" style="margin-top:12px;flex-direction:row;align-items:center;gap:16px">
          <label class="check-row"><input type="checkbox" name="is_top" value="1" <?= $isTop ? 'checked' : '' ?>><span>置顶</span></label>
          <label class="check-row"><input type="checkbox" name="allow_comment" value="1" <?= $allowComment ? 'checked' : '' ?>><span>允许评论</span></label>
        </div>
      </div>

      <div class="editor-card">
        <div class="field-block">
          <span class="field-label">分类</span>
          <select class="select" name="category_id">
            <option value="0">未分类</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field-block" style="margin-top:12px">
          <span class="field-label">标签 <small class="admin-muted">逗号分隔</small></span>
          <input class="input" id="tagsInput" type="text" name="tags" value="<?= e($tagsString) ?>" placeholder="PHP, 前端, 设计">
          <?php if ($allTags): ?>
            <div class="chips" style="margin-top:8px">
              <?php foreach ($allTags as $t): ?>
                <button type="button" class="chip chip-sm" data-add-tag="<?= e($t['name']) ?>">+ <?= e($t['name']) ?></button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="editor-card">
        <div class="field-block">
          <span class="field-label">封面图</span>
          <label class="cover-drop" for="coverInput">
            <div id="coverPreview" style="width:100%">
              <?php if ($cover): ?>
                <img src="<?= e(upload_url($cover)) ?>" alt="">
              <?php else: ?>
                <?= icon('upload') ?><small>点击选择，或拖拽图片</small>
              <?php endif; ?>
            </div>
          </label>
          <input id="coverInput" type="file" name="cover" accept="image/*" hidden>
          <?php if ($cover): ?>
            <label class="check-row" style="margin-top:8px"><input type="checkbox" name="remove_cover" value="1"><span>移除封面</span></label>
          <?php endif; ?>
        </div>
      </div>

      <div class="editor-card">
        <div class="field-block">
          <span class="field-label">摘要 <small class="admin-muted">留空自动截取</small></span>
          <textarea class="textarea" name="summary" rows="3" style="min-height:72px"><?= e($summary) ?></textarea>
        </div>
      </div>

      <div class="form-actions" style="margin:0;padding:0;border:0;flex-direction:column;align-items:stretch;gap:8px">
        <button class="btn btn-primary" type="submit" style="width:100%"><?= icon('check') ?>保存</button>
        <?php if ($isEdit && $status === 'published'): ?>
          <a class="btn btn-outline" href="<?= e(url('post/' . $postId . '.html')) ?>" target="_blank" style="width:100%"><?= icon('eye') ?>查看前台</a>
        <?php endif; ?>
        <a class="btn" href="<?= e(admin_url('posts')) ?>" style="width:100%">返回列表</a>
      </div>
    </aside>
  </div>
</form>

<input id="imageInput" type="file" accept="image/*" hidden>
