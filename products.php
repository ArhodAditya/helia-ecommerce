<?php
session_start();
require_once 'config/db.php';
require_once 'includes/product_helpers.php';
require_once 'includes/ui_helpers.php';
require_once 'includes/catalog_helpers.php';

$categories = getShopCategories($pdo);
$filters = readCatalogFilters($_GET, $categories);
$products = getCatalogProducts($pdo, $filters);
$categoryCounts = getCatalogCategoryCounts($pdo, $filters);
$activeChips = getActiveCatalogChips($filters, $categories);
$sortOptions = getCatalogSortOptions();
$priceRanges = getCatalogPriceRanges();
$resultCount = count($products);
$heading = getCatalogHeading($filters, $categories);
$selectedCategoryName = getCategoryName($categories, $filters['category']);
$clearAllLink = buildCatalogLink($filters, [
    'search' => '',
    'category' => '',
    'min_price' => '',
    'max_price' => '',
    'in_stock' => false,
    'exclusive' => false,
    'bestseller' => false,
]);

if ($selectedCategoryName !== '') {
    $subheading = 'Everything in ' . $selectedCategoryName . '. Narrow it down by price and availability, then sort the way you like.';
} elseif ($heading === 'Exclusive Collection') {
    $subheading = 'Limited pieces and premium picks available only at Helia.';
} elseif ($heading === 'Bestsellers') {
    $subheading = 'The products shoppers across Bangladesh order the most.';
} else {
    $subheading = 'Filter by category, price and availability, then sort to find exactly what you want.';
}

$pageTitle = $heading;
require_once 'includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
        <?php if ($selectedCategoryName !== ''): ?>
            <li class="breadcrumb-item"><a href="products.php">Shop</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($selectedCategoryName) ?></li>
        <?php else: ?>
            <li class="breadcrumb-item active" aria-current="page">Shop</li>
        <?php endif; ?>
    </ol>
</nav>

<div class="shop-head">
    <?php if ($selectedCategoryName !== ''): ?>
        <?= categoryIcon($selectedCategoryName) ?>
    <?php elseif ($heading === 'Exclusive Collection'): ?>
        <span class="category-icon shop-head-icon shop-head-exclusive"><i class="bi bi-gem" aria-hidden="true"></i></span>
    <?php elseif ($heading === 'Bestsellers'): ?>
        <span class="category-icon shop-head-icon shop-head-bestseller"><i class="bi bi-award" aria-hidden="true"></i></span>
    <?php else: ?>
        <?= categoryIcon('', 'all') ?>
    <?php endif; ?>
    <div>
        <h1 class="shop-title"><?= e($heading) ?></h1>
        <p class="shop-sub"><?= e($subheading) ?></p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-3">
        <aside class="offcanvas-lg offcanvas-start shop-sidebar" tabindex="-1" id="shopFilters" aria-labelledby="shopFiltersLabel">
            <div class="offcanvas-header border-bottom">
                <h2 class="offcanvas-title h5 mb-0" id="shopFiltersLabel"><i class="bi bi-sliders me-1" aria-hidden="true"></i> Filters</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#shopFilters" aria-label="Close filters"></button>
            </div>
            <div class="offcanvas-body">
                <form method="get" action="products.php" id="catalogFilters" class="shop-filter-form w-100 needs-loading" data-clean-query>
                    <div class="filter-group">
                        <label for="filterSearch" class="filter-title">Search</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                            <input type="search" class="form-control" id="filterSearch" name="search" value="<?= e($filters['search']) ?>" placeholder="Name or serial no." maxlength="100">
                        </div>
                    </div>

                    <fieldset class="filter-group">
                        <legend class="filter-title">Category</legend>
                        <div class="filter-options">
                            <label class="filter-option <?= $filters['category'] === '' ? 'is-active' : '' ?>">
                                <input type="radio" name="category" value="" data-auto-submit <?= $filters['category'] === '' ? 'checked' : '' ?>>
                                <span class="filter-option-name"><?= categoryIcon('', 'all', 16) ?>All categories</span>
                                <span class="filter-count"><?= (int) $categoryCounts['all'] ?></span>
                            </label>
                            <?php foreach ($categories as $category): ?>
                                <?php
                                $categoryId = (string) $category['id'];
                                $categoryTotal = $categoryCounts[$categoryId] ?? 0;
                                $isSelected = $filters['category'] === $categoryId;
                                ?>
                                <label class="filter-option <?= $isSelected ? 'is-active' : '' ?> <?= $categoryTotal === 0 ? 'is-empty' : '' ?>">
                                    <input type="radio" name="category" value="<?= (int) $category['id'] ?>" data-auto-submit <?= $isSelected ? 'checked' : '' ?>>
                                    <span class="filter-option-name"><?= categoryIcon($category['name'], null, 16) ?><?= e($category['name']) ?></span>
                                    <span class="filter-count"><?= (int) $categoryTotal ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <fieldset class="filter-group">
                        <legend class="filter-title">Price range (BDT)</legend>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label for="minPrice" class="visually-hidden">Minimum price in BDT</label>
                                <input type="number" class="form-control form-control-sm" id="minPrice" name="min_price" min="0" step="any" inputmode="decimal" placeholder="Min" value="<?= e($filters['min_price']) ?>">
                            </div>
                            <div class="col-6">
                                <label for="maxPrice" class="visually-hidden">Maximum price in BDT</label>
                                <input type="number" class="form-control form-control-sm" id="maxPrice" name="max_price" min="0" step="any" inputmode="decimal" placeholder="Max" value="<?= e($filters['max_price']) ?>">
                            </div>
                        </div>
                        <div class="price-chips">
                            <?php foreach ($priceRanges as $range): ?>
                                <?php $isActiveRange = $filters['min_price'] === $range['min'] && $filters['max_price'] === $range['max']; ?>
                                <a href="<?= e(buildCatalogLink($filters, ['min_price' => $range['min'], 'max_price' => $range['max']])) ?>" class="price-chip <?= $isActiveRange ? 'is-active' : '' ?>" <?= $isActiveRange ? 'aria-current="true"' : '' ?>><?= e($range['label']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <fieldset class="filter-group">
                        <legend class="filter-title">Availability &amp; picks</legend>
                        <div class="form-check form-switch filter-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="inStockOnly" name="in_stock" value="1" data-auto-submit <?= $filters['in_stock'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="inStockOnly"><i class="bi bi-box-seam text-primary" aria-hidden="true"></i> In stock only</label>
                        </div>
                        <div class="form-check form-switch filter-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="exclusiveOnly" name="exclusive" value="1" data-auto-submit <?= $filters['exclusive'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="exclusiveOnly"><i class="bi bi-gem text-warning" aria-hidden="true"></i> Exclusive only</label>
                        </div>
                        <div class="form-check form-switch filter-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="bestsellersOnly" name="bestseller" value="1" data-auto-submit <?= $filters['bestseller'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="bestsellersOnly"><i class="bi bi-award text-success" aria-hidden="true"></i> Bestsellers</label>
                        </div>
                    </fieldset>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Apply filters</button>
                        <?php if (!empty($activeChips)): ?>
                            <a href="<?= e($clearAllLink) ?>" class="btn btn-outline-secondary">Clear all filters</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </aside>
    </div>

    <div class="col-lg-9">
        <nav class="category-pills d-lg-none" aria-label="Shop by category">
            <a href="<?= e(buildCatalogLink($filters, ['category' => ''])) ?>" class="category-pill <?= $filters['category'] === '' ? 'is-active' : '' ?>" <?= $filters['category'] === '' ? 'aria-current="page"' : '' ?>>
                All <span class="filter-count"><?= (int) $categoryCounts['all'] ?></span>
            </a>
            <?php foreach ($categories as $category): ?>
                <?php $isSelected = $filters['category'] === (string) $category['id']; ?>
                <a href="<?= e(buildCatalogLink($filters, ['category' => (string) $category['id']])) ?>" class="category-pill <?= $isSelected ? 'is-active' : '' ?>" <?= $isSelected ? 'aria-current="page"' : '' ?>>
                    <?= e($category['name']) ?> <span class="filter-count"><?= (int) ($categoryCounts[(string) $category['id']] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="shop-toolbar">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button class="btn btn-outline-primary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#shopFilters" aria-controls="shopFilters">
                    <i class="bi bi-sliders"></i> Filters
                    <?php if (!empty($activeChips)): ?>
                        <span class="badge rounded-pill text-bg-primary ms-1"><?= count($activeChips) ?></span>
                    <?php endif; ?>
                </button>
                <p class="shop-count mb-0" role="status">
                    <strong><?= $resultCount ?></strong> <?= $resultCount === 1 ? 'product' : 'products' ?><?php if (!empty($activeChips)): ?> <?= $resultCount === 1 ? 'matches' : 'match' ?> your filters<?php else: ?> available<?php endif; ?>
                </p>
            </div>
            <div class="shop-sort">
                <label for="sortSelect" class="small text-body-secondary text-nowrap mb-0">Sort by</label>
                <select id="sortSelect" name="sort" form="catalogFilters" class="form-select form-select-sm" data-auto-submit>
                    <?php foreach ($sortOptions as $sortKey => $sortLabel): ?>
                        <option value="<?= $sortKey === 'featured' ? '' : e($sortKey) ?>" <?= $filters['sort'] === $sortKey ? 'selected' : '' ?>><?= e($sortLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <?php if (!empty($activeChips)): ?>
            <div class="active-filters" aria-label="Active filters">
                <?php foreach ($activeChips as $chip): ?>
                    <a href="<?= e($chip['link']) ?>" class="filter-chip" title="Remove this filter" aria-label="Remove filter: <?= e($chip['label']) ?>">
                        <i class="bi <?= e($chip['icon']) ?>" aria-hidden="true"></i><?= e($chip['label']) ?><i class="bi bi-x-lg filter-chip-x" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
                <a href="<?= e($clearAllLink) ?>" class="filter-clear">Clear all</a>
            </div>
        <?php endif; ?>

        <?php if (empty($products)): ?>
            <?php if (!empty($activeChips)): ?>
                <?= renderEmptyState('No products match your filters', 'Try removing a filter, choosing another category or widening the price range.', 'Clear all filters', $clearAllLink, 'bi-funnel') ?>
            <?php else: ?>
                <?= renderEmptyState('No products yet', 'New products will appear here as soon as they are added.', '', '', 'bi-box-seam') ?>
            <?php endif; ?>
        <?php else: ?>
            <div class="row row-cols-2 row-cols-md-3 row-cols-xxl-4 product-grid">
                <?php foreach ($products as $product): ?>
                    <?php include 'includes/product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
