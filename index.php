<?php
/**
 * PropertyLink - Public Home Page
 * Stage C6: Integrated with PostgreSQL database for live available property listings
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$page_title = 'PropertyLink';
require_once __DIR__ . '/includes/header.php';

$pdo = get_db_connection();

// Fetch latest available properties from database
$featured_stmt = $pdo->prepare("
    SELECT p.*,
           (SELECT image_url FROM property_images pi WHERE pi.property_id = p.id AND pi.is_primary = TRUE LIMIT 1) AS primary_image_url
    FROM properties p
    WHERE p.status = 'Available'
    ORDER BY p.created_at DESC
    LIMIT 6
");
$featured_stmt->execute();
$featured_properties = $featured_stmt->fetchAll(PDO::FETCH_ASSOC);
require_once __DIR__.'/includes/business_core.php';
$pl_public_reserved=pl_reserved($pdo,array_column($featured_properties,'id'));
?>

<!-- Hero Banner Section -->
<section class="hero-section">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-7 text-center text-lg-start">
        <span class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3" style="background-color: var(--color-primary-light); border: 1px solid var(--color-border); font-size: 0.8rem; color: var(--color-primary);">
          <i class="bi bi-building"></i> Real Estate Listing & Client Management
        </span>
        <h1 class="hero-title mb-3">PropertyLink</h1>
        <p class="h4 mb-3">YOUR PROPERTY. YOUR FUTURE.</p>
        <p class="hero-subtitle mb-4">
          Discover residential, commercial, and industrial properties for sale or rent. Explore listings, compare options, and connect directly with your property agent via WhatsApp or phone — all in one seamless platform.
        </p>
        <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
          <a href="<?php echo base_url('properties.php'); ?>" class="btn btn-accent px-4 py-2">
            <i class="bi bi-grid me-1"></i> Browse Listings
          </a>
          <a href="<?php echo get_tel_link(); ?>" class="btn btn-dark-subtle px-4 py-2">
            <i class="bi bi-telephone me-1" style="color: var(--color-primary);"></i> Call <?php echo htmlspecialchars(pl_brand_phone_label(AGENT_PHONE)); ?>
          </a>
        </div>
      </div>

      <!-- Quick Search Form -->
      <div class="col-lg-5">
        <div class="dark-card p-4">
          <h5 class="fw-bold mb-3 text-white">Search Properties</h5>
          <form action="<?php echo base_url('properties.php'); ?>" method="GET">
            <div class="mb-3">
              <label class="form-label form-label-muted">Transaction</label>
              <select name="trans" class="form-select form-select-dark">
                <option value="">All Transactions</option>
                <option value="For Sale">For Sale</option>
                <option value="For Rent">For Rent</option>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label form-label-muted">Property Type</label>
              <select name="type" class="form-select form-select-dark">
                <option value="">All Types</option>
                <option value="House">House (Residential)</option>
                <option value="Shoplot">Shoplot (Commercial)</option>
                <option value="Factory">Factory (Industrial)</option>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label form-label-muted">Location</label>
              <input type="text" name="location" class="form-control form-control-dark" placeholder="e.g. Petaling Jaya, Subang">
            </div>

            <button type="submit" class="btn btn-accent w-100 py-2">
              <i class="bi bi-search me-1"></i> Search
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Property Categories -->
<section class="py-5">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
      <div>
        <span class="text-uppercase small fw-bold" style="color: var(--pl-accent); letter-spacing: 0.05em;">Categories</span>
        <h2 class="fs-3 fw-bold mt-1 text-white">Property Types</h2>
      </div>
      <div class="text-secondary small mt-2 mt-md-0">
        Residential &bull; Commercial &bull; Industrial
      </div>
    </div>

    <div class="row g-4">
      <div class="col-md-4">
        <div class="dark-card p-4 h-100 d-flex flex-column">
          <div class="mb-3" style="color: var(--pl-accent); font-size: 1.8rem;">
            <i class="bi bi-house-door"></i>
          </div>
          <h4 class="fw-bold fs-5 text-white mb-2">Residential House</h4>
          <p class="text-secondary small mb-4 flex-grow-1">
            Terrace houses, semi-detached, condominiums, and bungalows for family living and investment.
          </p>
          <a href="<?php echo base_url('properties.php?type=House'); ?>" class="btn btn-dark-subtle btn-sm align-self-start">
            View Houses <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>
      </div>

      <div class="col-md-4">
        <div class="dark-card p-4 h-100 d-flex flex-column">
          <div class="mb-3" style="color: var(--pl-accent); font-size: 1.8rem;">
            <i class="bi bi-shop"></i>
          </div>
          <h4 class="fw-bold fs-5 text-white mb-2">Commercial Shoplot</h4>
          <p class="text-secondary small mb-4 flex-grow-1">
            Ground floor retail lots, corner commercial units, and multi-storey shop offices for business.
          </p>
          <a href="<?php echo base_url('properties.php?type=Shoplot'); ?>" class="btn btn-dark-subtle btn-sm align-self-start">
            View Shoplots <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>
      </div>

      <div class="col-md-4">
        <div class="dark-card p-4 h-100 d-flex flex-column">
          <div class="mb-3" style="color: var(--pl-accent); font-size: 1.8rem;">
            <i class="bi bi-buildings"></i>
          </div>
          <h4 class="fw-bold fs-5 text-white mb-2">Industrial Factory</h4>
          <p class="text-secondary small mb-4 flex-grow-1">
            Light and medium industrial factories, production facilities, and storage warehouses.
          </p>
          <a href="<?php echo base_url('properties.php?type=Factory'); ?>" class="btn btn-dark-subtle btn-sm align-self-start">
            View Factories <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Featured Listings Showcase (Demonstrating the Card Layout) -->
<section class="py-5" style="background-color: var(--color-secondary-bg); border-top: 1px solid var(--color-border); border-bottom: 1px solid var(--color-border);">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <span class="text-uppercase small fw-bold" style="color: var(--color-primary); letter-spacing: 0.05em;">Featured</span>
        <h2 class="fs-3 fw-bold mt-1 text-white">Latest Properties</h2>
      </div>
      <a href="<?php echo base_url('properties.php'); ?>" class="btn btn-dark-subtle btn-sm">
        All Listings <i class="bi bi-chevron-right ms-1"></i>
      </a>
    </div>

    <?php if (empty($featured_properties)): ?>
      <div class="dark-card p-5 text-center text-secondary">
        <i class="bi bi-houses fs-1 d-block mb-3 opacity-50"></i>
        <h4 class="text-white fw-bold mb-2">No Properties Currently Listed</h4>
        <p class="small mb-4">There are currently no active property listings in our catalog. Check back soon or contact Gibson Fun directly for upcoming opportunities.</p>
        <div class="d-flex justify-content-center gap-2">
          <a href="<?php echo get_whatsapp_link(); ?>" target="_blank" class="btn btn-accent btn-sm px-4">
            <i class="bi bi-whatsapp me-1"></i> Contact via WhatsApp
          </a>
          <a href="<?php echo get_tel_link(); ?>" class="btn btn-dark-subtle btn-sm px-4">
            <i class="bi bi-telephone me-1"></i> Call Agent
          </a>
        </div>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($featured_properties as $prop): ?>
          <div class="col-lg-4 col-md-6">
            <div class="property-card h-100 d-flex flex-column">
              <div class="property-card-img-wrapper" style="position: relative; height: 210px; background-color: var(--color-secondary-bg); overflow: hidden;">
                <?php if ($prop['transaction_type'] === 'For Sale'): ?>
                  <span class="property-tag-badge tag-for-sale">For Sale</span>
                <?php else: ?>
                  <span class="property-tag-badge tag-for-rent">For Rent</span>
                <?php endif; ?>

                <?php if (!empty($prop['primary_image_url'])): ?>
                  <img width="640" height="420" loading="lazy" decoding="async" src="<?php echo htmlspecialchars(pl_demo_image_source($prop['primary_image_url'])); ?>" alt="<?php echo htmlspecialchars($prop['title']); ?>" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.src=''; this.parentElement.innerHTML='<div class=\'property-card-img-placeholder\'><i class=\'bi bi-house-door fs-1\'></i></div>';">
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
                  <?php echo htmlspecialchars($prop['title']); ?>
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
    <?php endif; ?>
  </div>
</section>

<!-- Direct Agent Contact Section -->
<section class="py-5">
  <div class="container">
    <div class="dark-card p-4 p-md-5">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <span class="text-uppercase small fw-bold" style="color: var(--pl-accent); letter-spacing: 0.05em;">Direct Inquiries</span>
          <h3 class="fw-bold text-white mt-1 mb-2">Interested in any property or need more details?</h3>
          <p class="text-secondary mb-0">
            Contact <strong><?php echo htmlspecialchars(pl_brand_agent_name(AGENT_NAME)); ?></strong> directly via phone or WhatsApp for property inquiries and private viewings.
          </p>
        </div>
        <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
          <a href="<?php echo get_tel_link(); ?>" class="btn btn-accent px-4 py-2">
            <i class="bi bi-telephone-fill me-1"></i> <?php echo htmlspecialchars(pl_brand_phone_label(AGENT_PHONE)); ?>
          </a>
          <a href="<?php echo get_whatsapp_link(); ?>" target="_blank" class="btn btn-dark-subtle px-4 py-2">
            <i class="bi bi-whatsapp text-success me-1"></i> WhatsApp
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
