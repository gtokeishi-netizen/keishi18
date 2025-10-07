<?php
/**
 * Grant Insight Perfect - Single Grant Template (Premium Edition)
 * みんなの銀行風スタイリッシュデザイン + 完全ACF連携 + SEO最適化
 * 
 * @package Grant_Insight_Perfect
 * @version 11.0.0 - Premium Single Template
 */

// SEO用の構造化データとメタ情報を準備
$post_id = get_the_ID();
$grant_data = gi_get_all_grant_fields($post_id); // 統一ACFシステム使用
$categories = get_the_terms($post_id, 'grant_category');
$prefectures = get_the_terms($post_id, 'grant_prefecture');
$municipalities = get_the_terms($post_id, 'grant_municipality');
$tags = get_the_terms($post_id, 'grant_tag');

// 構造化データ (JSON-LD) の準備
$structured_data = [
    '@context' => 'https://schema.org',
    '@type' => 'GovernmentService',
    'name' => get_the_title(),
    'description' => get_the_excerpt() ?: wp_trim_words(get_the_content(), 30),
    'provider' => [
        '@type' => 'Organization',
        'name' => $grant_data['organization'] ?: 'Unknown',
        'organizationType' => $grant_data['organization_type'] ?: 'Government'
    ],
    'areaServed' => !empty($prefectures) ? $prefectures[0]->name : 'Japan',
    'availableChannel' => [
        '@type' => 'ServiceChannel',
        'serviceUrl' => $grant_data['official_url'] ?: get_permalink(),
        'availableLanguage' => 'ja'
    ],
    'url' => get_permalink(),
    'datePublished' => get_the_date('c'),
    'dateModified' => get_the_modified_date('c')
];

if ($grant_data['max_amount_numeric'] > 0) {
    $structured_data['offers'] = [
        '@type' => 'Offer',
        'price' => $grant_data['max_amount_numeric'],
        'priceCurrency' => 'JPY',
        'description' => '最大助成額：' . $grant_data['amount_formatted']
    ];
}

get_header(); ?>

<!-- 構造化データ (SEO) -->
<script type="application/ld+json">
<?php echo json_encode($structured_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
</script>

<!-- SEO メタタグ (追加) -->
<script>
// ソーシャルメディア共有用のメタ情報をjsで動的追加（必要に応じて）
document.addEventListener('DOMContentLoaded', function() {
    // Open Graph / Twitter Card 情報は header.php で出力済み
    console.log('Grant details loaded:', <?php echo json_encode([
        'id' => $post_id,
        'title' => get_the_title(),
        'amount' => $grant_data['amount_formatted'],
        'organization' => $grant_data['organization'],
        'deadline' => $grant_data['deadline_formatted']
    ]); ?>);
});
</script>

<!-- みんなの銀行風カスタムCSS -->
<style>
:root {
    /* みんなの銀行風カラーパレット */
    --minna-primary: #00d4aa;
    --minna-primary-light: #4de6c7;
    --minna-primary-dark: #00a885;
    --minna-secondary: #6366f1;
    --minna-accent: #f59e0b;
    --minna-pink: #ec4899;
    --minna-purple: #8b5cf6;
    
    /* ニュートラルカラー */
    --minna-gray-50: #fafafa;
    --minna-gray-100: #f5f5f5;
    --minna-gray-200: #e5e5e5;
    --minna-gray-300: #d4d4d4;
    --minna-gray-600: #525252;
    --minna-gray-800: #262626;
    --minna-gray-900: #171717;
    
    /* シャドウとエフェクト */
    --minna-shadow: 0 4px 20px rgba(0, 212, 170, 0.15);
    --minna-shadow-lg: 0 10px 40px rgba(0, 212, 170, 0.2);
    --minna-border-radius: 16px;
    --minna-border-radius-lg: 24px;
}

.minna-card {
    background: white;
    border-radius: var(--minna-border-radius);
    box-shadow: var(--minna-shadow);
    border: 1px solid var(--minna-gray-100);
    transition: all 0.3s ease;
}

.minna-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--minna-shadow-lg);
}

.minna-badge {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.875rem;
    font-weight: 500;
    background: linear-gradient(135deg, var(--minna-primary), var(--minna-primary-light));
    color: white;
    box-shadow: 0 2px 8px rgba(0, 212, 170, 0.3);
}

.minna-btn-primary {
    background: linear-gradient(135deg, var(--minna-primary), var(--minna-secondary));
    color: white;
    padding: 16px 32px;
    border-radius: var(--minna-border-radius);
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    box-shadow: var(--minna-shadow);
}

.minna-btn-primary:hover {
    transform: translateY(-2px) scale(1.02);
    box-shadow: var(--minna-shadow-lg);
    text-decoration: none;
    color: white;
}

.minna-btn-secondary {
    background: white;
    color: var(--minna-gray-800);
    border: 2px solid var(--minna-gray-200);
    padding: 14px 30px;
    border-radius: var(--minna-border-radius);
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.minna-btn-secondary:hover {
    background: var(--minna-gray-50);
    border-color: var(--minna-primary);
    color: var(--minna-primary);
    text-decoration: none;
    transform: translateY(-1px);
}

.minna-gradient-bg {
    background: linear-gradient(135deg, #fafafa 0%, #f0f9ff 50%, #ecfdf5 100%);
}

.minna-section {
    padding: 2rem;
    margin-bottom: 2rem;
}

@media (min-width: 768px) {
    .minna-section {
        padding: 3rem;
    }
}

.minna-icon {
    width: 24px;
    height: 24px;
    fill: currentColor;
}

.minna-status-open {
    background: linear-gradient(135deg, #22c55e, #16a34a);
}

.minna-status-closed {
    background: linear-gradient(135deg, #ef4444, #dc2626);
}

.minna-status-upcoming {
    background: linear-gradient(135deg, #f59e0b, #d97706);
}

.animate-minna {
    animation: minnaSlideUp 0.8s ease-out;
}

@keyframes minnaSlideUp {
    0% {
        opacity: 0;
        transform: translateY(30px);
    }
    100% {
        opacity: 1;
        transform: translateY(0);
    }
}

.minna-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin: 2rem 0;
}

.minna-info-item {
    background: white;
    padding: 1.5rem;
    border-radius: var(--minna-border-radius);
    border: 1px solid var(--minna-gray-200);
    transition: all 0.3s ease;
}

.minna-info-item:hover {
    border-color: var(--minna-primary);
    box-shadow: var(--minna-shadow);
}

.minna-alert {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    border: 1px solid #f59e0b;
    border-radius: var(--minna-border-radius);
    padding: 1.5rem;
    margin: 2rem 0;
    position: relative;
    overflow: hidden;
}

.minna-alert::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: var(--minna-accent);
}

.minna-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: var(--minna-border-radius);
    overflow: hidden;
    box-shadow: var(--minna-shadow);
}

.minna-table th,
.minna-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid var(--minna-gray-100);
}

.minna-table th {
    background: var(--minna-gray-50);
    font-weight: 600;
    color: var(--minna-gray-800);
}

.minna-table tr:hover {
    background: var(--minna-gray-50);
}
</style>

<div class="min-h-screen minna-gradient-bg">
    <?php if (have_posts()) : ?>
        <?php while (have_posts()) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('animate-minna'); ?> itemscope itemtype="https://schema.org/GovernmentService">
                
                <!-- ヒーローセクション - みんなの銀行風 -->
                <header class="relative overflow-hidden" style="background: linear-gradient(135deg, var(--minna-primary) 0%, var(--minna-secondary) 50%, var(--minna-purple) 100%);">
                    
                    <!-- 背景パターン -->
                    <div class="absolute inset-0 opacity-10">
                        <svg class="w-full h-full" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <pattern id="minnaPattern" patternUnits="userSpaceOnUse" width="20" height="20">
                                    <circle cx="10" cy="10" r="2" fill="white" opacity="0.3"/>
                                    <rect x="5" y="5" width="10" height="10" rx="2" fill="none" stroke="white" stroke-width="0.5" opacity="0.2"/>
                                </pattern>
                            </defs>
                            <rect width="100%" height="100%" fill="url(#minnaPattern)"/>
                        </svg>
                    </div>

                    <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24">
                        <div class="animate-minna">
                            <!-- ステータスバッジとカテゴリ -->
                            <div class="flex flex-wrap items-center gap-3 mb-6">
                                <?php 
                                $status_class = 'minna-status-' . ($grant_data['application_status'] ?: 'open');
                                ?>
                                <span class="minna-badge <?php echo esc_attr($status_class); ?>" itemprop="availabilityStarts">
                                    <svg class="minna-icon mr-2" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="3"/>
                                        <path d="M12 1v6M12 17v6M4.22 4.22l4.24 4.24M15.54 15.54l4.24 4.24M1 12h6M17 12h6M4.22 19.78l4.24-4.24M15.54 8.46l4.24-4.24"/>
                                    </svg>
                                    <?php echo esc_html($grant_data['status_display']); ?>
                                </span>
                                
                                <?php if (!empty($categories)) : ?>
                                    <?php foreach (array_slice($categories, 0, 2) as $category) : ?>
                                        <span class="minna-badge" style="background: var(--minna-pink);" itemprop="category">
                                            <?php echo esc_html($category->name); ?>
                                        </span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                
                                <?php if ($grant_data['is_featured']) : ?>
                                    <span class="minna-badge" style="background: var(--minna-accent);">
                                        <svg class="minna-icon mr-2" viewBox="0 0 24 24">
                                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                        </svg>
                                        注目
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($grant_data['adoption_rate'] > 0) : ?>
                                    <span class="minna-badge" style="background: var(--minna-secondary);">
                                        採択率 <?php echo intval($grant_data['adoption_rate']); ?>%
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <!-- メインタイトル -->
                            <h1 class="text-4xl md:text-6xl font-bold text-white mb-6 leading-tight" itemprop="name">
                                <?php echo esc_html(get_the_title()); ?>
                            </h1>
                            
                            <!-- 重要情報 -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                                <div class="bg-white/20 backdrop-blur-sm rounded-2xl p-6 border border-white/30">
                                    <div class="flex items-center mb-2">
                                        <svg class="minna-icon mr-2" viewBox="0 0 24 24" fill="white">
                                            <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                                        </svg>
                                        <span class="text-white/80 font-medium">最大助成額</span>
                                    </div>
                                    <div class="text-2xl md:text-3xl font-bold text-white" itemprop="offers">
                                        <?php echo esc_html($grant_data['amount_formatted']); ?>
                                    </div>
                                </div>
                                
                                <div class="bg-white/20 backdrop-blur-sm rounded-2xl p-6 border border-white/30">
                                    <div class="flex items-center mb-2">
                                        <svg class="minna-icon mr-2" viewBox="0 0 24 24" fill="white">
                                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                            <line x1="16" y1="2" x2="16" y2="6"/>
                                            <line x1="8" y1="2" x2="8" y2="6"/>
                                            <line x1="3" y1="10" x2="21" y2="10"/>
                                        </svg>
                                        <span class="text-white/80 font-medium">申請締切</span>
                                    </div>
                                    <div class="text-xl font-bold text-white" itemprop="validThrough">
                                        <?php echo esc_html($grant_data['deadline_formatted']); ?>
                                    </div>
                                </div>
                                
                                <div class="bg-white/20 backdrop-blur-sm rounded-2xl p-6 border border-white/30">
                                    <div class="flex items-center mb-2">
                                        <svg class="minna-icon mr-2" viewBox="0 0 24 24" fill="white">
                                            <path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1"/>
                                        </svg>
                                        <span class="text-white/80 font-medium">実施組織</span>
                                    </div>
                                    <div class="text-xl font-bold text-white" itemprop="provider">
                                        <?php echo esc_html($grant_data['organization']); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- CTA ボタン -->
                            <div class="flex flex-wrap gap-4">
                                <?php if (!empty($grant_data['official_url'])) : ?>
                                    <a href="<?php echo esc_url($grant_data['official_url']); ?>" 
                                       class="minna-btn-primary" 
                                       target="_blank" 
                                       rel="noopener"
                                       itemprop="url">
                                        <svg class="minna-icon" viewBox="0 0 24 24">
                                            <path d="M10 6H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                        公式サイトで申請する
                                    </a>
                                <?php endif; ?>
                                
                                <button onclick="window.print()" class="minna-btn-secondary">
                                    <svg class="minna-icon" viewBox="0 0 24 24">
                                        <polyline points="6,9 6,2 18,2 18,9"/>
                                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                                        <rect x="6" y="14" width="12" height="8"/>
                                    </svg>
                                    印刷・保存
                                </button>
                                
                                <button onclick="navigator.share({title: '<?php echo esc_js(get_the_title()); ?>', url: window.location.href})" 
                                        class="minna-btn-secondary"
                                        style="display: none;" 
                                        id="shareButton">
                                    <svg class="minna-icon" viewBox="0 0 24 24">
                                        <circle cx="18" cy="5" r="3"/>
                                        <circle cx="6" cy="12" r="3"/>
                                        <circle cx="18" cy="19" r="3"/>
                                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/>
                                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                                    </svg>
                                    共有
                                </button>
                            </div>
                        </div>
                    </div>
                </header>
                
                <!-- メインコンテンツ -->
                <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                    
                    <!-- 概要セクション -->
                    <?php if (!empty(get_the_excerpt()) || !empty(get_the_content())) : ?>
                        <section class="minna-card minna-section mb-8">
                            <div class="flex items-center mb-6">
                                <svg class="minna-icon mr-3 text-minna-primary" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path d="M9,11H15 M12,8v8"/>
                                </svg>
                                <h2 class="text-2xl font-bold text-gray-800">助成金概要</h2>
                            </div>
                            
                            <?php if (!empty(get_the_excerpt())) : ?>
                                <div class="text-lg text-gray-600 mb-4 leading-relaxed" itemprop="description">
                                    <?php echo wp_kses_post(get_the_excerpt()); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty(get_the_content())) : ?>
                                <div class="prose prose-lg max-w-none" itemprop="description">
                                    <?php echo wp_kses_post(apply_filters('the_content', get_the_content())); ?>
                                </div>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>
                    
                    <!-- 詳細情報グリッド -->
                    <div class="minna-info-grid">
                        
                        <!-- 対象者・対象事業 -->
                        <?php if (!empty($grant_data['grant_target'])) : ?>
                            <div class="minna-info-item">
                                <div class="flex items-center mb-3">
                                    <svg class="minna-icon mr-2 text-minna-secondary" viewBox="0 0 24 24">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                        <circle cx="12" cy="7" r="4"/>
                                    </svg>
                                    <h3 class="font-semibold text-gray-800">対象者・対象事業</h3>
                                </div>
                                <div class="text-gray-600">
                                    <?php echo wp_kses_post($grant_data['grant_target']); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- 対象経費 -->
                        <?php if (!empty($grant_data['eligible_expenses_detailed'])) : ?>
                            <div class="minna-info-item">
                                <div class="flex items-center mb-3">
                                    <svg class="minna-icon mr-2 text-minna-accent" viewBox="0 0 24 24">
                                        <rect x="1" y="3" width="15" height="13"/>
                                        <polygon points="16,8 20,8 23,11 23,16 16,16"/>
                                        <circle cx="5.5" cy="18.5" r="2.5"/>
                                        <circle cx="18.5" cy="18.5" r="2.5"/>
                                    </svg>
                                    <h3 class="font-semibold text-gray-800">対象経費</h3>
                                </div>
                                <div class="text-gray-600">
                                    <?php echo wp_kses_post($grant_data['eligible_expenses_detailed']); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- 補助率 -->
                        <?php if (!empty($grant_data['subsidy_rate_detailed'])) : ?>
                            <div class="minna-info-item">
                                <div class="flex items-center mb-3">
                                    <svg class="minna-icon mr-2 text-minna-pink" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="10"/>
                                        <path d="M16 8L8 16M16 16H12M16 16V12"/>
                                    </svg>
                                    <h3 class="font-semibold text-gray-800">補助率</h3>
                                </div>
                                <div class="text-gray-600 font-medium text-lg">
                                    <?php echo esc_html($grant_data['subsidy_rate_detailed']); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- 申請難易度 -->
                        <?php if (!empty($grant_data['difficulty_level'])) : ?>
                            <div class="minna-info-item">
                                <div class="flex items-center mb-3">
                                    <svg class="minna-icon mr-2 text-minna-purple" viewBox="0 0 24 24">
                                        <polygon points="13,2 3,14 12,14 11,22 21,10 12,10"/>
                                    </svg>
                                    <h3 class="font-semibold text-gray-800">申請難易度</h3>
                                </div>
                                <div class="flex items-center">
                                    <span class="text-lg font-semibold text-gray-800">
                                        <?php echo esc_html($grant_data['difficulty_display']); ?>
                                    </span>
                                    <?php if ($grant_data['adoption_rate'] > 0) : ?>
                                        <span class="ml-3 px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-medium">
                                            採択率 <?php echo intval($grant_data['adoption_rate']); ?>%
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- 申請方法 -->
                        <?php if (!empty($grant_data['application_method'])) : ?>
                            <div class="minna-info-item">
                                <div class="flex items-center mb-3">
                                    <svg class="minna-icon mr-2 text-minna-primary" viewBox="0 0 24 24">
                                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"/>
                                        <line x1="8" y1="21" x2="16" y2="21"/>
                                        <line x1="12" y1="17" x2="12" y2="21"/>
                                    </svg>
                                    <h3 class="font-semibold text-gray-800">申請方法</h3>
                                </div>
                                <div class="text-gray-600">
                                    <?php 
                                    $method_labels = [
                                        'online' => 'オンライン申請',
                                        'mail' => '郵送申請',
                                        'visit' => '窓口申請',
                                        'mixed' => 'オンライン・郵送併用'
                                    ];
                                    echo esc_html($method_labels[$grant_data['application_method']] ?? $grant_data['application_method']);
                                    ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- 地域制限 -->
                        <div class="minna-info-item">
                            <div class="flex items-center mb-3">
                                <svg class="minna-icon mr-2 text-minna-secondary" viewBox="0 0 24 24">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                                    <circle cx="12" cy="10" r="3"/>
                                </svg>
                                <h3 class="font-semibold text-gray-800">対象地域</h3>
                            </div>
                            <div class="text-gray-600">
                                <?php if (!empty($prefectures)) : ?>
                                    <div class="flex flex-wrap gap-2 mb-2">
                                        <?php foreach ($prefectures as $prefecture) : ?>
                                            <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm">
                                                <?php echo esc_html($prefecture->name); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($municipalities)) : ?>
                                    <div class="flex flex-wrap gap-2 mb-2">
                                        <?php foreach ($municipalities as $municipality) : ?>
                                            <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm">
                                                <?php echo esc_html($municipality->name); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($grant_data['area_notes'])) : ?>
                                    <p class="mt-2 text-sm"><?php echo wp_kses_post($grant_data['area_notes']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 詳細情報テーブル -->
                    <section class="mb-8">
                        <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                            <svg class="minna-icon mr-3 text-minna-primary" viewBox="0 0 24 24">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14,2 14,8 20,8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                                <line x1="16" y1="17" x2="8" y2="17"/>
                                <polyline points="10,9 9,9 8,9"/>
                            </svg>
                            詳細情報
                        </h2>
                        
                        <table class="minna-table">
                            <tbody>
                                <?php if (!empty($grant_data['application_period'])) : ?>
                                    <tr>
                                        <th style="width: 30%;">申請期間</th>
                                        <td><?php echo wp_kses_post($grant_data['application_period']); ?></td>
                                    </tr>
                                <?php endif; ?>
                                
                                <?php if (!empty($grant_data['min_amount']) && $grant_data['min_amount'] > 0) : ?>
                                    <tr>
                                        <th>最小助成額</th>
                                        <td><?php echo esc_html(gi_format_amount_unified($grant_data['min_amount'])); ?></td>
                                    </tr>
                                <?php endif; ?>
                                
                                <?php if (!empty($grant_data['contact_info'])) : ?>
                                    <tr>
                                        <th>問い合わせ先</th>
                                        <td><?php echo wp_kses_post($grant_data['contact_info']); ?></td>
                                    </tr>
                                <?php endif; ?>
                                
                                <?php if (!empty($grant_data['external_link'])) : ?>
                                    <tr>
                                        <th>関連リンク</th>
                                        <td>
                                            <a href="<?php echo esc_url($grant_data['external_link']); ?>" 
                                               target="_blank" 
                                               rel="noopener"
                                               class="text-minna-primary hover:text-minna-primary-dark font-medium">
                                                関連サイトを見る →
                                            </a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                
                                <tr>
                                    <th>最終更新日</th>
                                    <td>
                                        <?php 
                                        $last_updated = !empty($grant_data['last_updated']) 
                                            ? $grant_data['last_updated'] 
                                            : get_the_modified_date('Y年n月j日');
                                        echo esc_html($last_updated);
                                        ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </section>
                    
                    <!-- 必要書類 -->
                    <?php if (!empty($grant_data['required_documents_detailed'])) : ?>
                        <section class="minna-card minna-section mb-8">
                            <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                                <svg class="minna-icon mr-3 text-minna-accent" viewBox="0 0 24 24">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14,2 14,8 20,8"/>
                                    <line x1="16" y1="13" x2="8" y2="13"/>
                                    <line x1="16" y1="17" x2="8" y2="17"/>
                                    <polyline points="10,9 9,9 8,9"/>
                                </svg>
                                必要書類・申請資料
                            </h2>
                            
                            <div class="prose prose-lg max-w-none">
                                <?php echo wp_kses_post($grant_data['required_documents_detailed']); ?>
                            </div>
                        </section>
                    <?php endif; ?>
                    
                    <!-- 法的免責事項 -->
                    <section class="minna-alert">
                        <div class="flex items-start">
                            <svg class="minna-icon mr-3 mt-1 text-yellow-600" viewBox="0 0 24 24">
                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                <line x1="12" y1="9" x2="12" y2="13"/>
                                <line x1="12" y1="17" x2="12.01" y2="17"/>
                            </svg>
                            <div>
                                <h3 class="font-bold text-gray-800 mb-2">重要な注意事項</h3>
                                <p class="text-gray-700 text-sm leading-relaxed">
                                    本ページに掲載されている助成金・補助金の情報は、公開されている資料等を参考にして作成しており、
                                    <strong>実際の制度内容と異なる場合があります</strong>。申請前には必ず
                                    <strong>実施組織の公式サイト</strong>で最新の正確な情報をご確認ください。
                                    また、申請の可否や採択結果については、当サイトでは一切保証いたしません。
                                    詳細な申請条件や手続きについては、各実施組織に直接お問い合わせください。
                                </p>
                            </div>
                        </div>
                    </section>
                    
                    <!-- 関連助成金 -->
                    <?php
                    $related_grants = new WP_Query([
                        'post_type' => 'grant',
                        'posts_per_page' => 3,
                        'post__not_in' => [$post_id],
                        'meta_query' => [
                            [
                                'key' => 'application_status',
                                'value' => 'open',
                                'compare' => '='
                            ]
                        ],
                        'orderby' => 'rand'
                    ]);
                    
                    if ($related_grants->have_posts()) : ?>
                        <section class="mb-12">
                            <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                                <svg class="minna-icon mr-3 text-minna-primary" viewBox="0 0 24 24">
                                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                                </svg>
                                関連する助成金
                            </h2>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <?php while ($related_grants->have_posts()) : $related_grants->the_post(); ?>
                                    <?php $related_data = gi_get_all_grant_fields(get_the_ID()); ?>
                                    <div class="minna-card p-6">
                                        <h3 class="font-bold text-lg mb-3 text-gray-800">
                                            <a href="<?php echo esc_url(get_permalink()); ?>" 
                                               class="hover:text-minna-primary">
                                                <?php echo esc_html(get_the_title()); ?>
                                            </a>
                                        </h3>
                                        
                                        <div class="text-sm text-gray-600 mb-3">
                                            <?php echo esc_html($related_data['organization']); ?>
                                        </div>
                                        
                                        <div class="text-lg font-bold text-minna-primary mb-4">
                                            <?php echo esc_html($related_data['amount_formatted']); ?>
                                        </div>
                                        
                                        <a href="<?php echo esc_url(get_permalink()); ?>" 
                                           class="text-minna-primary hover:text-minna-primary-dark font-medium">
                                            詳細を見る →
                                        </a>
                                    </div>
                                <?php endwhile; ?>
                                <?php wp_reset_postdata(); ?>
                            </div>
                        </section>
                    <?php endif; ?>
                </main>
                
            </article>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

<!-- JavaScript機能 -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Web Share API サポートチェック
    if (navigator.share) {
        document.getElementById('shareButton').style.display = 'inline-flex';
    }
    
    // スムーズスクロール
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // カードホバーエフェクト強化
    document.querySelectorAll('.minna-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // パフォーマンス改善：画像の遅延読み込み
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.classList.add('loaded');
                        observer.unobserve(img);
                    }
                }
            });
        });
        
        document.querySelectorAll('img[data-src]').forEach(img => {
            imageObserver.observe(img);
        });
    }
});
</script>

<?php get_footer(); ?>