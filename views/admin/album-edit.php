<?php
/**
 * 后台：相册编辑
 */
$title = $album['title'] ?? '';
$description = $album['description'] ?? '';
$sort = (int) ($album['sort'] ?? 0);
$cover = $album['cover'] ?? '';
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2"><?= $albumId > 0 ? e($title) : '新建相册' ?></h2>
    <p class="admin-muted">双击照片说明可以改文字；删除会同时删掉文件。</p>
  </div>
  <div class="admin-actions">
    <a class="btn btn-sm" href="<?= e(admin_url('albums')) ?>"><?= icon('left') ?>相册列表</a>
    <?php if ($albumId > 0): ?>
      <a class="btn btn-sm" href="<?= e(url('album/' . $albumId)) ?>" target="_blank"><?= icon('eye') ?>预览</a>
    <?php endif; ?>
  </div>
</div>

<div class="two-col" style="align-items:start">
  <section class="form-card">
    <header class="panel-head"><h3>相册信息</h3></header>
    <form method="post" action="<?= e(admin_url('albums/save')) ?>" enctype="multipart/form-data" class="stack" style="gap:14px">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $albumId ?>">
      <div class="field-block">
        <span class="field-label">标题 <em>必填</em></span>
        <input class="input" type="text" name="title" value="<?= e($title) ?>" required placeholder="例如：山里的秋天">
      </div>
      <div class="field-block">
        <span class="field-label">描述</span>
        <input class="input" type="text" name="description" value="<?= e($description) ?>" placeholder="一句话说明">
      </div>
      <div class="field-block">
        <span class="field-label">排序</span>
        <input class="input" type="number" name="sort" value="<?= $sort ?>">
      </div>
      <div class="field-block">
        <span class="field-label">封面 <small class="admin-muted">留空自动用第一张</small></span>
        <label class="cover-drop" for="coverInput" style="min-height:140px">
          <div id="coverPreview" style="width:100%">
            <?php if ($cover): ?><img src="<?= e(upload_url($cover)) ?>" alt=""><?php else: ?><?= icon('upload') ?><small>点击选择封面</small><?php endif; ?>
          </div>
        </label>
        <input id="coverInput" type="file" name="cover" accept="image/*" hidden>
      </div>
      <button class="btn btn-primary" type="submit"><?= icon('check') ?>保存相册</button>
    </form>
  </section>

  <section class="form-card">
    <header class="panel-head"><h3>上传照片</h3><span class="panel-note">支持多选 / 拖拽</span></header>
    <?php if ($albumId > 0): ?>
      <div class="upload-zone" id="photoUpload" data-album="<?= (int) $albumId ?>" data-endpoint="<?= e(admin_url('photos/upload')) ?>">
        <?= icon('upload') ?>
        <strong>点击选择照片，或拖到这里</strong>
        <small>JPG / PNG / WebP / GIF，单张不超过 15MB</small>
        <input type="file" accept="image/*" multiple hidden>
      </div>
    <?php else: ?>
      <p class="admin-muted">保存相册后即可上传照片。</p>
    <?php endif; ?>
  </section>
</div>

<?php if ($albumId > 0): ?>
  <section style="margin-top:20px">
    <header class="panel-head">
      <h3>照片（<?= count($photos) ?>）</h3>
    </header>
    <?php if (!$photos): ?>
      <div class="empty-block"><?= icon('photo') ?><p>还没有照片，上传第一张吧。</p></div>
    <?php else: ?>
      <div class="media-grid">
        <?php foreach ($photos as $photo): ?>
          <article class="media-item">
            <a href="<?= e(upload_url($photo['file'])) ?>" target="_blank"><img src="<?= e(upload_url($photo['thumb'] ?: $photo['file'])) ?>" alt=""></a>
            <div class="media-ops">
              <form method="post" action="<?= e(admin_url('photos/delete')) ?>" data-confirm="删除这张照片？">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $photo['id'] ?>">
                <button type="submit" title="删除"><?= icon('trash') ?></button>
              </form>
              <button type="button" title="改说明" data-caption-edit="<?= (int) $photo['id'] ?>"><?= icon('edit') ?></button>
            </div>
            <?php if ($photo['caption']): ?><span class="media-caption"><?= e($photo['caption']) ?></span><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>

      <div class="panel" style="margin-top:18px">
        <header class="panel-head"><h3>照片说明</h3></header>
        <div class="stack" style="gap:10px">
          <?php foreach ($photos as $photo): ?>
            <form method="post" action="<?= e(admin_url('photos/save')) ?>" class="photo-caption-row" id="caption-<?= (int) $photo['id'] ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $photo['id'] ?>">
              <img src="<?= e(upload_url($photo['thumb'] ?: $photo['file'])) ?>" alt="" class="photo-caption-thumb">
              <input class="input" type="text" name="caption" value="<?= e($photo['caption']) ?>" placeholder="给这张照片写一句话">
              <input class="input" type="number" name="sort" value="<?= (int) $photo['sort'] ?>" style="width:90px" title="排序">
              <button class="btn btn-sm" type="submit">保存</button>
            </form>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>
