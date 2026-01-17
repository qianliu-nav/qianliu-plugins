
# 文章扩展内容管理（Post Extras Manager）

> 一个轻量级 WordPress 插件，用于在文章中通过占位符动态插入截图、评分等扩展内容。

[![WordPress Plugin](https://img.shields.io/badge/WordPress-Plugin-blue?logo=wordpress)](https://wordpress.org/)
[![License](https://img.shields.io/badge/License-GPL%20v2+-green.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

## 📌 简介

**文章扩展内容管理** 是一款专为内容型网站（如导航站、资源站、评测站）设计的 WordPress 插件。它允许你将文章的**扩展数据**（如截图、评分、视频链接等）存储在独立数据库表中，并通过简单的 **占位符语法**（如 `{{SCREEN_SHOT}}`）在文章正文中自动替换为实际内容。

特别适用于需要批量导入结构化数据并动态渲染的场景，例如：  
✅ 网址导航站的网站截图  
✅ 软件资源站的下载地址与评分  
✅ 影视站的视频预览图

---

## ✨ 核心功能

- **占位符自动替换**：在文章内容中使用 `{{SITE_URL}}`、`{{SCREEN_SHOT}}` 等占位符，发布后自动渲染为真实内容
- **高性能设计**：仅在指定文章类型（如 `sites`）中执行替换，避免全局性能损耗
- **懒加载支持**：截图 `<img>` 标签默认使用 `data-src` + 占位图，兼容主流懒加载插件
- **开发者友好**：
  - 提供 `upsert()`、`get()`、`delete()` 等静态方法，便于外部脚本或爬虫程序调用
  - 支持批量导入（`batch_upsert`）
  - 自动清除缓存，确保数据实时性

---

## 🔧 当前支持的占位符

| 占位符 | 说明 | 数据来源 |
|--------|------|--------|
| `{{SITE_URL}}` | 目标网站链接 | 自定义字段 `_sites_link` |
| `{{SCREEN_SHOT}}` | 网站截图（`<img>` 标签） | 数据库表 `wp_post_extras` |
| `{{SOURCE_SITE}}` | 当前 WordPress 站点名称 | `get_bloginfo('name')` |

> 💡 其他字段（如 `{{RATING}}`、`{{VIDEO_URL}}`）已在代码中预留，取消注释即可启用。

---

## 🛠 开发者 API（外部调用）

插件提供简洁的 PHP 接口，方便在自定义脚本、爬虫或 WP-CLI 命令中操作数据：

```php
// 插入/更新单条数据
Post_Extras_Manager::upsert(123, [
    'screenshot_url' => 'screenshots/example.jpg',
    'screenshot_width' => 1253,
    'screenshot_height' => 536,
    'rating' => 8.5
]);

// 获取数据
$data = Post_Extras_Manager::get(123);

// 批量导入
$items = [
    124 => ['screenshot_url' => 'a.jpg', 'rating' => 9.0],
    125 => ['screenshot_url' => 'b.jpg', 'rating' => 7.8]
];
Post_Extras_Manager::batch_upsert($items);

// 删除
Post_Extras_Manager::delete(123);
```

> ✅ 所有方法均自动处理数据库转义与缓存清理，安全可靠。

---

## 📂 数据库结构

插件会在激活时自动创建表（无需手动操作）：

```sql
wp_post_extras (
    id BIGINT AUTO_INCREMENT,
    post_id BIGINT NOT NULL,
    screenshot_url VARCHAR(255),
    screenshot_width INT,
    screenshot_height INT,
    rating FLOAT,
    video_url VARCHAR(255),
    download_url VARCHAR(255),
    custom_field_1 TEXT,
    custom_field_2 TEXT,
    custom_field_3 TEXT,
    PRIMARY KEY (id),
    UNIQUE KEY (post_id)
)
```

---

## ⚙️ 安装与使用

1. 将插件文件夹上传至 `/wp-content/plugins/post-extras-manager/`
2. 在 WordPress 后台 **插件 > 已安装插件** 中启用
3. 在文章编辑器中使用占位符（如 `{{SCREEN_SHOT}}`）
4. （可选）通过外部脚本调用 API 批量写入数据

> 🔔 注意：当前占位符替换仅对文章类型为 `sites` 的页面生效（见 `is_singular('sites')`）。如需修改，请调整插件源码或联系作者。

---

## 📄 许可证

本插件基于 **GNU General Public License v2.0 or later** 开源。

---

## 🙌 致谢

- 插件由 [千流导航](https://qianliu.com) 开发维护
- 灵感来源于千流导航（[qianliu.com](https://qianliu.com)）的实际业务需求

---

✨ **欢迎 Star ⭐、提交 Issue 或 PR！**  
如果你也在构建内容密集型 WordPress 站点，这个插件或许能帮你大幅提升内容管理效率。
