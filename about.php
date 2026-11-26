<?php
/**
 * PropertyLink - About & Contact Page
 * Stage 1: Minimalist Black / Dark Charcoal Theme
 */
$page_title = 'About & Contact';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row g-5 align-items-center">
    <div class="col-lg-7">
      <span class="text-uppercase small fw-bold" style="color: var(--pl-accent); letter-spacing: 0.05em;">About</span>
      <h1 class="fw-bold text-white mt-1 mb-4">Real Estate Listing & Client Management</h1>
      <p class="lead text-secondary mb-4">
        PropertyLink is a web-based system developed to connect property seekers with verified residential, commercial, and industrial listings under a direct single-agent workflow.
      </p>
      <p class="text-secondary mb-4">
        Designed to remove unnecessary customer registration barriers, the public interface allows clients to discover listings and directly connect via telephone or WhatsApp.
      </p>

      <div class="row g-3">
        <div class="col-sm-6">
          <div class="dark-card p-3">
            <h6 class="fw-bold text-white mb-1">
              <i class="bi bi-shield-check me-1" style="color: var(--pl-accent);"></i> Direct Communication
            </h6>
            <p class="small text-secondary mb-0">Direct phone and WhatsApp contact without third-party delay.</p>
          </div>
        </div>
        <div class="col-sm-6">
          <div class="dark-card p-3">
            <h6 class="fw-bold text-white mb-1">
              <i class="bi bi-grid-3x3-gap me-1" style="color: var(--pl-accent);"></i> Structured Listings
            </h6>
            <p class="small text-secondary mb-0">Categorized residential houses, commercial shoplots, and factories.</p>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="dark-card overflow-hidden">
        <div class="p-4 text-center" style="background-color: var(--color-secondary-bg); border-bottom: 1px solid var(--color-border);">
          <div class="rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3 fw-bold fs-4" style="width: 68px; height: 68px; background-color: var(--color-primary-light); border: 1px solid var(--color-border); color: var(--color-primary);">
            GF
          </div>
          <h4 class="fw-bold text-white mb-1"><?php echo htmlspecialchars(pl_brand_agent_name(AGENT_NAME)); ?></h4>
          <p class="text-secondary small mb-0">Real Estate Agent</p>
        </div>

        <div class="p-4">
          <h6 class="text-uppercase small fw-bold text-secondary mb-3" style="letter-spacing: 0.05em;">Contact Information</h6>
          
          <div class="d-flex flex-column gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
              <span class="rounded-2 p-2 d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: var(--color-primary-light); border: 1px solid var(--color-border); color: var(--color-primary);">
                <i class="bi bi-telephone-fill"></i>
              </span>
              <div>
                <div class="text-secondary" style="font-size: 0.75rem;">Phone Number</div>
                <a href="<?php echo get_tel_link(); ?>" class="fw-semibold text-white"><?php echo htmlspecialchars(pl_brand_phone_label(AGENT_PHONE)); ?></a>
              </div>
            </div>

            <div class="d-flex align-items-center gap-3">
              <span class="rounded-2 p-2 d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: var(--color-success-bg); border: 1px solid var(--color-success-border); color: var(--color-success-text);">
                <i class="bi bi-whatsapp"></i>
              </span>
              <div>
                <div class="text-secondary" style="font-size: 0.75rem;">WhatsApp</div>
                <a href="<?php echo get_whatsapp_link(); ?>" target="_blank" class="fw-semibold text-white">
                  WhatsApp Contact
                </a>
              </div>
            </div>

            <div class="d-flex align-items-center gap-3">
              <span class="rounded-2 p-2 d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: var(--color-secondary-bg); border: 1px solid var(--color-border); color: var(--color-text-muted);">
                <i class="bi bi-card-text"></i>
              </span>
              <div>
                <div class="text-secondary" style="font-size: 0.75rem;">REN Number</div>
                <span class="fw-semibold text-secondary"><?php echo htmlspecialchars(AGENT_REN); ?></span>
              </div>
            </div>
          </div>

          <a href="<?php echo get_tel_link(); ?>" class="btn btn-accent w-100 py-2">
            <i class="bi bi-telephone me-1"></i> Call Agent
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
