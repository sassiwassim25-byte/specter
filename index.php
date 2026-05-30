<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$page_title   = 'Home';
$current_page = 'home';
$body_class   = 'page-landing';
$extra_css    = ['assets/css/index.css'];
$extra_js     = ['assets/js/carousel.js', 'assets/js/animations.js'];

$products = [];
try {
    require_once __DIR__ . '/includes/db.php';
    $pdo = get_db();
    $stmt = $pdo->query(
        'SELECT id, name, description, price, category, image_path
         FROM products
         ORDER BY id ASC
         LIMIT 3'
    );
    $products = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('Index product fetch: ' . $e->getMessage());
}

require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section with watermark, outline, and float triggers -->
<section class="hero">
  <div class="hero__watermark">SPECTRE</div>
  <div class="hero__circle-outline"></div>
  
  <div class="container hero__grid-container">
    <div class="hero__content">
      <p class="hero__eyebrow">THE CALISTHENICS PLATFORM</p>
      <h1 class="hero__title">
        <span class="hero__title-line animate-on-scroll" style="--delay: 0ms">TRAIN</span>
        <span class="hero__title-line animate-on-scroll" style="--delay: 100ms">WITHOUT</span>
        <span class="hero__title-line hero__title-line--red animate-on-scroll" style="--delay: 200ms">LIMITS</span>
      </h1>
      <p class="hero__subtitle animate-on-scroll" style="--delay: 350ms">
        Discover your body type, unlock custom workout plans, and track elite skill progressions — built for how you move.
      </p>
      <div class="hero__actions animate-on-scroll" style="--delay: 500ms">
        <a href="<?= e(base_url('assessment.php')) ?>" class="btn btn-primary">Start Assessment</a>
        <a href="<?= e(base_url('store.php')) ?>" class="btn btn-ghost">Shop Spectre Gear</a>
      </div>
      
      <div class="hero__social-proof animate-on-scroll" style="--delay: 600ms">
        <div class="hero__avatars">
          <img src="https://picsum.photos/id/64/40/40" alt="Athlete" class="hero__avatar">
          <img src="https://picsum.photos/id/91/40/40" alt="Athlete" class="hero__avatar">
          <img src="https://picsum.photos/id/342/40/40" alt="Athlete" class="hero__avatar">
          <img src="https://picsum.photos/id/443/40/40" alt="Athlete" class="hero__avatar">
        </div>
        <div class="hero__rating">
          <span class="hero__rating-text">JOIN 2,400+ ATHLETES</span>
          <span class="hero__stars">★★★★★</span>
        </div>
      </div>
    </div>
    
    <div class="hero__graphics animate-on-scroll" style="--delay: 400ms">
      <div class="hero__floating-cards">
        <div class="card card-stat float-1">
          <div class="card-stat__value animate-count">847</div>
          <div class="card-stat__label">Workouts</div>
        </div>
        <div class="card card-stat float-2">
          <div class="card-stat__value animate-count">12</div>
          <div class="card-stat__label">Skills</div>
        </div>
        <div class="card card-stat float-3">
          <div class="card-stat__value animate-count">3</div>
          <div class="card-stat__label">Body Types</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Features Grid -->
<section class="section">
  <div class="container">
    <div class="section__title">
      <h2>BUILT AROUND YOU</h2>
      <hr class="divider-short">
      <p>Training intelligence that adapts to your physiology and goals.</p>
    </div>
    <div class="grid grid-3">
      <article class="card feature-card animate-on-scroll" style="--delay: 0ms">
        <div class="feature-card__icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/><circle cx="12" cy="12" r="4"/></svg>
        </div>
        <h3>Personalized Plans</h3>
        <p>Workouts tuned to ectomorph, mesomorph, or endomorph profiles — sets, reps, and rest periods that match your metabolism.</p>
      </article>
      <article class="card feature-card animate-on-scroll" style="--delay: 100ms">
        <div class="feature-card__icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
        </div>
        <h3>Skill Tracking</h3>
        <p>Stage-by-stage progression for handstands, levers, planches, muscle-ups, and human flags — unlock what&apos;s next.</p>
      </article>
      <article class="card feature-card animate-on-scroll" style="--delay: 200ms">
        <div class="feature-card__icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 16l4-8 4 5 5-9"/></svg>
        </div>
        <h3>Progress Analytics</h3>
        <p>Log strength, skill, and body metrics over time. Visualize gains and stay accountable to your training block.</p>
      </article>
    </div>
  </div>
</section>

<!-- Body Type Physiology Grid -->
<section class="section body-types-section" style="background-color: var(--color-accent-dim);">
  <div class="container">
    <div class="section__title">
      <h2>PHYSIOLOGY FIRST</h2>
      <hr class="divider-short">
      <p>Your body type dictates your optimal calisthenics progression pathway.</p>
    </div>
    
    <div class="body-types-grid scroll-snap-container">
      <div class="card body-type-card scroll-snap-item animate-on-scroll" style="--delay: 0ms">
        <span class="badge badge-ectomorph animate-pulse-red">ECTOMORPH</span>
        <h3 class="body-type-title">ECTO</h3>
        <p class="body-type-subtitle">Lean & Linear</p>
        <ul class="body-type-traits">
          <li>Fast metabolic rate</li>
          <li>High relative strength capacity</li>
          <li>Requires longer recovery windows</li>
        </ul>
      </div>

      <div class="card body-type-card card-featured scroll-snap-item animate-on-scroll" style="--delay: 100ms">
        <span class="badge badge-mesomorph animate-pulse-red">MESOMORPH</span>
        <h3 class="body-type-title">MESO</h3>
        <p class="body-type-subtitle">Athletic & Proportional</p>
        <ul class="body-type-traits">
          <li>Natural muscle hypertrophy responsiveness</li>
          <li>Balanced recovery parameters</li>
          <li>Ideal for complex skill acquisitions</li>
        </ul>
      </div>

      <div class="card body-type-card scroll-snap-item animate-on-scroll" style="--delay: 200ms">
        <span class="badge badge-endomorph animate-pulse-red">ENDOMORPH</span>
        <h3 class="body-type-title">ENDO</h3>
        <p class="body-type-subtitle">Strong & Dense</p>
        <ul class="body-type-traits">
          <li>Power-focused dense bone structures</li>
          <li>High absolute volume capacity</li>
          <li>Responds well to metabolic circuits</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- Testimonials Carousel -->
<section class="section section--surface testimonials-section">
  <div class="container">
    <div class="section__title">
      <h2>ATHLETES ON SPECTRE</h2>
      <hr class="divider-short">
      <p>Real results from body-type-driven disciplined training.</p>
    </div>
    
    <div class="testimonials-carousel-wrap">
      <div class="carousel-container testimonials-carousel" id="testimonials-carousel">
        <div class="carousel__track">
          <article class="card testimonial-card">
            <div class="testimonial-card__quote-mark">“</div>
            <p class="testimonial-card__quote">
              Spectre finally explained why high-volume never worked for me. The ectomorph plan helped me gain strength without burning out.
            </p>
            <div class="testimonial-card__footer">
              <span class="testimonial-card__author">Marcus Chen</span>
              <div class="testimonial-card__meta">
                <span class="badge badge-ectomorph">Ectomorph</span>
                <span class="testimonial-card__stars">★★★★★</span>
              </div>
            </div>
          </article>
          
          <article class="card testimonial-card">
            <div class="testimonial-card__quote-mark">“</div>
            <p class="testimonial-card__quote">
              Balanced mesomorph programming let me chase planche and muscle-ups in the same block. The skill tracker keeps me honest.
            </p>
            <div class="testimonial-card__footer">
              <span class="testimonial-card__author">Sofia Reyes</span>
              <div class="testimonial-card__meta">
                <span class="badge badge-mesomorph">Mesomorph</span>
                <span class="testimonial-card__stars">★★★★★</span>
              </div>
            </div>
          </article>
          
          <article class="card testimonial-card">
            <div class="testimonial-card__quote-mark">“</div>
            <p class="testimonial-card__quote">
              HIIT finishers and higher-rep circuits matched my endomorph profile. I dropped fat while keeping pull-up numbers up.
            </p>
            <div class="testimonial-card__footer">
              <span class="testimonial-card__author">James Okonkwo</span>
              <div class="testimonial-card__meta">
                <span class="badge badge-endomorph">Endomorph</span>
                <span class="testimonial-card__stars">★★★★★</span>
              </div>
            </div>
          </article>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Store Preview Strip -->
<section class="section store-preview-section">
  <div class="container">
    <div class="store-preview__header">
      <h2>SPECTRE STORE</h2>
      <a href="<?= e(base_url('store.php')) ?>" class="btn btn-secondary btn-sm">Shop Now ➔</a>
    </div>
    
    <div class="store-preview__strip scroll-snap-container">
      <?php if (count($products) > 0): ?>
        <?php foreach ($products as $product): ?>
          <article class="card product-teaser scroll-snap-item">
            <div class="product-teaser__image-wrap">
              <img src="<?= e(product_image_url((int) $product['id'])) ?>" alt="<?= e($product['name']) ?>" loading="lazy" class="product-teaser__image">
              <a href="<?= e(base_url('product.php?id=' . $product['id'])) ?>" class="btn btn-primary product-teaser__quick-add">
                View Details
              </a>
            </div>
            <div class="product-teaser__body">
              <h3 class="product-teaser__name"><?= e($product['name']) ?></h3>
              <?php
                $desc = $product['description'];
                $short = strlen($desc) > 60 ? substr($desc, 0, 60) . '...' : $desc;
              ?>
              <p class="product-teaser__desc text-muted"><?= e($short) ?></p>
              <p class="product-teaser__price">$<?= e(number_format((float) $product['price'], 2)) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="text-muted col-span-12" style="grid-column: 1 / -1; text-align: center;">
          Store products loading soon. Import <code>database/spectre.sql</code> to preview items.
        </p>
      <?php endif; ?>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // Initialize Testimonial Swipe Slider
  if (window.SpectreCarousel) {
    new SpectreCarousel('#testimonials-carousel', {
      autoplay: true,
      interval: 5000,
      loop: true,
      swipe: true,
      dots: true,
      arrows: true,
      visibleSlides: {
        0: 1,
        768: 2,
        1024: 3
      }
    });
  }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
