<?php
/**
 * Plugin Name: 文章扩展内容管理
 * Plugin URI: https://qianliu.com
 * Description: 管理文章的扩展内容（截图、评分等），支持占位符替换
 * Version: 1.0.0
 * Author: qianliu.com
 * License: GPL v2 or later
 * Text Domain: post-extras-manager
 */

// 防止直接访问
if (!defined('ABSPATH')) {
    exit;
}

class Post_Extras_Manager {
    
    private $table_name;
    private static $instance = null;
    
    /**
     * 获取单例
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 构造函数
     */
    private function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'post_extras';
        
        // 添加内容过滤器
        add_filter('the_content', array($this, 'replace_placeholders'), 10);
        
        // 清除缓存
        add_action('save_post', array($this, 'clear_cache'));
        add_action('updated_post_meta', array($this, 'clear_cache'));
    }
    
    /**
     * 替换占位符主函数
     */
    public function replace_placeholders($content) {
        // 只在文章页面执行
        if (!is_singular('sites')) {
            return $content;
        }
        
        $post_id = get_the_ID();
        
        // 检查是否包含占位符（性能优化）
        if (strpos($content, '{{') === false) {
            return $content;
        }
        
        $replacements = array();
        
        // 1. {{SITE_URL}} - 自定义字段 _sites_link
        if (strpos($content, '{{SITE_URL}}') !== false) {
            $site_url = get_post_meta($post_id, '_sites_link', true);
            if ($site_url) {
                $replacements['{{SITE_URL}}'] = esc_url($site_url);
            }
        }
        
        // 2. {{SCREEN_SHOT}} - 截图img标签
        if (strpos($content, '{{SCREEN_SHOT}}') !== false) {
            $screenshot_html = $this->get_screenshot_html($post_id);
            if ($screenshot_html) {
                $replacements['{{SCREEN_SHOT}}'] = $screenshot_html;
            }
        }

        // 2. {{SCREEN_SHOT}} - 截图img标签（没有时也替换为空）
        if (strpos($content, '{{SCREEN_SHOT}}') !== false) {
            $screenshot_html = $this->get_screenshot_html($post_id);
            $replacements['{{SCREEN_SHOT}}'] = $screenshot_html; // 即使为空也替换
        }
        
        // 3. {{SOURCE_SITE}} - 本站名称
        if (strpos($content, '{{SOURCE_SITE}}') !== false) {
            $replacements['{{SOURCE_SITE}}'] = get_bloginfo('name');
        }
        
        /*
        // 4. {{RATING}} - 评分
        if (strpos($content, '{{RATING}}') !== false) {
            $rating = $this->get_field($post_id, 'rating');
            if ($rating !== null) {
                $replacements['{{RATING}}'] = esc_html($rating);
            }
        }
        
        // 5. {{VIDEO_URL}} - 视频链接
        if (strpos($content, '{{VIDEO_URL}}') !== false) {
            $video_url = $this->get_field($post_id, 'video_url');
            if ($video_url) {
                $replacements['{{VIDEO_URL}}'] = esc_url($video_url);
            }
        }
        
        // 6. {{DOWNLOAD_URL}} - 下载地址
        if (strpos($content, '{{DOWNLOAD_URL}}') !== false) {
            $download_url = $this->get_field($post_id, 'download_url');
            if ($download_url) {
                $replacements['{{DOWNLOAD_URL}}'] = esc_url($download_url);
            }
        }
        */
        
        // 执行替换
        if (!empty($replacements)) {
            $content = str_replace(
                array_keys($replacements),
                array_values($replacements),
                $content
            );
        }
        
        return $content;
    }
    
    /**
     * 生成截图HTML标签
     */
    private function get_screenshot_html($post_id) {
        global $wpdb;
        
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT screenshot_url, screenshot_width, screenshot_height 
             FROM {$this->table_name} 
             WHERE post_id = %d 
             AND screenshot_url IS NOT NULL 
             AND screenshot_url != ''",
            $post_id
        ));
        
        if (!$row || empty($row->screenshot_url)) {
            return '';
        }
        
        // 文章标题
        $post_title = get_the_title($post_id);
        $alt_title = esc_attr($post_title . '插图');
        
        // 占位图
        $placeholder_img = get_template_directory_uri() . '/images/t.png';
        if (!file_exists(get_template_directory() . '/images/t.png')) {
            $placeholder_img = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
        }
        
        // 计算缩放后的尺寸（800/1300 比例）
        $scale_ratio = 1000 / 1300;
        $scaled_width = 0;
        $scaled_height = 0;
        
        if ($row->screenshot_width > 0) {
            $scaled_width = round($row->screenshot_width * $scale_ratio);
        }
        if ($row->screenshot_height > 0) {
            $scaled_height = round($row->screenshot_height * $scale_ratio);
        }
        
        // 构建img标签
        $html = '<img';
        $html .= ' decoding="async"';
        $html .= ' data-src="/wp-content/uploads/' . $row->screenshot_url . '"';
        $html .= ' src="' . esc_url($placeholder_img) . '"';
        
        if ($scaled_width > 0) {
            $html .= ' width="' . intval($scaled_width) . '"';
        }
        if ($scaled_height > 0) {
            $html .= ' height="' . intval($scaled_height) . '"';
        }
        
        $html .= ' class="alignnone size-full wp-image-' . $post_id . '"';
        $html .= ' title="' . $alt_title . '"';
        $html .= ' alt="' . $alt_title . '"';
        $html .= ' />';
        
        return $html;
    }
    
    /**
     * 获取字段值
     */
    private function get_field($post_id, $field_name) {
        global $wpdb;
        
        $allowed = array('rating', 'video_url', 'download_url', 'custom_field_1', 'custom_field_2', 'custom_field_3');
        
        if (!in_array($field_name, $allowed)) {
            return null;
        }
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT {$field_name} FROM {$this->table_name} WHERE post_id = %d",
            $post_id
        ));
    }
    
    /**
     * 清除缓存
     */
    public function clear_cache($post_id) {
        wp_cache_delete($post_id, 'post_extras');
    }
    
    /**
     * ========================================
     * 公共方法：供外部程序调用
     * ========================================
     */
    
    /**
     * 插入或更新扩展数据
     * 
     * @param int $post_id 文章ID
     * @param array $data 数据数组
     * @return bool 成功返回true，失败返回false
     */
    public static function upsert($post_id, $data) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'post_extras';
        
        // 允许的字段
        $allowed = array(
            'screenshot_url', 'screenshot_width', 'screenshot_height',
            'rating', 'video_url', 'download_url',
            'custom_field_1', 'custom_field_2', 'custom_field_3'
        );
        
        // 过滤数据
        $insert_data = array('post_id' => intval($post_id));
        foreach ($data as $key => $value) {
            if (in_array($key, $allowed)) {
                $insert_data[$key] = $value;
            }
        }
        
        // 检查是否已存在
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table_name} WHERE post_id = %d",
            $post_id
        ));
        
        if ($exists) {
            // 更新
            $result = $wpdb->update(
                $table_name,
                $insert_data,
                array('post_id' => $post_id),
                self::get_formats($insert_data),
                array('%d')
            );
        } else {
            // 插入
            $result = $wpdb->insert(
                $table_name,
                $insert_data,
                self::get_formats($insert_data)
            );
        }
        
        // 清除缓存
        wp_cache_delete($post_id, 'post_extras');
        
        return $result !== false;
    }
    
    /**
     * 获取扩展数据
     * 
     * @param int $post_id 文章ID
     * @return array|null 数据数组或null
     */
    public static function get($post_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'post_extras';
        
        $data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE post_id = %d",
            $post_id
        ), ARRAY_A);
        
        return $data ? $data : null;
    }
    
    /**
     * 删除扩展数据
     * 
     * @param int $post_id 文章ID
     * @return bool 成功返回true
     */
    public static function delete($post_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'post_extras';
        
        $result = $wpdb->delete(
            $table_name,
            array('post_id' => $post_id),
            array('%d')
        );
        
        wp_cache_delete($post_id, 'post_extras');
        
        return $result !== false;
    }
    
    /**
     * 批量插入数据
     * 
     * @param array $items 数据数组，格式：array(post_id => array('screenshot_url' => '...', ...))
     * @return int 成功插入的数量
     */
    public static function batch_upsert($items) {
        $count = 0;
        foreach ($items as $post_id => $data) {
            if (self::upsert($post_id, $data)) {
                $count++;
            }
        }
        return $count;
    }
    
    /**
     * 获取格式数组（用于wpdb）
     */
    private static function get_formats($data) {
        $formats = array();
        foreach ($data as $key => $value) {
            if (in_array($key, array('post_id', 'screenshot_width', 'screenshot_height'))) {
                $formats[] = '%d';
            } elseif ($key == 'rating') {
                $formats[] = '%f';
            } else {
                $formats[] = '%s';
            }
        }
        return $formats;
    }
}

// 初始化插件
Post_Extras_Manager::get_instance();


/**
 * ========================================
 * 外部程序调用示例
 * ========================================
 */

/**
 * 示例1：插入单条数据
 */
function example_insert_single() {
    $post_id = 123;
    
    $data = array(
        'screenshot_url' => 'https://example.com/screenshot.jpg',
        'screenshot_width' => 1253,
        'screenshot_height' => 536,
        'rating' => 8.5
    );
    
    $result = Post_Extras_Manager::upsert($post_id, $data);
    
    if ($result) {
        echo "保存成功\n";
    } else {
        echo "保存失败\n";
    }
}

/**
 * 示例2：获取数据
 */
function example_get_data() {
    $post_id = 123;
    
    $data = Post_Extras_Manager::get($post_id);
    
    if ($data) {
        echo "截图URL: " . $data['screenshot_url'] . "\n";
        echo "评分: " . $data['rating'] . "\n";
    } else {
        echo "没有数据\n";
    }
}

/**
 * 示例3：批量导入（适合外部脚本）
 */
function example_batch_import() {
    $items = array(
        123 => array(
            'screenshot_url' => 'https://example.com/img1.jpg',
            'screenshot_width' => 1200,
            'screenshot_height' => 800,
            'rating' => 7.5
        ),
        124 => array(
            'screenshot_url' => 'https://example.com/img2.jpg',
            'screenshot_width' => 1920,
            'screenshot_height' => 1080,
            'rating' => 9.0
        ),
        125 => array(
            'screenshot_url' => 'https://example.com/img3.jpg',
            'screenshot_width' => 1600,
            'screenshot_height' => 900
        )
    );
    
    $count = Post_Extras_Manager::batch_upsert($items);
    
    echo "成功导入 {$count} 条数据\n";
}

/**
 * 示例4：更新数据（只更新部分字段）
 */
function example_update_partial() {
    $post_id = 123;
    
    // 只更新评分，不影响其他字段
    $data = array(
        'rating' => 9.5
    );
    
    Post_Extras_Manager::upsert($post_id, $data);
}

/**
 * 示例5：删除数据
 */
function example_delete() {
    $post_id = 123;
    Post_Extras_Manager::delete($post_id);
    echo "删除成功\n";
}

/**
 * 示例6：命令行批量导入（适合大量数据）
 * 使用方法：php -r "require 'wp-load.php'; batch_import_from_csv('data.csv');"
 */
function batch_import_from_csv($csv_file) {
    if (!file_exists($csv_file)) {
        die("文件不存在\n");
    }
    
    $handle = fopen($csv_file, 'r');
    $count = 0;
    
    // 跳过标题行
    fgetcsv($handle);
    
    while (($row = fgetcsv($handle)) !== false) {
        list($post_id, $url, $width, $height, $rating) = $row;
        
        $data = array(
            'screenshot_url' => $url,
            'screenshot_width' => intval($width),
            'screenshot_height' => intval($height),
            'rating' => floatval($rating)
        );
        
        if (Post_Extras_Manager::upsert($post_id, $data)) {
            $count++;
        }
    }
    
    fclose($handle);
    echo "导入完成，共 {$count} 条\n";
}
