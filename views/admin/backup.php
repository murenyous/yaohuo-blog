<?php
/**
 * 后台：数据备份
 */
$human = static function (int $bytes): string {
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
};
?>
<div class="admin-page-head">
  <div>
    <h2 class="admin-h2">数据备份</h2>
    <p class="admin-muted">备份包含数据库 SQL 与 uploads 目录，可直接下载保存。</p>
  </div>
  <div class="admin-actions">
    <form method="post" action="<?= e(admin_url('backup/create')) ?>" data-confirm="现在创建一份完整备份？数据量大时需要等一会儿。">
      <?= csrf_field() ?>
      <button class="btn btn-primary btn-sm" type="submit"><?= icon('download') ?>立即备份</button>
    </form>
  </div>
</div>

<?php if (!$files): ?>
  <div class="empty-block">
    <?= icon('download') ?>
    <p>还没有备份。建议每周点一次「立即备份」，然后下载到本地。</p>
  </div>
<?php else: ?>
  <div class="table-card">
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>备份文件</th><th>大小</th><th>时间</th><th style="text-align:right">操作</th></tr></thead>
        <tbody>
          <?php foreach ($files as $file): ?>
            <tr>
              <td><strong><?= e($file['name']) ?></strong></td>
              <td class="num"><?= e($human((int) $file['size'])) ?></td>
              <td class="num"><?= e(date('Y-m-d H:i:s', (int) $file['time'])) ?></td>
              <td>
                <div class="row-actions">
                  <a class="btn btn-sm" href="<?= e(admin_url('backup/download?file=' . rawurlencode($file['name']))) ?>"><?= icon('download') ?>下载</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="panel" style="margin-top:16px">
  <header class="panel-head"><h3>怎么恢复</h3></header>
  <ol class="admin-muted" style="line-height:2;padding-left:20px;list-style:decimal">
    <li>在宝塔「数据库」里新建一个空库，用 phpMyAdmin 导入备份包里的 <code>database.sql</code>。</li>
    <li>把备份包里的 <code>uploads</code> 目录覆盖到站点根目录。</li>
    <li>检查 <code>config.php</code> 中的数据库连接信息是否与恢复后的库一致。</li>
    <li>如果换了域名，登录后台 → 站点设置 → 站点地址，改完保存。</li>
  </ol>
</div>
