<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$search    = trim($_GET['q']        ?? '');
$cat_id    = (int)($_GET['category'] ?? 0);
$min_price = (int)($_GET['min']     ?? 0);
$max_price = (int)($_GET['max']     ?? 0);
$sort      = $_GET['sort']          ?? 'newest';
$deals     = !empty($_GET['deals']);
$per_page  = 12;
$page      = max(1, (int)($_GET['page'] ?? 1));

$where  = ['p.status = 1'];
$params = [];
if ($search)    { $where[] = "(p.name LIKE ? OR p.description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($cat_id)    { $where[] = 'p.category_id = ?'; $params[] = $cat_id; }
if ($min_price) { $where[] = 'COALESCE(p.sale_price,p.price) >= ?'; $params[] = $min_price; }
if ($max_price) { $where[] = 'COALESCE(p.sale_price,p.price) <= ?'; $params[] = $max_price; }
if ($deals)     { $where[] = 'p.sale_price IS NOT NULL'; }

$where_sql = implode(' AND ', $where);
$order_map = [
    'newest'     => 'p.created_at DESC',
    'price_asc'  => 'COALESCE(p.sale_price,p.price) ASC',
    'price_desc' => 'COALESCE(p.sale_price,p.price) DESC',
    'popular'    => 'p.review_count DESC',
    'rating'     => 'p.rating DESC',
];
$order_sql = $order_map[$sort] ?? $order_map['newest'];

$db = Database::getInstance();
$count_row  = $db->fetch("SELECT COUNT(*) AS n FROM products p WHERE $where_sql", $params);
$pagination = paginate((int)$count_row['n'], $page, $per_page);
$products   = $db->fetchAll(
    "SELECT p.*, c.name AS cat_name, c.color AS cat_color
     FROM products p LEFT JOIN categories c ON c.id=p.category_id
     WHERE $where_sql ORDER BY $order_sql LIMIT {$pagination['limit']} OFFSET {$pagination['offset']}",
    $params
);
$wishlist_ids = wishlist_ids();
$active_cat   = $cat_id ? $db->fetch("SELECT * FROM categories WHERE id=?", [$cat_id]) : null;

$sort_labels = [
    'newest'     => t('sort_newest'),
    'price_asc'  => t('sort_price_asc'),
    'price_desc' => t('sort_price_desc'),
    'popular'    => t('sort_popular'),
    'rating'     => t('sort_rated'),
];

$page_title = $active_cat ? e($active_cat['name']) : ($search ? t('results_for') . ' "' . e($search) . '"' : t('breadcrumb_shop'));
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-hero">
    <div class="container-xl">
        <h1><?= $active_cat ? e($active_cat['name']) : ($deals ? t('hot_deals') : ($search ? t('results_for') . ' "' . e($search) . '"' : t('shop_page_title'))) ?></h1>
        <nav>
            <ol class="breadcrumb breadcrumb-nova mt-2">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><?= t('home') ?></a></li>
                <li class="breadcrumb-item active"><?= t('breadcrumb_shop') ?></li>
                <?php if ($active_cat): ?><li class="breadcrumb-item active"><?= e($active_cat['name']) ?></li><?php endif; ?>
            </ol>
        </nav>
    </div>
</div>

<div class="shop-page">
    <div class="container-xl">
        <?= show_flash('shop') ?>
        <div class="row g-4">

            <!-- FILTER SIDEBAR -->
            <div class="col-lg-3">
                <div class="filter-sidebar">
                    <div class="filter-title">
                        <?= t('filters') ?>
                        <a href="<?= BASE_URL ?>/pages/shop.php" class="text-muted small text-decoration-none"><?= t('clear_all') ?></a>
                    </div>
                    <form method="GET" action="<?= BASE_URL ?>/pages/shop.php" id="filterForm">
                        <?php if ($search): ?>
                        <input type="hidden" name="q" value="<?= e($search) ?>">
                        <?php endif; ?>

                        <div class="filter-group">
                            <div class="filter-label"><?= t('categories') ?></div>
                            <?php foreach ($_categories as $cat): ?>
                            <label class="filter-check">
                                <input type="radio" name="category" value="<?= $cat['id'] ?>"
                                       <?= $cat_id == $cat['id'] ? 'checked' : '' ?>
                                       onchange="document.getElementById('filterForm').submit()">
                                <label><?= e($cat['name']) ?></label>
                            </label>
                            <?php endforeach; ?>
                            <label class="filter-check mt-1">
                                <input type="radio" name="category" value=""
                                       <?= !$cat_id ? 'checked' : '' ?>
                                       onchange="document.getElementById('filterForm').submit()">
                                <label><?= t('all_categories') ?></label>
                            </label>
                        </div>

                        <div class="filter-group">
                            <div class="filter-label"><?= t('price_range') ?></div>
                            <div class="price-range-inputs mb-2">
                                <input type="number" name="min" placeholder="<?= t('min_ph') ?>" value="<?= $min_price ?: '' ?>">
                                <input type="number" name="max" placeholder="<?= t('max_ph') ?>" value="<?= $max_price ?: '' ?>">
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary w-100"><?= t('apply') ?></button>
                        </div>

                        <div class="filter-group">
                            <div class="filter-label"><?= t('offers') ?></div>
                            <label class="filter-check">
                                <input type="checkbox" name="deals" value="1"
                                       <?= $deals ? 'checked' : '' ?>
                                       onchange="document.getElementById('filterForm').submit()">
                                <label><i class="fas fa-fire text-danger me-1"></i><?= t('on_sale') ?></label>
                            </label>
                        </div>

                        <input type="hidden" name="sort" value="<?= e($sort) ?>">
                    </form>
                </div>
            </div>

            <!-- PRODUCTS GRID -->
            <div class="col-lg-9">
                <div class="sort-bar">
                    <span class="results-count">
                        <strong><?= $pagination['total'] ?></strong> <?= t('products_found') ?>
                    </span>
                    <div class="d-flex align-items-center gap-3">
                        <select class="sort-select" onchange="location.href=this.value">
                            <?php foreach ($sort_labels as $val => $label): ?>
                            <option value="<?= BASE_URL ?>/pages/shop.php?<?= http_build_query(array_merge($_GET, ['sort'=>$val, 'page'=>1])) ?>"
                                    <?= $sort === $val ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <?php if (empty($products)): ?>
                <div class="empty-state">
                    <i class="fas fa-search-minus"></i>
                    <h4><?= t('no_products') ?></h4>
                    <p><?= t('try_adjust') ?></p>
                    <a href="<?= BASE_URL ?>/pages/shop.php" class="btn-primary-nova"><?= t('clear_filters') ?></a>
                </div>
                <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $p): ?>
                    <?php include __DIR__ . '/../includes/product_card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($pagination['pages'] > 1): ?>
                <nav class="mt-5 d-flex justify-content-center">
                    <ul class="pagination pagination-nova">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$page-1])) ?>">&laquo;</a>
                        </li>
                        <?php for ($i = max(1,$page-2); $i <= min($pagination['pages'],$page+2); $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>"><?= $i ?></a>
                        </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $pagination['pages'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$page+1])) ?>">&raquo;</a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
