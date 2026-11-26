<?php
require_once __DIR__.'/config/config.php';require_once __DIR__.'/config/database.php';require_once __DIR__.'/includes/enquiry_service.php';
header('Cache-Control: no-store');$q=$_GET['q']??'';$error=null;$intent=null;$rows=[];$reservations=[];
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);header('Allow: GET');exit('Use a public enquiry GET request.');}
if(!is_string($q)||mb_strlen($q)>300){http_response_code(400);$q='';$error='Enter an enquiry of at most 300 characters.';}
elseif($q!=='')try{$intent=pl_enquiry_intent(trim($q));if(!$intent['private']){$pdo=get_db_connection();$rows=pl_enquiry_rows($pdo,$intent);$reservations=pl_reserved($pdo,array_column($rows,'id'));}}catch(DomainException $e){$error=$e->getMessage();}catch(Throwable $e){http_response_code(503);$error=propertylink_failure('public_enquiry',$e);}
$page_title='Property Enquiry Assistant';require __DIR__.'/includes/header.php';
$esc=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<main class="container py-5"><h1 class="h3">Property Enquiry Assistant</h1>
<p>Rule-based help using current public listings. No AI-generated answers, customer profiles or financial records. Availability must be confirmed with the agent; this tool cannot reserve a property.</p>
<form method="get" class="mb-4"><label for="enquiry" class="form-label">Ask about a location, rental, Factory specifications or deposits</label><div class="input-group"><input class="form-control" id="enquiry" name="q" maxlength="300" value="<?= $esc($q) ?>" placeholder="For example: factory for rent in Senai under RM 5000"><button class="btn btn-primary">Ask</button></div></form>
<?php if($error): ?><div class="alert alert-danger"><?= $esc($error) ?></div><?php endif; ?>
<?php if($intent && $intent['private']): ?><div class="alert alert-info">I can only help with public property information. Private customer, account and financial records are not available here.</div>
<?php elseif($intent): ?>
<p class="small text-secondary">Public records checked at <?= $esc((new DateTimeImmutable('now',new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d H:i T')) ?>. At most six matching listings are shown.</p>
<?php if($intent['calculator']): ?><p>Package A: two months security, half a month utilities and one month advance rent. Package B: one month each. Professional Fee is added once; Booking Fee is credited once. Existing listing estimates use the administrator-saved fees, inclusive of the stated SST. Actual contract and payment details require agent confirmation.</p><?php endif; ?>
<?php if(!$rows): ?><div class="alert alert-info">No currently public matching listing was found. Try a location or property type, or ask the agent. I will not invent availability or prices.</div><?php endif; ?>
<div class="row g-4"><?php foreach($rows as $row): ?><section class="col-md-6"><div class="border rounded p-3 h-100"><h2 class="h5"><?= $esc($row['title']) ?></h2><p><?= $esc($row['location'].' · '.$row['transaction_type'].' · '.$row['property_type']) ?></p><p class="fw-bold"><?= $esc(pl_rm(pl_cents($row['price']))) ?></p>
<?php if(isset($reservations[$row['id']])): ?><p class="text-warning fw-bold">Booked by Another Customer</p><?php endif; ?>
<?php if($row['property_type']==='Factory'): ?><dl><dt>Floor loading</dt><dd><?= $esc($row['floor_loading_kn_m2']??'Not specified') ?> kN/m²</dd><dt>Power supply</dt><dd><?= $esc($row['power_supply_amp']??'Not specified') ?> Amp</dd><dt>Ceiling height</dt><dd><?= $esc($row['ceiling_height_m']??'Not specified') ?> m</dd></dl><?php endif; ?>
<?php if($intent['calculator']&&$row['transaction_type']==='For Rent'): try{$a=pl_listing_quote($row,'A');$b=pl_listing_quote($row,'B');?><p>Saved listing estimate: A total <?= $esc(pl_rm($a['total'])) ?>; balance after saved Booking Fee <?= $esc(pl_rm($a['balance'])) ?>. B total <?= $esc(pl_rm($b['total'])) ?>; balance <?= $esc(pl_rm($b['balance'])) ?>.</p><?php }catch(DomainException $e){?><p><?= $esc($e->getMessage()) ?></p><?php } endif; ?>
<a class="btn btn-outline-primary" href="/property-details.php?id=<?= (int)$row['id'] ?>">View verified listing details</a></div></section><?php endforeach; ?></div>
<?php endif; ?>
<p class="text-danger fw-bold mt-4">All amounts shown are estimates only. Confirm final availability, fees and payment details directly with the property agent before making any payment.</p>
<a class="btn btn-success" href="<?= $esc(get_whatsapp_link('Hello, I would like help with a PropertyLink property enquiry.')) ?>" target="_blank" rel="noopener noreferrer">Continue with the agent on WhatsApp</a>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
