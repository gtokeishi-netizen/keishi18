<?php
/**
 * Grant Insight Perfect - Functions File (Consolidated & Clean Edition)
 * 
 * Simplified structure with consolidated files in single /inc/ directory
 * - Removed unused code and duplicate functionality
 * - Merged related files for better organization
 * - Eliminated folder over-organization
 * 
 * @package Grant_Insight_Perfect
 * @version 9.0.0 (Consolidated Edition)
 */

// セキュリティチェック
if (!defined('ABSPATH')) {
    exit;
}

// テーマバージョン定数（統合改善版）
if (!defined('GI_THEME_VERSION')) {
    define('GI_THEME_VERSION', '10.0.0-unified');
}
if (!defined('GI_THEME_PREFIX')) {
    define('GI_THEME_PREFIX', 'gi_');
}

// 統合されたファイルの読み込み（シンプルな配列）
$inc_dir = get_template_directory() . '/inc/';

$required_files = array(
    // Core files
    'theme-foundation.php',        // テーマ設定、投稿タイプ、タクソノミー
    'data-processing.php',         // データ処理・ヘルパー関数
    
    // Admin & UI
    'admin-functions.php',         // 管理画面カスタマイズ + メタボックス (統合済み)
    'acf-fields.php',              // ACF設定とフィールド定義
    
    // Core functionality
    'card-display.php',            // カードレンダリング・表示機能
    // 'ajax-functions.php',       // ✅ AJAX処理 → functions.phpに統合済み（重複削除）
    'ai-functions.php',            // AI機能・検索履歴 (統合済み)
    
    // Google Sheets integration (consolidated into one file)
    'google-sheets-integration.php', // Google Sheets統合（全機能統合版）
    'safe-sync-manager.php',         // 安全同期管理システム
    'disable-auto-sync.php'          // 自動同期無効化
);

// ファイルを安全に読み込み
foreach ($required_files as $file) {
    $file_path = $inc_dir . $file;
    if (file_exists($file_path)) {
        require_once $file_path;
    } else {
        // デバッグモードの場合のみエラーログに記録
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Grant Insight: Missing required file: ' . $file);
        }
    }
}

// グローバルで使えるヘルパー関数
if (!function_exists('gi_render_card')) {
    function gi_render_card($post_id, $view = 'grid') {
        if (class_exists('GrantCardRenderer')) {
            $renderer = GrantCardRenderer::getInstance();
            return $renderer->render($post_id, $view);
        }
        
        // フォールバック
        return '<div class="grant-card-error">カードレンダラーが利用できません</div>';
    }
}

/**
 * テーマの最終初期化
 */
function gi_final_init() {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Grant Insight: Theme initialized successfully v' . GI_THEME_VERSION);
    }
}
add_action('wp_loaded', 'gi_final_init', 999);

/**
 * クリーンアップ処理
 */
function gi_theme_cleanup() {
    // 不要なオプションの削除
    delete_option('gi_login_attempts');
    delete_option('gi_mobile_cache');
    delete_transient('gi_site_stats_v2');
    
    // オブジェクトキャッシュのフラッシュ（存在する場合のみ）
    if (function_exists('wp_cache_flush')) {
        wp_cache_flush();
    }
}
add_action('switch_theme', 'gi_theme_cleanup');

/**
 * スクリプトにdefer属性を追加（最適化版）
 */
if (!function_exists('gi_add_defer_attribute')) {
    function gi_add_defer_attribute($tag, $handle, $src) {
        // 管理画面では処理しない
        if (is_admin()) {
            return $tag;
        }
        
        // WordPressコアスクリプトは除外
        if (strpos($src, 'wp-includes/js/') !== false) {
            return $tag;
        }
        
        // 既にdefer/asyncがある場合はスキップ
        if (strpos($tag, 'defer') !== false || strpos($tag, 'async') !== false) {
            return $tag;
        }
        
        // 特定のハンドルにのみdeferを追加
        $defer_handles = array(
            'gi-main-js',
            'gi-frontend-js',
            'gi-mobile-enhanced'
        );
        
        if (in_array($handle, $defer_handles)) {
            return str_replace('<script ', '<script defer ', $tag);
        }
        
        return $tag;
    }
}

// フィルターの重複登録を防ぐ
remove_filter('script_loader_tag', 'gi_add_defer_attribute', 10);
add_filter('script_loader_tag', 'gi_add_defer_attribute', 10, 3);

// ✅ 旧AJAX関数削除済み - 統合AJAX機能に移行（gi_handle_load_grants_unified使用）

/**
 * テーマのアクティベーションチェック
 */
function gi_theme_activation_check() {
    // PHP バージョンチェック
    if (version_compare(PHP_VERSION, '7.4', '<')) {
        add_action('admin_notices', function() {
            echo '<div class="notice notice-error"><p>';
            echo 'Grant Insight テーマはPHP 7.4以上が必要です。現在のバージョン: ' . PHP_VERSION;
            echo '</p></div>';
        });
    }
    
    // WordPress バージョンチェック
    global $wp_version;
    if (version_compare($wp_version, '5.8', '<')) {
        add_action('admin_notices', function() {
            echo '<div class="notice notice-warning"><p>';
            echo 'Grant Insight テーマはWordPress 5.8以上を推奨します。';
            echo '</p></div>';
        });
    }
    
    // 必須プラグインチェック（ACFなど）
    if (!class_exists('ACF') && is_admin()) {
        add_action('admin_notices', function() {
            echo '<div class="notice notice-info"><p>';
            echo 'Grant Insight テーマの全機能を利用するには、Advanced Custom Fields (ACF) プラグインのインストールを推奨します。';
            echo '</p></div>';
        });
    }
}
add_action('after_setup_theme', 'gi_theme_activation_check');

/**
 * エラーハンドリング用のグローバル関数
 */
if (!function_exists('gi_log_error')) {
    function gi_log_error($message, $context = array()) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $log_message = '[Grant Insight Error] ' . $message;
            if (!empty($context)) {
                $log_message .= ' | Context: ' . print_r($context, true);
            }
            error_log($log_message);
        }
    }
}

/**
 * 削除された機能のCronタスクを無効化
 */
add_action('init', function() {
    $deprecated_cron_hooks = array(
        'giji_auto_import_hook',        // J-Grants (削除済み)
        'gi_excel_auto_export_hook'     // Excel (削除済み)
    );
    
    foreach ($deprecated_cron_hooks as $hook) {
        wp_clear_scheduled_hook($hook);
    }
});

/**
 * テーマ設定のデフォルト値を取得
 */
if (!function_exists('gi_get_theme_option')) {
    function gi_get_theme_option($option_name, $default = null) {
        $theme_options = get_option('gi_theme_options', array());
        
        if (isset($theme_options[$option_name])) {
            return $theme_options[$option_name];
        }
        
        return $default;
    }
}

/**
 * テーマ設定を保存
 */
if (!function_exists('gi_update_theme_option')) {
    function gi_update_theme_option($option_name, $value) {
        $theme_options = get_option('gi_theme_options', array());
        $theme_options[$option_name] = $value;
        
        return update_option('gi_theme_options', $theme_options);
    }
}

/**
 * テーマのバージョンアップグレード処理
 */
function gi_theme_version_upgrade() {
    $current_version = get_option('gi_installed_version', '0.0.0');
    
    if (version_compare($current_version, GI_THEME_VERSION, '<')) {
        // 9.0.0への統合アップグレード
        if (version_compare($current_version, '9.0.0', '<')) {
            // キャッシュのクリア
            gi_theme_cleanup();
            // URLリライト更新
            flush_rewrite_rules();
        }
        
        // バージョン更新
        update_option('gi_installed_version', GI_THEME_VERSION);
        
        // アップグレード完了通知
        if (is_admin()) {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-success is-dismissible"><p>';
                echo 'Grant Insight テーマが v' . GI_THEME_VERSION . ' (Consolidated Edition) にアップグレードされました。';
                echo '</p></div>';
            });
        }
    }
}
add_action('init', 'gi_theme_version_upgrade');

/**
 * データベーステーブル作成
 */
function gi_create_database_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // AI検索履歴テーブル
    $search_history_table = $wpdb->prefix . 'gi_search_history';
    $sql1 = "CREATE TABLE IF NOT EXISTS $search_history_table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        session_id varchar(255) NOT NULL,
        user_id bigint(20) unsigned DEFAULT NULL,
        search_query text NOT NULL,
        search_filter varchar(50) DEFAULT NULL,
        results_count int(11) DEFAULT 0,
        clicked_results text DEFAULT NULL,
        created_at timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY session_id (session_id),
        KEY user_id (user_id),
        KEY created_at (created_at)
    ) $charset_collate;";
    
    // ユーザー設定テーブル
    $user_preferences_table = $wpdb->prefix . 'gi_user_preferences';
    $sql2 = "CREATE TABLE IF NOT EXISTS $user_preferences_table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        preference_key varchar(100) NOT NULL,
        preference_value text DEFAULT NULL,
        updated_at timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY user_preference (user_id, preference_key)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql1);
    dbDelta($sql2);
    
    // バージョン管理
    update_option('gi_db_version', '1.0.0');
}

// テーマ有効化時にテーブル作成
add_action('after_switch_theme', 'gi_create_database_tables');

// 既存のインストールでもテーブル作成を確認
add_action('init', function() {
    $db_version = get_option('gi_db_version', '0');
    if (version_compare($db_version, '1.0.0', '<')) {
        gi_create_database_tables();
    }
});

// デバッグ情報の出力
if (defined('WP_DEBUG') && WP_DEBUG) {
    add_action('admin_footer', function() {
        echo '<!-- Grant Insight: Consolidated version v' . GI_THEME_VERSION . ' loaded successfully -->';
        echo '<!-- Files loaded: ' . count($required_files) . ' -->';
    });
}

/**
 * =============================================================================
 * お問い合わせフォーム処理
 * =============================================================================
 */

// ✅ 旧お問い合わせフォーム処理削除済み - 必要に応じて統合AJAX機能で再実装

// ✅ 旧お問い合わせフォーム処理削除済み - 統合AJAX機能で置き換え完了
/**
 * 都道府県タームを持つ投稿に、自動的に市町村タームも追加（強化版）
 * 地域制限タイプに応じて適切な市町村タームを設定
 */
add_action('save_post_grant', 'gi_sync_prefecture_to_municipality', 20, 3);
function gi_sync_prefecture_to_municipality($post_id, $post, $update) {
    // 自動保存、リビジョン、自動下書きをスキップ
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }
    
    // 都道府県タームを取得
    $prefectures = wp_get_post_terms($post_id, 'grant_prefecture', ['fields' => 'all']);
    
    if (!empty($prefectures) && !is_wp_error($prefectures)) {
        // 地域制限タイプを確認
        $regional_limitation = get_post_meta($post_id, 'regional_limitation', true);
        
        $municipality_term_ids = [];
        
        foreach ($prefectures as $prefecture) {
            if ($regional_limitation === 'prefecture_only' || empty($regional_limitation) || $regional_limitation === 'nationwide') {
                // 都道府県レベルの助成金：都道府県名の市町村タームを自動設定
                $pref_level_slug = $prefecture->slug . '-prefecture-level';
                $pref_muni_term = get_term_by('slug', $pref_level_slug, 'grant_municipality');
                
                if (!$pref_muni_term) {
                    // 都道府県レベルの市町村タームを作成
                    $result = wp_insert_term(
                        $prefecture->name,
                        'grant_municipality',
                        [
                            'slug' => $pref_level_slug,
                            'description' => $prefecture->name . '全域対象の助成金'
                        ]
                    );
                    
                    if (!is_wp_error($result)) {
                        $municipality_term_ids[] = $result['term_id'];
                        // メタデータを設定
                        add_term_meta($result['term_id'], 'prefecture_slug', $prefecture->slug);
                        add_term_meta($result['term_id'], 'prefecture_name', $prefecture->name);
                        add_term_meta($result['term_id'], 'is_prefecture_level', '1');
                    }
                } else {
                    $municipality_term_ids[] = $pref_muni_term->term_id;
                    // メタデータがなければ設定
                    if (!get_term_meta($pref_muni_term->term_id, 'prefecture_slug', true)) {
                        add_term_meta($pref_muni_term->term_id, 'prefecture_slug', $prefecture->slug);
                        add_term_meta($pref_muni_term->term_id, 'prefecture_name', $prefecture->name);
                        add_term_meta($pref_muni_term->term_id, 'is_prefecture_level', '1');
                    }
                }
                
                // この都道府県の市町村データが未初期化なら初期化
                gi_ensure_municipalities_for_prefecture($prefecture->slug, $prefecture->name);
                
            } elseif ($regional_limitation === 'municipality_only') {
                // 市町村レベルの助成金：手動選択された市町村のみ保持
                // 自動では何もしない（手動選択を尊重）
                continue;
            }
        }
        
        // 既存の市町村タームとマージ（municipality_onlyの場合は手動選択を保持）
        if (!empty($municipality_term_ids)) {
            $existing_munis = wp_get_post_terms($post_id, 'grant_municipality', ['fields' => 'ids']);
            if (!is_wp_error($existing_munis)) {
                if ($regional_limitation === 'municipality_only') {
                    // 市町村限定の場合、既存の手動選択を優先
                    $manual_munis = array_filter($existing_munis, function($term_id) {
                        $term = get_term($term_id, 'grant_municipality');
                        return $term && !empty($term->parent); // 親がある＝実際の市町村
                    });
                    
                    if (!empty($manual_munis)) {
                        // 手動選択がある場合はそれを優先
                        wp_set_post_terms($post_id, $manual_munis, 'grant_municipality', false);
                    } else {
                        // 手動選択がない場合は都道府県レベルを設定
                        $all_muni_ids = array_unique(array_merge($existing_munis, $municipality_term_ids));
                        wp_set_post_terms($post_id, $all_muni_ids, 'grant_municipality', false);
                    }
                } else {
                    // 都道府県レベルの場合は自動設定とマージ
                    $all_muni_ids = array_unique(array_merge($existing_munis, $municipality_term_ids));
                    wp_set_post_terms($post_id, $all_muni_ids, 'grant_municipality', false);
                }
            } else {
                // 既存がない場合は新規のみセット
                wp_set_post_terms($post_id, $municipality_term_ids, 'grant_municipality', false);
            }
        }
    }
}

/**
 * 指定都道府県の市町村データを確実に初期化
 */
function gi_ensure_municipalities_for_prefecture($prefecture_slug, $prefecture_name) {
    $option_key = 'gi_municipalities_init_' . $prefecture_slug;
    $initialized = get_option($option_key, false);
    
    if (!$initialized) {
        gi_init_municipalities_for_prefecture($prefecture_slug, $prefecture_name);
        update_option($option_key, true);
    }
}

/**
 * 既存の投稿全てに対して都道府県→市町村の同期を実行（一度だけ実行）
 */
add_action('admin_init', 'gi_sync_all_prefecture_to_municipality_once');
function gi_sync_all_prefecture_to_municipality_once() {
    $sync_done = get_option('gi_prefecture_municipality_sync_done', false);
    
    if (!$sync_done) {
        // 全ての助成金投稿を取得
        $grants = get_posts([
            'post_type' => 'grant',
            'posts_per_page' => -1,
            'post_status' => 'any',
            'fields' => 'ids'
        ]);
        
        foreach ($grants as $grant_id) {
            gi_sync_prefecture_to_municipality($grant_id, get_post($grant_id), true);
        }
        
        // 完了フラグを保存
        update_option('gi_prefecture_municipality_sync_done', true);
    }
}

/**
 * 市町村データ初期化を強制実行する関数
 */
function gi_force_initialize_municipalities() {
    // 既存のすべての市町村データを削除
    $existing_municipalities = get_terms([
        'taxonomy' => 'grant_municipality',
        'hide_empty' => false,
        'fields' => 'ids'
    ]);
    
    if (!is_wp_error($existing_municipalities)) {
        foreach ($existing_municipalities as $term_id) {
            wp_delete_term($term_id, 'grant_municipality');
        }
    }
    
    // 市町村データを再初期化
    if (function_exists('gi_initialize_all_municipalities')) {
        return gi_initialize_all_municipalities();
    }
    
    return ['success' => false, 'message' => 'gi_initialize_all_municipalities関数が見つかりません'];
}

/**
 * 市町村データ強制初期化AJAXハンドラー
 */
add_action('wp_ajax_gi_force_initialize_municipalities', 'gi_ajax_force_initialize_municipalities');
function gi_ajax_force_initialize_municipalities() {
    if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'gi_municipality_init_nonce') && !current_user_can('manage_options')) {
        wp_send_json_error(['message' => '権限が不足しています']);
        return;
    }
    
    try {
        $result = gi_force_initialize_municipalities();
        
        if ($result['success']) {
            wp_send_json_success([
                'message' => '市町村データの強制初期化が完了しました',
                'data' => $result
            ]);
        } else {
            wp_send_json_error([
                'message' => '初期化に失敗しました: ' . $result['message']
            ]);
        }
    } catch (Exception $e) {
        wp_send_json_error([
            'message' => 'エラーが発生しました: ' . $e->getMessage()
        ]);
    }
}

/**
 * 都道府県レベル助成金の市町村を一括修正するAJAX関数
 */
add_action('wp_ajax_gi_bulk_fix_prefecture_municipalities', 'gi_ajax_bulk_fix_prefecture_municipalities');
function gi_ajax_bulk_fix_prefecture_municipalities() {
    // nonce確認
    if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'gi_bulk_fix_nonce')) {
        wp_send_json_error(['message' => 'セキュリティチェックに失敗しました']);
        return;
    }
    
    // 管理者権限チェック
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => '権限が不足しています']);
        return;
    }
    
    try {
        error_log('Bulk Fix Prefecture Municipalities: Starting process');
        
        // 1. 都道府県・市町村データの初期化
        if (function_exists('gi_initialize_all_municipalities')) {
            error_log('Bulk Fix: Calling gi_initialize_all_municipalities');
            $init_result = gi_initialize_all_municipalities();
            error_log('Bulk Fix: Initialization result: ' . json_encode($init_result));
        } else {
            error_log('Bulk Fix: gi_initialize_all_municipalities function not found');
            $init_result = ['success' => false, 'message' => '初期化関数が見つかりません'];
        }
        
        // 2. 都道府県レベル助成金を取得
        error_log('Bulk Fix: Searching for prefecture-level grants');
        $grants_query = new WP_Query([
            'post_type' => 'grant',
            'posts_per_page' => -1,
            'meta_query' => [
                [
                    'key' => 'regional_limitation',
                    'value' => ['prefecture_only', 'nationwide', ''],
                    'compare' => 'IN'
                ]
            ]
        ]);
        
        error_log('Bulk Fix: Found ' . $grants_query->found_posts . ' prefecture-level grants');
        
        $fixed_count = 0;
        $error_count = 0;
        $details = [];
        
        if ($grants_query->have_posts()) {
            while ($grants_query->have_posts()) {
                $grants_query->the_post();
                $post_id = get_the_ID();
                $post_title = get_the_title();
                
                // 都道府県を取得
                $prefectures = wp_get_post_terms($post_id, 'grant_prefecture');
                if (!empty($prefectures) && !is_wp_error($prefectures)) {
                    $municipality_term_ids = [];
                    
                    foreach ($prefectures as $prefecture) {
                        // 都道府県レベルの市町村タームを取得または作成
                        $pref_level_slug = $prefecture->slug . '-prefecture-level';
                        $pref_muni_term = get_term_by('slug', $pref_level_slug, 'grant_municipality');
                        
                        if (!$pref_muni_term) {
                            // 都道府県レベルの市町村タームを作成
                            $result = wp_insert_term(
                                $prefecture->name,
                                'grant_municipality',
                                [
                                    'slug' => $pref_level_slug,
                                    'description' => $prefecture->name . '全域対象の助成金'
                                ]
                            );
                            
                            if (!is_wp_error($result)) {
                                $municipality_term_ids[] = $result['term_id'];
                                // メタデータ設定
                                add_term_meta($result['term_id'], 'prefecture_slug', $prefecture->slug);
                                add_term_meta($result['term_id'], 'prefecture_name', $prefecture->name);
                                add_term_meta($result['term_id'], 'is_prefecture_level', '1');
                            }
                        } else {
                            $municipality_term_ids[] = $pref_muni_term->term_id;
                            // メタデータがなければ追加
                            if (!get_term_meta($pref_muni_term->term_id, 'prefecture_slug', true)) {
                                add_term_meta($pref_muni_term->term_id, 'prefecture_slug', $prefecture->slug);
                                add_term_meta($pref_muni_term->term_id, 'prefecture_name', $prefecture->name);
                                add_term_meta($pref_muni_term->term_id, 'is_prefecture_level', '1');
                            }
                        }
                    }
                    
                    // 市町村を設定
                    if (!empty($municipality_term_ids)) {
                        $existing_munis = wp_get_post_terms($post_id, 'grant_municipality', ['fields' => 'ids']);
                        if (!is_wp_error($existing_munis)) {
                            $all_muni_ids = array_unique(array_merge($existing_munis, $municipality_term_ids));
                            wp_set_post_terms($post_id, $all_muni_ids, 'grant_municipality', false);
                            $fixed_count++;
                            $details[] = "✅ {$post_title} - 市町村設定完了";
                        } else {
                            wp_set_post_terms($post_id, $municipality_term_ids, 'grant_municipality', false);
                            $fixed_count++;
                            $details[] = "✅ {$post_title} - 市町村新規設定";
                        }
                    } else {
                        $error_count++;
                        $details[] = "❌ {$post_title} - 市町村タームの作成に失敗";
                    }
                } else {
                    $error_count++;
                    $details[] = "❌ {$post_title} - 都道府県タームが見つかりません";
                }
            }
            wp_reset_postdata();
        }
        
        error_log("Bulk Fix: Completed - Fixed: {$fixed_count}, Errors: {$error_count}");
        
        wp_send_json_success([
            'message' => "一括修正完了: 修正 {$fixed_count} 件, エラー {$error_count} 件",
            'fixed_count' => $fixed_count,
            'error_count' => $error_count,
            'initialization' => $init_result,
            'details' => array_slice($details, 0, 10) // 最初の10件のみ
        ]);
        
    } catch (Exception $e) {
        wp_send_json_error([
            'message' => '一括修正中にエラーが発生しました: ' . $e->getMessage()
        ]);
    }
}

/**
 * =============================================================================
 * 統一ACFフィールド取得システム（重複排除・パフォーマンス最適化）
 * =============================================================================
 */

/**
 * 全助成金フィールドを統一取得する関数（キャッシュ付き）
 * 
 * 重複したget_field()呼び出しを削減し、全ACFフィールドを1回の呼び出しで取得
 * template-parts/grant-card-unified.php と inc/acf-fields.php の重複を統一
 * 
 * @param int|null $post_id 投稿ID（nullの場合は現在の投稿）
 * @return array 全ACFフィールドの配列
 */
function gi_get_all_grant_fields($post_id = null) {
    static $cache = [];
    
    if (!$post_id) $post_id = get_the_ID();
    
    // キャッシュチェック
    if (isset($cache[$post_id])) {
        return $cache[$post_id];
    }
    
    // ACF関数が使用できない場合の代替処理
    if (!function_exists('get_field')) {
        $cache[$post_id] = [];
        return $cache[$post_id];
    }
    
    // 全31個のACFフィールドを一括取得（inc/acf-fields.php で定義されたフィールド）
    $fields = [
        // ========== 基本情報 ==========
        'organization' => get_field('organization', $post_id) ?: '',
        'organization_type' => get_field('organization_type', $post_id) ?: 'national',
        
        // ========== 金額情報 ==========
        'max_amount' => get_field('max_amount', $post_id) ?: '',
        'max_amount_numeric' => intval(get_field('max_amount_numeric', $post_id) ?: 0),
        'min_amount' => intval(get_field('min_amount', $post_id) ?: 0),
        
        // ========== 締切・ステータス ==========
        'deadline' => get_field('deadline', $post_id) ?: '',
        'deadline_date' => get_field('deadline_date', $post_id) ?: '',
        'application_status' => get_field('application_status', $post_id) ?: 'open',
        'application_period' => get_field('application_period', $post_id) ?: '',
        
        // ========== 対象・条件 ==========
        'grant_target' => get_field('grant_target', $post_id) ?: '',
        'eligible_expenses' => get_field('eligible_expenses', $post_id) ?: '',
        'grant_difficulty' => get_field('grant_difficulty', $post_id) ?: 'normal',
        'required_documents' => get_field('required_documents', $post_id) ?: '',
        
        // ========== 地域情報 ==========
        'regional_limitation' => get_field('regional_limitation', $post_id) ?: 'nationwide',
        'regional_note' => get_field('regional_note', $post_id) ?: '',
        'area_notes' => get_field('area_notes', $post_id) ?: '',
        
        // ========== 申請・連絡先 ==========
        'application_method' => get_field('application_method', $post_id) ?: 'online',
        'contact_info' => get_field('contact_info', $post_id) ?: '',
        'official_url' => get_field('official_url', $post_id) ?: '',
        'external_link' => get_field('external_link', $post_id) ?: '',
        
        // ========== 新規フィールド（Z-AD列対応） ==========
        'required_documents_detailed' => get_field('required_documents_detailed', $post_id) ?: '',
        'adoption_rate' => floatval(get_field('adoption_rate', $post_id) ?: 0),
        'difficulty_level' => get_field('difficulty_level', $post_id) ?: '中級',
        'eligible_expenses_detailed' => get_field('eligible_expenses_detailed', $post_id) ?: '',
        'subsidy_rate_detailed' => get_field('subsidy_rate_detailed', $post_id) ?: '',
        
        // ========== 管理設定 ==========
        'is_featured' => boolval(get_field('is_featured', $post_id) ?: false),
        'priority_order' => intval(get_field('priority_order', $post_id) ?: 100),
        'views_count' => intval(get_field('views_count', $post_id) ?: 0),
        'last_updated' => get_field('last_updated', $post_id) ?: '',
        'admin_notes' => get_field('admin_notes', $post_id) ?: '',
        
        // ========== 表示用加工データ ==========
        'amount_formatted' => '',
        'deadline_formatted' => '',
        'status_display' => '',
        'difficulty_display' => '',
    ];
    
    // 表示用データの加工
    $fields['amount_formatted'] = gi_format_amount_unified($fields['max_amount_numeric'], $fields['max_amount']);
    $fields['deadline_formatted'] = gi_format_deadline_for_display($fields['deadline_date'] ?: $fields['deadline']);
    $fields['status_display'] = gi_map_application_status_ui($fields['application_status']);
    $fields['difficulty_display'] = gi_get_difficulty_level_label($fields['difficulty_level']);
    
    // キャッシュに保存
    $cache[$post_id] = $fields;
    
    return $fields;
}

/**
 * 特定のACFフィールドを安全に取得（統一関数経由）
 * 
 * @param string $field_name フィールド名
 * @param int|null $post_id 投稿ID
 * @param mixed $default デフォルト値
 * @return mixed フィールド値
 */
function gi_get_grant_field($field_name, $post_id = null, $default = '') {
    $all_fields = gi_get_all_grant_fields($post_id);
    return isset($all_fields[$field_name]) ? $all_fields[$field_name] : $default;
}

/**
 * 複数の助成金フィールドを一括取得（N+1クエリ防止）
 * 
 * @param array $post_ids 投稿IDの配列
 * @return array 投稿ID => フィールド配列の連想配列
 */
function gi_get_multiple_grants_fields($post_ids) {
    if (empty($post_ids) || !is_array($post_ids)) {
        return [];
    }
    
    $results = [];
    foreach ($post_ids as $post_id) {
        $results[$post_id] = gi_get_all_grant_fields($post_id);
    }
    
    return $results;
}

/**
 * ACFフィールドキャッシュクリア
 * 
 * @param int|null $post_id 特定の投稿IDのみクリア（nullで全クリア）
 */
function gi_clear_grant_fields_cache($post_id = null) {
    static $cache = [];
    
    if ($post_id !== null) {
        unset($cache[$post_id]);
    } else {
        $cache = [];
    }
}

// 投稿更新時に該当投稿のキャッシュをクリア
add_action('save_post', function($post_id) {
    if (get_post_type($post_id) === 'grant') {
        gi_clear_grant_fields_cache($post_id);
    }
});

/**
 * =============================================================================
 * 基本的なページ管理機能（ハードコード値削除・管理画面設定）
 * =============================================================================
 */

/**
 * テーマ設定ページを追加
 */
function gi_add_basic_page_management() {
    add_action('admin_menu', function() {
        add_theme_page(
            'Grant Insight 設定',
            'テーマ設定', 
            'manage_options',
            'gi-theme-settings',
            'gi_render_theme_settings_page'
        );
    });
    
    // 設定を登録
    add_action('admin_init', function() {
        // サイト基本設定
        register_setting('gi_theme_settings', 'gi_site_tagline');
        register_setting('gi_theme_settings', 'gi_hero_title');
        register_setting('gi_theme_settings', 'gi_hero_description');
        register_setting('gi_theme_settings', 'gi_hero_cta_text');
        register_setting('gi_theme_settings', 'gi_hero_cta_url');
        
        // お知らせバー設定
        register_setting('gi_theme_settings', 'gi_announcement_enabled');
        register_setting('gi_theme_settings', 'gi_announcement_text');
        register_setting('gi_theme_settings', 'gi_announcement_url');
        
        // フッター設定
        register_setting('gi_theme_settings', 'gi_footer_copyright');
        register_setting('gi_theme_settings', 'gi_footer_description');
        
        // 検索・フィルター設定
        register_setting('gi_theme_settings', 'gi_default_per_page');
        register_setting('gi_theme_settings', 'gi_enable_ai_search');
        register_setting('gi_theme_settings', 'gi_featured_grants_count');
        
        // カラー設定（統一CSS変数のオーバーライド用）
        register_setting('gi_theme_settings', 'gi_primary_color');
        register_setting('gi_theme_settings', 'gi_secondary_color');
        
        // Google Analytics / GTM
        register_setting('gi_theme_settings', 'gi_analytics_code');
        register_setting('gi_theme_settings', 'gi_gtm_code');
    });
}
add_action('init', 'gi_add_basic_page_management');

/**
 * テーマ設定ページのレンダリング
 */
function gi_render_theme_settings_page() {
    if (isset($_POST['submit'])) {
        // 設定保存処理は WordPress が自動で行う
        echo '<div class="notice notice-success"><p>設定を保存しました。</p></div>';
    }
    ?>
    <div class="wrap">
        <h1>Grant Insight テーマ設定</h1>
        
        <form method="post" action="options.php">
            <?php settings_fields('gi_theme_settings'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">サイトキャッチフレーズ</th>
                    <td>
                        <input type="text" name="gi_site_tagline" 
                               value="<?php echo esc_attr(get_option('gi_site_tagline', 'あなたにぴったりの助成金を見つけよう')); ?>" 
                               class="regular-text">
                        <p class="description">ヘッダーに表示されるサイトの説明文です。</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">ヒーローセクション タイトル</th>
                    <td>
                        <input type="text" name="gi_hero_title" 
                               value="<?php echo esc_attr(get_option('gi_hero_title', '助成金・補助金を簡単検索')); ?>" 
                               class="regular-text">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">ヒーローセクション 説明文</th>
                    <td>
                        <textarea name="gi_hero_description" rows="3" class="large-text"><?php 
                            echo esc_textarea(get_option('gi_hero_description', 'AIを活用した高度な検索機能で、あなたの事業にぴったりの支援制度を見つけましょう。最新の助成金・補助金情報を毎日更新しています。')); 
                        ?></textarea>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">CTAボタンテキスト</th>
                    <td>
                        <input type="text" name="gi_hero_cta_text" 
                               value="<?php echo esc_attr(get_option('gi_hero_cta_text', '今すぐ検索する')); ?>" 
                               class="regular-text">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">CTAボタンリンク</th>
                    <td>
                        <input type="url" name="gi_hero_cta_url" 
                               value="<?php echo esc_url(get_option('gi_hero_cta_url', get_post_type_archive_link('grant'))); ?>" 
                               class="regular-text">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">お知らせバー有効化</th>
                    <td>
                        <input type="checkbox" name="gi_announcement_enabled" value="1" 
                               <?php checked(1, get_option('gi_announcement_enabled', 1)); ?>>
                        <label>お知らせバーを表示する</label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">お知らせテキスト</th>
                    <td>
                        <input type="text" name="gi_announcement_text" 
                               value="<?php echo esc_attr(get_option('gi_announcement_text', '最新助成金情報を随時更新中！あなたにぴったりの支援制度を見つけよう')); ?>" 
                               class="large-text">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">お知らせリンク</th>
                    <td>
                        <input type="url" name="gi_announcement_url" 
                               value="<?php echo esc_url(get_option('gi_announcement_url', get_post_type_archive_link('grant'))); ?>" 
                               class="regular-text">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">1ページ表示件数</th>
                    <td>
                        <select name="gi_default_per_page">
                            <?php 
                            $current = get_option('gi_default_per_page', 12);
                            foreach ([6, 9, 12, 18, 24] as $num): ?>
                                <option value="<?php echo $num; ?>" <?php selected($current, $num); ?>><?php echo $num; ?>件</option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">注目助成金表示件数</th>
                    <td>
                        <select name="gi_featured_grants_count">
                            <?php 
                            $current = get_option('gi_featured_grants_count', 6);
                            foreach ([3, 4, 6, 8, 9, 12] as $num): ?>
                                <option value="<?php echo $num; ?>" <?php selected($current, $num); ?>><?php echo $num; ?>件</option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">フッター著作権表示</th>
                    <td>
                        <input type="text" name="gi_footer_copyright" 
                               value="<?php echo esc_attr(get_option('gi_footer_copyright', '© 2024 Grant Insight Perfect. All rights reserved.')); ?>" 
                               class="large-text">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Google Analytics コード</th>
                    <td>
                        <textarea name="gi_analytics_code" rows="5" class="large-text" placeholder="GA4 measurement ID (例: G-XXXXXXXXXX) またはトラッキングコード"><?php 
                            echo esc_textarea(get_option('gi_analytics_code', '')); 
                        ?></textarea>
                        <p class="description">Google Analytics 4 の測定IDまたは完全なトラッキングコードを入力してください。</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Google Tag Manager コード</th>
                    <td>
                        <textarea name="gi_gtm_code" rows="3" class="large-text" placeholder="GTM-XXXXXXX"><?php 
                            echo esc_textarea(get_option('gi_gtm_code', '')); 
                        ?></textarea>
                        <p class="description">Google Tag Manager のコンテナIDを入力してください。</p>
                    </td>
                </tr>
            </table>
            
            <?php submit_button('設定を保存'); ?>
        </form>
        
        <hr>
        
        <h2>キャッシュ管理</h2>
        <p>サイトのパフォーマンスを向上させるために、様々なデータがキャッシュされています。</p>
        <form method="post" action="">
            <input type="hidden" name="action" value="clear_cache">
            <?php wp_nonce_field('gi_clear_cache', 'gi_cache_nonce'); ?>
            <?php submit_button('全キャッシュをクリア', 'secondary'); ?>
        </form>
        
        <?php if (isset($_POST['action']) && $_POST['action'] === 'clear_cache' && wp_verify_nonce($_POST['gi_cache_nonce'], 'gi_clear_cache')): ?>
            <?php 
            gi_clear_all_caches();
            echo '<div class="notice notice-success"><p>キャッシュをクリアしました。</p></div>';
            ?>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * 設定値取得のヘルパー関数
 * Note: gi_get_theme_option() 関数は functions.php の210行目で既に定義済み
 */
// gi_get_theme_option() function already defined at line 210 with function_exists() check

/**
 * ヒーロセクションの設定値を取得
 */
function gi_get_hero_settings() {
    return [
        'title' => gi_get_theme_option('gi_hero_title', '助成金・補助金を簡単検索'),
        'description' => gi_get_theme_option('gi_hero_description', 'AIを活用した高度な検索機能で、あなたの事業にぴったりの支援制度を見つけましょう。'),
        'cta_text' => gi_get_theme_option('gi_hero_cta_text', '今すぐ検索する'),
        'cta_url' => gi_get_theme_option('gi_hero_cta_url', get_post_type_archive_link('grant'))
    ];
}

/**
 * お知らせバーの設定値を取得
 */
function gi_get_announcement_settings() {
    return [
        'enabled' => gi_get_theme_option('gi_announcement_enabled', 1),
        'text' => gi_get_theme_option('gi_announcement_text', '最新助成金情報を随時更新中！'),
        'url' => gi_get_theme_option('gi_announcement_url', get_post_type_archive_link('grant'))
    ];
}

/**
 * Google Analytics / GTM コードを出力
 */
function gi_output_analytics_codes() {
    $analytics = gi_get_theme_option('gi_analytics_code');
    $gtm = gi_get_theme_option('gi_gtm_code');
    
    if (!empty($analytics)) {
        if (strpos($analytics, 'G-') === 0) {
            // GA4 測定ID
            ?>
            <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr($analytics); ?>"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', '<?php echo esc_js($analytics); ?>');
            </script>
            <?php
        } else {
            // 完全なトラッキングコード
            echo $analytics;
        }
    }
    
    if (!empty($gtm)) {
        ?>
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
        new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
        j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
        'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
        })(window,document,'script','dataLayer','<?php echo esc_js($gtm); ?>');</script>
        <?php
    }
}
add_action('wp_head', 'gi_output_analytics_codes');

/**
 * GTM noscript タグを body 開始直後に出力
 */
function gi_output_gtm_noscript() {
    $gtm = gi_get_theme_option('gi_gtm_code');
    if (!empty($gtm)) {
        echo '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr($gtm) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>';
    }
}
add_action('wp_body_open', 'gi_output_gtm_noscript');

/**
 * =============================================================================
 * 統合AJAX機能（inc/ajax-functions.phpから統合・重複削除）
 * =============================================================================
 */

/**
 * AJAX関連のハンドラー登録（重複削除版）
 */
function gi_register_unified_ajax_handlers() {
    // AI検索・チャット関連（inc/ajax-functions.phpから移行）
    add_action('wp_ajax_gi_ai_search', 'gi_handle_ai_search_unified');
    add_action('wp_ajax_nopriv_gi_ai_search', 'gi_handle_ai_search_unified');
    
    add_action('wp_ajax_gi_ai_chat', 'gi_handle_ai_chat_unified');
    add_action('wp_ajax_nopriv_gi_ai_chat', 'gi_handle_ai_chat_unified');
    
    add_action('wp_ajax_handle_grant_ai_question', 'gi_handle_grant_ai_question_unified');
    add_action('wp_ajax_nopriv_handle_grant_ai_question', 'gi_handle_grant_ai_question_unified');
    
    // お気に入り機能
    add_action('wp_ajax_gi_toggle_favorite', 'gi_handle_toggle_favorite_unified');
    add_action('wp_ajax_nopriv_gi_toggle_favorite', 'gi_handle_toggle_favorite_unified');
    
    // 助成金ロード機能（重複統一）
    add_action('wp_ajax_gi_load_grants', 'gi_handle_load_grants_unified');
    add_action('wp_ajax_nopriv_gi_load_grants', 'gi_handle_load_grants_unified');
    
    // 検索関連
    add_action('wp_ajax_gi_search_suggestions', 'gi_handle_search_suggestions_unified');
    add_action('wp_ajax_nopriv_gi_search_suggestions', 'gi_handle_search_suggestions_unified');
    
    // 履歴機能
    add_action('wp_ajax_gi_get_search_history', 'gi_handle_get_search_history_unified');
    add_action('wp_ajax_nopriv_gi_get_search_history', 'gi_handle_get_search_history_unified');
    
    add_action('wp_ajax_gi_get_chat_history', 'gi_handle_get_chat_history_unified');
    add_action('wp_ajax_nopriv_gi_get_chat_history', 'gi_handle_get_chat_history_unified');
}
add_action('init', 'gi_register_unified_ajax_handlers');

/**
 * セキュリティ検証統一関数
 */
function gi_verify_ajax_nonce() {
    $nonce = $_POST['nonce'] ?? '';
    $wpnonce = $_POST['_wpnonce'] ?? '';
    
    return (!empty($nonce) && (
        wp_verify_nonce($nonce, 'gi_ajax_nonce') || 
        wp_verify_nonce($nonce, 'gi_ai_search_nonce')
    )) || (!empty($wpnonce) && (
        wp_verify_nonce($wpnonce, 'gi_ajax_nonce') ||
        wp_verify_nonce($wpnonce, 'gi_ai_search_nonce')
    ));
}

/**
 * 統合AI検索処理
 */
function gi_handle_ai_search_unified() {
    try {
        if (!gi_verify_ajax_nonce()) {
            wp_send_json_error(['message' => 'セキュリティチェックに失敗しました']);
            return;
        }
        
        $query = sanitize_text_field($_POST['query'] ?? '');
        $filter = sanitize_text_field($_POST['filter'] ?? 'all');
        $page = intval($_POST['page'] ?? 1);
        $per_page = min(intval($_POST['per_page'] ?? 12), 50);
        
        if (empty($query)) {
            wp_send_json_error(['message' => '検索キーワードを入力してください']);
            return;
        }
        
        // 基本的な検索処理（簡略版）
        $args = [
            'post_type' => 'grant',
            'post_status' => 'publish',
            's' => $query,
            'posts_per_page' => $per_page,
            'paged' => $page
        ];
        
        // フィルター適用
        if ($filter !== 'all') {
            $args['tax_query'] = [
                [
                    'taxonomy' => 'grant_category',
                    'field' => 'slug',
                    'terms' => $filter
                ]
            ];
        }
        
        $search_query = new WP_Query($args);
        $grants = [];
        
        if ($search_query->have_posts()) {
            while ($search_query->have_posts()) {
                $search_query->the_post();
                $fields = gi_get_all_grant_fields(get_the_ID());
                $grants[] = [
                    'id' => get_the_ID(),
                    'title' => get_the_title(),
                    'excerpt' => get_the_excerpt(),
                    'permalink' => get_permalink(),
                    'organization' => $fields['organization'],
                    'amount_formatted' => $fields['amount_formatted'],
                    'deadline_formatted' => $fields['deadline_formatted'],
                    'status' => $fields['status_display']
                ];
            }
            wp_reset_postdata();
        }
        
        wp_send_json_success([
            'grants' => $grants,
            'count' => $search_query->found_posts,
            'total_pages' => $search_query->max_num_pages,
            'current_page' => $page,
            'ai_response' => sprintf('%d件の助成金が見つかりました', $search_query->found_posts)
        ]);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => '検索中にエラーが発生しました']);
    }
}

/**
 * 統合AIチャット処理
 */
function gi_handle_ai_chat_unified() {
    try {
        if (!gi_verify_ajax_nonce()) {
            wp_send_json_error(['message' => 'セキュリティチェックに失敗しました']);
            return;
        }
        
        $message = sanitize_textarea_field($_POST['message'] ?? '');
        
        if (empty($message)) {
            wp_send_json_error(['message' => 'メッセージが空です']);
            return;
        }
        
        // シンプルなAI応答（実際のAPI呼び出しなし）
        $responses = [
            'こんにちは！助成金に関するご質問にお答えします。',
            'どのような事業分野の助成金をお探しですか？',
            '具体的な条件を教えていただければ、適切な助成金をご提案できます。',
            '申請に関するご質問もお気軽にどうぞ。'
        ];
        
        $ai_response = $responses[array_rand($responses)];
        
        wp_send_json_success([
            'response' => $ai_response,
            'session_id' => wp_generate_uuid4()
        ]);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => 'チャット処理中にエラーが発生しました']);
    }
}

/**
 * 統合助成金AI質問処理
 */
function gi_handle_grant_ai_question_unified() {
    try {
        if (!gi_verify_ajax_nonce()) {
            wp_send_json_error(['message' => 'セキュリティチェックに失敗しました']);
            return;
        }
        
        $post_id = intval($_POST['post_id'] ?? 0);
        $question = sanitize_textarea_field($_POST['question'] ?? '');
        
        if (!$post_id || empty($question)) {
            wp_send_json_error(['message' => 'パラメータが不正です']);
            return;
        }
        
        $grant_post = get_post($post_id);
        if (!$grant_post || $grant_post->post_type !== 'grant') {
            wp_send_json_error(['message' => '助成金が見つかりません']);
            return;
        }
        
        $fields = gi_get_all_grant_fields($post_id);
        
        // 簡単なAI応答
        $ai_response = sprintf(
            '%sに関するご質問ですね。%sが実施するこの助成金は最大%sまでの支援を行っています。詳細は公式サイトをご確認ください。',
            $grant_post->post_title,
            $fields['organization'],
            $fields['amount_formatted']
        );
        
        wp_send_json_success([
            'response' => $ai_response,
            'grant_id' => $post_id,
            'grant_title' => $grant_post->post_title
        ]);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => 'AI応答の生成中にエラーが発生しました']);
    }
}

/**
 * 統合お気に入りトグル処理
 */
function gi_handle_toggle_favorite_unified() {
    try {
        if (!gi_verify_ajax_nonce()) {
            wp_send_json_error(['message' => 'セキュリティチェックに失敗しました']);
            return;
        }
        
        $post_id = intval($_POST['post_id'] ?? 0);
        
        if (!$post_id || get_post_type($post_id) !== 'grant') {
            wp_send_json_error(['message' => '無効な助成金IDです']);
            return;
        }
        
        $result = gi_toggle_favorite($post_id);
        $favorites = gi_get_user_favorites();
        $is_favorite = in_array($post_id, $favorites);
        
        wp_send_json_success([
            'is_favorite' => $is_favorite,
            'message' => $is_favorite ? 'お気に入りに追加しました' : 'お気に入りから削除しました',
            'favorites_count' => count($favorites)
        ]);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => 'お気に入りの更新中にエラーが発生しました']);
    }
}

/**
 * 統合助成金ロード処理（重複統一）
 */
function gi_handle_load_grants_unified() {
    try {
        if (!gi_verify_ajax_nonce()) {
            wp_send_json_error(['message' => 'セキュリティチェックに失敗しました']);
            return;
        }
        
        $page = intval($_POST['page'] ?? 1);
        $per_page = min(intval($_POST['per_page'] ?? 12), 50);
        $filters = json_decode(stripslashes($_POST['filters'] ?? '{}'), true);
        
        $args = gi_build_optimized_grant_query([
            'posts_per_page' => $per_page,
            'paged' => $page
        ]);
        
        // フィルター適用
        if (!empty($filters)) {
            if (!empty($filters['category'])) {
                $args['tax_query'][] = [
                    'taxonomy' => 'grant_category',
                    'field' => 'slug',
                    'terms' => $filters['category']
                ];
            }
            
            if (!empty($filters['prefecture'])) {
                $args['tax_query'][] = [
                    'taxonomy' => 'grant_prefecture',
                    'field' => 'slug',
                    'terms' => $filters['prefecture']
                ];
            }
            
            if (!empty($filters['amount_min'])) {
                $args['meta_query'][] = [
                    'key' => 'max_amount_numeric',
                    'value' => intval($filters['amount_min']),
                    'compare' => '>='
                ];
            }
        }
        
        $query = new WP_Query($args);
        $grants = [];
        
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $grants[] = gi_render_grant_card(get_the_ID(), 'grid');
            }
            wp_reset_postdata();
        }
        
        wp_send_json_success([
            'grants' => $grants,
            'found' => $query->found_posts,
            'pages' => $query->max_num_pages,
            'current_page' => $page
        ]);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => '助成金の読み込み中にエラーが発生しました']);
    }
}

/**
 * 統合検索候補処理
 */
function gi_handle_search_suggestions_unified() {
    try {
        if (!gi_verify_ajax_nonce()) {
            wp_send_json_error(['message' => 'セキュリティチェックに失敗しました']);
            return;
        }
        
        $query = sanitize_text_field($_POST['query'] ?? '');
        $suggestions = [];
        
        if (strlen($query) >= 2) {
            // 助成金タイトルからの候補
            $posts = get_posts([
                'post_type' => 'grant',
                'post_status' => 'publish',
                's' => $query,
                'posts_per_page' => 5,
                'fields' => 'ids'
            ]);
            
            foreach ($posts as $post_id) {
                $title = get_the_title($post_id);
                $suggestions[] = [
                    'text' => $title,
                    'type' => 'grant',
                    'id' => $post_id
                ];
            }
        }
        
        wp_send_json_success(['suggestions' => $suggestions]);
        
    } catch (Exception $e) {
        wp_send_json_error(['message' => '検索候補の取得中にエラーが発生しました']);
    }
}

/**
 * 統合検索履歴取得
 */
function gi_handle_get_search_history_unified() {
    // シンプルな履歴機能（Cookieベース）
    $history = [];
    if (isset($_COOKIE['gi_search_history'])) {
        $history = json_decode($_COOKIE['gi_search_history'], true) ?: [];
    }
    
    wp_send_json_success(['history' => array_slice($history, 0, 10)]);
}

/**
 * 統合チャット履歴取得
 */
function gi_handle_get_chat_history_unified() {
    // シンプルなチャット履歴（セッション/Cookieベース）
    $session_id = sanitize_text_field($_POST['session_id'] ?? '');
    $history = [];
    
    if (!empty($session_id) && isset($_COOKIE['gi_chat_' . $session_id])) {
        $history = json_decode($_COOKIE['gi_chat_' . $session_id], true) ?: [];
    }
    
    wp_send_json_success(['history' => array_slice($history, 0, 20)]);
}
