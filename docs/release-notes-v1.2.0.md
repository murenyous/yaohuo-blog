## 夭获博客 v1.2.0

一个装在宝塔上的个人全栈博客：原生 PHP 8.2 + MySQL，零 Composer 依赖，上传即用；前台 Material 3 Expressive 风格。

- 🌐 在线演示：https://blog.lxlovo.top/
- 📦 本页下方 Assets 可下载 `yaohuo-blog-v1.2.zip`
- 📖 部署文档：[docs/02-部署文档.md](https://github.com/murenyous/yaohuo-blog/blob/main/docs/02-部署文档.md)

### 本次更新

**友链申请与审核**

- 前台 `/links` 页可提交友链申请：网站名、网址、头像链接、简介、友链页地址、邮箱
- 提交前必须勾选「已加好本站友链」
- 服务器自动抓取对方友链页，检测是否包含本站域名，后台显示 ✅ / ⚠️ / ❓
- 后台「友链 → 待审申请」：通过 / 拒绝 / 重新检测 / 删除，通过后前台立即展示
- 后台添加友链支持直接填头像图片链接

**邮件通知**

- 内置 SMTP 发信（无 Composer 依赖），默认 QQ 邮箱 `smtp.qq.com:465 SSL`
- 友链申请、评论待审时提醒站长，可在后台分别开关
- 支持「保存并发送测试邮件」

**开源与页脚**

- 页脚站点名与 GitHub 链接指向仓库地址，可在后台修改
- 新增 `LICENSE`（MIT）、`.gitignore`

### 服务器要求

| 项目 | 最低 | 推荐 |
| --- | --- | --- |
| CPU / 内存 | 1 核 1 GB | 2 核 2 GB |
| 磁盘 | 200 MB（不含图片） | 1 GB 起 |
| PHP | 8.1（`pdo_mysql` `mbstring` `gd`） | 8.2 |
| 数据库 | MySQL 5.7 / MariaDB 10.4 | MySQL 8.0 |
| Web | Nginx / Apache | 宝塔 + Nginx |

### 安装

1. 上传 `yaohuo-blog-v1.2.zip` 到站点根目录解压
2. 浏览器访问 `https://你的域名/install.php`
3. 填数据库信息 → 设置站点与管理员 → 完成
4. **删除 `install.php`**，配置伪静态，开启 HTTPS

### 从 v1.1 升级

覆盖 `app/`、`lib/`、`views/`、`assets/`（保留 `config.php`、`uploads/`、`storage/`），访问一次前台即自动建表升级，无需手动执行 SQL。
