# 夭获博客 (yaohuo-blog)

<p align="center">
  <a href="https://blog.lxlovo.top/"><img alt="在线演示" src="https://img.shields.io/badge/🌐_在线演示-blog.lxlovo.top-9A3E2E?style=for-the-badge"></a>
  <a href="https://github.com/murenyous/yaohuo-blog/releases/latest"><img alt="下载压缩包" src="https://img.shields.io/badge/⬇️_下载压缩包-最新版本-2E6B4F?style=for-the-badge"></a>
  <a href="https://github.com/murenyous/yaohuo-blog/blob/main/LICENSE"><img alt="License" src="https://img.shields.io/badge/License-MIT-blue?style=for-the-badge"></a>
</p>

一个装在宝塔上的个人全栈博客：**原生 PHP 8.2 + MySQL，零 Composer 依赖，上传即用**，
前台为 Material 3 Expressive 风格，后台可视化写作，同时支持小说连载、摄影相册与作品集。

- 🌐 演示站点：**https://blog.lxlovo.top/**
- ⬇️ 压缩包下载：**[Releases](https://github.com/murenyous/yaohuo-blog/releases/latest)**（`yaohuo-blog-v1.5.2.zip`，解压即用）
- 📖 部署文档：[docs/02-部署文档.md](docs/02-部署文档.md)

---

## 服务器要求

| 项目 | 最低配置 | 推荐 |
| --- | --- | --- |
| CPU / 内存 | 1 核 1 GB | 2 核 2 GB 及以上 |
| 磁盘 | 200 MB（不含图片） | 1 GB 起，随图片增长 |
| 系统 | Linux（CentOS / Ubuntu / Debian） | 任意常见发行版 |
| Web 服务器 | Nginx 1.20+ 或 Apache 2.4+ | Nginx + 宝塔面板 |
| PHP | **8.1**（需 `pdo_mysql`、`mbstring`、`gd`） | **8.2** |
| 数据库 | MySQL **5.7** / MariaDB 10.4 | MySQL 8.0 / MariaDB 10.6 |
| 其他扩展 | `openssl`、`curl`（可选：`zip`、`exif`、`fileinfo`） | 全部开启 |
| 备案 | 香港 / 海外服务器无需备案 | — |

> 1 核 1G 的轻量云服务器足够跑个人博客（日均几千 PV）；图片多的话注意磁盘和带宽。
> 国内服务器需要先完成 ICP 备案，域名才能访问 80/443。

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
- **外观**：10 套 MD3 配色 + 自定义主色，统一在后台配置；读者可切换明暗，偏好存本地
- **手机端**：右上角侧边栏（搜索 + 全部栏目），无底部 tab；文章底部「目录/分享」，章节底部翻页条；阅读器沉浸模式
- **页面转场**：View Transitions 淡入淡出（Chrome/Edge），其他浏览器降级为淡出
- **SEO**：RSS、sitemap、OG 卡片、JSON-LD 结构化数据、伪静态
- **备份**：一键打包数据库 SQL + uploads，直接下载
- **开源**：MIT 协议，**保留署名即可自由修改、商用、闭源分发**；页脚站点名链到 GitHub 仓库，地址可在后台修改

## 更新日志

| 版本 | 内容 |
| --- | --- |
| **v1.6** | 备案文字与链接可自定义；新增 RSS 订阅页（查看内容 / 复制地址） |
| **v1.5.2** | 桌面书架改 2 列横卡；桌面恢复顶部导航，手机端侧边栏导航；页面转场动画 |
| v1.4 | 手机端详情页返回键、底部操作条、章节翻页条、表格横滑 |
| v1.3 | 手机端 UI 重做：紧凑 Hero、横排书卡、沉浸阅读器、分类横滑 |
| v1.2 | 友链申请（回链检测 + 邮件通知）、升级器 |

详见 [docs/07-更新说明-v1.5.md](docs/07-更新说明-v1.5.md)、[docs/06-更新说明-v1.4.md](docs/06-更新说明-v1.4.md)、[docs/05-更新说明-v1.3.md](docs/05-更新说明-v1.3.md)。

## 许可协议

本项目采用 **MIT License**，一句话总结：**保留作者署名，其余随便改。**

- ✅ 可以自由使用、修改、删除任意代码
- ✅ 可以商用、可以闭源分发、可以拿去二次开发
- ✅ 可以替换主题、增删功能，不需要公开你的改动
- ⚠️ 唯一要求：保留原作者的版权声明与许可声明（即 `LICENSE` 文件，或源码中的版权注释）

```
Copyright (c) 2026 夭获博客 (murenyous) · https://blog.lxlovo.top
```

完整条款见 [LICENSE](LICENSE)。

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
