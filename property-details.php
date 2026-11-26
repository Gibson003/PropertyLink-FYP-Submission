<?php
/**
 * PropertyLink - Public Property Detail Page
 * Stage C6: Integrated with PostgreSQL database, image gallery, and direct WhatsApp/telephone inquiries
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/factory_fields.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/property_fees.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/property_callback.php';
header('Cache-Control: no-store, private');

$property_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$pdo = get_db_connection();

$found_property = null;
$gallery_images = [];

if ($property_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM properties WHERE id = :id");
        $stmt->execute([':id' => $property_id]);
        $found_property = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($found_property && $found_property['status'] === 'Available') {
            $img_stmt = $pdo->prepare("SELECT * FROM property_images WHERE property_id = :id ORDER BY is_primary DESC, display_order ASC, id ASC");
            $img_stmt->execute([':id' => $property_id]);
            $gallery_images = $img_stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        // A database failure is a server error, not a missing property.
        throw $e;
    }
}

$is_available = ($found_property && $found_property['status'] === 'Available');
$callback_feedback = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $callback_feedback = $is_available
        ? pl_callback_submit($pdo, $property_id, $_POST)
        : ['status'=>422, 'message'=>'This listing is no longer available. Please browse our other properties.'];
    if ($callback_feedback['status'] === 303) {
        $_SESSION['callback_success'][$property_id] = $callback_feedback['message'];
        header('Location: '.base_url('property-details.php?id='.$property_id).'#request-callback', true, 303);
        exit;
    }
    http_response_code($callback_feedback['status']);
    if (isset($callback_feedback['retry'])) header('Retry-After: '.(int)$callback_feedback['retry']);
}
$callback_success = $_SESSION['callback_success'][$property_id] ?? null;
unset($_SESSION['callback_success'][$property_id]);
$callback_nonce = $is_available ? pl_callback_form($property_id) : '';
$page_whatsapp_message = $found_property ? pl_property_contact_message($found_property, !$is_available) : '';
require_once __DIR__.'/includes/business_core.php';
$pl_detail_reserved=$is_available?pl_reserved($pdo,[(int)$found_property['id']]):[];

if ($is_available) {
    $page_title = htmlspecialchars($found_property['title']);
} elseif ($found_property) {
    $page_title = 'Listing No Longer Available';
} else {
    $page_title = 'Property Not Found';
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumb Header -->
<div class="py-4" style="background-color: var(--color-secondary-bg); border-bottom: 1px solid var(--color-border);">
  <div class="container">
    <div class="d-flex align-items-center gap-2 mb-2">
      <a href="<?php echo base_url('properties.php'); ?>" class="text-secondary text-decoration-none small">
        <i class="bi bi-arrow-left me-1"></i> Back to Listings
      </a>
      <?php if ($is_available): ?>
        <span class="text-secondary">&bull;</span>
        <span class="badge" style="background-color: var(--color-primary-light); color: var(--color-primary); border: 1px solid var(--color-border);">
          <?php echo htmlspecialchars($found_property['property_type']); ?>
        </span>
        <span class="badge" style="background-color: var(--color-secondary-bg); color: var(--color-text-muted-dark); border: 1px solid var(--color-border);">
          <?php echo htmlspecialchars($found_property['transaction_type']); ?>
        </span>
      <?php endif; ?>
    </div>
<?php if($pl_detail_reserved): ?><p class="text-warning fw-bold">Booked by Another Customer — please confirm availability with the agent.</p><?php endif; ?>
    <h1 class="fw-bold fs-2 text-white mb-0">
      <?php 
        if ($is_available) {
            echo htmlspecialchars($found_property['title']);
        } elseif ($found_property) {
            echo 'Listing No Longer Available';
        } else {
            echo 'Property Not Found';
        }
      ?>
    </h1>
  </div>
</div>

<div class="container py-4">
  <?php if (!$found_property): ?>
    <!-- Nonexistent / Invalid Property ID -->
    <div class="dark-card p-5 text-center text-secondary">
      <i class="bi bi-house-x fs-1 d-block mb-3 opacity-50"></i>
      <h3 class="fw-bold text-white mb-2">Property Not Found</h3>
      <p class="small mb-4">The listing you requested does not exist or has been removed from our catalog.</p>
      <a href="<?php echo base_url('properties.php'); ?>" class="btn btn-accent px-4 py-2">
        <i class="bi bi-grid me-1"></i> Browse Available Listings
      </a>
    </div>

  <?php elseif (!$is_available): ?>
    <!-- Sold, Rented, or Inactive Listing State -->
    <div class="dark-card p-5 text-center text-secondary">
      <div class="mb-3" style="color: var(--color-warning); font-size: 2.5rem;">
        <i class="bi bi-slash-circle"></i>
      </div>
      <h3 class="fw-bold text-white mb-2">Listing No Longer Available</h3>
      <p class="small mb-2">
        <strong><?php echo htmlspecialchars($found_property['title']); ?></strong> (ID #<?php echo (int)$found_property['id']; ?>) is currently marked as 
        <span class="badge" style="background-color: var(--color-secondary-bg); color: var(--color-text-muted-dark); border: 1px solid var(--color-border);">
          <?php echo htmlspecialchars($found_property['status']); ?>
        </span>.
      </p>
      <p class="small text-secondary mb-4">
        This property is no longer open for active public inquiries. Browse our active properties or contact Gibson Fun directly for upcoming opportunities.
      </p>
      <div class="d-flex flex-wrap justify-content-center gap-2">
        <a href="<?php echo base_url('properties.php'); ?>" class="btn btn-accent px-4 py-2">
          <i class="bi bi-grid me-1"></i> Browse Available Listings
        </a>
        <a href="<?php echo htmlspecialchars(get_whatsapp_link(pl_property_contact_message($found_property, true)), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-dark-subtle px-4 py-2">
          <i class="bi bi-whatsapp me-1 text-success"></i> Ask About Similar Units
        </a>
      </div>
    </div>

  <?php else: ?>
    <!-- Active Available Property Details View -->
    <div class="row g-4">
      <!-- Left Column: Gallery & Details -->
      <div class="col-lg-8">
        <!-- Main Image / Gallery -->
        <div class="dark-card p-3 mb-4">
          <?php if (!empty($gallery_images)): ?>
            <div class="mb-3 rounded overflow-hidden" style="max-height: 460px; background-color: var(--color-secondary-bg);">
              <img 
                id="mainGalleryImage" 
                width="1200" height="800" fetchpriority="high" decoding="async"
                src="<?php echo htmlspecialchars(pl_demo_image_source($gallery_images[0]['image_url'])); ?>" 
                alt="<?php echo htmlspecialchars($found_property['title']); ?>" 
                class="img-fluid w-100" 
                style="object-fit: cover; max-height: 460px; aspect-ratio: 3 / 2;" 
                onerror="this.src=''; this.parentElement.innerHTML='<div class=\'d-flex flex-column align-items-center justify-content-center py-5 text-secondary\'><i class=\'bi bi-image fs-1 opacity-50 mb-2\'></i><div class=\'small\'>Photograph unavailable</div></div>';"
              >
            </div>
            <?php if (count($gallery_images) > 1): ?>
              <div class="d-flex gap-2 overflow-auto pb-2">
                <?php foreach ($gallery_images as $idx => $img): ?>
                  <a 
                    href="<?php echo htmlspecialchars(pl_demo_image_source($img['image_url'])); ?>" 
                    onclick="document.getElementById('mainGalleryImage').src = this.href; return false;" 
                    style="width: 90px; height: 65px; border-radius: 6px; overflow: hidden; flex-shrink: 0; border: 1px solid var(--color-border); cursor: pointer;"
                    title="View photograph <?php echo $idx + 1; ?>"
                  >
                    <img 
                      src="<?php echo htmlspecialchars(pl_demo_image_source($img['image_url'])); ?>" 
                      alt="Thumbnail <?php echo $idx + 1; ?>" 
                      width="90" height="65" loading="lazy" decoding="async"
                      style="width: 100%; height: 100%; object-fit: cover;"
                    >
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          <?php else: ?>
            <div class="d-flex flex-column align-items-center justify-content-center py-5 text-secondary rounded" style="background-color: var(--color-secondary-bg); min-height: 320px;">
              <?php if ($found_property['property_type'] === 'House'): ?>
                <i class="bi bi-house-door fs-1 opacity-50 mb-2"></i>
              <?php elseif ($found_property['property_type'] === 'Shoplot'): ?>
                <i class="bi bi-shop fs-1 opacity-50 mb-2"></i>
              <?php else: ?>
                <i class="bi bi-buildings fs-1 opacity-50 mb-2"></i>
              <?php endif; ?>
              <div class="small fw-semibold">No photographs uploaded yet for this property listing</div>
              <div class="small text-secondary mt-1">Contact agent Gibson Fun to request a video walkthrough or schedule a private viewing.</div>
            </div>
          <?php endif; ?>
        </div>

        <!-- Specifications Overview -->
        <div class="dark-card p-4 mb-4">
          <h4 class="fw-bold text-white mb-3">Property Specifications</h4>
          <div class="row g-3 mb-4">
<?php if ($found_property['property_type'] === 'Factory'): ?>
<?php echo factory_specifications($found_property); ?>
<?php else: ?>
            <!-- Bedrooms -->
            <div class="col-sm-3 col-6 text-center p-3 rounded" style="background-color: var(--color-surface); border: 1px solid var(--color-border);">
              <div class="text-secondary small mb-1"><i class="bi bi-door-open me-1" style="color: var(--color-primary);"></i> Bedrooms</div>
              <div class="fs-5 fw-bold text-white">
                <?php echo $found_property['bedrooms'] !== null ? (int)$found_property['bedrooms'] : '<span class="text-secondary fw-normal">N/A</span>'; ?>
              </div>
            </div>

            <!-- Bathrooms -->
            <div class="col-sm-3 col-6 text-center p-3 rounded" style="background-color: var(--color-surface); border: 1px solid var(--color-border);">
              <div class="text-secondary small mb-1"><i class="bi bi-droplet me-1" style="color: var(--color-primary);"></i> Bathrooms</div>
              <div class="fs-5 fw-bold text-white">
                <?php echo $found_property['bathrooms'] !== null ? (int)$found_property['bathrooms'] : '<span class="text-secondary fw-normal">N/A</span>'; ?>
              </div>
            </div>

<?php endif; ?>
            <!-- Built-up sqft -->
            <div class="col-sm-3 col-6 text-center p-3 rounded" style="background-color: var(--color-surface); border: 1px solid var(--color-border);">
              <div class="text-secondary small mb-1"><i class="bi bi-aspect-ratio me-1" style="color: var(--color-primary);"></i> Built-up</div>
              <div class="fs-5 fw-bold text-white">
                <?php echo $found_property['built_up_sqft'] ? number_format((int)$found_property['built_up_sqft']) . ' sqft' : '<span class="text-secondary fw-normal">-</span>'; ?>
              </div>
            </div>

            <!-- Land area sqft -->
            <div class="col-sm-3 col-6 text-center p-3 rounded" style="background-color: var(--color-surface); border: 1px solid var(--color-border);">
              <div class="text-secondary small mb-1"><i class="bi bi-bounding-box me-1" style="color: var(--color-primary);"></i> Land Area</div>
              <div class="fs-5 fw-bold text-white">
                <?php echo $found_property['land_area_sqft'] ? number_format((int)$found_property['land_area_sqft']) . ' sqft' : '<span class="text-secondary fw-normal">-</span>'; ?>
              </div>
            </div>
          </div>

          <!-- Description -->
          <h5 class="fw-bold text-white mb-2">Detailed Description</h5>
          <div class="text-secondary small lh-lg" style="white-space: pre-line;">
            <?php echo htmlspecialchars($found_property['description'] ?: 'Please contact the agent directly for full property details, floorplans, and viewing arrangements.'); ?>
          </div>

          <!-- Address & Location -->
          <h5 class="fw-bold text-white mt-4 mb-2">Location & Neighborhood</h5>
          <div class="text-secondary small">
            <div><i class="bi bi-geo-alt me-1" style="color: var(--color-primary);"></i> <strong>Area:</strong> <?php echo htmlspecialchars($found_property['location']); ?></div>
            <?php if (!empty($found_property['address'])): ?>
              <div class="mt-1"><i class="bi bi-signpost me-1" style="color: var(--color-primary);"></i> <strong>Address:</strong> <?php echo htmlspecialchars($found_property['address']); ?></div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Right Column: Pricing & Direct Agent Contact Card -->
      <div class="col-lg-4">
        <div class="dark-card p-4 mb-4 sticky-top" style="top: 80px;">
          <div class="small text-secondary text-uppercase fw-bold" style="letter-spacing: 0.05em;">Asking Price</div>
          <div class="fs-2 fw-bold mb-3" style="color: var(--color-primary);">
            RM <?php echo format_money($found_property['price'], 2); ?>
            <?php if ($found_property['transaction_type'] === 'For Rent'): ?>
              <span class="fs-6 fw-normal text-secondary">/ month</span>
            <?php endif; ?>
          </div>

          <div class="d-flex align-items-center gap-2 mb-3">
            <span class="badge" style="background-color: var(--color-secondary-bg); color: var(--color-text-muted-dark); border: 1px solid var(--color-border);">
              <i class="bi bi-geo-alt me-1"></i> <?php echo htmlspecialchars($found_property['location']); ?>
            </span>
            <span class="badge" style="background-color: var(--color-success-bg); color: var(--color-success-text); border: 1px solid var(--color-success-border);">
              <?php echo htmlspecialchars($found_property['status']); ?>
            </span>
          </div>

          <hr style="border-color: var(--color-border);">

          <div class="mb-3">
            <div class="small text-secondary mb-1">Direct Real Estate Agent</div>
            <div class="fw-bold text-white fs-6"><?php echo htmlspecialchars(AGENT_NAME); ?></div>
            <div class="small text-secondary">Registered Agent &bull; Single Administrator</div>
            <?php if (AGENT_REN && AGENT_REN !== 'Not Available' && AGENT_REN !== '-'): ?>
              <div class="small text-secondary">REN: <?php echo htmlspecialchars(AGENT_REN); ?></div>
            <?php endif; ?>
          </div>

          <?php 
            $wa_message = pl_property_contact_message($found_property);
          ?>

          <div class="d-grid gap-2">
            <a href="<?php echo htmlspecialchars(get_whatsapp_link($wa_message), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-accent py-2 d-flex align-items-center justify-content-center gap-2">
              <i class="bi bi-whatsapp"></i>
              <span>WhatsApp Inquiry</span>
            </a>
            <a href="<?php echo get_tel_link(); ?>" class="btn btn-dark-subtle py-2 d-flex align-items-center justify-content-center gap-2">
              <i class="bi bi-telephone" style="color: var(--color-primary);"></i>
              <span>Call <?php echo htmlspecialchars(AGENT_PHONE); ?></span>
            </a>
          </div>

          <form id="request-callback" method="post" action="<?php echo base_url('property-details.php?id='.$property_id); ?>#request-callback" class="mt-4">
            <h2 class="h6 text-white">Prefer us to contact you?</h2>
            <p class="small text-secondary">Leave your phone number and the agent can contact you about this property. No account required.</p>
            <?php if ($callback_success || $callback_feedback): ?>
              <div class="alert <?php echo $callback_success ? 'alert-success' : 'alert-danger'; ?> small" role="alert"><?php echo htmlspecialchars($callback_success ?? $callback_feedback['message'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="callback_nonce" value="<?php echo htmlspecialchars($callback_nonce, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="mb-2">
              <label for="callback-country" class="form-label small">Country code</label>
              <select id="callback-country" name="country_code" class="form-select" autocomplete="tel-country-code" required>
                <?php foreach (customer_country_codes() as $code=>$label): ?>
                  <option value="<?php echo htmlspecialchars($code); ?>" <?php echo (is_string($_POST['country_code'] ?? null) ? $_POST['country_code'] : '+60') === $code ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label for="callback-phone" class="form-label small">Your phone number</label>
              <input id="callback-phone" name="phone" type="tel" class="form-control" autocomplete="tel-national" inputmode="tel" maxlength="40" placeholder="e.g. 012 345 6789" value="<?php echo htmlspecialchars(is_string($_POST['phone'] ?? null) ? substr($_POST['phone'], 0, 40) : '', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
            <div class="d-none" aria-hidden="true"><label>Company<input name="company" tabindex="-1" autocomplete="off"></label></div>
            <div class="form-check mb-3">
              <input id="callback-consent" class="form-check-input" type="checkbox" name="consent" value="yes" required>
              <label for="callback-consent" class="form-check-label small text-secondary">I agree that the property agent may contact me by phone or WhatsApp about this listing. My number will not be displayed publicly.</label>
            </div>
            <button type="submit" class="btn btn-accent w-100">Request a callback</button>
          </form>

          <div class="mt-3 p-2 rounded text-secondary" style="background-color: var(--color-secondary-bg); font-size: 0.72rem; line-height: 1.4;">
            <i class="bi bi-shield-check me-1 text-success"></i> Direct contact with <?php echo htmlspecialchars(AGENT_NAME); ?>. No middleman fees or external registration needed.
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
  <?php if ($found_property && $found_property['transaction_type'] === 'For Rent'): ?>
    <?php require __DIR__ . '/includes/rental_calculator.php'; ?>
  <?php elseif ($found_property && $found_property['transaction_type'] === 'For Sale'): ?>
    <?php require __DIR__ . '/includes/property_payment_information.php'; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
