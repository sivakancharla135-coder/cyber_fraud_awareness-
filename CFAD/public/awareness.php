<?php
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../includes/functions.php';

$category = $_GET['category'] ?? 'all';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM awareness_articles WHERE is_published = 1";
$params = [];

if($category != 'all') {
    $sql .= " AND category = ?";
    $params[] = $category;
}

if($search) {
    $sql .= " AND (title LIKE ? OR content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY is_featured DESC, created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$articles = $stmt->fetchAll();

// Get top 5 most viewed articles
$top_articles = $pdo->query("SELECT * FROM awareness_articles WHERE is_published = 1 ORDER BY views DESC LIMIT 5")->fetchAll();

// Get categories with counts
$categories = $pdo->query("SELECT category, COUNT(*) as count FROM awareness_articles WHERE is_published = 1 GROUP BY category")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Awareness Hub - CyberSafe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .page-header { background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 20px; padding: 40px; text-align: center; color: white; margin-bottom: 30px; }
        .page-header h1 { font-size: 36px; margin-bottom: 10px; }
        .page-header p { font-size: 16px; opacity: 0.9; }
        .content-wrapper { display: grid; grid-template-columns: 280px 1fr; gap: 30px; }
        .sidebar { background: white; border-radius: 15px; padding: 20px; height: fit-content; position: sticky; top: 20px; }
        .sidebar-section { margin-bottom: 25px; }
        .sidebar-section h3 { color: #333; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #f0f0f0; }
        .category-list { list-style: none; }
        .category-list li { margin-bottom: 10px; }
        .category-list a { color: #666; text-decoration: none; display: flex; justify-content: space-between; transition: color 0.3s; }
        .category-list a:hover, .category-list a.active { color: #667eea; }
        .search-box { width: 100%; padding: 10px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 14px; }
        .search-box:focus { outline: none; border-color: #667eea; }
        .articles-grid { display: grid; gap: 20px; }
        .article-card { background: white; border-radius: 15px; overflow: hidden; transition: transform 0.3s, box-shadow 0.3s; }
        .article-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .article-content { padding: 25px; }
        .article-category { display: inline-block; padding: 4px 12px; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border-radius: 20px; font-size: 12px; margin-bottom: 15px; }
        .article-title { font-size: 20px; color: #333; margin-bottom: 10px; }
        .article-title a { color: #333; text-decoration: none; }
        .article-title a:hover { color: #667eea; }
        .article-excerpt { color: #666; line-height: 1.6; margin-bottom: 15px; }
        .article-meta { display: flex; gap: 15px; color: #999; font-size: 12px; }
        .featured-badge { background: #ffc107; color: #000; padding: 2px 8px; border-radius: 5px; font-size: 10px; }
        @media (max-width: 768px) { .content-wrapper { grid-template-columns: 1fr; } .sidebar { position: static; } .page-header { padding: 30px; } }
    </style>
</head>
<body>
    <?php require_once '../includes/navbar.php'; ?>
    <div class="container">
        <div class="page-header">
            <h1>📚 Cybersecurity Awareness Hub</h1>
            <p>Stay informed, stay protected. Learn about the latest cyber threats and how to defend against them.</p>
        </div>
        <div class="content-wrapper">
            <div class="sidebar">
                <div class="sidebar-section">
                    <h3>🔍 Search</h3>
                    <form method="GET">
                        <input type="text" name="search" class="search-box" placeholder="Search articles..." value="<?php echo htmlspecialchars($search); ?>">
                    </form>
                </div>
                <div class="sidebar-section">
                    <h3>📂 Categories</h3>
                    <ul class="category-list">
                        <li><a href="awareness.php" <?php echo $category == 'all' ? 'class="active"' : ''; ?>>All Topics <span>(<?php echo count($articles); ?>)</span></a></li>
                        <?php foreach($categories as $cat): ?>
                        <li><a href="awareness.php?category=<?php echo urlencode($cat['category']); ?>" <?php echo $category == $cat['category'] ? 'class="active"' : ''; ?>><?php echo $cat['category']; ?> <span>(<?php echo $cat['count']; ?>)</span></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="sidebar-section">
                    <h3>🔥 Popular Articles</h3>
                    <ul style="list-style: none;">
                        <?php foreach($top_articles as $top): ?>
                        <li style="margin-bottom: 12px;"><a href="article.php?id=<?php echo $top['id']; ?>" style="color: #666; text-decoration: none;">📄 <?php echo htmlspecialchars(substr($top['title'], 0, 40)); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="sidebar-section">
                    <h3>🎯 Quick Tips</h3>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 10px;">
                        <p>✓ Never share OTP with anyone</p>
                        <p>✓ Use strong, unique passwords</p>
                        <p>✓ Enable 2FA on all accounts</p>
                        <p>✓ Verify sender email addresses</p>
                        <p>✓ Keep software updated</p>
                    </div>
                </div>
            </div>
            <div class="articles-grid">
                <?php if(count($articles) > 0): ?>
                    <?php foreach($articles as $article): ?>
                    <div class="article-card">
                        <div class="article-content">
                            <div><span class="article-category"><?php echo htmlspecialchars($article['category']); ?></span><?php if($article['is_featured']): ?><span class="featured-badge" style="margin-left: 10px;">⭐ Featured</span><?php endif; ?></div>
                            <h2 class="article-title"><a href="article.php?id=<?php echo $article['id']; ?>"><?php echo htmlspecialchars($article['title']); ?></a></h2>
                            <p class="article-excerpt"><?php echo htmlspecialchars(substr($article['excerpt'] ?: strip_tags($article['content']), 0, 150)) . '...'; ?></p>
                            <div class="article-meta">
                                <span>📅 <?php echo date('M d, Y', strtotime($article['published_at'])); ?></span>
                                <span>👁️ <?php echo number_format($article['views']); ?> views</span>
                                <span>❤️ <?php echo $article['likes']; ?> likes</span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="card" style="text-align: center; padding: 60px;">
                        <p style="font-size: 18px; color: #666;">No articles found in this category.</p>
                        <a href="awareness.php" class="btn btn-primary" style="margin-top: 20px;">Browse All Articles</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>