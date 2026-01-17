

# Post Extras Manager

> A lightweight WordPress plugin to dynamically insert extended content—such as screenshots, ratings, and more—into posts using placeholder syntax.

[![WordPress Plugin](https://img.shields.io/badge/WordPress-Plugin-blue?logo=wordpress)](https://wordpress.org/)
[![License](https://img.shields.io/badge/License-GPL%20v2+-green.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

## 📌 Overview

**Post Extras Manager** is a WordPress plugin designed for content-heavy websites—such as web directories, software repositories, or review platforms. It stores structured post metadata (e.g., screenshots, ratings, video links) in a dedicated database table and automatically replaces simple **placeholders** like `{{SCREEN_SHOT}}` with real content when the post is displayed.

Ideal for scenarios requiring bulk data import and dynamic rendering, such as:  
✅ Website screenshots on a directory site  
✅ Download links and user ratings on a software hub  
✅ Preview images for media or product listings

---

## ✨ Key Features

- **Automatic Placeholder Replacement**: Use placeholders like `{{SITE_URL}}` or `{{SCREEN_SHOT}}` in post content—they’re rendered dynamically on the frontend.
- **High Performance**: Replacement logic only runs on specific post types (e.g., `sites`), minimizing overhead.
- **Lazy-Loading Ready**: Generated `<img>` tags use `data-src` + a low-quality placeholder, compatible with most lazy-load plugins.
- **Developer-Friendly API**:
  - Static methods like `upsert()`, `get()`, and `delete()` for external scripts or crawlers
  - Supports batch operations (`batch_upsert`)
  - Automatic cache invalidation for data consistency

---

## 🔧 Supported Placeholders (Current)

| Placeholder | Description | Data Source |
|------------|-------------|-------------|
| `{{SITE_URL}}` | Target website URL | Custom field `_sites_link` |
| `{{SCREEN_SHOT}}` | Website screenshot as `<img>` tag | Database table `wp_post_extras` |
| `{{SOURCE_SITE}}` | Current WordPress site name | `get_bloginfo('name')` |

> 💡 Additional placeholders (e.g., `{{RATING}}`, `{{VIDEO_URL}}`) are pre-defined in the code—just uncomment to enable.

---

## 🛠 Developer API (External Usage)

The plugin exposes clean PHP methods for integration with custom scripts, crawlers, or WP-CLI:

```php
// Insert or update a single record
Post_Extras_Manager::upsert(123, [
    'screenshot_url' => 'screenshots/example.jpg',
    'screenshot_width' => 1253,
    'screenshot_height' => 536,
    'rating' => 8.5
]);

// Retrieve data
$data = Post_Extras_Manager::get(123);

// Batch import
$items = [
    124 => ['screenshot_url' => 'a.jpg', 'rating' => 9.0],
    125 => ['screenshot_url' => 'b.jpg', 'rating' => 7.8]
];
Post_Extras_Manager::batch_upsert($items);

// Delete record
Post_Extras_Manager::delete(123);
```

> ✅ All methods handle SQL escaping and cache cleanup automatically—safe and reliable.

---

## 📂 Database Schema

The plugin auto-creates its table on activation (no manual setup needed):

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

## ⚙️ Installation & Usage

1. Upload the plugin folder to `/wp-content/plugins/post-extras-manager/`
2. Activate it via **Plugins > Installed Plugins** in your WordPress admin
3. Use placeholders (e.g., `{{SCREEN_SHOT}}`) in your post content
4. (Optional) Use the PHP API to import data programmatically

> 🔔 Note: Placeholder replacement currently only triggers on posts of type `sites` (see `is_singular('sites')`). Modify the source if you need to support other post types.

---

## 📄 License

This plugin is open-sourced under the **GNU General Public License v2.0 or later**.

---

## 🙌 Acknowledgements

- Developed and maintained by [qianliu.com](https://qianliu.com)  
- Built to power [QianLiu Navigation](https://qianliu.com), a clean Chinese web directory

---

✨ **Star ⭐ this repo if you find it useful!**  
Contributions, bug reports, and feature suggestions are always welcome. If you're building a data-driven WordPress site, this plugin can help streamline your content workflow.
