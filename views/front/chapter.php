<?php
/**
 * 章节阅读
 */
$chapterNo = 0;
foreach ($chapters as $i => $ch) {
    if ((int) $ch['id'] === (int) $chapter['id']) {
        $chapterNo = $i + 1;
    }
}
$prevUrl = $prev ? url('book/' . $book['id'] . '/' . $prev['id'] . '.html') : '';
$nextUrl = $next ? url('book/' . $book['id'] . '/' . $next['id'] . '.html') : '';
?>
<div class="reader" id="reader" data-chapter="<?= (int) $chapter['id'] ?>">
  <div class="reader-progress"><span id="readerProgress"></span></div>

  <div class="container reader-wrap">
    <nav class="reader-top">
      <a class="reader-back" href="<?= e(url('book/' . $book['id'])) ?>"><?= icon('left') ?><?= e($book['title']) ?></a>
      <div class="reader-tools">
        <button class="icon-btn" type="button" data-open="chapters" aria-label="目录"><?= icon('menu') ?></button>
        <button class="icon-btn" type="button" data-open="reader-settings" aria-label="阅读设置"><?= icon('font') ?></button>
      </div>
    </nav>

    <header class="reader-head">
      <p class="reader-chapter-no">第 <?= $chapterNo ?> 章</p>
      <h1 class="reader-title"><?= e($chapter['title']) ?></h1>
      <p class="reader-meta"><?= e(num_short((int) $chapter['word_count'])) ?> 字 · <?= e(num_short((int) $chapter['views'])) ?> 阅读 · <?= e(fmt_date($chapter['published_at'], 'Y.m.d')) ?></p>
    </header>

    <div class="prose reader-body" id="chapterContent"><?= $contentHtml ?></div>

    <nav class="reader-nav">
      <?php if ($prevUrl): ?>
        <a class="reader-nav-btn" href="<?= e($prevUrl) ?>"><?= icon('left') ?><span><small>上一章</small><?= e($prev['title']) ?></span></a>
      <?php else: ?>
        <span class="reader-nav-btn is-disabled"><?= icon('left') ?><span><small>上一章</small>已经是第一章</span></span>
      <?php endif; ?>
      <?php if ($nextUrl): ?>
        <a class="reader-nav-btn is-next" href="<?= e($nextUrl) ?>"><span><small>下一章</small><?= e($next['title']) ?></span><?= icon('right') ?></a>
      <?php else: ?>
        <span class="reader-nav-btn is-next is-disabled"><span><small>下一章</small>已是最新</span><?= icon('right') ?></span>
      <?php endif; ?>
    </nav>
  </div>

  <aside class="chapter-drawer" id="chapterDrawer" aria-label="章节目录" hidden>
    <div class="drawer-head">
      <span class="drawer-title"><?= e($book['title']) ?></span>
      <button class="icon-btn" type="button" data-close="chapters" aria-label="关闭"><?= icon('close') ?></button>
    </div>
    <ol class="chapter-list chapter-list-sm">
      <?php foreach ($chapters as $i => $ch): ?>
        <li>
          <a class="chapter-item <?= (int) $ch['id'] === (int) $chapter['id'] ? 'is-active' : '' ?>"
             href="<?= e(url('book/' . $book['id'] . '/' . $ch['id'] . '.html')) ?>">
            <span class="chapter-index"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
            <span class="chapter-name"><?= e($ch['title']) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ol>
  </aside>
</div>

<dialog class="sheet" id="readerSheet" aria-label="阅读设置">
  <div class="sheet-head">
    <h3>阅读设置</h3>
    <button class="icon-btn" type="button" data-close="reader-settings" aria-label="关闭"><?= icon('close') ?></button>
  </div>
  <div class="sheet-body">
    <div class="field">
      <span class="field-label">字号</span>
      <div class="segmented" role="group" data-reader-size>
        <button type="button" data-size="sm">小</button>
        <button type="button" data-size="md">中</button>
        <button type="button" data-size="lg">大</button>
      </div>
    </div>
    <div class="field">
      <span class="field-label">背景</span>
      <div class="segmented" role="group" data-reader-bg>
        <button type="button" data-bg="paper">纸白</button>
        <button type="button" data-bg="sepia">米黄</button>
        <button type="button" data-bg="dark">夜间</button>
      </div>
    </div>
  </div>
</dialog>

<div class="container">
  <?php \App\Lib\View::partial('front/partials/comments', [
      'comments'     => $comments,
      'commentCount' => $commentCount,
      'targetType'   => 'chapter',
      'targetId'     => (int) $chapter['id'],
      'canComment'   => $canComment,
  ]); ?>
</div>

<div class="reader-bottom mobile-bar">
  <?php if ($prevUrl): ?>
    <a class="rb-item" href="<?= e($prevUrl) ?>"><?= icon('left') ?><span>上一章</span></a>
  <?php else: ?>
    <span class="rb-item is-disabled"><?= icon('left') ?><span>上一章</span></span>
  <?php endif; ?>
  <button class="rb-item" type="button" data-open="chapters"><?= icon('menu') ?><span>目录</span></button>
  <?php if ($nextUrl): ?>
    <a class="rb-item" href="<?= e($nextUrl) ?>"><span>下一章</span><?= icon('right') ?></a>
  <?php else: ?>
    <span class="rb-item is-disabled"><span>下一章</span><?= icon('right') ?></span>
  <?php endif; ?>
</div>
