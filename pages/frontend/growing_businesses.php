<?php
/**
 * growing_businesses.php
 * Showcase page displaying top growing businesses on the platform.
 */
$seo_title = "Growing Businesses Showcase | Reviqx AI";
$seo_description = "Meet the top-performing local businesses growing their brand and customer engagement using Reviqx AI's smart Google Review Funnels.";
$seo_keywords = "Google Review Success, Growing Businesses, Review Showcase, Customer Engagement Success";
$canonical_url = "/growing-businesses/";

global $db, $config;

// Retrieve all businesses
$allBusinesses = $db->getAllBusinesses();
$activeBusinesses = [];

foreach ($allBusinesses as $bus) {
    // Safely check that the owner is active (exclude suspended/deleted users)
    $owner = $db->getUserById($bus['owner_id']);
    if (!$owner || $owner['status'] !== 'active') {
        continue;
    }
    
    $placeId = $bus['place_id'];
    
    // Fetch performance data safely
    $metrics = $db->getMetricsByPlaceId($placeId);
    $bus['clicks'] = isset($metrics['clicks']) ? (int)$metrics['clicks'] : 0;
    $bus['redirects'] = isset($metrics['redirects']) ? (int)$metrics['redirects'] : 0;
    $bus['generations'] = isset($metrics['generations']) ? (int)$metrics['generations'] : 0;
    $bus['conversion_rate'] = isset($metrics['conversion_rate']) ? (float)$metrics['conversion_rate'] : 0.0;
    
    $reviews = $db->getReviewsByPlaceId($placeId);
    $bus['total_reviews'] = is_array($reviews) ? count($reviews) : 0;
    
    // Safe, transparent ranking formula: Clicks * 1 + Redirects * 2 + Reviews * 5
    $bus['perf_score'] = ($bus['clicks'] * 1) + ($bus['redirects'] * 2) + ($bus['total_reviews'] * 5);
    
    $activeBusinesses[] = $bus;
}

// Sort descending by score
usort($activeBusinesses, function($a, $b) {
    if ($a['perf_score'] == $b['perf_score']) {
        return 0;
    }
    return ($a['perf_score'] > $b['perf_score']) ? -1 : 1;
});

// Limit to top 6 businesses
$topBusinesses = array_slice($activeBusinesses, 0, 6);

include __DIR__ . '/header.php';
?>

<style>
    :root {
        --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue); --green-300: var(--rx-soft-blue);
        --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue); --green-800: var(--rx-deep-blue);
        --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
        --amber-50: #FFFBEB; --amber-100: #FEF9C3; --amber-200: #FDE68A;
        --amber-400: #FBBC05; --amber-500: #F59E0B; --amber-600: #CA8A04;
        --blue-50: var(--rx-cloud-white); --blue-100: var(--rx-ice-blue); --blue-500: var(--rx-steel-blue); --blue-600: var(--rx-steel-blue);
        --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border); --gray-300: var(--rx-border);
        --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary); --gray-600: var(--rx-deep-blue); --gray-700: var(--rx-deep-blue);
        --gray-800: var(--rx-navy); --gray-900: var(--rx-navy);
        --white: var(--rx-white);
        --shadow-sm: 0 1px 3px rgba(0,0,0,0.04); --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
        --shadow-lg: 0 10px 30px rgba(0,0,0,0.1); --shadow-xl: 0 20px 60px rgba(52,168,83,0.15);
        --radius-sm: 10px; --radius-md: 14px; --radius-lg: 20px; --radius-xl: 24px; --radius-full: 999px;
        --transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: var(--rx-font-body); background: var(--rx-white); color: var(--gray-900); }

    .showcase-page { max-width: 1250px; margin: 0 auto; padding: 7rem 1.5rem 4rem; }
    @media (max-width: 1024px) { .showcase-page { padding: 6.5rem 1.5rem 3rem; } }
    @media (max-width: 768px) { .showcase-page { padding: 6.5rem 1.25rem 2.5rem; } }
    @media (max-width: 480px) { .showcase-page { padding: 6.2rem 0.85rem 2rem; } }

    /* ── HERO ── */
    .showcase-hero { text-align: center; margin-bottom: 3rem; position: relative; }
    .showcase-hero::before { content: ''; position: absolute; top: -120px; left: 50%; transform: translateX(-50%); width: 600px; height: 400px; background: radial-gradient(ellipse at center, rgba(52,168,83,0.06) 0%, transparent 65%); z-index: 0; pointer-events: none; }
    .hero-inner { position: relative; z-index: 1; }
    .hero-badge { display: inline-flex; align-items: center; gap: 0.45rem; background: var(--green-50); border: 1px solid var(--green-200); color: var(--green-700); font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; padding: 0.35rem 1rem; border-radius: var(--radius-full); margin-bottom: 1.25rem; }
    .hero-badge-dot { width: 6px; height: 6px; background: var(--green-500); border-radius: 50%; animation: pulse-dot 2s ease-in-out infinite; }
    @keyframes pulse-dot { 0%,100% { opacity: 0.5; transform: scale(0.85); } 50% { opacity: 1; transform: scale(1.15); } }
    .showcase-hero h1 { font-size: 2.8rem; font-weight: 900; line-height: 1.12; letter-spacing: -0.04em; color: var(--gray-900); margin-bottom: 0.75rem; }
    .showcase-hero h1 span { background: var(--green-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    @media (max-width: 768px) { .showcase-hero h1 { font-size: 2rem; } }
    @media (max-width: 480px) { .showcase-hero h1 { font-size: 1.5rem; } }
    .showcase-hero .hero-sub { font-size: 1rem; color: var(--gray-500); line-height: 1.7; max-width: 600px; margin: 0 auto; }
    @media (max-width: 480px) { .showcase-hero .hero-sub { font-size: 0.85rem; } }

    /* ── SAFETY BANNER ── */
    .safety-banner {
        max-width: 1140px; margin: 0 auto 2.5rem;
        padding: 0.85rem 1.25rem; background: var(--green-50);
        border: 1px solid var(--green-200); border-radius: var(--radius-md);
        display: flex; align-items: center; gap: 0.6rem;
        font-size: 0.84rem; color: var(--green-800); font-weight: 500;
        box-shadow: 0 2px 8px rgba(52,168,83,0.06);
    }
    @media (max-width: 480px) { .safety-banner { font-size: 0.74rem; padding: 0.7rem 0.9rem; } }
    .safety-banner svg { color: var(--green-500); flex-shrink: 0; }

    /* ── SECTION HEADER ── */
    .section-header { text-align: center; margin-bottom: 2.5rem; }
    .st-badge { display: inline-flex; align-items: center; gap: 0.4rem; background: var(--green-50); border: 1px solid var(--green-200); color: var(--green-700); font-size: 0.65rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; padding: 0.28rem 0.75rem; border-radius: var(--radius-full); margin-bottom: 0.75rem; }
    .section-header h2 { font-size: 2rem; font-weight: 800; letter-spacing: -0.03em; color: var(--gray-900); }
    .section-header h2 span { background: var(--green-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    .section-header p { color: var(--gray-500); font-size: 0.9rem; margin-top: 0.5rem; }
    @media (max-width: 480px) { .section-header h2 { font-size: 1.4rem; } }

    /* ── GRID ── */
    .showcase-grid-section { max-width: 1140px; margin: 0 auto 4rem; }
    .showcase-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; }
    @media (max-width: 992px) { .showcase-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 600px) { .showcase-grid { grid-template-columns: 1fr; } }

    /* ── CARD ── */
    .showcase-card {
        background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
        padding: 1.75rem; box-shadow: var(--shadow-sm); display: flex; flex-direction: column; gap: 1rem;
        transition: all 0.3s ease; position: relative; overflow: hidden;
    }
    .showcase-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); border-color: var(--green-200); }
    .showcase-card::after { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: var(--green-gradient); transform: scaleX(0); transform-origin: left; transition: transform 0.28s ease; border-radius: 3px 3px 0 0; }
    .showcase-card:hover::after { transform: scaleX(1); }

    .showcase-card-header { display: flex; align-items: center; gap: 0.85rem; }
    .showcase-logo {
        width: 48px; height: 48px; border-radius: 12px; background: var(--gray-50);
        border: 1px solid var(--gray-200); display: flex; align-items: center; justify-content: center;
        font-weight: 800; color: var(--green-600); font-size: 1.1rem; flex-shrink: 0; object-fit: cover;
    }
    .showcase-header-text { display: flex; flex-direction: column; gap: 0.1rem; overflow: hidden; }
    .showcase-name { font-size: 1rem; font-weight: 800; color: var(--gray-900); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3; }
    .showcase-category { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--green-600); }

    .showcase-desc { font-size: 0.84rem; color: var(--gray-500); line-height: 1.55; margin: 0; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }

    .showcase-location { display: flex; align-items: flex-start; gap: 0.35rem; font-size: 0.78rem; color: var(--gray-400); }
    .showcase-location svg { flex-shrink: 0; margin-top: 2px; }

    .showcase-divider { height: 1px; background: var(--gray-100); }

    /* ── STATS ── */
    .showcase-stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.3rem; text-align: center; }
    .showcase-stat-item { display: flex; flex-direction: column; gap: 0.1rem; background: var(--gray-50); padding: 0.5rem 0.15rem; border-radius: 8px; border: 1px solid var(--gray-100); }
    .showcase-stat-val { font-size: 0.88rem; font-weight: 800; color: var(--gray-900); }
    .showcase-stat-lbl { font-size: 0.52rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em; color: var(--gray-400); }
    .stat-reviews { border-color: rgba(52, 168, 83, 0.15); background: rgba(52, 168, 83, 0.03); }
    .stat-reviews .showcase-stat-val { color: var(--green-600); }
    .stat-reviews .showcase-stat-lbl { color: var(--green-600); }

    /* ── CLICKABLE CARD ── */
    .clickable-card {
        text-decoration: none !important;
        color: inherit !important;
        cursor: pointer;
    }
    .clickable-card:hover .showcase-name {
        color: var(--green-600) !important;
        transition: color 0.2s ease;
    }

    /* ── BUTTONS ── */
    .btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;
        padding: 0.55rem 1.15rem; font-size: 0.82rem; font-weight: 600; border-radius: var(--radius-sm);
        cursor: pointer; text-decoration: none; transition: all 0.2s ease; border: none; font-family: inherit; white-space: nowrap;
    }
    .btn-outline { background: var(--rx-white); color: var(--gray-700); border: 1.5px solid var(--gray-200); }
    .btn-outline:hover { border-color: var(--green-500); color: var(--green-600); background: var(--green-50); }
    .btn-sm { padding: 0.4rem 0.85rem; font-size: 0.76rem; }
    .btn-block { width: 100%; margin-top: auto; }

    /* ── TESTIMONIALS ── */
    .testimonials { padding: 4rem 0; background: var(--gray-50); border-top: 1px solid var(--gray-100); border-bottom: 1px solid var(--gray-100); }
    .testimonials-inner { max-width: 1140px; margin: 0 auto; padding: 0 1.5rem; }
    @media (max-width: 480px) { .testimonials-inner { padding: 0 1rem; } }
    .testimonials-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.25rem; margin-top: 2.5rem; }
    @media (max-width: 992px) { .testimonials-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 600px) { .testimonials-grid { grid-template-columns: 1fr; } }
    .testimonial-card { background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg); padding: 1.5rem; box-shadow: var(--shadow-sm); display: flex; flex-direction: column; gap: 0.85rem; transition: all 0.25s ease; }
    .testimonial-card:hover { border-color: var(--green-200); box-shadow: var(--shadow-md); transform: translateY(-2px); }
    .testimonial-stars { color: var(--amber-400); font-size: 0.8rem; letter-spacing: 1px; }
    .testimonial-text { font-size: 0.85rem; color: var(--gray-600); line-height: 1.6; font-style: italic; flex-grow: 1; }
    .testimonial-author { display: flex; align-items: center; gap: 0.6rem; padding-top: 0.65rem; border-top: 1px solid var(--gray-100); }
    .testimonial-avatar { width: 34px; height: 34px; border-radius: 50%; font-size: 0.68rem; font-weight: 800; color: var(--rx-white); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .testimonial-name { font-size: 0.82rem; font-weight: 800; color: var(--gray-800); }
    .testimonial-role { font-size: 0.7rem; color: var(--gray-400); }

    /* ── EMPTY ── */
    .empty-state { grid-column: 1 / -1; text-align: center; padding: 4rem 1.5rem; color: var(--gray-400); }

    /* ── ANIMATIONS ── */
    @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .reveal { animation: fadeUp 0.6s ease both; }
    .delay-1 { animation-delay: 0.1s; } .delay-2 { animation-delay: 0.2s; } .delay-3 { animation-delay: 0.3s; }
</style>

<section class="showcase-page">

    <!-- ═══════ HERO ═══════ -->
    <div class="showcase-hero reveal">
        <div class="hero-inner">
            <div class="hero-badge"><span class="hero-badge-dot"></span>Business Showcase</div>
            <h1>Meet Our <span>Growing Businesses</span></h1>
            <p class="hero-sub">Discover the local brands, clinics, and businesses leveraging Reviqx AI to build stronger online engagement, streamline feedback, and multiply customer trust.</p>
        </div>
    </div>

    <!-- ═══════ SAFETY BANNER ═══════ -->
    <div class="safety-banner reveal delay-1">
        <i class="fa-solid fa-shield-halved" style="color:var(--green-500);"></i>
        <span><strong>Data Privacy Guarantee:</strong> We only display public business details. Private user information, emails, internal IDs, and billing credentials are never published.</span>
    </div>

    <!-- ═══════ BUSINESSES GRID ═══════ -->
    <div class="showcase-grid-section reveal delay-2">
        <div class="showcase-grid">
            <?php if (empty($topBusinesses)): ?>
                <div class="empty-state">
                    <p style="font-size:1rem;font-weight:700;color:var(--gray-500);">Showcase updating...</p>
                    <p style="font-size:0.82rem;color:var(--gray-400);margin-top:0.25rem;">Check back soon as local businesses scale their profiles.</p>
                </div>
            <?php else: ?>
                <?php foreach ($topBusinesses as $bus): 
                    $initials = '';
                    if (!empty($bus['business_name'])) {
                        $words = explode(' ', $bus['business_name']);
                        $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                    }
                    $description = !empty($bus['description']) ? trim($bus['description']) : "Committed to delivering outstanding service and maintaining high levels of customer satisfaction.";
                    $googleUrl = null;
                    if (!empty($bus['custom_review_link']) && (strpos($bus['custom_review_link'], 'google.com') !== false || strpos($bus['custom_review_link'], 'goo.gl') !== false)) {
                        $googleUrl = $bus['custom_review_link'];
                    } elseif (!empty($bus['review_link']) && (strpos($bus['review_link'], 'google.com') !== false || strpos($bus['review_link'], 'goo.gl') !== false)) {
                        $googleUrl = $bus['review_link'];
                    }
                ?>
                    <?php if ($googleUrl): ?>
                        <a href="<?php echo htmlspecialchars($googleUrl); ?>" target="_blank" rel="noopener noreferrer" class="showcase-card clickable-card">
                    <?php else: ?>
                        <div class="showcase-card">
                    <?php endif; ?>
                            <div class="showcase-card-header">
                                <?php if (!empty($bus['logo_path']) && file_exists(__DIR__ . '/../../' . $bus['logo_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($bus['logo_path']); ?>" alt="Logo" class="showcase-logo">
                                <?php else: ?>
                                    <div class="showcase-logo"><?php echo htmlspecialchars($initials); ?></div>
                                <?php endif; ?>
                                <div class="showcase-header-text">
                                    <h3 class="showcase-name" title="<?php echo htmlspecialchars($bus['business_name']); ?>"><?php echo htmlspecialchars($bus['business_name']); ?></h3>
                                    <span class="showcase-category"><?php echo htmlspecialchars(!empty($bus['custom_category']) ? $bus['custom_category'] : $bus['business_type']); ?></span>
                                </div>
                            </div>

                            <p class="showcase-desc"><?php echo htmlspecialchars($description); ?></p>

                            <div class="showcase-location">
                                <i class="fa-solid fa-location-dot" style="font-size:0.7rem;color:var(--gray-400);"></i>
                                <span><?php echo htmlspecialchars($bus['address']); ?></span>
                            </div>

                            <div class="showcase-divider"></div>

                            <div class="showcase-stats-grid">
                                <div class="showcase-stat-item">
                                    <span class="showcase-stat-val"><?php echo number_format($bus['clicks']); ?></span>
                                    <span class="showcase-stat-lbl">QR Scans</span>
                                </div>
                                <div class="showcase-stat-item">
                                    <span class="showcase-stat-val"><?php echo number_format($bus['generations']); ?></span>
                                    <span class="showcase-stat-lbl">AI Drafts</span>
                                </div>
                                <div class="showcase-stat-item">
                                    <span class="showcase-stat-val"><?php echo number_format($bus['redirects']); ?></span>
                                    <span class="showcase-stat-lbl">Redirects</span>
                                </div>
                                <div class="showcase-stat-item stat-reviews">
                                    <span class="showcase-stat-val"><?php echo $bus['total_reviews']; ?></span>
                                    <span class="showcase-stat-lbl">Posted</span>
                                </div>
                            </div>

                            <?php if ($googleUrl): ?>
                                <div class="btn btn-outline btn-sm btn-block">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                    View on Google
                                </div>
                            <?php endif; ?>
                    <?php if ($googleUrl): ?>
                        </a>
                    <?php else: ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- ═══════ TESTIMONIALS ═══════ -->
    <div class="testimonials">
        <div class="testimonials-inner">
            <div class="section-header reveal">
                <span class="st-badge"><span class="hero-badge-dot" style="display:inline-block;"></span>Testimonials</span>
                <h2>What Business <span>Owners Say</span></h2>
                <p>Real experiences from local owners using Reviqx AI to drive review acquisition and boost customer retention.</p>
            </div>
            <div class="testimonials-grid reveal delay-1">
                <div class="testimonial-card">
                    <div class="testimonial-stars">★★★★★</div>
                    <div class="testimonial-text">"Within the first month, our Google review count jumped from 18 to 67. The QR flyer system is incredibly easy — customers actually use it at checkout!"</div>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar" style="background:var(--rx-steel-blue);">RK</div>
                        <div><div class="testimonial-name">Rajesh Kumar</div><div class="testimonial-role">Restaurant Owner, Delhi</div></div>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-stars">★★★★★</div>
                    <div class="testimonial-text">"The negative feedback filter alone is worth it. Unhappy customers go through the private form and we resolve issues before they go public."</div>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar" style="background:var(--rx-deep-blue);">PM</div>
                        <div><div class="testimonial-name">Priya Mehta</div><div class="testimonial-role">Salon Owner, Mumbai</div></div>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-stars">★★★★★</div>
                    <div class="testimonial-text">"Setup took 4 minutes. The AI drafts are so natural — our rating went from 3.8 to 4.6 in just 6 weeks."</div>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar" style="background:#EA4335;">AS</div>
                        <div><div class="testimonial-name">Arun Sharma</div><div class="testimonial-role">Clinic Manager, Bangalore</div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</section>

<?php
include __DIR__ . '/footer.php';
?>