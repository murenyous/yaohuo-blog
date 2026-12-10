<?php
/**
 * 后台：编辑作品
 */
$title = $work['title'] ?? '';
$summary = $work['summary'] ?? '';
$stack = $work['tech_stack'] ?? '';
$url = $work['url'] ?? '';
$repo = $work['repo'] ?? '';
$featured = (int) ($work['is_featured'] ?? 0);
$sort = (int) ($work['sort'] ?? 0);
$cover = $work['cover'] ?? '';
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2"><?= $workId > 0 ? '编辑作品' : '新建作品' ?></h2>
    <p class="admin-muted">技术栈用逗号分隔，会渲染成小标签。</p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-sm" href="<?= e(admin_url('works')) ?>"><?= icon('left') ?>返回列表</a>
  </div>
</div>

<form method="post" action="<?= e(admin_url('works/save')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $workId ?>">
  <div class="two-col" style="align-items:start">
    <section class="form-card">
      <div class="stack" style="gap:14px">
        <div class="field-block">
          <span class="field-label">作品名 <em>必填</em></span>
          <input class="input" type="text" name="title" value="<?= e($title) ?>" required>
        </div>
        <div class="field-block">
          <span class="field-label">简介</span>
          <textarea class="textarea" name="summary" rows="4"><?= e($summary) ?></textarea>
        </div>
        <div class="field-block">
          <span class="field-label">技术栈</span>
          <input class="input" type="text" name="tech_stack" value="<?= e($stack) ?>" placeholder="PHP, MySQL, CSS">
        </div>
        <div class="field-block">
          <span class="field-label">演示地址</span>
          <input class="input" type="url" name="url" value="<?= e($url) ?>" placeholder="https://">
        </div>
        <div class="field-block">
          <span class="field-label">源码地址</span>
          <input class="input" type="url" name="repo" value="<?= e($repo) ?>" placeholder="https://">
        </div>
        <div class="field-block" style="flex-direction:row;gap:18px;align-items:center">
          <label class="check-row"><input type="checkbox" name="is_featured" value="1" <?= $featured ? 'checked' : '' ?>><span>首页精选</span></label>
          <label class="check-row" style="gap:8px">排序 <input class="input" type="number" name="sort" value="<?= $sort ?>" style="width:90px"></label>
        </div>
      </div>
    </section>

    <section class="form-card">
      <div class="field-block">
        <span class="field-label">封面</span>
        <label class="cover-drop" for="coverInput" style="min-height:200px">
          <div id="coverPreview" style="width:100%">
            <?php if ($cover): ?><img src="<?= e(upload_url($cover)) ?>" alt=""><?php else: ?><?= icon('upload') ?><small>点击选择封面</small><?php endif; ?>
          </div>
        </label>
        <input id="coverInput" type="file" name="cover" accept="image/*" hidden>
        <?php if ($cover): ?><label class="check-row" style="margin-top:8px"><input type="checkbox" name="remove_cover" value="1"><span>移除封面</span></label><?php endif; ?>
      </div>
      <div class="form-actions" style="flex-direction:column;align-items:stretch">
        <button class="btn btn-primary" type="submit"><?= icon('check') ?>保存作品</button>
      </div>
    </section>
  </div>
</form>
