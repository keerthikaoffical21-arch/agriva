<?php
require_once __DIR__ . '/layout/header.php';

use Agriva\Models\Product;
use Agriva\Core\Database;

$categories = Product::getCategories();

$filters = [
    'category' => $_GET['category'] ?? null,
    'organic_only' => !empty($_GET['organic_only']),
    'in_stock_only' => !empty($_GET['in_stock_only']),
    'farmer_id' => !empty($_GET['farmer_id']) ? (int)$_GET['farmer_id'] : null,
    'search' => trim($_GET['search'] ?? ''),
    'max_price' => !empty($_GET['max_price']) ? (float)$_GET['max_price'] : null,
    'sort' => $_GET['sort'] ?? 'popular'
];

$products = Product::getAllAvailable($filters);

$db = Database::getConnection();
$farmersList = $db->query("SELECT f.id, fm.farm_name FROM farmers f JOIN farms fm ON fm.farmer_id = f.id")->fetchAll();
?>

<div style="background: var(--color-surface); border-bottom: 1px solid var(--color-border); padding: 2rem 0;">
  <div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
      <div>
        <h1 style="font-size: 2rem; font-weight: 800; color: var(--color-text-main);">
          Fresh Farm Produce Catalog
        </h1>
        <p style="color: var(--color-text-muted);">
          Showing <?= count($products) ?> fresh harvests from local verified farms
        </p>
      </div>

      <!-- Quick filters -->
      <form method="GET" action="/catalog" style="display: flex; gap: 0.75rem; align-items: center;">
        <select name="sort" class="form-control" style="width: auto; padding: 0.5rem 1rem;" onchange="this.form.submit()">
          <option value="popular" <?= ($filters['sort'] ?? '') === 'popular' ? 'selected' : '' ?>>Sort: Most Popular</option>
          <option value="price_low" <?= ($filters['sort'] ?? '') === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
          <option value="price_high" <?= ($filters['sort'] ?? '') === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
          <option value="freshness" <?= ($filters['sort'] ?? '') === 'freshness' ? 'selected' : '' ?>>Freshness: Earliest Harvest</option>
        </select>
      </form>
    </div>
  </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
  <div style="display: grid; grid-template-columns: 280px 1fr; gap: 2.5rem;">
    <!-- Left Filter Sidebar -->
    <aside>
      <div class="card" style="position: sticky; top: 90px;">
        <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between;">
          <span>Filters</span>
          <a href="/catalog" style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Reset</a>
        </h3>

        <form method="GET" action="/catalog">
          <!-- Search input -->
          <div class="form-group">
            <label class="form-label">Search Keywords</label>
            <input type="text" name="search" class="form-control" placeholder="Tomatoes, Milk, Farm..." value="<?= htmlspecialchars($filters['search']) ?>">
          </div>

          <!-- Category select -->
          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category" class="form-control">
              <option value="">All Categories</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= htmlspecialchars($cat['slug']) ?>" <?= ($filters['category'] ?? '') === $cat['slug'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($currentLang === 'ta' ? $cat['name_ta'] : $cat['name_en']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Farmer select -->
          <div class="form-group">
            <label class="form-label">Filter by Farm</label>
            <select name="farmer_id" class="form-control">
              <option value="">All Partner Farms</option>
              <?php foreach ($farmersList as $frm): ?>
                <option value="<?= $frm['id'] ?>" <?= ($filters['farmer_id'] ?? 0) == $frm['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($frm['farm_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Checkbox Filters -->
          <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.5rem;">
            <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; cursor: pointer;">
              <input type="checkbox" name="organic_only" value="1" <?= $filters['organic_only'] ? 'checked' : '' ?>>
              <span>100% Certified Organic Only</span>
            </label>

            <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; cursor: pointer;">
              <input type="checkbox" name="in_stock_only" value="1" <?= $filters['in_stock_only'] ? 'checked' : '' ?>>
              <span>Available in Stock Today</span>
            </label>
          </div>

          <button type="submit" class="btn btn-primary" style="width: 100%;">
            Apply Filters
          </button>
        </form>
      </div>
    </aside>

    <!-- Product Grid -->
    <main>
      <?php if (empty($products)): ?>
        <div class="card" style="text-align: center; padding: 4rem 2rem;">
          <i class="fa-solid fa-seedling fa-3x" style="color: var(--color-text-light); margin-bottom: 1rem;"></i>
          <h3 style="font-size: 1.4rem; font-weight: 700; margin-bottom: 0.5rem;">No harvests matching your search</h3>
          <p style="color: var(--color-text-muted); margin-bottom: 1.5rem;">Try adjusting filters or checking back as farmers update fresh stocks at sunrise.</p>
          <a href="/catalog" class="btn btn-outline">Clear Filters</a>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-3">
          <?php foreach ($products as $prod): ?>
            <div class="product-card">
              <div class="product-image-wrap">
                <img src="<?= htmlspecialchars($prod['image_url']) ?>" alt="<?= htmlspecialchars($prod['title_en']) ?>" loading="lazy">
                <div class="product-badges">
                  <?php if ($prod['is_organic']): ?>
                    <span class="badge badge-organic"><i class="fa-solid fa-leaf"></i> Organic</span>
                  <?php endif; ?>
                  <span class="badge badge-fresh"><i class="fa-solid fa-clock"></i> <?= htmlspecialchars($prod['harvest_freshness_hours']) ?>h fresh</span>
                </div>
                <div class="product-farmer-tag">
                  <i class="fa-solid fa-tractor"></i> <?= htmlspecialchars($currentLang === 'ta' && $prod['farm_name_ta'] ? $prod['farm_name_ta'] : $prod['farm_name']) ?>
                </div>
              </div>

              <div class="product-body">
                <div class="product-category"><?= htmlspecialchars($currentLang === 'ta' ? $prod['category_name_ta'] : $prod['category_name_en']) ?></div>
                <h3 class="product-title">
                  <a href="/product/<?= $prod['id'] ?>" style="color: inherit;">
                    <?= htmlspecialchars($currentLang === 'ta' ? $prod['title_ta'] : $prod['title_en']) ?>
                  </a>
                </h3>

                <div class="product-meta">
                  <span class="product-freshness">
                    <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($currentLang === 'ta' ? $prod['harvest_notes_ta'] : $prod['harvest_notes_en']) ?>
                  </span>
                  <span style="font-weight: 600; font-size: 0.8rem; color: #d97706;">
                    ★ <?= number_format($prod['rating'], 1) ?> (<?= $prod['reviews_count'] ?>)
                  </span>
                </div>

                <div class="product-pricing-bar">
                  <div>
                    <span class="product-price">₹<?= number_format($prod['current_price'], 2) ?></span>
                    <span class="product-unit">/ <?= htmlspecialchars($prod['unit_value']) ?></span>
                  </div>
                  <?php if ($prod['is_available_today'] && $prod['today_remaining_qty'] > 0): ?>
                    <span class="badge badge-success" style="font-size: 0.72rem;">
                      <?= $prod['today_remaining_qty'] ?> <?= htmlspecialchars($prod['unit']) ?> left
                    </span>
                  <?php else: ?>
                    <span class="badge badge-danger" style="font-size: 0.72rem;">Sold Out Today</span>
                  <?php endif; ?>
                </div>

                <div class="product-actions">
                  <?php if ($prod['is_available_today'] && $prod['today_remaining_qty'] > 0): ?>
                    <button type="button" class="btn btn-outline btn-sm btn-add-to-cart" 
                            style="flex: 1;"
                            data-id="<?= $prod['id'] ?>" 
                            data-title="<?= htmlspecialchars($currentLang === 'ta' ? $prod['title_ta'] : $prod['title_en']) ?>"
                            data-price="<?= $prod['current_price'] ?>"
                            data-unit="<?= htmlspecialchars($prod['unit']) ?>"
                            data-image="<?= htmlspecialchars($prod['image_url']) ?>">
                      <i class="fa-solid fa-cart-plus"></i> <span data-i18n="add_to_cart">Add</span>
                    </button>

                    <button type="button" class="btn btn-primary btn-sm btn-buy-now" 
                            data-id="<?= $prod['id'] ?>" 
                            data-title="<?= htmlspecialchars($currentLang === 'ta' ? $prod['title_ta'] : $prod['title_en']) ?>"
                            data-price="<?= $prod['current_price'] ?>"
                            data-unit="<?= htmlspecialchars($prod['unit']) ?>"
                            data-image="<?= htmlspecialchars($prod['image_url']) ?>">
                      <span data-i18n="buy_now">Buy</span>
                    </button>
                  <?php else: ?>
                    <button type="button" class="btn btn-outline btn-sm" disabled style="width: 100%; opacity: 0.6;">
                      Harvest Sold Out
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
