<?php
/**
 * services.php
 * Services landing page for Business Owners.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;

$ownerId = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

if (!$business) {
    redirect('/?route=business/onboard');
}

$servicesList = [
    [
        'title' => 'GMB Profile Optimization',
        'description' => 'Turn your Google Business Profile into a stronger local discovery and conversion asset.',
        'best_for' => 'Established businesses that already have a Google Business Profile but are not getting enough visibility, calls, direction requests, or enquiries.',
        'outcome' => 'A stronger, more complete profile that helps customers understand your business faster and gives Google better signals about your services, location, and relevance.',
        'problems' => [
            'Profile is complete but still not performing well',
            'Wrong or weak primary and secondary categories',
            'Business description is not optimized for local intent',
            'Services, photos, Q&A, and profile information are underused'
        ],
        'benefits' => [
            'Improve local relevance and profile quality',
            'Make your business easier to understand at a glance',
            'Create a more professional and trustworthy first impression',
            'Build a stronger foundation for Maps and local SEO'
        ],
        'features' => [
            'Keyword-rich description optimization',
            'Category & sub-category refinement',
            'Service area & location targeting',
            'Photo & video optimization',
            'Q&A section management',
            'Review response strategy'
        ],
        'icon' => 'optimization',
        'color' => 'blue'
    ],
    [
        'title' => 'GMB Setup & Verification',
        'description' => 'Get your Google Business Profile created and configured correctly from the beginning.',
        'best_for' => 'New businesses, businesses without a Google profile, or owners who need help completing setup and verification properly.',
        'outcome' => 'A properly structured business profile with the essential information, branding, categories, hours, and verification steps prepared for a professional launch.',
        'problems' => [
            'You do not yet have a Google Business Profile',
            'The setup process feels confusing or incomplete',
            'Business details, hours, categories, or location are incorrect',
            'You need help preparing for available verification methods'
        ],
        'benefits' => [
            'Start with a properly configured business profile',
            'Avoid common setup mistakes and missing information',
            'Present accurate details to potential customers',
            'Create a solid base for future optimization and local growth'
        ],
        'features' => [
            'Complete profile creation',
            'Address & phone verification',
            'Business hours setup',
            'Logo & branding upload',
            'Postcard & video verification',
            'Multi-location setup'
        ],
        'icon' => 'setup',
        'color' => 'purple'
    ],
    [
        'title' => 'Local SEO Services',
        'description' => 'Improve your wider local search presence beyond the Google Business Profile itself.',
        'best_for' => 'Businesses that want to compete for location-based searches and build stronger local visibility across Google.',
        'outcome' => 'A more complete local SEO foundation that connects your website, business information, local keywords, citations, and content around the areas you want to target.',
        'problems' => [
            'Competitors appear above you for important local searches',
            'Your website is not optimized around local search intent',
            'Business citations are weak, inconsistent, or missing',
            'You lack a clear local content and authority strategy'
        ],
        'benefits' => [
            'Strengthen visibility for relevant local searches',
            'Improve consistency of business information online',
            'Support both website and Google Business Profile growth',
            'Build a longer-term local search foundation'
        ],
        'features' => [
            'Local keyword research',
            'Citation building (50+ directories)',
            'Local link building',
            'Schema markup implementation',
            'Content strategy development',
            'Monthly ranking reports'
        ],
        'icon' => 'seo',
        'color' => 'orange'
    ],
    [
        'title' => 'Google Maps Ranking',
        'description' => 'Focus specifically on improving your presence across Google Maps and local pack search results.',
        'best_for' => 'Location-based businesses that depend on nearby customers, calls, visits, directions, and Google Maps discovery.',
        'outcome' => 'A more focused Maps optimization strategy built around local relevance, competitive gaps, search visibility, and customer engagement signals.',
        'problems' => [
            'Your business is difficult to find on Google Maps',
            'Competitors dominate local pack results',
            'Your visibility drops outside your immediate location',
            'You are not tracking how rankings change across nearby areas'
        ],
        'benefits' => [
            'Understand where your Maps visibility is weak',
            'Identify local competitor gaps and opportunities',
            'Improve profile engagement and local relevance',
            'Build a clearer strategy around high-value service areas'
        ],
        'features' => [
            'Geo-grid rank tracking',
            'Proximity-based optimization',
            'Competitor gap analysis',
            'Review velocity improvement',
            'Local pack CTR optimization',
            'Maps engagement enhancement'
        ],
        'icon' => 'maps',
        'color' => 'teal'
    ],
    [
        'title' => 'Google Posts Management',
        'description' => 'Keep your Google Business Profile active with regular posts, offers, announcements, and updates.',
        'best_for' => 'Busy business owners who want an active Google profile but do not have time to create and publish consistent updates.',
        'outcome' => 'A more active and current profile that regularly communicates offers, events, services, announcements, and useful business updates to potential customers.',
        'problems' => [
            'Your Google profile looks inactive or outdated',
            'You rarely publish offers, updates, or announcements',
            'You do not have time to create regular business posts',
            'Your CTAs and post content are not planned consistently'
        ],
        'benefits' => [
            'Keep your profile fresh and active',
            'Promote offers, events, and important updates',
            'Give customers more reasons to engage with your business',
            'Maintain a more professional ongoing presence'
        ],
        'features' => [
            'Weekly promotional posts',
            'Event & announcement publishing',
            'Custom graphics creation',
            'CTA button optimization',
            'Performance tracking',
            'Seasonal campaigns'
        ],
        'icon' => 'posts',
        'color' => 'indigo'
    ],
    [
        'title' => 'Website Design & Redesign',
        'description' => 'Create a professional business website designed to turn visitors into enquiries and customers.',
        'best_for' => 'Businesses with no website, an outdated website, poor mobile usability, slow loading, or a site that does not clearly convert visitors.',
        'outcome' => 'A cleaner, faster, mobile-friendly website that presents your services professionally and gives visitors clear paths to contact, enquire, book, or take action.',
        'problems' => [
            'Your current website looks outdated or unprofessional',
            'Visitors do not understand your services quickly',
            'The site is slow or difficult to use on mobile',
            'There are weak or confusing calls to action'
        ],
        'benefits' => [
            'Build stronger trust with potential customers',
            'Present your services more clearly',
            'Improve mobile usability and conversion flow',
            'Create a better foundation for local SEO and campaigns'
        ],
        'features' => [
            'Mobile-responsive design',
            'Local SEO optimized structure',
            'Fast-loading performance',
            'Online booking & forms',
            'Service & pricing pages',
            'Ongoing maintenance'
        ],
        'icon' => 'website',
        'color' => 'rose'
    ]
];

function getServiceIcon($icon) {
    switch ($icon) {
        case 'optimization':
            return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
        case 'setup':
            return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>';
        case 'seo':
            return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.4-3.4"/><path d="M8 11h6"/><path d="M11 8v6"/></svg>';
        case 'maps':
            return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>';
        case 'posts':
            return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/><path d="M8 14h3"/><path d="M8 17h6"/></svg>';
        case 'website':
            return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>';
        default:
            return '';
    }
}

function whatsappUrl($serviceTitle) {
    global $db;
    $waNum = preg_replace('/[^0-9]/', '', (string)(isset($db) && $db ? $db->getAppSetting('whatsapp_support_number', '') : ''));
    if (empty($waNum)) {
        return 'index.php?route=business/dashboard';
    }
    return 'https://wa.me/' . $waNum . '?text=' . rawurlencode("Hi! I'm interested in the {$serviceTitle} service.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Growth Services | Reviqx AI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        :root{
            --green-50:var(--rx-cloud-white);
            --green-100:var(--rx-ice-blue);
            --green-200:var(--rx-ice-blue);
            --green-500:var(--rx-deep-blue);
            --green-600:var(--rx-deep-blue);
            --green-700:var(--rx-deep-blue);
            --green-800:var(--rx-deep-blue);

            --gray-50:var(--rx-cloud-white);
            --gray-100:var(--rx-cloud-white);
            --gray-200:var(--rx-ice-blue);
            --gray-300:var(--rx-ice-blue);
            --gray-400:var(--rx-steel-blue);
            --gray-500:var(--rx-text-secondary);
            --gray-600:var(--rx-deep-blue);
            --gray-700:var(--rx-deep-blue);
            --gray-800:var(--rx-navy);
            --gray-900:var(--rx-navy);
            --white:var(--rx-white);

            --blue:var(--rx-steel-blue);
            --purple:var(--rx-steel-blue);
            --orange:#EA580C;
            --teal:var(--rx-deep-blue);
            --indigo:var(--rx-steel-blue);
            --rose:#E11D48;

            --shadow-sm:0 1px 3px rgba(15,23,42,.05);
            --shadow-md:0 10px 30px rgba(15,23,42,.07);
            --shadow-lg:0 24px 60px rgba(15,23,42,.10);

            --radius-sm:10px;
            --radius-md:14px;
            --radius-lg:18px;
            --radius-xl:24px;
            --radius-pill:999px;
        }

        *{
            box-sizing:border-box;
            margin:0;
            padding:0;
        }

        html{
            scroll-behavior:smooth;
        }

        body{
            font-family: var(--rx-font-body);
            background:var(--rx-cloud-white);
            color:var(--gray-900);
            -webkit-font-smoothing:antialiased;
        }

        a{
            color:inherit;
        }

        .layout-container{
            display:flex;
            min-height:100vh;
        }

        .main-content{
            position:relative;
            flex:1;
            width:100%;
            min-width:0;
            overflow:hidden;
            padding:1.5rem 2rem 3rem;
        }

        .page-shell{
            width:100%;
            max-width:1320px;
            margin:0 auto;
        }

        .background-decoration{
            position:absolute;
            inset:0;
            pointer-events:none;
            z-index:-1;
            overflow:hidden;
        }

        .background-decoration::before{
            content:"";
            position:absolute;
            width:520px;
            height:520px;
            right:-180px;
            top:-160px;
            border-radius:50%;
            background:radial-gradient(circle,rgba(52,168,83,.15),transparent 68%);
            filter:blur(10px);
        }

        .background-decoration::after{
            content:"";
            position:absolute;
            width:430px;
            height:430px;
            left:-210px;
            top:620px;
            border-radius:50%;
            background:radial-gradient(circle,rgba(37,99,235,.09),transparent 70%);
        }

        .page-topbar{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:1rem;
            margin-bottom:1rem;
        }

        .back-link{
            display:inline-flex;
            align-items:center;
            gap:.45rem;
            color:var(--gray-500);
            text-decoration:none;
            font-size:.78rem;
            font-weight:700;
            transition:.2s ease;
        }

        .back-link:hover{
            color:var(--green-600);
        }

        .back-link svg{
            width:15px;
            height:15px;
        }

        .service-status{
            display:inline-flex;
            align-items:center;
            gap:.45rem;
            padding:.42rem .72rem;
            border-radius:var(--radius-pill);
            background:var(--rx-white);
            border:1px solid var(--gray-200);
            color:var(--gray-600);
            font-size:.72rem;
            font-weight:700;
            box-shadow:var(--shadow-sm);
        }

        .service-status-dot{
            width:7px;
            height:7px;
            border-radius:50%;
            background:var(--green-500);
            box-shadow:0 0 0 4px rgba(52,168,83,.10);
        }

        .hero{
            position:relative;
            overflow:hidden;
            display:grid;
            grid-template-columns:minmax(0,1.35fr) minmax(320px,.65fr);
            gap:2rem;
            align-items:center;
            padding:2.4rem;
            margin-bottom:1.25rem;
            border:1px solid rgba(52,168,83,.18);
            border-radius:26px;
            background:
                radial-gradient(circle at 90% 10%,rgba(52,168,83,.16),transparent 35%),
                linear-gradient(135deg,var(--rx-white) 0%,var(--rx-cloud-white) 100%);
            box-shadow:0 18px 45px rgba(15,23,42,.07);
        }

        .hero::after{
            content:"";
            position:absolute;
            width:260px;
            height:260px;
            right:-105px;
            bottom:-130px;
            border-radius:50%;
            border:40px solid rgba(52,168,83,.055);
        }

        .hero-content,
        .hero-side{
            position:relative;
            z-index:1;
        }

        .eyebrow{
            display:inline-flex;
            align-items:center;
            gap:.45rem;
            margin-bottom:.85rem;
            padding:.42rem .7rem;
            border-radius:var(--radius-pill);
            background:var(--green-50);
            border:1px solid var(--green-200);
            color:var(--green-700);
            font-size:.7rem;
            font-weight:800;
            letter-spacing:.04em;
            text-transform:uppercase;
        }

        .eyebrow svg{
            width:14px;
            height:14px;
        }

        .hero h1{
            max-width:760px;
            margin-bottom:.9rem;
            color:var(--gray-900);
            font-size:clamp(1.8rem,3vw,2.75rem);
            line-height:1.12;
            letter-spacing:-.04em;
            font-weight:800;
        }

        .hero h1 span{
            color:var(--green-600);
        }

        .hero-copy{
            max-width:720px;
            color:var(--gray-500);
            font-size:.94rem;
            line-height:1.75;
        }

        .hero-actions{
            display:flex;
            align-items:center;
            flex-wrap:wrap;
            gap:.7rem;
            margin-top:1.35rem;
        }

        .btn{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:.48rem;
            min-height:43px;
            padding:.72rem 1rem;
            border-radius:11px;
            text-decoration:none;
            font-family:inherit;
            font-size:.79rem;
            font-weight:800;
            transition:.2s ease;
        }

        .btn svg{
            width:16px;
            height:16px;
        }

        .btn-primary{
            background:linear-gradient(135deg,var(--rx-deep-blue),var(--rx-deep-blue));
            color:var(--rx-white);
            box-shadow:0 8px 20px rgba(52,168,83,.22);
        }

        .btn-primary:hover{
            transform:translateY(-2px);
            box-shadow:0 12px 25px rgba(52,168,83,.28);
        }

        .btn-secondary{
            color:var(--gray-700);
            background:var(--rx-white);
            border:1px solid var(--gray-200);
            box-shadow:var(--shadow-sm);
        }

        .btn-secondary:hover{
            color:var(--green-700);
            border-color:var(--green-200);
            background:var(--green-50);
        }

        .hero-side{
            display:grid;
            gap:.8rem;
        }

        .hero-side-card{
            display:flex;
            gap:.8rem;
            align-items:flex-start;
            padding:1rem;
            border:1px solid rgba(226,232,240,.95);
            border-radius:16px;
            background:rgba(255,255,255,.82);
            box-shadow:var(--shadow-sm);
            backdrop-filter:blur(8px);
        }

        .hero-side-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:42px;
            height:42px;
            flex:0 0 36px;
            border-radius:10px;
            background:var(--green-50);
            color:var(--green-600);
            border:1px solid var(--green-200);
        }

        .hero-side-icon svg{
            width:18px;
            height:18px;
        }

        .hero-side-card strong{
            display:block;
            margin-bottom:.2rem;
            color:var(--gray-800);
            font-size:.8rem;
        }

        .hero-side-card span{
            display:block;
            color:var(--gray-500);
            font-size:.71rem;
            line-height:1.5;
        }

        .benefits{
            display:grid;
            grid-template-columns:repeat(3,1fr);
            gap:.8rem;
            margin-bottom:2rem;
        }

        .benefit{
            display:flex;
            align-items:center;
            gap:.75rem;
            padding:.9rem 1rem;
            background:var(--rx-white);
            border:1px solid var(--gray-200);
            border-radius:14px;
            box-shadow:var(--shadow-sm);
        }

        .benefit-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:34px;
            height:34px;
            flex:0 0 34px;
            border-radius:9px;
            background:var(--green-50);
            color:var(--green-600);
        }

        .benefit-icon svg{
            width:19px;
            height:19px;
        }

        .benefit strong{
            display:block;
            margin-bottom:.12rem;
            color:var(--gray-800);
            font-size:.75rem;
        }

        .benefit span{
            display:block;
            color:var(--gray-500);
            font-size:.77rem;
            line-height:1.52;
        }

        .section-heading{
            display:flex;
            align-items:flex-end;
            justify-content:space-between;
            gap:1.25rem;
            margin-bottom:1rem;
        }

        .section-heading-left{
            max-width:720px;
        }

        .section-kicker{
            margin-bottom:.3rem;
            color:var(--green-600);
            font-size:.68rem;
            font-weight:800;
            letter-spacing:.06em;
            text-transform:uppercase;
        }

        .section-heading h2{
            color:var(--gray-900);
            font-size:1.35rem;
            line-height:1.3;
            letter-spacing:-.025em;
        }

        .section-heading p{
            margin-top:.42rem;
            color:var(--gray-500);
            font-size:.78rem;
            line-height:1.6;
        }

        .services-grid{
            display:grid;
            grid-template-columns:repeat(3,minmax(0,1fr));
            gap:1rem;
            margin-bottom:2.2rem;
        }

        .service-card{
            position:relative;
            display:flex;
            flex-direction:column;
            overflow:hidden;
            min-height:100%;
            padding:1.2rem;
            background:var(--rx-white);
            border:1px solid var(--gray-200);
            border-radius:18px;
            box-shadow:0 5px 18px rgba(15,23,42,.035);
            transition:transform .22s ease,box-shadow .22s ease,border-color .22s ease;
        }

        .service-card::before{
            content:"";
            position:absolute;
            left:0;
            top:0;
            width:100%;
            height:3px;
            background:var(--accent);
            opacity:.85;
        }

        .service-card:hover{
            transform:translateY(-4px);
            box-shadow:var(--shadow-md);
            border-color:var(--accent-soft-border);
        }

        .service-card[data-color="blue"]{
            --accent:var(--blue);
            --accent-soft:var(--rx-cloud-white);
            --accent-soft-border:var(--rx-ice-blue);
        }

        .service-card[data-color="purple"]{
            --accent:var(--purple);
            --accent-soft:var(--rx-cloud-white);
            --accent-soft-border:var(--rx-ice-blue);
        }

        .service-card[data-color="orange"]{
            --accent:var(--orange);
            --accent-soft:#FFF7ED;
            --accent-soft-border:#FED7AA;
        }

        .service-card[data-color="teal"]{
            --accent:var(--teal);
            --accent-soft:var(--rx-cloud-white);
            --accent-soft-border:var(--rx-soft-blue);
        }

        .service-card[data-color="indigo"]{
            --accent:var(--indigo);
            --accent-soft:var(--rx-cloud-white);
            --accent-soft-border:var(--rx-ice-blue);
        }

        .service-card[data-color="rose"]{
            --accent:var(--rose);
            --accent-soft:#FFF1F2;
            --accent-soft-border:#FECDD3;
        }

        .service-top{
            display:flex;
            align-items:flex-start;
            gap:.8rem;
            margin-bottom:.8rem;
        }

        .service-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:42px;
            height:42px;
            flex:0 0 42px;
            border-radius:12px;
            background:var(--accent-soft);
            color:var(--accent);
            border:1px solid var(--accent-soft-border);
        }

        .service-icon svg{
            width:20px;
            height:20px;
        }

        .service-card h3{
            margin:.05rem 0 .25rem;
            color:var(--gray-900);
            font-size:.92rem;
            line-height:1.35;
            letter-spacing:-.015em;
        }

        .service-card-desc{
            color:var(--gray-500);
            font-size:.74rem;
            line-height:1.58;
        }

        .includes-label{
            margin:.75rem 0 .5rem;
            padding-top:.75rem;
            border-top:1px solid var(--gray-100);
            color:var(--gray-400);
            font-size:.72rem;
            font-weight:800;
            text-transform:uppercase;
            letter-spacing:.06em;
        }

        .service-features{
            display:grid;
            gap:.42rem;
            margin:0 0 1rem;
            list-style:none;
        }

        .service-features li{
            display:flex;
            align-items:flex-start;
            gap:.48rem;
            color:var(--gray-600);
            font-size:.7rem;
            line-height:1.45;
        }

        .service-check{
            display:flex;
            align-items:center;
            justify-content:center;
            width:15px;
            height:15px;
            flex:0 0 15px;
            margin-top:2px;
            border-radius:50%;
            background:var(--green-50);
            color:var(--green-600);
            border:1px solid var(--green-200);
        }

        .service-check svg{
            width:9px;
            height:9px;
        }

        .service-footer{
            margin-top:auto;
            padding-top:.1rem;
        }

        .service-cta{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:.7rem;
            width:100%;
            min-height:39px;
            padding:.62rem .78rem;
            border-radius:10px;
            background:var(--gray-50);
            border:1px solid var(--gray-200);
            color:var(--gray-800);
            text-decoration:none;
            font-size:.72rem;
            font-weight:800;
            transition:.2s ease;
        }

        .service-cta:hover{
            color:var(--accent);
            background:var(--accent-soft);
            border-color:var(--accent-soft-border);
        }

        .service-cta svg{
            width:14px;
            height:14px;
            transition:transform .2s ease;
        }

        .service-cta:hover svg{
            transform:translateX(3px);
        }

        .process-section{
            margin-bottom:2.2rem;
            padding:1.55rem;
            border:1px solid var(--gray-200);
            border-radius:20px;
            background:var(--rx-white);
            box-shadow:var(--shadow-sm);
        }

        .process-grid{
            display:grid;
            grid-template-columns:repeat(3,1fr);
            gap:1rem;
            margin-top:1rem;
        }

        .process-item{
            position:relative;
            padding:1rem;
            border-radius:14px;
            background:var(--gray-50);
            border:1px solid var(--gray-100);
        }

        .process-number{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            width:28px;
            height:28px;
            margin-bottom:.65rem;
            border-radius:8px;
            background:var(--green-600);
            color:var(--rx-white);
            font-size:.68rem;
            font-weight:800;
            box-shadow:0 5px 12px rgba(52,168,83,.18);
        }

        .process-item h3{
            margin-bottom:.28rem;
            color:var(--gray-800);
            font-size:.8rem;
        }

        .process-item p{
            color:var(--gray-500);
            font-size:.7rem;
            line-height:1.55;
        }

        .bottom-cta{
            position:relative;
            overflow:hidden;
            display:grid;
            grid-template-columns:minmax(0,1fr) auto;
            gap:1.5rem;
            align-items:center;
            padding:1.7rem 1.8rem;
            border-radius:22px;
            background:linear-gradient(135deg,var(--rx-navy) 0%,var(--rx-deep-blue) 48%,var(--rx-deep-blue) 100%);
            box-shadow:0 18px 45px rgba(22,101,52,.18);
        }

        .bottom-cta::after{
            content:"";
            position:absolute;
            width:260px;
            height:260px;
            right:-110px;
            top:-110px;
            border-radius:50%;
            background:radial-gradient(circle,rgba(255,255,255,.16),transparent 70%);
        }

        .bottom-cta-content,
        .bottom-cta-actions{
            position:relative;
            z-index:1;
        }

        .bottom-cta small{
            display:block;
            margin-bottom:.25rem;
            color:var(--rx-ice-blue);
            font-size:.76rem;
            font-weight:800;
            letter-spacing:.06em;
            text-transform:uppercase;
        }

        .bottom-cta h2{
            margin-bottom:.35rem;
            color:var(--rx-white);
            font-size:1.25rem;
            letter-spacing:-.025em;
        }

        .bottom-cta p{
            max-width:650px;
            color:var(--rx-ice-blue);
            font-size:.75rem;
            line-height:1.6;
        }

        .bottom-cta-actions{
            display:flex;
            gap:.65rem;
            flex-wrap:wrap;
            justify-content:flex-end;
        }

        .btn-whatsapp{
            background:var(--rx-deep-blue);
            color:var(--rx-white);
            box-shadow:0 8px 20px rgba(37,211,102,.22);
        }

        .btn-whatsapp:hover{
            background:var(--rx-deep-blue);
            transform:translateY(-2px);
        }

        .btn-light{
            background:var(--rx-white);
            color:var(--gray-800);
            border:1px solid rgba(255,255,255,.25);
        }

        .btn-light:hover{
            transform:translateY(-2px);
        }

        a:focus-visible{
            outline:2px solid var(--green-500);
            outline-offset:3px;
        }

        @media (max-width:1180px){
            .hero{
                grid-template-columns:1fr;
            }

            .hero-side{
                grid-template-columns:repeat(3,1fr);
            }

            .services-grid{
                grid-template-columns:repeat(2,minmax(0,1fr));
            }
        }

        @media (max-width:900px){
            .main-content{
                padding:1.25rem 1.25rem 2.5rem;
            }

            .benefits,
            .process-grid,
            .hero-side{
                grid-template-columns:1fr;
            }

            .bottom-cta{
                grid-template-columns:1fr;
            }

            .bottom-cta-actions{
                justify-content:flex-start;
            }
        }

        @media (max-width:700px){
            .main-content{
                padding:1rem .9rem 2rem;
            }

            .page-topbar{
                align-items:flex-start;
            }

            .service-status{
                display:none;
            }

            .hero{
                padding:1.35rem;
                border-radius:19px;
            }

            .hero h1{
                font-size:1.75rem;
            }

            .hero-copy{
                font-size:.82rem;
            }

            .hero-actions{
                align-items:stretch;
            }

            .hero-actions .btn{
                width:100%;
            }

            .benefits{
                margin-bottom:1.6rem;
            }

            .section-heading{
                align-items:flex-start;
                flex-direction:column;
            }

            .services-grid{
                grid-template-columns:1fr;
            }

            .process-section{
                padding:1.1rem;
            }

            .bottom-cta{
                padding:1.35rem;
                border-radius:18px;
            }

            .bottom-cta-actions{
                flex-direction:column;
            }

            .bottom-cta-actions .btn{
                width:100%;
            }
        }

        @media (prefers-reduced-motion:reduce){
            *{
                scroll-behavior:auto !important;
                transition:none !important;
            }
        }

        /* ==========================================================
           SERVICE GROWTH CARDS V2 — isolated conversion-focused UI
           ========================================================== */
        .sgv2-wrap{
            position:relative;
            margin-bottom:2.5rem;
        }

        .sgv2-head{
            display:block;
            margin-bottom:1.25rem;
        }

        .sgv2-head-copy{
            max-width:720px;
        }

        .sgv2-kicker{
            display:inline-flex;
            align-items:center;
            gap:.4rem;
            margin-bottom:.45rem;
            padding:.38rem .65rem;
            border-radius:999px;
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-ice-blue);
            color:var(--rx-deep-blue);
            font-size:.72rem;
            font-weight:800;
            letter-spacing:.055em;
            text-transform:uppercase;
        }

        .sgv2-kicker::before{
            content:"";
            width:6px;
            height:6px;
            border-radius:50%;
            background:var(--rx-deep-blue);
        }

        .sgv2-head h2{
            margin:0;
            color:var(--rx-navy);
            font-size:1.48rem;
            line-height:1.25;
            letter-spacing:-.03em;
        }

        .sgv2-head p{
            margin:.45rem 0 0;
            color:var(--rx-text-secondary);
            font-size:.92rem;
            line-height:1.72;
        }

        .sgv2-help{
            display:flex;
            align-items:center;
            gap:.55rem;
            flex:0 0 auto;
            padding:.68rem .8rem;
            border-radius:12px;
            background:var(--rx-white);
            border:1px solid var(--rx-ice-blue);
            box-shadow:0 5px 16px rgba(15,23,42,.05);
            color:var(--rx-deep-blue);
            font-size:.68rem;
            font-weight:700;
        }

        .sgv2-help svg{
            width:16px;
            height:16px;
            color:var(--rx-deep-blue);
        }

        .sgv2-grid{
            display:grid;
            grid-template-columns:1fr;
            gap:1.35rem;
        }

        .sgv2-card{
            --sg-accent:var(--rx-steel-blue);
            --sg-accent-dark:var(--rx-deep-blue);
            --sg-soft:var(--rx-cloud-white);
            --sg-border:var(--rx-ice-blue);

            position:relative;
            overflow:hidden;
            display:flex;
            flex-direction:column;
            min-height:100%;
            border:1px solid var(--rx-ice-blue);
            border-radius:26px;
            background:var(--rx-white);
            box-shadow:0 14px 38px rgba(15,23,42,.07);
            transition:transform .28s ease,box-shadow .28s ease,border-color .28s ease;
        }

        .sgv2-card[data-tone="blue"]{
            --sg-accent:var(--rx-steel-blue);
            --sg-accent-dark:var(--rx-deep-blue);
            --sg-soft:var(--rx-cloud-white);
            --sg-border:var(--rx-ice-blue);
        }

        .sgv2-card[data-tone="purple"]{
            --sg-accent:var(--rx-steel-blue);
            --sg-accent-dark:var(--rx-deep-blue);
            --sg-soft:var(--rx-cloud-white);
            --sg-border:var(--rx-ice-blue);
        }

        .sgv2-card[data-tone="orange"]{
            --sg-accent:#EA580C;
            --sg-accent-dark:#C2410C;
            --sg-soft:#FFF7ED;
            --sg-border:#FED7AA;
        }

        .sgv2-card[data-tone="teal"]{
            --sg-accent:var(--rx-deep-blue);
            --sg-accent-dark:var(--rx-deep-blue);
            --sg-soft:var(--rx-cloud-white);
            --sg-border:var(--rx-soft-blue);
        }

        .sgv2-card[data-tone="indigo"]{
            --sg-accent:var(--rx-steel-blue);
            --sg-accent-dark:var(--rx-deep-blue);
            --sg-soft:var(--rx-cloud-white);
            --sg-border:var(--rx-ice-blue);
        }

        .sgv2-card[data-tone="rose"]{
            --sg-accent:#E11D48;
            --sg-accent-dark:#BE123C;
            --sg-soft:#FFF1F2;
            --sg-border:#FECDD3;
        }

        .sgv2-card:hover{
            transform:translateY(-8px);
            border-color:var(--sg-border);
            box-shadow:0 28px 65px rgba(15,23,42,.15);
        }

        .sgv2-hero{
            position:relative;
            overflow:hidden;
            padding:1.7rem 1.65rem 1.5rem;
            color:var(--rx-white);
            background:
                radial-gradient(circle at 100% 0%,rgba(255,255,255,.20),transparent 34%),
                linear-gradient(135deg,var(--sg-accent),var(--sg-accent-dark));
        }

        .sgv2-hero::after{
            content:"";
            position:absolute;
            width:170px;
            height:170px;
            right:-78px;
            top:-80px;
            border-radius:50%;
            border:28px solid rgba(255,255,255,.08);
        }

        .sgv2-top{
            position:relative;
            z-index:2;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:.8rem;
            margin-bottom:1.05rem;
        }

        .sgv2-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:52px;
            height:52px;
            flex:0 0 52px;
            border-radius:15px;
            background:rgba(255,255,255,.15);
            border:1px solid rgba(255,255,255,.22);
            box-shadow:inset 0 1px 0 rgba(255,255,255,.12);
            backdrop-filter:blur(8px);
        }

        .sgv2-icon svg{
            width:24px;
            height:24px;
        }

        .sgv2-no{
            display:flex;
            align-items:center;
            justify-content:center;
            min-width:38px;
            height:32px;
            padding:0 .55rem;
            border-radius:9px;
            background:rgba(255,255,255,.13);
            border:1px solid rgba(255,255,255,.2);
            color:rgba(255,255,255,.92);
            font-size:.72rem;
            font-weight:800;
            letter-spacing:.04em;
        }

        .sgv2-title{
            position:relative;
            z-index:2;
            margin:0 0 .42rem;
            color:var(--rx-white);
            font-size:1.35rem;
            line-height:1.3;
            letter-spacing:-.025em;
        }

        .sgv2-desc{
            position:relative;
            z-index:2;
            max-width:95%;
            margin:0;
            color:rgba(255,255,255,.82);
            font-size:.88rem;
            line-height:1.72;
        }

        .sgv2-body{
            display:flex;
            flex:1;
            flex-direction:column;
            padding:1.4rem 1.55rem 1.5rem;
        }

        .sgv2-outcome{
            display:grid;
            grid-template-columns:42px 1fr;
            gap:.85rem;
            align-items:flex-start;
            margin-bottom:.95rem;
            padding:.82rem;
            border-radius:14px;
            background:var(--sg-soft);
            border:1px solid var(--sg-border);
        }

        .sgv2-outcome-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:42px;
            height:42px;
            border-radius:10px;
            background:var(--rx-white);
            color:var(--sg-accent);
            border:1px solid var(--sg-border);
            box-shadow:0 4px 12px rgba(15,23,42,.05);
        }

        .sgv2-outcome-icon svg{
            width:19px;
            height:19px;
        }

        .sgv2-outcome strong{
            display:block;
            margin-bottom:.12rem;
            color:var(--rx-navy);
            font-size:.78rem;
            font-weight:800;
        }

        .sgv2-outcome span{
            display:block;
            color:var(--rx-deep-blue);
            font-size:.78rem;
            line-height:1.58;
        }

        .sgv2-for{
            display:flex;
            align-items:flex-start;
            gap:.48rem;
            margin-bottom:.95rem;
            padding:.62rem .7rem;
            border-radius:11px;
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-ice-blue);
            color:var(--rx-text-secondary);
            font-size:.76rem;
            line-height:1.55;
        }

        .sgv2-for svg{
            width:14px;
            height:14px;
            flex:0 0 14px;
            margin-top:1px;
            color:var(--sg-accent);
        }

        .sgv2-for strong{
            color:var(--rx-deep-blue);
        }

        .sgv2-includes-head{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:.65rem;
            margin-bottom:.65rem;
        }

        .sgv2-includes-head strong{
            color:var(--rx-navy);
            font-size:.78rem;
            font-weight:800;
        }

        .sgv2-chip{
            display:inline-flex;
            align-items:center;
            gap:.3rem;
            padding:.28rem .5rem;
            border-radius:999px;
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-ice-blue);
            color:var(--rx-deep-blue);
            font-size:.65rem;
            font-weight:800;
        }

        .sgv2-chip::before{
            content:"";
            width:5px;
            height:5px;
            border-radius:50%;
            background:var(--rx-deep-blue);
        }

        .sgv2-features{
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:.55rem .8rem;
            margin:0 0 1rem;
            padding:.88rem;
            border-radius:14px;
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-cloud-white);
            list-style:none;
        }

        .sgv2-features li{
            display:flex;
            align-items:flex-start;
            gap:.48rem;
            color:var(--rx-deep-blue);
            font-size:.77rem;
            line-height:1.52;
            font-weight:500;
        }

        .sgv2-check{
            display:flex;
            align-items:center;
            justify-content:center;
            width:19px;
            height:19px;
            flex:0 0 17px;
            margin-top:1px;
            border-radius:50%;
            background:var(--rx-white);
            color:var(--rx-deep-blue);
            border:1px solid var(--rx-ice-blue);
        }

        .sgv2-check svg{
            width:9px;
            height:9px;
        }

        .sgv2-proof{
            display:grid;
            grid-template-columns:repeat(3,1fr);
            gap:.45rem;
            margin-bottom:1rem;
        }

        .sgv2-proof-item{
            display:flex;
            align-items:center;
            justify-content:center;
            gap:.3rem;
            min-height:34px;
            padding:.38rem .42rem;
            border-radius:10px;
            background:var(--rx-white);
            border:1px solid var(--rx-ice-blue);
            color:var(--rx-text-secondary);
            font-size:.65rem;
            font-weight:700;
            text-align:center;
        }

        .sgv2-proof-item svg{
            width:11px;
            height:11px;
            color:var(--rx-deep-blue);
        }

        .sgv2-actions{
            display:grid;
            grid-template-columns:1fr 52px;
            gap:.6rem;
            margin-top:auto;
        }

        .sgv2-primary{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:.75rem;
            min-height:54px;
            padding:.72rem .72rem .72rem .92rem;
            border-radius:13px;
            background:linear-gradient(135deg,var(--rx-navy),var(--rx-navy));
            color:var(--rx-white);
            text-decoration:none;
            box-shadow:0 10px 24px rgba(15,23,42,.15);
            transition:transform .22s ease,box-shadow .22s ease;
        }

        .sgv2-primary:hover{
            transform:translateY(-2px);
            box-shadow:0 14px 30px rgba(15,23,42,.22);
        }

        .sgv2-primary-copy{
            display:flex;
            flex-direction:column;
            gap:.06rem;
        }

        .sgv2-primary-copy strong{
            font-size:.75rem;
            line-height:1.2;
        }

        .sgv2-primary-copy small{
            color:rgba(255,255,255,.7);
            font-size:.66rem;
            font-weight:600;
            line-height:1.35;
        }

        .sgv2-primary-arrow{
            display:flex;
            align-items:center;
            justify-content:center;
            width:30px;
            height:30px;
            flex:0 0 30px;
            border-radius:9px;
            background:rgba(255,255,255,.10);
            border:1px solid rgba(255,255,255,.12);
        }

        .sgv2-primary-arrow svg{
            width:14px;
            height:14px;
        }

        .sgv2-whatsapp{
            display:flex;
            align-items:center;
            justify-content:center;
            min-height:54px;
            border-radius:13px;
            background:var(--rx-deep-blue);
            color:var(--rx-white);
            text-decoration:none;
            box-shadow:0 10px 22px rgba(37,211,102,.22);
            transition:transform .22s ease,background .22s ease,box-shadow .22s ease;
        }

        .sgv2-whatsapp:hover{
            transform:translateY(-2px);
            background:var(--rx-deep-blue);
            box-shadow:0 14px 28px rgba(37,211,102,.3);
        }

        .sgv2-whatsapp svg{
            width:21px;
            height:21px;
        }

        .sgv2-bottom-note{
            display:flex;
            align-items:center;
            justify-content:center;
            gap:.45rem;
            margin-top:1rem;
            padding:.72rem;
            border-radius:12px;
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-ice-blue);
            color:var(--rx-deep-blue);
            font-size:.64rem;
            font-weight:700;
            text-align:center;
        }

        .sgv2-bottom-note svg{
            width:14px;
            height:14px;
            flex:0 0 14px;
        }


        .sgv2-problem-benefit{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:.7rem;
            margin-bottom:1rem;
        }

        .sgv2-info-box{
            padding:.82rem;
            border-radius:13px;
            border:1px solid var(--rx-ice-blue);
            background:var(--rx-white);
        }

        .sgv2-info-box.problem{
            background:#FFF7ED;
            border-color:#FED7AA;
        }

        .sgv2-info-box.benefit{
            background:var(--rx-cloud-white);
            border-color:var(--rx-ice-blue);
                display: flow;
        }

        .sgv2-info-title{
            display:flex;
            align-items:center;
            gap:.42rem;
            margin-bottom:.5rem;
            color:var(--rx-deep-blue);
            font-size:.63rem;
            font-weight:800;
        }

        .sgv2-info-title svg{
            width:13px;
            height:13px;
        }

        .sgv2-info-box.problem .sgv2-info-title{
            color:#C2410C;
        }

        .sgv2-info-box.benefit .sgv2-info-title{
            color:var(--rx-deep-blue);
        }

        .sgv2-info-list{
            display:grid;
            gap:.35rem;
            margin:0;
            padding:0;
            list-style:none;
        }

        .sgv2-info-list li{
            position:relative;
            padding-left:.72rem;
            color:var(--rx-text-secondary);
            font-size:.74rem;
            line-height:1.52;
        }

        .sgv2-info-list li::before{
            content:"";
            position:absolute;
            left:0;
            top:.48rem;
            width:4px;
            height:4px;
            border-radius:50%;
            background:var(--rx-steel-blue);
        }

        .sgv2-info-box.problem .sgv2-info-list li::before{
            background:#EA580C;
        }

        .sgv2-info-box.benefit .sgv2-info-list li::before{
            background:var(--rx-deep-blue);
        }

        .sgv2-conversion-note{
            display:flex;
            align-items:flex-start;
            gap:.55rem;
            margin:.05rem 0 .95rem;
            padding:.68rem .75rem;
            border-radius:11px;
            background:var(--rx-cloud-white);
            border:1px dashed var(--rx-ice-blue);
            color:var(--rx-text-secondary);
            font-size:.73rem;
            line-height:1.55;
        }

        .sgv2-conversion-note svg{
            width:14px;
            height:14px;
            flex:0 0 14px;
            margin-top:1px;
            color:var(--rx-deep-blue);
        }

        .sgv2-conversion-note strong{
            color:var(--rx-deep-blue);
        }

        @media(max-width:760px){
            .sgv2-problem-benefit{
                grid-template-columns:1fr;
            }

            .sgv2-head{
                align-items:flex-start;
                flex-direction:column;
            }

            .sgv2-features{
                grid-template-columns:1fr;
            }

            .sgv2-proof{
                grid-template-columns:1fr;
            }
        }

        @media(max-width:480px){
            .sgv2-hero{
                padding:1.2rem 1rem 1rem;
            }

            .sgv2-body{
                padding:1rem;
            }

            .sgv2-actions{
                grid-template-columns:1fr;
            }

            .sgv2-whatsapp{
                min-height:46px;
            }
        }


        .sgv2-info-box{
            position:relative;
            overflow:hidden;
        }

        .sgv2-info-box::after{
            content:"";
            position:absolute;
            width:82px;
            height:82px;
            right:-38px;
            top:-38px;
            border-radius:50%;
            opacity:.55;
            pointer-events:none;
        }

        .sgv2-info-box.problem::after{
            background:#FED7AA;
        }

        .sgv2-info-box.benefit::after{
            background:var(--rx-ice-blue);
        }

        .sgv2-info-title{
            position:relative;
            z-index:1;
            font-size:.78rem;
            font-weight:800;
        }

        .sgv2-info-title svg{
            width:16px;
            height:16px;
        }

        .sgv2-info-list{
            position:relative;
            z-index:1;
        }

        .sgv2-info-list li{
            padding-left:1.05rem;
        }

        .sgv2-info-list li::before{
            width:6px;
            height:6px;
            top:.52rem;
        }

        .sgv2-features{
            grid-template-columns:repeat(3,minmax(0,1fr));
            gap:.68rem;
            padding:1rem;
        }

        .sgv2-features li{
            padding:.62rem .65rem;
            border-radius:10px;
            background:var(--rx-white);
            border:1px solid var(--rx-ice-blue);
        }

        .sgv2-check{
            width:20px;
            height:20px;
            flex:0 0 20px;
        }

        .sgv2-check svg{
            width:10px;
            height:10px;
        }

        .sgv2-proof{
            grid-template-columns:repeat(3,1fr);
            gap:.6rem;
        }

        .sgv2-proof-item{
            min-height:42px;
            font-size:.66rem;
        }

        .sgv2-proof-item svg{
            width:14px;
            height:14px;
        }

        .sgv2-primary{
            min-height:58px;
            padding:.8rem .82rem .8rem 1rem;
        }

        .sgv2-primary-copy strong{
            font-size:.82rem;
        }

        .sgv2-primary-copy small{
            font-size:.65rem;
        }

        .sgv2-whatsapp{
            min-height:58px;
        }

        @media(max-width:900px){
            .sgv2-features{
                grid-template-columns:repeat(2,minmax(0,1fr));
            }
        }

        @media(max-width:640px){
            .sgv2-features{
                grid-template-columns:1fr;
            }

            .sgv2-card{
                border-radius:20px;
            }

            .sgv2-hero{
                padding:1.25rem 1rem 1.1rem;
            }

            .sgv2-body{
                padding:1.1rem 1rem;
            }

            .sgv2-title{
                font-size:1.18rem;
            }

            .sgv2-desc{
                font-size:.82rem;
            }
        }

    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
<div class="layout-container">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">
        <div class="background-decoration"></div>

        <div class="page-shell">
            <div class="page-topbar">
                <a class="back-link" href="index.php?route=business/dashboard">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="19" y1="12" x2="5" y2="12"/>
                        <polyline points="12 19 5 12 12 5"/>
                    </svg>
                    Back to Dashboard
                </a>

                <div class="service-status">
                    <span class="service-status-dot"></span>
                    Business Growth Services
                </div>
            </div>

            <section class="hero">
                <div class="hero-content">
                    <div class="eyebrow">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 3v18h18"/>
                            <path d="m7 16 4-5 4 3 5-7"/>
                        </svg>
                        Done-for-you growth support
                    </div>

                    <h1>Professional Services to Help Your Business <span>Get Found & Grow</span></h1>

                    <p class="hero-copy">
                        Choose the support your business needs — from Google Business Profile setup and optimization to Local SEO, Google Maps visibility, Google Posts, and website design. Our goal is to make the process simple, practical, and focused on real business growth.
                    </p>

                    <div class="hero-actions">
                        <a href="#services" class="btn btn-primary">
                            Explore Services
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="5" y1="12" x2="19" y2="12"/>
                                <polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </a>

                        <?php $waSvcNum = preg_replace('/[^0-9]/', '', (string)(isset($db) && $db ? $db->getAppSetting('whatsapp_support_number', '') : '')); ?>
                        <?php if (!empty($waSvcNum)): ?>
                        <a href="https://wa.me/<?php echo htmlspecialchars($waSvcNum); ?>?text=Hi!%20I%27d%20like%20to%20discuss%20which%20business%20growth%20service%20is%20right%20for%20me." target="_blank" rel="noopener" class="btn btn-secondary">
                            Talk to a Specialist
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="hero-side">
                    <div class="hero-side-card">
                        <div class="hero-side-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="m8.5 12 2.2 2.2 4.8-5"/>
                            </svg>
                        </div>
                        <div>
                            <strong>Choose Only What You Need</strong>
                            <span>Each service is separate, so you can start with the area that matters most.</span>
                        </div>
                    </div>

                    <div class="hero-side-card">
                        <div class="hero-side-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2v20"/>
                                <path d="m17 5-5-3-5 3"/>
                                <path d="m17 19-5 3-5-3"/>
                            </svg>
                        </div>
                        <div>
                            <strong>Clear & Practical Support</strong>
                            <span>We keep the process straightforward so you always know what service you are getting.</span>
                        </div>
                    </div>

                    <div class="hero-side-card">
                        <div class="hero-side-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"/>
                            </svg>
                        </div>
                        <div>
                            <strong>Direct WhatsApp Enquiry</strong>
                            <span>Ask questions or discuss your requirements before choosing a service.</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="benefits" aria-label="Service benefits">
                <div class="benefit">
                    <div class="benefit-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3 2"/>
                        </svg>
                    </div>
                    <div>
                        <strong>Save Time</strong>
                        <span>Let specialists handle the work while you focus on your business.</span>
                    </div>
                </div>

                <div class="benefit">
                    <div class="benefit-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 3v18h18"/>
                            <path d="m7 16 4-5 4 3 5-7"/>
                        </svg>
                    </div>
                    <div>
                        <strong>Improve Visibility</strong>
                        <span>Build a stronger presence across local search, Maps, and your website.</span>
                    </div>
                </div>

                <div class="benefit">
                    <div class="benefit-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 7h-9"/>
                            <path d="M14 17H5"/>
                            <circle cx="17" cy="17" r="3"/>
                            <circle cx="7" cy="7" r="3"/>
                        </svg>
                    </div>
                    <div>
                        <strong>Flexible Services</strong>
                        <span>Pick one service or combine multiple services based on your goals.</span>
                    </div>
                </div>
            </section>

            <section id="services" class="sgv2-wrap">
                <div class="sgv2-head">
                    <div class="sgv2-head-copy">
                        <div class="sgv2-kicker">Business Growth Services</div>
                        <h2>Done-for-You Growth Services Built for Local Businesses</h2>
                        <p>Whether you need a stronger Google Business Profile, better Maps visibility, ongoing local SEO, regular Google Posts, or a professional website, choose the service that matches your current growth goal. Every option below clearly explains the problem it solves, the business benefit, and exactly what you receive.</p>
                    </div>
                </div>

                <div class="sgv2-grid">
                    <?php foreach ($servicesList as $index => $service): ?>
                        <article class="sgv2-card" data-tone="<?php echo htmlspecialchars($service['color']); ?>">
                            <div class="sgv2-hero">
                                <div class="sgv2-top">
                                    <div class="sgv2-icon">
                                        <?php echo getServiceIcon($service['icon']); ?>
                                    </div>
                                    <div class="sgv2-no">
                                        SERVICE <?php echo str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT); ?>
                                    </div>
                                </div>

                                <h3 class="sgv2-title"><?php echo htmlspecialchars($service['title']); ?></h3>
                                <p class="sgv2-desc"><?php echo htmlspecialchars($service['description']); ?></p>
                            </div>

                            <div class="sgv2-body">
                                <div class="sgv2-outcome">
                                    <div class="sgv2-outcome-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 17l6-6 4 4 8-9"/>
                                            <path d="M14 6h7v7"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <strong>Main Business Result</strong>
                                        <span><?php echo htmlspecialchars($service['outcome'] ?? 'A focused service designed to improve your business visibility and customer experience.'); ?></span>
                                    </div>
                                </div>

                                <div class="sgv2-for">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21a8 8 0 0 0-16 0"/>
                                        <circle cx="12" cy="7" r="4"/>
                                    </svg>
                                    <span><strong>Ideal for:</strong> <?php echo htmlspecialchars($service['best_for'] ?? 'Businesses looking for professional growth support'); ?></span>
                                </div>

                                <div class="sgv2-problem-benefit">
                                    <div class="sgv2-info-box problem">
                                        <div class="sgv2-info-title">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="12" r="9"/>
                                                <path d="M12 8v4"/>
                                                <path d="M12 16h.01"/>
                                            </svg>
                                            Problems This Solves
                                        </div>
                                        <ul class="sgv2-info-list">
                                            <?php foreach (($service['problems'] ?? []) as $problem): ?>
                                                <li><?php echo htmlspecialchars($problem); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>

                                    <div class="sgv2-info-box benefit">
                                        <div class="sgv2-info-title">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 17l6-6 4 4 8-9"/>
                                                <path d="M14 6h7v7"/>
                                            </svg>
                                            Business Benefits
                                        </div>
                                        <ul class="sgv2-info-list">
                                            <?php foreach (($service['benefits'] ?? []) as $benefit): ?>
                                                <li><?php echo htmlspecialchars($benefit); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>

                                <div class="sgv2-includes-head">
                                    <strong>What’s Included in This Service</strong>
                                    <span class="sgv2-chip"><?php echo count($service['features']); ?> deliverables</span>
                                </div>

                                <ul class="sgv2-features">
                                    <?php foreach ($service['features'] as $feature): ?>
                                        <li>
                                            <span class="sgv2-check">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="20 6 9 17 4 12"/>
                                                </svg>
                                            </span>
                                            <?php echo htmlspecialchars($feature); ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <div class="sgv2-conversion-note">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"/>
                                    </svg>
                                    <span><strong>Not sure if this is the right fit?</strong> Send us your current situation on WhatsApp and we’ll help you understand whether this service matches your business need.</span>
                                </div>

                                <div class="sgv2-proof">
                                    <div class="sgv2-proof-item">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.2 2.2 4.8-5"/>
                                        </svg>
                                        Clear Scope
                                    </div>

                                    <div class="sgv2-proof-item">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"/>
                                        </svg>
                                        Direct Discussion
                                    </div>

                                    <div class="sgv2-proof-item">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <path d="M3 12h18"/><path d="m15 6 6 6-6 6"/>
                                        </svg>
                                        Simple Process
                                    </div>
                                </div>

                                <div class="sgv2-actions">
                                    <a href="<?php echo htmlspecialchars(whatsappUrl($service['title'])); ?>" target="_blank" rel="noopener" class="sgv2-primary">
                                        <span class="sgv2-primary-copy">
                                            <strong>Discuss This Service</strong>
                                            <small>Tell us your goal and requirements</small>
                                        </span>
                                        <span class="sgv2-primary-arrow">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                                <line x1="5" y1="12" x2="19" y2="12"/>
                                                <polyline points="12 5 19 12 12 19"/>
                                            </svg>
                                        </span>
                                    </a>

                                    <a href="<?php echo htmlspecialchars(whatsappUrl($service['title'])); ?>" target="_blank" rel="noopener" class="sgv2-whatsapp" aria-label="Chat about <?php echo htmlspecialchars($service['title']); ?> on WhatsApp">
                                        <svg viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M12.031 2c-5.514 0-9.969 4.456-9.969 9.971 0 1.761.462 3.414 1.267 4.86L2 22l5.314-1.24c1.382.753 2.95 1.184 4.717 1.184 5.515 0 9.969-4.455 9.969-9.971 0-5.515-4.454-9.973-9.969-9.973z"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="sgv2-bottom-note">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"/>
                    </svg>
                    Need more than one service? Discuss your business goals with us and choose the right combination.
                </div>
            </section>

            <section class="process-section">
                <div class="section-heading">
                    <div class="section-heading-left">
                        <div class="section-kicker">How It Works</div>
                        <h2>Simple Process, No Confusion</h2>
                        <p>Start with a quick discussion, choose the service that fits your goal, and then move forward with the work.</p>
                    </div>
                </div>

                <div class="process-grid">
                    <div class="process-item">
                        <div class="process-number">01</div>
                        <h3>Choose a Service</h3>
                        <p>Review the options above and select the service that best matches your current requirement.</p>
                    </div>

                    <div class="process-item">
                        <div class="process-number">02</div>
                        <h3>Discuss Your Business</h3>
                        <p>Contact us on WhatsApp and share the basic details, goals, or problems you want to solve.</p>
                    </div>

                    <div class="process-item">
                        <div class="process-number">03</div>
                        <h3>Start the Work</h3>
                        <p>Once the scope is clear, we can move forward with the selected service for your business.</p>
                    </div>
                </div>
            </section>

            <section class="bottom-cta">
                <div class="bottom-cta-content">
                    <small>Need help choosing?</small>
                    <h2>Not Sure Which Service Is Right for Your Business?</h2>
                    <p>Tell us what you want to improve and we will help you understand which available service best matches your goal.</p>
                </div>

                <div class="bottom-cta-actions">
                    <?php if (!empty($waSvcNum)): ?>
                    <a href="https://wa.me/<?php echo htmlspecialchars($waSvcNum); ?>?text=Hi!%20I%27m%20not%20sure%20which%20business%20growth%20service%20I%20need.%20Can%20you%20help%20me%20choose%3F" target="_blank" rel="noopener" class="btn btn-whatsapp">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12.031 2c-5.514 0-9.969 4.456-9.969 9.971 0 1.761.462 3.414 1.267 4.86L2 22l5.314-1.24c1.382.753 2.95 1.184 4.717 1.184 5.515 0 9.969-4.455 9.969-9.971 0-5.515-4.454-9.973-9.969-9.973z"/>
                        </svg>
                        Ask on WhatsApp
                    </a>
                    <?php endif; ?>

                    <a href="index.php?route=business/dashboard" class="btn btn-light">
                        Back to Dashboard
                    </a>
                </div>
            </section>
        </div>
    </main>
</div>
</body>
</html>