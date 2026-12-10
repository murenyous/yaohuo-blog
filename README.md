# 夭获博客 (yaohuo-blog)

一个装在宝塔上的个人全栈博客：**原生 PHP 8.2 + MySQL，零 Composer 依赖，上传即用**，
前台为 Material 3 Expressive 风格，后台可视化写作，同时支持小说连载、摄影相册与作品集。

---

## 特性

- **文章**：Markdown / 富文本双模式，实时预览、草稿、定时发布、置顶、私密
- **小说连载**：书 → 章节两级结构，单章翻页、目录抽屉、进度记忆、每章评论区，支持 txt / zip 批量导入
- **摄影**：相册 + 瀑布流 + 灯箱，自动缩略图
- **作品集**：项目卡片、技术栈标签、演示/源码链接
- **评论**：匿名评论 + 审核，后台可切换 匿名/需登录/关闭；文章与章节共用一套
- **友链**：访客可提交申请（头像支持直接填图片链接），提交时自动抓取对方友链页检测回链，后台一键通过/拒绝
- **邮件通知**：内置 SMTP 发信（默认 QQ 邮箱），友链申请、评论待审时提醒站长；可发测试邮件
- **搜索**：标题、摘要、正文模糊搜索，命中高亮，记录搜索词
- **统计**：PV/UV、14 日趋势、阅读排行、来源、设备、搜索词（自建，无第三方）
- **外观**：10 套 MD3 配色 + 自定义主色，明暗切换，读者偏好存本地，可一键恢复默认
- **SEO**：RSS、sitemap、OG 卡片、JSON-LD 结构化数据、伪静态
- **备份**：一键打包数据库 SQL + uploads，直接下载
- **开源**：MIT 协议，页脚站点名链到 GitHub 仓库，地址可在后台修改

## 技术栈

| 层 | 选型 |
| --- | --- |
| 语言 | PHP 8.1+（推荐 8.2） |
| 数据库 | MySQL 5.7+ / MariaDB 10.4+，utf8mb4 |
| 前端 | 原生 CSS（MD3 tokens）+ 原生 JS，无构建步骤 |
| 第三方 | Parsedown、Prism.js、KaTeX（全部本地内置，断网可用） |
| 部署 | 宝塔 + Nginx / Apache |

## 目录结构

```
yaohuo-blog/
├─ index.php          唯一的入口
├─ install.php        安装向导（安装后请删除）
├─ config.php         数据库/站点配置（安装时生成，勿提交）
├─ app/
│  ├─ routes.php      路由表
│  ├─ Controllers/    前台 + 后台控制器
│  └─ Models/         数据模型
├─ lib/               路由、数据库、视图、上传、Markdown、配色等核心
├─ views/             模板（front/ 前台，admin/ 后台）
├─ assets/
│  ├─ css/md3e.css    设计系统
│  ├─ css/admin.css   后台样式
│  ├─ js/app.js       前台交互
│  ├─ js/admin.js     后台交互与编辑器
│  └─ vendor/         Parsedown / Prism / KaTeX
├─ uploads/           上传文件（按年月分目录）
├─ storage/           日志、缓存、备份
├─ install/schema.sql 建表脚本
└─ docs/              需求确认书、部署文档
```

## 本地开发

需要 PHP 8.2（含 pdo_mysql / mbstring / gd / fileinfo）与 MySQL：

```bash
# 1. 建库
mysql -u root -e "CREATE DATABASE yaohuo_blog CHARACTER SET utf8mb4"

# 2. 起一个开发服务器（用仓库里的路由脚本，支持伪静态路径）
php -S 127.0.0.1:8088 dev/router.php

# 3. 浏览器打开 http://127.0.0.1:8088/install.php 走安装
```

> `dev/` 目录只用于本地开发，部署时不需要上传。

## 部署

见 [docs/02-部署文档.md](docs/02-部署文档.md)，包含宝塔建站、PHP 扩展、伪静态、HTTPS、备份恢复与常见报错。

## 安全说明

- 全站 CSRF Token、PDO 预处理、输出转义、`password_hash`
- 上传白名单 + 随机文件名 + 上传目录禁止执行 PHP（`.htaccess` / Nginx 规则）
- 登录失败限流（10 分钟 6 次）
- 后台地址可在 `config.php` 中修改（`admin_path`）

## 许可

程序代码可自由使用与修改；内置的 Parsedown（MIT）、Prism.js（MIT）、KaTeX（MIT）遵循各自许可证。
