<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

require_once __DIR__.'/../../modules/payment/PaymentController.php';
require_once __DIR__.'/../../modules/business/AdminStore.php';
require_once __DIR__.'/../../modules/google/OnboardingPlaces.php';
global $db, $config;
$adminId = (int)($_SESSION['user']['id'] ?? 0);
$admin = $adminId ? $db->getUserById($adminId) : null;
if (($admin['role'] ?? '') !== 'admin' || $admin['status'] !== 'active' || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Super Admin access required.');
}
$pdo = $db->getPdo();
$base = rtrim($config['app_url'],'/');
$path = 'index.php?route=admin/create-store';
$e = static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
if (isset($_GET['lookup'])) {
    header('Content-Type: application/json');
    if (!SecurityHelper::checkRateLimit('admin_store_lookup_'.$adminId,40,60)) {
        http_response_code(429);
        exit('[]');
    }
    $term = trim((string)($_GET['q'] ?? ''));
    if (mb_strlen($term)<3 || mb_strlen($term)>150) exit('[]');
    try {
        if ($_GET['lookup']==='owners') {
            $q = $pdo->prepare("SELECT name,email,phone FROM users WHERE role='business' AND (name LIKE ? OR email LIKE ? OR phone LIKE ?) ORDER BY id DESC LIMIT 10");
            $value = '%'.str_replace(['%','_'],['\\%','\\_'],$term).'%';
            $q->execute([$value,$value,$value]);
            $rows = $q->fetchAll();
        } else {
            $key = $config['google']['places_api_key'] ?? '';
            if (!OnboardingPlaces::isConfigured($key)) throw new DomainException('Google Maps is unavailable. Use manual setup.');
            $rows = OnboardingPlaces::search($term,$key);
        }
        echo json_encode($rows,JSON_THROW_ON_ERROR);
    } catch (Throwable $ex) {
        http_response_code(400);
        echo json_encode(['error'=>'Search unavailable. Try manual setup.']);
    }
    exit;
}
$id = (string)($_GET['id'] ?? '');
if ($id==='') {
    $id = bin2hex(random_bytes(16));
    $pdo->prepare('INSERT INTO admin_store_drafts(id,admin_id,data) VALUES (?,?,?)')->execute([$id,$adminId,'{}']);
    redirect($path.'&id='.$id);
}
$url = $path.'&id='.$id;
$load = $pdo->prepare('SELECT * FROM admin_store_drafts WHERE id=? AND admin_id=?');
$load->execute([$id,$adminId]);
$draft = $load->fetch();
if (!$draft) {
    http_response_code(404);
    exit('Draft unavailable.');
}
$data = json_decode($draft['data'],true,512,JSON_THROW_ON_ERROR);
$step = (int)$draft['step'];
$error = '';
$notice = '';
$payment = $draft['order_id'] ? $db->getPaymentByOrderId($draft['order_id']) : null;
$fields = [
    1=>['owner_mode','owner_name','email','phone'],
    2=>['mode','place_id','name','address','review_url','category'],
    3=>['products','staff','language','length','highlights','daily_limit','use_emojis'],
    4=>['plan','start','coupon','discount','reason'],
    5=>['method','reference','paid_date','received_amount','notes','received'],
    6=>['qr_name'],
    7=>[],
    8=>['publish_confirm']
];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!Csrf::validateRequest()) {
        http_response_code(403);
        exit('Refresh the page and try again.');
    }
    $action = $_POST['action'] ?? '';
    try {
        if ($draft['store_id']) {
            if ($action!=='instructions' || !$payment || $payment['status']!=='completed') throw new DomainException('This store is already active.');
            if (!SecurityHelper::checkRateLimit('store_instructions_'.$id,2,300)) throw new DomainException('Wait before sending another email.');
            $link = $e($base.'/forgot-password/');
            $sent = MailManager::sendDirect($payment['customer_email'],'Your ReviqX AI store is ready',
                '<p>Use your registered email to sign in. To set a password, <a href="'.$link.'">request a verification code</a>.</p>');
            if (!$sent['success']) throw new DomainException('Email failed. Check SMTP settings.');
            $notice = 'Account setup instructions sent.';
        } elseif ($payment) {
            if ($payment['status']==='failed' && $action==='retry') {
                $pdo->prepare('UPDATE admin_store_drafts SET order_id=NULL,reserved_email=NULL,reserved_place=NULL,step=4,revision=revision+1 WHERE id=? AND order_id=? AND store_id IS NULL')->execute([$id,$draft['order_id']]);
                redirect($url);
            }
            if ($action==='checkout' && $payment['gateway']==='cashfree' && $payment['status']==='pending') {
                AdminStore::checkout($db,$draft['order_id'],$base);
                redirect($url);
            }
            throw new DomainException('This order is awaiting payment verification.');
        } else {
            if ((string)$draft['revision']!==($_POST['revision'] ?? '')) throw new DomainException('The draft changed. Reload the page.');
            foreach ($fields[$step] ?? [] as $field) {
                $value = $field==='use_emojis' ? (isset($_POST[$field]) ? '1' : '') : ($_POST[$field] ?? '');
                if (!is_string($value) || strlen($value)>4096) throw new DomainException('Check the entered values.');
                $data[$field] = trim($value);
            }
            if ($step===1) $data['email'] = strtolower($data['email']);
            if ($step===2 && !empty($_FILES['logo']['name'])) {
                $file = $_FILES['logo'];
                $image = SecurityHelper::validateFileUpload($file,['image/png','image/jpeg','image/webp'],2097152);
                if (!$image['valid'] || $image['width']*$image['height']>4000000) throw new DomainException('Choose a PNG, JPEG or WebP under 2 MB and 4 megapixels.');
                $logo = imagecreatefromstring(file_get_contents($file['tmp_name']));
                if (!$logo) throw new DomainException('Invalid logo.');
                imagesavealpha($logo,true);
                $data['logo'] = 'uploads/img/store-'.bin2hex(random_bytes(16)).'.png';
                if (!imagepng($logo,__DIR__.'/../../'.$data['logo'])) throw new DomainException('Could not save the logo.');
            }
            $next = $step;
            if ($action==='back') $next = max(1,$step-1);
            if ($action==='load_place' && $step===2 && $data['mode']==='google') {
                $data = array_replace($data,OnboardingPlaces::selected($data['place_id'],$config['google']['places_api_key'] ?? ''));
            }
            if ($action==='quote' && $step===5) {
                $quote = AdminStore::quote($db,$data,AdminStore::owner($db,$data));
                $notice = 'Payable '.$quote['total'].' INR · Expires '.$quote['expiry'];
            }
            if ($action==='continue' || $action==='activate' || $action==='send_code' || $action==='verify') {
                $owner = AdminStore::owner($db,$data);
                if ($step===1) {
                    $data['owner_name']=$owner['name'];
                    $data['phone']=$owner['phone'];
                    if ($action==='send_code') {
                        if (!SecurityHelper::checkRateLimit('owner_verify_'.$adminId,6,600) ||
                            ($draft['sent_at'] && strtotime($draft['sent_at'])>time()-60))
                            throw new DomainException('Wait before requesting another code.');
                        $code = (string)random_int(100000,999999);
                        $mail = MailManager::sendDirect($owner['email'],'Verify your ReviqX AI store email',
                            '<p>Your store verification code is <strong>'.$code.'</strong>. It expires in 10 minutes.</p>');
                        if (!$mail['success']) throw new DomainException('Email failed. Configure SMTP in Mails.');
                        $pdo->prepare('UPDATE admin_store_drafts SET challenge=?,attempts=0,sent_at=NOW() WHERE id=?')->execute([password_hash($owner['email'].':'.$code,PASSWORD_DEFAULT),$id]);
                        $notice = 'Verification code sent.';
                    } elseif ($action==='verify') {
                        if (!$draft['challenge'] || $draft['attempts']>=5 || strtotime($draft['sent_at'])<time()-600)
                            throw new DomainException('Request a new verification code.');
                        $pdo->prepare('UPDATE admin_store_drafts SET attempts=attempts+1 WHERE id=?')->execute([$id]);
                        if (!password_verify($owner['email'].':'.($_POST['code'] ?? ''),$draft['challenge']))
                            throw new DomainException('Incorrect verification code.');
                        $pdo->prepare('UPDATE admin_store_drafts SET verified_email=?,challenge=NULL WHERE id=?')->execute([$owner['email'],$id]);
                        $notice = 'Email verified.';
                    } elseif ($owner['email']!==$draft['verified_email']) throw new DomainException('Verify the email before continuing.');
                }
                if ($step===2 && $data['mode']==='google') {
                    $data = array_replace($data,OnboardingPlaces::selected($data['place_id'],$config['google']['places_api_key'] ?? ''));
                }
                if ($step>=2) $business = AdminStore::business($db,$data,$id);
                if ($step>=3) $review = AdminStore::review($data);
                if ($step>=5) $quote = AdminStore::quote($db,$data,$owner);
                if ($action==='continue' && $step<8) $next++;
                if ($action==='activate' && $step===8) {
                    if (empty($data['publish_confirm'])) throw new DomainException('Confirm the store details before publishing.');
                    if (($data['confirmed_quote'] ?? null)!==hash('sha256',json_encode($quote)))
                        throw new DomainException('The price or start date changed. Go back and review the order again.');
                    $pdo->beginTransaction();
                    $order = AdminStore::placeOrder($db,$draft,$data,$owner,$business,$review,$quote,$base);
                    $pdo->commit();
                    SecurityHelper::logAdminAction('create_store',$order,['quote'=>$quote,'reason'=>$data['reason']]);
                    if ($quote['method']==='cashfree') AdminStore::checkout($db,$order,$base);
                    redirect($url);
                }
                if ($next===8 && $step===7) $data['confirmed_quote']=hash('sha256',json_encode($quote));
            }
            $save = $pdo->prepare('UPDATE admin_store_drafts SET data=?,step=?,revision=revision+1 WHERE id=? AND revision=? AND order_id IS NULL');
            $save->execute([json_encode($data,JSON_THROW_ON_ERROR),$next,$id,$draft['revision']]);
            if (!$save->rowCount()) throw new DomainException('This draft changed. Reload it.');
            if ($action==='save') redirect('index.php?route=admin/stores');
            if ($notice) $_SESSION['store_notice_'.$id]=$notice;
            redirect($url);
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $ex instanceof DomainException || $ex instanceof InvalidArgumentException || $ex instanceof CouponException
            ? $ex->getMessage() : 'Could not complete this step. Check for a duplicate owner, store or payment reference.';
        if ($action==='activate' && !$draft['order_id']) {
            $load->execute([$id,$adminId]);
            $draft=$load->fetch();
            if ($draft['order_id']) $payment=$db->getPaymentByOrderId($draft['order_id']);
        }
    }
}
$notice = $_SESSION['store_notice_'.$id] ?? $notice;
unset($_SESSION['store_notice_'.$id]);
$v = static fn($key,$default='')=>$e($data[$key] ?? $default);
$selected = static fn($key,$value,$default='')=>($data[$key] ?? $default)===$value?'selected':'';
$plans=[];
foreach (PaymentController::PRO_TERMS as $key=>$term) $plans[$key]=PaymentController::getPlanDetails($db,$key);
$money = static fn($amount)=>'₹'.number_format((float)$amount,2);
$draftPreviewUrl = $path.'&id='.rawurlencode($id).'&preview=1';
$previewPlace = (($data['mode'] ?? 'manual')==='google' && !empty($data['place_id'])) ? $data['place_id'] : 'manual_'.$id;
$previewLink = $base.'/index.php?route=review/'.rawurlencode($previewPlace);
$qrPreview = 'https://api.qrserver.com/v1/create-qr-code/?size=360x360&ecc=H&data='.rawurlencode($previewLink);
if ($step>=5 && !$payment) {
    try {
        $owner=AdminStore::owner($db,$data);
        $quote=AdminStore::quote($db,$data,$owner);
    } catch (Throwable $ex) {
        $error='Review the owner and subscription details again.';
        unset($quote);
    }
}
if (isset($_GET['preview']) && $_GET['preview']==='1') {
    try {
        if ($draft['order_id'] || $draft['store_id']) throw new DomainException('This draft is no longer available for preview.');
        $previewOwner = AdminStore::owner($db,$data);
        $previewBusiness = AdminStore::business($db,$data,$id);
        $previewReview = AdminStore::review($data);
    } catch (Throwable $previewError) {
        http_response_code(400);
        exit('Complete the required owner, business, and review details before previewing this store.');
    }
    $previewTags = array_values(array_filter(array_merge($previewReview['products'],$previewReview['staff'],$previewReview['highlight_chips'])));
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Private Store Review Preview | ReviqX AI</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/design-system.css"><style>
    body{margin:0;background:#f3f9ff;color:#071a36;font:16px var(--rx-font-body)}.preview-shell{max-width:720px;margin:34px auto;padding:24px}.preview-banner,.preview-card{background:#fff;border:1px solid #d7e7f6;border-radius:20px;padding:24px;box-shadow:0 12px 36px #0526590d}.preview-banner{margin-bottom:20px;background:#eaf6ff}.preview-card h1{font:700 2rem var(--rx-font-heading);margin:10px 0}.preview-logo{max-width:90px;max-height:90px;object-fit:contain}.preview-tags{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0}.preview-tags span{border-radius:99px;background:#edf6ff;padding:7px 12px}.preview-stars{color:#f5a623;font-size:1.7rem;letter-spacing:.12em}.preview-card textarea{box-sizing:border-box;width:100%;min-height:130px;border:1px solid #c8daec;border-radius:12px;padding:14px;font:inherit}.preview-card button,.preview-banner a{display:inline-block;border:0;border-radius:10px;background:#052659;color:white;padding:12px 16px;font:600 .95rem var(--rx-font-body);text-decoration:none}.muted{color:#4c6582;line-height:1.6}@media(max-width:600px){.preview-shell{margin:0 auto;padding:14px}.preview-card,.preview-banner{padding:18px}}
    </style></head><body><main class="preview-shell"><section class="preview-banner"><strong>Private draft preview</strong><p class="muted">This page is visible only to the signed-in Super Admin. It is not published and review submission is disabled until the store is created.</p><a href="<?= $e($url) ?>">Return to setup</a></section><section class="preview-card">
    <?php if (!empty($previewBusiness['logo'])): ?><img class="preview-logo" src="<?= $e($previewBusiness['logo']) ?>" alt="<?= $e($previewBusiness['name']) ?> logo"><?php endif ?><h1><?= $e($previewBusiness['name']) ?></h1><p class="muted"><?= $e($previewBusiness['category']) ?> · <?= $e($previewBusiness['address']) ?></p><div class="preview-stars" aria-label="Choose a rating">★★★★★</div><h2>How was your experience?</h2><p class="muted">Share what you enjoyed. The AI can help shape your feedback into a draft you can edit.</p>
    <?php if ($previewTags): ?><div class="preview-tags"><?php foreach ($previewTags as $tag): ?><span><?= $e($tag) ?></span><?php endforeach ?></div><?php endif ?>
    <label for="draft-feedback">Your feedback</label><textarea id="draft-feedback" maxlength="1000" placeholder="What did you enjoy about your visit?"></textarea><p class="muted">Review language: <?= $e(AILanguages::getLabel($previewReview['language'])) ?> · Draft length: <?= (int)$previewReview['length'] ?> characters<?= $previewReview['daily_limit'] ? ' · Daily AI draft limit: '.(int)$previewReview['daily_limit'] : '' ?></p><button type="button" disabled>Generate review draft after publishing</button><p><a href="<?= $e($previewBusiness['review_url']) ?>" target="_blank" rel="noopener noreferrer">Open configured Google review destination</a></p>
    </section></main></body></html><?php
    exit;
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create New Store | ReviqX AI</title>
<link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/design-system.css">
<style>
.wizard{max-width:920px;margin:auto;padding:clamp(16px,4vw,40px);font:1rem var(--rx-font-body);color:#021024}
.wizard h1{font:700 clamp(1.5rem,3vw,2rem) var(--rx-font-heading);margin:18px 0}
.wizard section{background:white;border:1px solid #dce9f5;border-radius:20px;padding:clamp(18px,4vw,36px);box-shadow:0 10px 35px #05265908}
.wizard progress{width:100%;accent-color:#052659;margin:14px 0 22px;height:8px}
.wizard label{display:block;font-weight:600;margin:14px 0 6px}
.wizard input:not([type=checkbox]),.wizard select,.wizard textarea{display:block;width:100%;min-width:0;border:1px solid #c8daec;border-radius:10px;padding:12px;font:inherit;font-weight:400;background:white;color:#021024;margin-top:6px}
.wizard button,.wizard .action{display:inline-block;background:#f5faff;border:1px solid #c8daec;border-radius:10px;color:#052659;font:600 .92rem var(--rx-font-body);padding:12px 16px;cursor:pointer;text-decoration:none}
.wizard .primary{background:#052659;color:white;margin-left:auto}
.wizard .actions,.wizard .chips{display:flex;gap:10px;flex-wrap:wrap;margin-top:20px;align-items:center}
.wizard .chips{margin-top:6px}.wizard .chips button{padding:6px 10px;background:#e8f6ff}
.wizard .pair{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(240px,100%),1fr));gap:0 18px}
.wizard p,.wizard small{color:#405c79;line-height:1.6;overflow-wrap:anywhere}
.wizard [role=alert]{color:#a12626;padding:12px 0}
.wizard dl{display:grid;grid-template-columns:1fr 1.6fr;gap:12px;overflow-wrap:anywhere}
.wizard dd{margin:0;font-weight:600}.wizard img{max-width:100%}
.wizard [hidden]{display:none}
</style></head><body>
<div class="layout-container"><?php
include __DIR__.'/sidebar.php'; ?>
<main class="main-content"><div class="wizard">
<a href="index.php?route=admin/stores">← Back to Stores</a>
<?php
if ($error): ?><p role="alert"><?= $e($error) ?></p><?php
endif ?>
<p role="status" id="message"><?= $e($notice) ?></p>
<?php
if ($draft['store_id'] && $payment):
    $storeQuery=$pdo->prepare('SELECT * FROM businesses WHERE id=? AND owner_id=?');
    $storeQuery->execute([(int)$draft['store_id'],(int)$payment['user_id']]);
    $store=$storeQuery->fetch();
    if (!$store) { http_response_code(404); exit('The created store record is unavailable.'); }
    $account=$db->getUserById($payment['user_id']);
    $reviewLink=$store['funnel_link'];
    $qr='https://api.qrserver.com/v1/create-qr-code/?size=900x900&ecc=H&data='.rawurlencode($reviewLink);
?>
<h1>Store Created Successfully</h1>
<section>
<div class="pair"><div><img src="<?= $e($qr) ?>" width="210" alt="Magic QR for <?= $e($store['business_name']) ?>">
<p><a href="<?= $e($reviewLink) ?>" target="_blank" rel="noopener"><?= $e($reviewLink) ?></a></p></div>
<dl>
<?php
foreach (['Business'=>$store['business_name'],'Store ID'=>'#'.$store['id'],'Owner'=>$account['name'],
'Plan'=>$payment['plan'],'Activated'=>$store['created_at'],'Expires'=>$account['plan_expires_at'],
'Payment'=>$payment['gateway']==='complimentary'?'Complimentary':'Paid','Amount paid'=>$money($payment['amount'])] as $label=>$value): ?>
<dt><?= $e($label) ?></dt><dd><?= $e($value) ?></dd><?php
endforeach ?>
</dl></div>
<div class="actions">
<button type="button" id="png">Download QR Code (PNG)</button>
<button type="button" id="pdf">Download QR Code (PDF)</button>
<button type="button" id="copy">Copy Review Link</button>
<button type="button" id="share">Share Review Link</button>
<a class="action" href="<?= $e($reviewLink) ?>" target="_blank" rel="noopener">Preview Customer Review Page</a>
<a class="action" href="index.php?route=admin/business-detail&amp;place_id=<?= rawurlencode($store['place_id']) ?>">View Store Details</a>
<form method="post" action="index.php?route=admin/stores"><?= Csrf::inputField() ?><input type="hidden" name="action" value="preview_owner"><input type="hidden" name="owner_id" value="<?= (int)$payment['user_id'] ?>"><input type="hidden" name="store_id" value="<?= (int)$store['id'] ?>"><button class="primary" type="submit">View Store</button></form>
<form method="post"><?= Csrf::inputField() ?><button name="action" value="instructions">Send Account Setup Instructions</button></form>
<a class="action primary" href="<?= $e($path) ?>">Create Another Store</a>
</div></section>
<script src="modules/qr-print/qr_print.js?v=4"></script>
<script>
const link=<?= json_encode($reviewLink,JSON_HEX_TAG) ?>,qr=<?= json_encode($qr,JSON_HEX_TAG) ?>;
const message=document.getElementById('message');
document.getElementById('png').onclick=()=>downloadQrOnly(qr,'Store-<?= (int)$store['id'] ?>');
document.getElementById('copy').onclick=async()=>{try{await navigator.clipboard.writeText(link);message.textContent='Link copied.'}catch{message.textContent='Select the review link to copy it.'}};
document.getElementById('share').onclick=()=>navigator.share?navigator.share({url:link}).catch(()=>{}):location.assign('mailto:?body='+encodeURIComponent(link));
document.getElementById('pdf').onclick=async()=>{
    try {
        await window.ensureQrExportLibraries();
        const response=await fetch(qr);
        if(!response.ok)throw Error();
        const image=await response.blob();
        const reader=new FileReader();
        reader.onload=()=>{
            const pdf=new window.jspdf.jsPDF({format:'a6',unit:'mm'});
            pdf.addImage(reader.result,'PNG',10,31,85,85);
            pdf.save('Store-<?= (int)$store['id'] ?>.pdf');
        };
        reader.readAsDataURL(image);
    } catch {message.textContent='QR download failed. Try again.'}
};
</script>
<?php
elseif ($payment): ?>
<h1><?= $payment['status']==='failed'?'Payment failed':'Pending activation' ?></h1>
<section><p><?= $v('name') ?> · <?= $e($payment['plan']) ?> · <?= $money($payment['amount']) ?></p>
<form method="post" class="actions"><?= Csrf::inputField() ?>
<?php
if ($payment['status']==='failed'): ?><button name="action" value="retry">Review and retry</button>
<?php
elseif ($payment['payment_url']): ?>
<a class="action" target="_blank" rel="noopener" href="<?= $e($payment['payment_url']) ?>">Open payment request</a>
<button type="button" onclick="navigator.clipboard.writeText(this.previousElementSibling.href).then(()=>this.textContent='Copied')">Copy payment link</button>
<a class="action" href="index.php?route=cashfree/callback&amp;order_id=<?= rawurlencode($payment['order_id']) ?>" target="_blank" rel="noopener">Verify payment</a>
<a class="action" href="<?= $e($url) ?>">Refresh status</a>
<?php
else: ?><button name="action" value="checkout">Resume Cashfree request</button><?php
endif ?>
</form></section>
<?php
else: ?>
<h1>Create New Store</h1>
<strong>Step <?= $step ?> of 8 · <?= ['','Store owner','Business information','Review configuration','Subscription','Payment','QR configuration','Preview & verification','Create & publish'][$step] ?></strong>
<progress value="<?= $step ?>" max="8" aria-label="Store setup progress"></progress>
<section><form method="post" enctype="multipart/form-data" id="wizard">
<?= Csrf::inputField() ?><input type="hidden" name="revision" value="<?= (int)$draft['revision'] ?>">
<?php
if ($step===1): ?>
<label>Owner<select name="owner_mode" id="owner_mode"><option value="new">Create New Owner</option><option value="existing" <?= $selected('owner_mode','existing') ?>>Select Existing Owner</option></select></label>
<div id="owner_search"><label>Search by name, email or phone<input type="search" id="owners" autocomplete="off"></label><div id="owner_results" class="chips"></div></div>
<label>Full name<input name="owner_name" required maxlength="150" value="<?= $v('owner_name') ?>"></label>
<div class="pair"><label>Email address<input type="email" required name="email" value="<?= $v('email') ?>"></label>
<label>Mobile number<input type="tel" name="phone" value="<?= $v('phone') ?>" placeholder="+91"></label></div>
<?php
if ($draft['verified_email'] && $draft['verified_email']===($data['email'] ?? '')): ?><p>Email verified. Changing the address requires verification again.</p><?php
endif ?>
<div class="actions"><button name="action" value="send_code" formnovalidate>Send verification code</button>
<label>Code<input name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code"></label>
<button name="action" value="verify" formnovalidate>Verify email</button></div>
<?php
elseif ($step===2): ?>
<label>Setup method<select name="mode" id="mode"><option value="manual">Manual setup</option><option value="google" <?= $selected('mode','google') ?>>Google Maps</option></select></label>
<div id="google_search"><label>Business name or location<input id="places" type="search"></label><div class="chips" id="place_results"></div>
<button name="action" value="load_place" formnovalidate>Load business details</button></div>
<input type="hidden" name="place_id" value="<?= $v('place_id') ?>">
<label>Business name<input name="name" required value="<?= $v('name') ?>"></label>
<label>Business address<input name="address" required value="<?= $v('address') ?>"></label>
<label>Google review link<input name="review_url" type="url" required value="<?= $v('review_url') ?>"></label>
<label>Business category<select name="category" required><option value="">Select category</option>
<?php
foreach (OnboardingFlow::categories() as $cat): ?><option <?= $selected('category',$cat) ?>><?= $e($cat) ?></option><?php
endforeach ?></select></label>
<label>Business logo<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>
<?php
if (!empty($data['logo'])): ?><img width="60" src="<?= $v('logo') ?>" alt="Saved logo"><?php
endif ?>
<?php
elseif ($step===3): ?>
<p>Customers choose the details that reflect their visit.</p>
<?php
foreach (['products'=>'Top products or services','staff'=>'Staff names','highlights'=>'Feedback tags'] as $key=>$label): ?>
<label><?= $label ?> <small id="<?= $key ?>_count"></small><input class="tag-input" name="<?= $key ?>" value="<?= $v($key) ?>" placeholder="Separate with commas"></label>
<div class="chips" id="<?= $key ?>_tags"></div>
<?php
endforeach ?>
<div class="pair"><label>Review language<select name="language">
<?php
foreach (AILanguages::getAll() as $lang=>$info): ?><option value="<?= $e($lang) ?>" <?= $selected('language',$lang,'English') ?>><?= $e(AILanguages::getLabel($lang)) ?></option><?php
endforeach ?></select></label>
<label>Review length (characters)<input type="number" min="100" max="1000" required name="length" value="<?= $v('length',200) ?>"></label></div>
<label>Daily AI review draft limit <input type="number" min="0" max="10000" name="daily_limit" value="<?= $v('daily_limit',0) ?>"><small>Use 0 for unlimited. The limit is enforced for this store.</small></label>
<label><input type="checkbox" name="use_emojis" value="1" <?= !array_key_exists('use_emojis',$data) || !empty($data['use_emojis'])?'checked':'' ?>> Allow the AI to use relevant emojis in review drafts</label>
<?php
elseif ($step===4): ?>
<h2>Choose subscription</h2><p>Plan prices are read from the current admin pricing settings.</p>
<div class="pair"><label>Plan<select name="plan" required>
<?php
foreach ($plans as $key=>$plan): ?><option value="<?= $key ?>" <?= $selected('plan',$key) ?> <?= $plan['price']===null?'disabled':'' ?>><?= $e($plan['display_name']) ?> · <?= $money($plan['price']) ?></option><?php
endforeach ?></select></label>
<label>Activation date<input name="start" type="date" readonly value="<?= $e($v('start',date('Y-m-d'))) ?>"></label></div>
<div class="pair"><label>Coupon code<input name="coupon" value="<?= $v('coupon') ?>"></label>
<label>Manual discount (₹)<input type="number" min="0" step=".01" name="discount" value="<?= $v('discount') ?>"></label></div>
<label>Discount or complimentary reason<input name="reason" value="<?= $v('reason') ?>"></label>
<p>Expiry is calculated from the selected plan and begins only after successful payment verification. Subscription status stays pending until verification; complimentary or verified manual payments activate immediately.</p>
<?php
elseif ($step===5): ?>
<h2>Payment details</h2>
<label>Payment method<select name="method" id="method" required>
<?php
foreach (['cashfree'=>'Online payment · Cashfree','cash'=>'Cash','transfer'=>'UPI / Bank transfer','complimentary'=>'Complimentary subscription'] as $key=>$label): ?><option value="<?= $key ?>" <?= $selected('method',$key) ?>><?= $label ?></option><?php
endforeach ?></select></label>
<div id="offline"><div class="pair"><label>Amount received (₹)<input name="received_amount" type="number" min="0" step=".01" value="<?= $v('received_amount') ?>"></label>
<label>Payment date<input type="date" name="paid_date" max="<?= date('Y-m-d') ?>" value="<?= $v('paid_date',date('Y-m-d')) ?>"></label></div>
<label>Receipt number or UTR<input name="reference" maxlength="100" value="<?= $v('reference') ?>"></label>
<label>Internal notes<textarea name="notes"><?= $v('notes') ?></textarea></label>
<label><input type="checkbox" name="received" value="1" <?= !empty($data['received'])?'checked':'' ?>> Payment received and verified by the Super Admin</label></div>
<button name="action" value="quote" formnovalidate>Recalculate amount</button>
<script type="application/json" id="plans"><?= json_encode($plans,JSON_HEX_TAG) ?></script>
<?php
if (isset($quote)): ?><p>Payable <?= $money($quote['total']) ?> · Expires <?= $e($quote['expiry']) ?></p><?php
endif ?>
<?php
elseif ($step===6): ?>
<h2>QR code configuration</h2><label>QR name<input name="qr_name" maxlength="120" required value="<?= $v('qr_name',$data['name'] ?? '') ?>"></label>
<p>Store ID: assigned securely when the store is published.</p><p>Public review page URL after publish: <code><?= $e($previewLink) ?></code></p>
<div class="pair"><div><img src="<?= $e($qrPreview) ?>" width="180" height="180" alt="Draft QR code for <?= $e($data['name']) ?>"><p>The final QR is regenerated and stored when this store is published.</p></div><div><p>The public page becomes active after payment verification and publishing.</p><a class="action" href="<?= $e($draftPreviewUrl) ?>" target="_blank" rel="noopener noreferrer">Preview customer page</a></div></div>
<?php
elseif ($step===7 && isset($quote)): ?>
<h2>Preview &amp; verification</h2><p>Check the owner, business details, review setup, subscription price and QR destination before publishing.</p>
<dl>
<?php
foreach (['Owner'=>$owner['name'].' · '.$owner['email'].' · '.$owner['phone'],'Business'=>$data['name'].' · '.$data['address'],'Category'=>$data['category'],'Google link'=>$data['review_url'],'Review tags'=>$data['products'],'Staff'=>$data['staff'],'Feedback tags'=>$data['highlights'],'Language'=>$data['language'].' · '.$data['length'].' characters','Plan'=>$quote['label'].' · '.$quote['months'].' month(s)','Activation date'=>$quote['start'],'Expiry date'=>$quote['expiry'],'Original price'=>$money($quote['list']),'Discount'=>$money($quote['discount']),'Payable'=>$money($quote['total']),'Payment method'=>$quote['method'],'QR name'=>$data['qr_name'] ?? $data['name'],'Review page'=>$previewLink] as $key=>$value): ?><dt><?= $e($key) ?></dt><dd><?= $e($value) ?></dd><?php
endforeach ?></dl>
<a class="action" href="<?= $e($draftPreviewUrl) ?>" target="_blank" rel="noopener noreferrer">Test private review page</a>
<p>The preview is private and read-only. The final public URL will be checked after publishing.</p>
<?php
elseif ($step===8 && isset($quote)): ?>
<h2>Create &amp; publish</h2><p>Publishing links the owner, business, verified payment, subscription and QR destination in one transaction.</p>
<p><?= $e($data['name']) ?> · <?= $e($quote['label']) ?> · <?= $money($quote['total']) ?></p>
<?php if ($quote['method']==='cashfree'): ?><p>Activation will occur only after Cashfree verifies the payment.</p><?php endif ?>
<label><input type="checkbox" name="publish_confirm" value="1" required> I verified the details and authorize publishing this store.</label>
<?php
endif ?>
<div class="actions">
<?php
if ($step>1): ?><button name="action" value="back" formnovalidate>Back</button><?php
endif ?>
<button name="action" value="save" formnovalidate>Save as Draft</button>
<?php
if ($step<8): ?><button class="primary" name="action" value="continue">Continue</button>
<?php
elseif (isset($quote)): ?><button class="primary" name="action" value="activate"><?= $quote['method']==='cashfree'?'Create payment request':'Create & Publish Store' ?></button><?php
endif ?>
</div></form></section>
<?php
endif ?>
</div></main></div>
<script src="assets/js/admin-store.js"></script>
</body></html>
