<?php
/**
 * PropertyLink - Public Properties Listing Page
 * Stage C6: Integrated with PostgreSQL database with live search, filters, pagination, and image cards
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$page_title = 'Property Listings';
require_once __DIR__ . '/includes/header.php';

$pdo = get_db_connection();

// Capture and sanitize search and filter parameters
$search_q         = trim($_GET['q'] ?? '');
$search_location  = trim($_GET['location'] ?? '');
$search_type      = trim($_GET['type'] ?? '');
$search_trans     = trim($_GET['trans'] ?? '');
$search_min_price = trim($_GET['min_price'] ?? '');
$search_max_price = trim($_GET['max_price'] ?? '');

// Allowed database values for safety
$allowed_types = ['House', 'Shoplot', 'Factory'];
$allowed_trans = ['For Sale', 'For Rent'];

// Build WHERE conditions - Public listings MUST ALWAYS have status = 'Available'
$where_clauses = ["p.status = 'Available'"];
$params = [];

if ($search_q !== '') {
    $where_clauses[] = "(p.title ILIKE :q OR p.description ILIKE :q OR p.location ILIKE :q OR p.address ILIKE :q)";
    $params[':q'] = '%' . $search_q . '%';
}

if ($search_location !== '') {
    $where_clauses[] = "(p.location ILIKE :loc OR p.address ILIKE :loc)";
    $params[':loc'] = '%' . $search_location . '%';
}

if ($search_type !== '' && in_array($search_type, $allowed_types, true)) {
    $where_clauses[] = "p.property_type = :type";
    $params[':type'] = $search_type;
} else {
    $search_type = ''; // Reset invalid values
}

if ($search_trans !== '' && in_array($search_trans, $allowed_trans, true)) {
    $where_clauses[] = "p.transaction_type = :trans";
    $params[':trans'] = $search_trans;
} else {
    $search_trans = ''; // Reset invalid values
}

if ($search_min_price !== '' && normalize_money_input($search_min_price) !== null) {
    $where_clauses[] = "p.price >= :min_price";
    $params[':min_price'] = normalize_money_input($search_min_price);
} else {
    $search_min_price = '';
}

if ($search_max_price !== '' && normalize_money_input($search_max_price) !== null) {
    $where_clauses[] = "p.price <= :max_price";
    $params[':max_price'] = normalize_money_input($search_max_price);
} else {
    $search_max_price = '';
}

$where_sql = 'WHERE ' . implode(' AND ', $where_clauses);

// 1. Total matching count query
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM properties p $where_sql");
$count_stmt->execute($params);
$total_count = (int)$count_stmt->fetchColumn();

// 2. Pagination calculation
$per_page = 9;
$total_pages = max(1, (int)ceil($total_count / $per_page));
$current_page = max(1, min($total_pages, (int)($_GET['page'] ?? 1)));
$offset = ($current_page - 1) * $per_page;

// 3. Data query with LIMIT & OFFSET
$sql = "SELECT p.*, 
            (SELECT image_url FROM property_images pi WHERE pi.property_id = p.id AND pi.is_primary = TRUE LIMIT 1) AS primary_image_url
        FROM properties p
        $where_sql
        ORDER BY p.created_at DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$public_properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
require_once __DIR__.'/includes/business_core.php';
$pl_public_reserved=pl_reserved($pdo,array_column($public_properties,'id'));

// Helper to preserve active filter parameters in pagination links
$filter_params = [
    'q'         => $search_q,
    'location'  => $search_location,
    'type'      => $search_type,
    'trans'     => $search_trans,
    'min_price' => $search_min_price,
    'max_price' => $search_max_price,
];

function build_page_url(int $page_num, array $current_filters): string {
    $query = array_filter($current_filters, fn($val) => $val !== '' && $val !== null);
    if ($page_num > 1) {
        $query['page'] = $page_num;
    }
    return base_url('properties.php' . (!empty($query) ? '?' . http_build_query($query) : ''));
}

$has_active_filters = ($search_q !== '' || $search_location !== '' || $search_type !== '' || $search_trans !== '' || $search_min_price !== '' || $search_max_price !== '');
?>

<!-- Page Header -->
<div class="py-4" style="background-color: var(--color-secondary-bg); border-bottom: 1px solid var(--color-border);">
  <div class="container">
    <span class="text-uppercase small fw-bold" style="color: var(--color-primary); letter-spacing: 0.05em;">Browse</span>
    <h1 class="fw-bold fs-2 text-white mt-1 mb-1">Property Listings</h1>
    <p class="text-secondary mb-0 small">Verified residential houses, commercial shoplots, and industrial factories.</p>
  </div>
</div>

<div class="container py-4">
  <!-- Search & Filter Controls -->
  <div class="dark-card p-3 p-md-4 mb-4">
    <form action="<?php echo base_url('properties.php'); ?>" method="GET">
      <div class="row g-3">
        <!-- Keyword Search -->
        <div class="col-lg-3 col-md-6">
          <label class="form-label form-label-muted">Keyword</label>
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-secondary">
              <i class="bi bi-search"></i>
            </span>
            <input 
              type="text" 
              name="q" 
              class="form-control form-control-dark" 
              placeholder="Title, description..." 
              value="<?php echo htmlspecialchars($search_q); ?>"
            >
          </div>
        </div>

        <!-- Location Search -->
        <div class="col-lg-3 col-md-6">
          <label class="form-label form-label-muted">Location</label>
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-secondary">
              <i class="bi bi-geo-alt"></i>
            </span>
            <input 
              type="text" 
              name="location" 
              class="form-control form-control-dark" 
              placeholder="Area (e.g. Petaling Jaya)" 
              value="<?php echo htmlspecialchars($search_location); ?>"
            >
          </div>
        </div>

        <!-- Transaction Type -->
        <div class="col-lg-3 col-sm-6">
          <label class="form-label form-label-muted">Transaction</label>
          <select name="trans" class="form-select form-select-dark form-select-sm">
            <option value="">All Transactions</option>
            <option value="For Sale" <?php echo ($search_trans === 'For Sale') ? 'selected' : ''; ?>>For Sale</option>
            <option value="For Rent" <?php echo ($search_trans === 'For Rent') ? 'selected' : ''; ?>>For Rent</option>
          </select>
        </div>

        <!-- Property Type -->
        <div class="col-lg-3 col-sm-6">
          <label class="form-label form-label-muted">Property Type</label>
          <select name="type" class="form-select form-select-dark form-select-sm">
            <option value="">All Types</option>
            <option value="House" <?php echo ($search_type === 'House') ? 'selected' : ''; ?>>House (Residential)</option>
            <option value="Shoplot" <?php echo ($search_type === 'Shoplot') ? 'selected' : ''; ?>>Shoplot (Commercial)</option>
            <option value="Factory" <?php echo ($search_type === 'Factory') ? 'selected' : ''; ?>>Factory (Industrial)</option>
          </select>
        </div>

        <!-- Price Range Min & Max -->
        <div class="col-lg-3 col-sm-6">
          <label class="form-label form-label-muted">Min Price (RM)</label>
          <input 
            type="text" inputmode="decimal" data-money-input 
            name="min_price" 
            class="form-control form-control-dark form-control-sm" 
            placeholder="0" 
            min="0" 
            step="100" 
            value="<?php echo htmlspecialchars($search_min_price); ?>"
          >
        </div>

        <div class="col-lg-3 col-sm-6">
          <label class="form-label form-label-muted">Max Price (RM)</label>
          <input 
            type="text" inputmode="decimal" data-money-input 
            name="max_price" 
            class="form-control form-control-dark form-control-sm" 
            placeholder="Any" 
            min="0" 
            step="100" 
            value="<?php echo htmlspecialchars($search_max_price); ?>"
          >
        </div>

        <!-- Buttons -->
        <div class="col-lg-6 d-flex align-items-end gap-2">
          <button type="submit" class="btn btn-accent btn-sm py-2 px-4 flex-grow-1">
            <i class="bi bi-funnel me-1"></i> Apply Filters
          </button>
          <?php if ($has_active_filters): ?>
            <a href="<?php echo base_url('properties.php'); ?>" class="btn btn-dark-subtle btn-sm py-2 px-3 text-nowrap">
              <i class="bi bi-x-circle me-1"></i> Reset
            </a>
          <?php endif; ?>
        </div>
      </div>
    </form>
  </div>

  <!-- Listings Result Count & Active Filters Indicator -->
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div class="small text-secondary">
      <?php if ($total_count > 0): ?>
        Showing <span class="text-white fw-bold"><?php echo ($offset + 1); ?> &ndash; <?php echo min($offset + count($public_properties), $total_count); ?></span> of <span class="text-white fw-bold"><?php echo $total_count; ?></span> available properties
      <?php else: ?>
        Showing <span class="text-white fw-bold">0</span> available properties
      <?php endif; ?>
    </div>
    <?php if ($has_active_filters): ?>
      <div class="d-flex flex-wrap align-items-center gap-1">
        <span class="small text-secondary me-1">Active filters:</span>
        <?php if ($search_q !== ''): ?>
          <span class="badge" style="background-color: var(--color-primary-light); color: var(--color-primary); border: 1px solid var(--color-border); font-size: 0.72rem;">
            Keyword: &ldquo;<?php echo htmlspecialchars($search_q); ?>&rdquo;
          </span>
        <?php endif; ?>
        <?php if ($search_trans !== ''): ?>
          <span class="badge" style="background-color: var(--color-secondary-bg); color: var(--color-text-muted-dark); border: 1px solid var(--color-border); font-size: 0.72rem;">
            <?php echo htmlspecialchars($search_trans); ?>
          </span>
        <?php endif; ?>
        <?php if ($search_type !== ''): ?>
          <span class="badge" style="background-color: var(--color-secondary-bg); color: var(--color-text-muted-dark); border: 1px solid var(--color-border); font-size: 0.72rem;">
            <?php echo htmlspecialchars($search_type); ?>
          </span>
        <?php endif; ?>
        <?php if ($search_location !== ''): ?>
          <span class="badge" style="background-color: var(--color-secondary-bg); color: var(--color-text-muted-dark); border: 1px solid var(--color-border); font-size: 0.72rem;">
            Loc: <?php echo htmlspecialchars($search_location); ?>
          </span>
        <?php endif; ?>
        <?php if ($search_min_price !== '' || $search_max_price !== ''): ?>
          <span class="badge" style="background-color: var(--color-secondary-bg); color: var(--color-text-muted-dark); border: 1px solid var(--color-border); font-size: 0.72rem;">
            Price: RM <?php echo format_money(normalize_money_input($search_min_price) ?? '0'); ?> &ndash; <?php echo ($search_max_price !== '' ? format_money(normalize_money_input($search_max_price)) : 'Any'); ?>
          </span>
        <?php endif; ?>
        <a href="<?php echo base_url('properties.php'); ?>" class="btn btn-link btn-sm text-secondary p-0 ms-2" style="font-size: 0.75rem;" title="Clear all filters">
          Clear all
        </a>
      </div>
    <?php endif; ?>
  </div>

  <!-- Property Cards Grid -->
  <?php if (empty($public_properties)): ?>
    <div class="dark-card p-5 text-center text-secondary">
      <i class="bi bi-houses fs-1 d-block mb-3 opacity-50"></i>
      <h4 class="text-white fw-bold mb-2">No Properties Available</h4>
      <p class="small mb-3">There are currently no active listings matching your search criteria.</p>
      <a href="<?php echo base_url('properties.php'); ?>" class="btn btn-accent btn-sm px-4">
        Reset Search
      </a>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($public_properties as $prop): ?>
        <div class="col-lg-4 col-md-6">
          <div class="property-card h-100 d-flex flex-column">
            <div class="property-card-img-wrapper" style="position: relative; height: 210px; background-color: var(--color-secondary-bg); overflow: hidden;">
              <?php if ($prop['transaction_type'] === 'For Sale'): ?>
                <span class="property-tag-badge tag-for-sale">For Sale</span>
              <?php else: ?>
                <span class="property-tag-badge tag-for-rent">For Rent</span>
              <?php endif; ?>

              <?php if (!empty($prop['primary_image_url'])): ?>
                <img 
                  width="640" height="420" loading="lazy" decoding="async"
                  src="<?php echo htmlspecialchars(pl_demo_image_source($prop['primary_image_url'])); ?>" 
                  alt="<?php echo htmlspecialchars($prop['title']); ?>" 
                  style="width: 100%; height: 100%; object-fit: cover;" 
                  onerror="this.src=''; this.parentElement.innerHTML='<div class=\'property-card-img-placeholder d-flex flex-column align-items-center justify-content-center h-100 text-secondary\'><i class=\'bi bi-house-door fs-1\'></i><div class=\'small mt-1\'>Property Image</div></div>';"
                >
              <?php else: ?>
                <div class="property-card-img-placeholder d-flex flex-column align-items-center justify-content-center h-100 text-secondary">
                  <?php if ($prop['property_type'] === 'House'): ?>
                    <i class="bi bi-house-door fs-1"></i>
                  <?php elseif ($prop['property_type'] === 'Shoplot'): ?>
                    <i class="bi bi-shop fs-1"></i>
                  <?php else: ?>
                    <i class="bi bi-buildings fs-1"></i>
                  <?php endif; ?>
                  <div class="small mt-1"><?php echo htmlspecialchars($prop['property_type']); ?></div>
                </div>
              <?php endif; ?>
            </div>

            <div class="property-card-body d-flex flex-column flex-grow-1 p-3">
              <div class="property-type-label small text-uppercase fw-bold" style="color: var(--pl-accent); font-size: 0.72rem;">
                <?php echo htmlspecialchars($prop['property_type']); ?>
              </div>
<?php if(isset($pl_public_reserved[(int)$prop['id']])): ?><p class="text-warning fw-bold">Booked by Another Customer</p><?php endif; ?>
              <h3 class="property-card-title fs-5 fw-bold text-white mb-1 text-truncate" title="<?php echo htmlspecialchars($prop['title']); ?>">
                <a href="<?php echo base_url('property-details.php?id=' . (int)$prop['id']); ?>" class="text-white text-decoration-none hover-accent">
                  <?php echo htmlspecialchars($prop['title']); ?>
                </a>
              </h3>
              <div class="property-card-location small text-secondary mb-2">
                <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($prop['location']); ?>
              </div>
              <div class="property-card-price fs-4 fw-bold mb-3" style="color: var(--pl-accent);">
                RM <?php echo format_money($prop['price'], 2); ?>
                <?php if ($prop['transaction_type'] === 'For Rent'): ?>
                  <span class="fs-6 fw-normal text-secondary">/ mo</span>
                <?php endif; ?>
              </div>
              
              <div class="property-card-specs d-flex gap-3 small text-secondary mb-3 pb-3 border-bottom border-secondary" style="border-color: var(--pl-border) !important;">
                <?php if ($prop['property_type'] !== 'Factory' && ($prop['bedrooms'] !== null)): ?>
                  <span class="property-spec-item"><i class="bi bi-door-open me-1"></i> <?php echo (int)$prop['bedrooms']; ?> Beds</span>
                <?php endif; ?>
                <?php if ($prop['property_type'] !== 'Factory' && ($prop['bathrooms'] !== null)): ?>
                  <span class="property-spec-item"><i class="bi bi-droplet me-1"></i> <?php echo (int)$prop['bathrooms']; ?> Baths</span>
                <?php endif; ?>
                <?php if ($prop['built_up_sqft']): ?>
                  <span class="property-spec-item"><i class="bi bi-aspect-ratio me-1"></i> <?php echo number_format((int)$prop['built_up_sqft']); ?> sqft</span>
                <?php endif; ?>
              </div>

              <div class="mt-auto">
                <a href="<?php echo base_url('property-details.php?id=' . (int)$prop['id']); ?>" class="btn btn-outline-accent w-100 btn-sm py-2">
                  View Details
                </a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination Controls (Preserves active filters) -->
    <?php if ($total_pages > 1): ?>
      <div class="d-flex justify-content-between align-items-center mt-5 pt-3 border-top" style="border-color: var(--color-border) !important;">
        <div class="small text-secondary">
          Page <strong class="text-white"><?php echo $current_page; ?></strong> of <strong class="text-white"><?php echo $total_pages; ?></strong>
        </div>
        <nav aria-label="Properties pagination">
          <ul class="pagination pagination-sm mb-0">
            <!-- Previous Button -->
            <li class="page-item <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">
              <a class="page-link" href="<?php echo build_page_url($current_page - 1, $filter_params); ?>" aria-label="Previous">
                <i class="bi bi-chevron-left"></i>
              </a>
            </li>

            <!-- Page Number Links -->
            <?php for ($p = 1; $p <= $total_pages; $p++): ?>
              <?php if ($p === 1 || $p === $total_pages || ($p >= $current_page - 2 && $p <= $current_page + 2)): ?>
                <li class="page-item <?php echo ($p === $current_page) ? 'active' : ''; ?>">
                  <a class="page-link" href="<?php echo build_page_url($p, $filter_params); ?>">
                    <?php echo $p; ?>
                  </a>
                </li>
              <?php elseif ($p === $current_page - 3 || $p === $current_page + 3): ?>
                <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
              <?php endif; ?>
            <?php endfor; ?>

            <!-- Next Button -->
            <li class="page-item <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
              <a class="page-link" href="<?php echo build_page_url($current_page + 1, $filter_params); ?>" aria-label="Next">
                <i class="bi bi-chevron-right"></i>
              </a>
            </li>
          </ul>
        </nav>
      </div>
    <?php endif; ?>

  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
