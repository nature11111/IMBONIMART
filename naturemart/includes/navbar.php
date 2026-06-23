<nav class="navbar navbar-expand-lg nova-navbar sticky-top">
    <div class="container-xl">
        <!-- Logo -->
        <a class="navbar-brand" href="<?= BASE_URL ?>">
            <span class="logo-text">Nature<span>Mart</span></span>
        </a>

        <!-- Search (desktop) -->
        <form class="search-form d-none d-lg-flex" action="<?= BASE_URL ?>/pages/shop.php" method="GET">
            <div class="search-wrap">
                <select name="cat" class="search-cat">
                    <option value=""><?= t('all_option') ?></option>
                    <?php foreach ($_categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="q" placeholder="<?= t('search_ph') ?>" value="<?= e($_GET['q'] ?? '') ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
            </div>
        </form>

        <!-- Right Icons -->
        <div class="nav-icons">
            <a href="<?= BASE_URL ?>/pages/wishlist.php" class="nav-icon" title="<?= t('wishlist') ?>">
                <i class="far fa-heart"></i>
            </a>
            <a href="<?= BASE_URL ?>/pages/cart.php" class="nav-icon cart-icon" title="<?= t('cart') ?>">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-badge" id="cart-badge" <?= $_cart_count < 1 ? 'style="display:none"' : '' ?>>
                    <?= $_cart_count ?>
                </span>
            </a>
            <?php if (is_logged_in()): ?>
            <div class="dropdown">
                <a class="nav-icon" data-bs-toggle="dropdown">
                    <i class="fas fa-user-circle"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text fw-semibold"><?= e($_SESSION['user_name']) ?></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/pages/orders.php"><i class="fas fa-box me-2"></i><?= t('my_orders') ?></a></li>
                    <?php if (is_admin()): ?>
                    <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/"><i class="fas fa-tachometer-alt me-2"></i><?= t('admin') ?></a></li>
                    <?php endif; ?>
                    <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/pages/logout.php"><i class="fas fa-sign-out-alt me-2"></i><?= t('logout') ?></a></li>
                </ul>
            </div>
            <?php else: ?>
            <a href="<?= BASE_URL ?>/pages/login.php" class="nav-icon" title="<?= t('login') ?>">
                <i class="fas fa-user"></i>
            </a>
            <?php endif; ?>
            <button class="navbar-toggler ms-2" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <i class="fas fa-bars text-white"></i>
            </button>
        </div>

        <!-- Nav Links -->
        <div class="collapse navbar-collapse" id="navMenu">
            <!-- Mobile search -->
            <form class="d-lg-none mt-3 mb-2" action="<?= BASE_URL ?>/pages/shop.php" method="GET">
                <div class="input-group">
                    <input type="text" class="form-control" name="q" placeholder="<?= t('search_ph') ?>">
                    <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </form>
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>"><?= t('home') ?></a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><?= t('shop') ?></a>
                    <ul class="dropdown-menu mega-menu">
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/pages/shop.php"><i class="fas fa-store me-2"></i><?= t('all_products') ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php foreach ($_categories as $cat): ?>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/pages/shop.php?category=<?= $cat['id'] ?>">
                                <i class="fas <?= e($cat['icon']) ?> me-2" style="color:<?= e($cat['color']) ?>"></i>
                                <?= e($cat['name']) ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/pages/shop.php?deals=1"><i class="fas fa-fire me-1 text-danger"></i><?= t('deals') ?></a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/pages/about.php"><?= t('about') ?></a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/pages/contact.php"><?= t('contact') ?></a></li>
            </ul>
        </div>
    </div>
</nav>
