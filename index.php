<?php
// WILD CAMP — tek sayfa B2C kamp & outdoor mağazası (saf PHP, WordPress yok)
session_start();
date_default_timezone_set('Europe/Istanbul');
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

/* ---------- AYARLAR ---------- */
const SITE = 'Wild Camp';
const FREE_STD = 1000;      // normal kargo ücretsiz sınırı (TL)
const FREE_HEAVY = 3000;    // ağır kargo ücretsiz sınırı (TL)
const FEE_STD = 59.90;
const FEE_HEAVY = 149.90;
const HEAVY_KG = 3;         // bu ağırlık ve üzeri "Ağır Kargo" sınıfı
const COD_FEE = 24.90;      // kapıda ödeme hizmet bedeli
const MAIL_TO = 'sacikara0128@gmail.com'; // site e-postası: iletişim mesajları buraya gelir
const IBAN = 'TR00 0000 0000 0000 0000 0000 00 (Wild Camp Outdoor)';
$camp = ['name' => 'Kış Kampı Sezonu', 'rate' => 0.15, 'start' => '2026-12-01', 'end' => '2027-01-31'];
$campOn = date('Y-m-d') >= $camp['start'] && date('Y-m-d') <= $camp['end'];

$CATS = ['set' => 'Kamp Setleri', 'bar' => 'Barınma & Uyku', 'tas' => 'Taşıma & Konfor'];
$P = [
 'set-2kisilik' => ['n' => '2 Kişilik Komple Kamp Seti', 'c' => 'set', 'p' => 7490, 'kg' => 10.4, 'stock' => 12, 'img' => 'set', 'r' => 4.9, 'rc' => 38, 'badge' => 'Set Paketi',
   'd' => 'Hafta sonu kampı için hazır paket: her şey birbiriyle uyumlu, tek tek aramaya gerek yok. Başlangıç ve çiftler için ideal.',
   'sp' => ['Pakette: 1 adet 2 kişilik çadır, 2 adet mumya tipi uyku tulumu (-5°C), 2 adet şişme kamp matı', 'Toplam ağırlık: 10,4 kg', 'Kimler için: yeni başlayanlar, çiftler, arkadaş grupları', 'Ayrı alıma göre yaklaşık %15 avantaj'],
   'ol' => '', 'o' => []],
 'cadir-2k' => ['n' => 'Alpin 2 Kişilik Kamp Çadırı', 'c' => 'bar', 'p' => 4290, 'kg' => 4.8, 'stock' => 20, 'img' => 'cadir', 'r' => 4.7, 'rc' => 64,
   'd' => 'Çift cidarlı, 3 mevsim kullanıma uygun, 5 dakikada kurulan çadır.',
   'sp' => ['Ölçü: 210x140x110 cm', 'Beyaz/gri çift cidarlı yapı, sineklikli giriş', 'Kumaş: 190T polyester, 3000 mm su geçirmezlik', 'Fiberglas çubuklu, ağırlık 4,8 kg'],
   'ol' => '', 'o' => []],
 'uyku-tulumu' => ['n' => 'Mumya Tipi Uyku Tulumu -5°C', 'c' => 'bar', 'p' => 1390, 'kg' => 1.6, 'stock' => 35, 'img' => 'uyku-tulumu', 'r' => 4.6, 'rc' => 52,
   'd' => 'Soğuk gecelerde sıcak tutan, sıkıştırılabilir ve hafif tulum.',
   'sp' => ['Konfor sıcaklığı: 0°C / limit: -5°C', 'Boy: 220 cm, ağırlık 1,6 kg', 'Dolgu: içi boş fiber, su itici dış yüzey'],
   'ol' => 'Fermuar yönü', 'o' => ['Sol', 'Sağ']],
 'mat' => ['n' => 'Şişme Kamp Matı', 'c' => 'bar', 'p' => 890, 'kg' => 1.2, 'stock' => 40, 'img' => 'mat', 'r' => 4.5, 'rc' => 41,
   'd' => 'Zeminin soğuğunu ve sertliğini keser, pompalı hızlı şişirme sunar.',
   'sp' => ['Kalınlık: 8 cm', 'Ağırlık 1,2 kg (tek) / 2,1 kg (çift)', 'Dayanıklı TPU kaplama, kendi çantasıyla'],
   'ol' => 'Boyut', 'o' => ['Tek Kişilik', 'Çift Kişilik (+450 TL)']],
 'sandalye' => ['n' => 'Katlanır Kamp Sandalyesi', 'c' => 'tas', 'p' => 650, 'kg' => 3.1, 'stock' => 28, 'img' => 'sandalye', 'r' => 4.4, 'rc' => 29,
   'd' => 'Bardak gözlü, çelik iskeletli, 120 kg taşıma kapasiteli konforlu sandalye.',
   'sp' => ['Ölçü: 52x50x88 cm (katlı 15x15x85)', 'Çelik iskelet + 600D oxford kumaş', 'Ağırlık: 3,1 kg'],
   'ol' => '', 'o' => []],
 'canta-50' => ['n' => '50L Trekking Sırt Çantası', 'c' => 'tas', 'p' => 2190, 'kg' => 1.9, 'stock' => 18, 'img' => 'canta', 'r' => 4.8, 'rc' => 47,
   'd' => 'Ayarlanabilir sırt sistemi, yağmurluk kılıfı ve havalandırmalı arka panelle uzun yürüyüşlere uygun.',
   'sp' => ['Hacim: 50 litre', 'Ağırlık: 1,9 kg', 'Yağmurluk dahil, laptop/mataralık gözleri'],
   'ol' => 'Beden', 'o' => ['S (40-45 cm sırt)', 'M (46-51 cm sırt)', 'L (52+ cm sırt)']],
];
function pr($p) { global $camp, $campOn; return $campOn ? round($p['p'] * (1 - $camp['rate']), 2) : $p['p']; }
function optAdd($o) { return preg_match('/\(\+(\d+) TL\)/', $o, $m) ? (int)$m[1] : 0; }
function tl($n) { return number_format($n, 2, ',', '.') . ' TL'; }
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function heavy($p) { return $p['kg'] >= HEAVY_KG; }

/* ---------- SEPET HESABI ---------- */
function cartInfo() {
    global $P;
    $lines = []; $sub = 0; $hv = false;
    foreach ($_SESSION['cart'] as $k => $q) {
        [$id, $opt] = explode('|', $k) + [1 => ''];
        if (!isset($P[$id])) continue;
        $u = pr($P[$id]) + optAdd($opt) * (pr($P[$id]) / $P[$id]['p']);
        $lines[] = ['k' => $k, 'id' => $id, 'opt' => $opt, 'q' => $q, 'u' => $u];
        $sub += $u * $q; if (heavy($P[$id])) $hv = true;
    }
    if (!$lines) { $ship = 0; $cls = 'Standart'; }
    elseif ($hv) { $cls = 'Ağır Kargo'; $ship = $sub >= FREE_HEAVY ? 0 : FEE_HEAVY; }
    else { $cls = 'Standart'; $ship = $sub >= FREE_STD ? 0 : FEE_STD; }
    return compact('lines', 'sub', 'ship', 'cls', 'hv');
}

/* ---------- İSTEKLER ---------- */
$flash = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(400); exit('Geçersiz istek.'); }
    $a = $_POST['a'] ?? '';
    if ($a === 'add' && isset($P[$_POST['id'] ?? ''])) {
        $id = $_POST['id']; $opt = $_POST['opt'] ?? '';
        if (!$P[$id]['o']) $opt = ''; elseif (!in_array($opt, $P[$id]['o'], true)) $opt = $P[$id]['o'][0];
        $k = $id . '|' . $opt; $q = max(1, min(10, (int)($_POST['q'] ?? 1)));
        $_SESSION['cart'][$k] = min($P[$id]['stock'], ($_SESSION['cart'][$k] ?? 0) + $q);
        $_SESSION['flash'] = $P[$id]['n'] . ' sepete eklendi.';
        header('Location: index.php#sepet'); exit;
    }
    if ($a === 'upd') {
        foreach ($_POST['q'] ?? [] as $k => $q) {
            $id = explode('|', $k)[0];
            if (!isset($_SESSION['cart'][$k], $P[$id])) continue;
            $q = (int)$q;
            if ($q <= 0) unset($_SESSION['cart'][$k]); else $_SESSION['cart'][$k] = min($q, $P[$id]['stock']);
        }
        header('Location: index.php#sepet'); exit;
    }
    if ($a === 'order') {
        $c = cartInfo();
        $f = array_map('trim', array_map('strval', array_intersect_key($_POST, array_flip(['ad', 'tel', 'eposta', 'il', 'adres', 'odeme', 'kvkk']))));
        if (!$c['lines']) $err = 'Sepetiniz boş.';
        elseif (strlen($f['ad'] ?? '') < 3 || strlen($f['tel'] ?? '') < 10 || !filter_var($f['eposta'] ?? '', FILTER_VALIDATE_EMAIL) || strlen($f['il'] ?? '') < 2 || strlen($f['adres'] ?? '') < 10) $err = 'Lütfen tüm teslimat bilgilerini eksiksiz girin.';
        elseif (!in_array($f['odeme'] ?? '', ['havale', 'kapida'], true)) $err = 'Bir ödeme yöntemi seçin.';
        elseif (empty($f['kvkk'])) $err = 'Mesafeli Satış Sözleşmesi ve KVKK metnini onaylamalısınız.';
        else {
            $fee = $f['odeme'] === 'kapida' ? COD_FEE : 0;
            $total = $c['sub'] + $c['ship'] + $fee;
            $no = 'WC-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            @file_put_contents(__DIR__ . '/data/orders.jsonl', json_encode(['no' => $no, 'tarih' => date('c'), 'musteri' => $f, 'sepet' => $c['lines'], 'kargo' => $c['ship'], 'sinif' => $c['cls'], 'toplam' => $total], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
            $_SESSION['cart'] = [];
            $_SESSION['flash'] = "Siparişiniz alındı! Sipariş no: $no — Toplam: " . tl($total) . '. ' . ($f['odeme'] === 'havale' ? 'Havale/EFT için IBAN: ' . IBAN . ' (açıklamaya sipariş no yazın).' : 'Ödemeyi kapıda yapacaksınız.');
            header('Location: index.php#sepet'); exit;
        }
    }
    if ($a === 'contact') {
        $ad = trim($_POST['ad'] ?? ''); $em = trim($_POST['eposta'] ?? ''); $ms = trim($_POST['mesaj'] ?? '');
        if ($ad && filter_var($em, FILTER_VALIDATE_EMAIL) && strlen($ms) > 5) {
            @file_put_contents(__DIR__ . '/data/mesajlar.jsonl', json_encode(['t' => date('c'), 'ad' => $ad, 'e' => $em, 'm' => $ms], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
            $host = preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['SERVER_NAME'] ?? 'localhost');
            $adH = trim(preg_replace('/[\r\n]+/', ' ', $ad));
            $hdr = "From: Wild Camp <noreply@$host>\r\nReply-To: $em\r\nContent-Type: text/plain; charset=UTF-8\r\nMIME-Version: 1.0";
            $body = "Wild Camp iletişim formundan yeni mesaj\n\nAd: $adH\nE-posta: $em\nTarih: " . date('d.m.Y H:i') . "\n\nMesaj:\n$ms\n";
            $sent = @mail(MAIL_TO, '=?UTF-8?B?' . base64_encode('Wild Camp - Yeni iletişim mesajı: ' . $adH) . '?=', $body, $hdr);
            $_SESSION['flash'] = $sent ? 'Mesajınız iletildi, en kısa sürede dönüş yapacağız.' : 'Mesajınız kaydedildi, en kısa sürede dönüş yapacağız.';
        } else $_SESSION['flash'] = 'Lütfen iletişim formunu doğru doldurun.';
        header('Location: index.php#iletisim'); exit;
    }
}
if (!empty($_SESSION['flash'])) { $flash = $_SESSION['flash']; unset($_SESSION['flash']); }
$C = cartInfo();
$cnt = array_sum(array_column($C['lines'], 'q'));
$logo = @file_get_contents(__DIR__ . '/assets/logo.svg') ?: '';
function photo($p, $id) {
    $f = 'assets/img/' . $p['img'] . '.jpg';
    if (is_file(__DIR__ . '/' . $f)) return '<img src="' . h($f) . '" alt="' . h($p['n']) . '" loading="lazy" width="800" height="800">';
    return '<div class="ph" role="img" aria-label="' . h($p['n']) . '"><svg viewBox="0 0 64 64"><polygon points="32,7 41,22 23,22"/><polygon points="32,15 45,34 19,34"/><polygon points="32,25 52,52 12,52"/></svg><span>' . h($p['n']) . '</span></div>';
}
$total0 = $C['sub'] + $C['ship'];
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Wild Camp | Kamp Seti, Çadır ve Outdoor Ekipmanları</title>
<meta name="description" content="Wild Camp: kamp seti, 2 kişilik çadır, uyku tulumu, mat ve outdoor ekipmanları. Ağır ürünlere özel kargo sınıfı, kış kampı sezon indirimi, güvenli ödeme.">
<link rel="canonical" href="https://www.wildcamp.example/">
<meta property="og:title" content="Wild Camp | Kamp Seti ve Outdoor Ekipmanları">
<meta property="og:description" content="Hazır kamp setleri ve dayanıklı outdoor ekipmanları tek yerde.">
<meta property="og:type" content="website">
<link rel="icon" href="assets/logo.svg" type="image/svg+xml">
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => array_merge([['@type' => 'Store', 'name' => SITE, 'description' => 'Kamp ve outdoor ekipmanları mağazası', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Pendik', 'addressRegion' => 'İstanbul', 'addressCountry' => 'TR']]], array_map(fn($id, $p) => ['@type' => 'Product', 'name' => $p['n'], 'description' => $p['d'], 'offers' => ['@type' => 'Offer', 'priceCurrency' => 'TRY', 'price' => pr($p), 'availability' => $p['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'], 'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => $p['r'], 'reviewCount' => $p['rc']]], array_keys($P), $P))], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<style>
:root{--bg:#0a1810;--bg2:#0f2419;--card:#13301f;--line:#1f4630;--g:#6fcf97;--g2:#2a8c58;--fire:#f2b84b;--tx:#e6f2e9;--mu:#9bb8a5}
*{box-sizing:border-box}html{scroll-behavior:smooth;scroll-padding-top:70px}
body{margin:0;background:var(--bg);color:var(--tx);font:16px/1.6 system-ui,Segoe UI,Roboto,sans-serif}
h1,h2,h3{font-family:Georgia,'Times New Roman',serif;line-height:1.2;margin:0 0 .5em}
a{color:var(--g)}.wrap{max-width:1140px;margin:auto;padding:0 20px}section{padding:72px 0}
header.top{position:sticky;top:0;z-index:20;background:rgba(10,24,16,.92);backdrop-filter:blur(8px);border-bottom:1px solid var(--line)}
.nav{display:flex;align-items:center;gap:20px;height:64px}.brand{display:flex;align-items:center;gap:10px;text-decoration:none;color:var(--tx);font:700 1.3rem Georgia,serif;letter-spacing:.5px}
.brand svg{width:40px;height:40px}.brand b{color:var(--g)}.nav nav{margin-left:auto;display:flex;gap:18px;align-items:center}
.nav a.l{color:var(--mu);text-decoration:none;font-size:.95rem}.nav a.l:hover{color:var(--g)}
.cartb{background:var(--fire);color:#2a1c00;padding:7px 14px;border-radius:999px;font-weight:700;text-decoration:none}
#bt{display:none;background:none;border:1px solid var(--line);color:var(--tx);border-radius:8px;padding:6px 10px;margin-left:auto;font-size:1.2rem}
.camp{background:linear-gradient(90deg,#8a5a14,var(--fire));color:#2a1c00;text-align:center;padding:8px 12px;font-weight:600;font-size:.92rem}
.hero{padding:110px 0 130px;background:linear-gradient(90deg,rgba(6,22,13,.92) 0,rgba(8,30,18,.72) 55%,rgba(10,24,16,.35) 100%),linear-gradient(0deg,var(--bg) 0,transparent 30%),url(assets/img/hero.jpg) center/cover no-repeat;position:relative;overflow:hidden}
.hero .wrap{max-width:1140px}.hero .wrap>div{max-width:640px}
.hero h1{font-size:clamp(2.2rem,5vw,3.6rem)}.hero h1 em{color:var(--g);font-style:normal}.hero p{color:var(--mu);font-size:1.1rem;max-width:520px}
.btn{display:inline-block;background:var(--g);color:#06210f;border:0;padding:12px 24px;border-radius:10px;font-weight:700;cursor:pointer;text-decoration:none;font-size:1rem}
.btn:hover{background:#8fe3b0}.btn.o{background:none;border:1px solid var(--g);color:var(--g)}
.trust{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-top:-50px;position:relative}
.trust div{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px;font-size:.9rem;color:var(--mu)}.trust b{display:block;color:var(--tx)}
.tabs{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0 26px}.tabs button{background:var(--bg2);border:1px solid var(--line);color:var(--tx);padding:8px 16px;border-radius:999px;cursor:pointer}
.tabs button.on{background:var(--g);color:#06210f;font-weight:700}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;overflow:hidden;display:flex;flex-direction:column;position:relative}
.card .im{aspect-ratio:1/1;background:var(--bg2);overflow:hidden}.card img{width:100%;height:100%;object-fit:cover;display:block}
.ph{height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:var(--mu);font-size:.85rem;text-align:center;padding:10px}.ph svg{width:70px;fill:var(--g2)}
.card .bd{padding:16px;display:flex;flex-direction:column;gap:8px;flex:1}.card h3{font-size:1.15rem;margin:0}
.tag{position:absolute;top:10px;left:10px;background:var(--fire);color:#2a1c00;font-size:.75rem;font-weight:700;padding:3px 10px;border-radius:999px}
.tag.h{left:auto;right:10px;background:#0009;color:var(--tx);border:1px solid var(--line)}
.card ul{margin:0;padding-left:18px;color:var(--mu);font-size:.88rem}.st{color:var(--fire);font-size:.9rem}
.price{font-size:1.4rem;font-weight:700}.price s{color:var(--mu);font-size:.95rem;font-weight:400;margin-right:6px}
.stk{font-size:.82rem;color:var(--g)}.stk.lo{color:var(--fire)}
.card form{margin-top:auto;display:grid;grid-template-columns:1fr 64px;gap:8px}.card form .btn{grid-column:1/3}
select,input,textarea{background:var(--bg);border:1px solid var(--line);color:var(--tx);border-radius:8px;padding:10px;font:inherit;width:100%}
.two{display:grid;grid-template-columns:1fr 1fr;gap:34px}.bg2{background:var(--bg2)}
table{width:100%;border-collapse:collapse}th,td{padding:10px;border-bottom:1px solid var(--line);text-align:left}td input{width:70px}
.box{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:20px}
.msg{padding:14px 18px;border-radius:10px;margin-bottom:18px;background:#14402a;border:1px solid var(--g)}.msg.e{background:#4a1c1c;border-color:#e06c6c}
.ship{display:grid;grid-template-columns:1fr 1fr;gap:16px}.ship .box h3{font-size:1.1rem}
details{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:12px 16px;margin-bottom:10px}summary{cursor:pointer;font-weight:600}
label{display:block;margin:10px 0 4px;font-size:.9rem;color:var(--mu)}.pay label{display:flex;gap:8px;align-items:center;color:var(--tx)}.pay input,.chk input{width:auto}
iframe{width:100%;height:260px;border:1px solid var(--line);border-radius:12px;filter:invert(.92) hue-rotate(150deg) saturate(.6)}
footer{background:#06100a;border-top:1px solid var(--line);padding:40px 0;color:var(--mu);font-size:.9rem}footer a{color:var(--mu);cursor:pointer;margin-right:14px;text-decoration:underline}
dialog{background:var(--card);color:var(--tx);border:1px solid var(--g);border-radius:14px;max-width:680px;width:92%;max-height:80vh}dialog::backdrop{background:#000a}
#ck{position:fixed;bottom:14px;left:14px;right:14px;max-width:560px;background:var(--card);border:1px solid var(--g);border-radius:12px;padding:14px;z-index:30;display:none;font-size:.9rem}
@media(max-width:860px){.two,.ship{grid-template-columns:1fr}.grid{grid-template-columns:1fr 1fr}.trust{grid-template-columns:1fr 1fr}#bt{display:block}.nav nav{display:none;position:absolute;top:64px;left:0;right:0;background:var(--bg2);flex-direction:column;padding:16px;margin:0;align-items:flex-start}.nav nav.open{display:flex}}
@media(max-width:560px){.grid{grid-template-columns:1fr}.trust{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php if ($campOn): ?><div class="camp">❄ <?= h($camp['name']) ?>: tüm ürünlerde %<?= $camp['rate'] * 100 ?> indirim · <?= date('d.m.Y', strtotime($camp['start'])) ?> – <?= date('d.m.Y', strtotime($camp['end'])) ?> · <span id="cd"></span></div><?php endif; ?>
<header class="top"><div class="wrap nav">
 <a class="brand" href="#top"><?= $logo ?><span>Wild <b>Camp</b></span></a>
 <button id="bt" aria-label="Menü">☰</button>
 <nav id="nv"><a class="l" href="#urunler">Ürünler</a><a class="l" href="#kargo">Kargo</a><a class="l" href="#hakkimizda">Hakkımızda</a><a class="l" href="#sss">SSS</a><a class="l" href="#iletisim">İletişim</a><a class="cartb" href="#sepet">Sepet (<?= $cnt ?>)</a></nav>
</div></header>
<main id="top">
<div class="hero"><div class="wrap">
 <div><h1>Doğaya çık, gerisini <em>biz</em> hazırlayalım.</h1>
 <p>Çadırdan uyku tulumuna kadar birbiriyle uyumlu ekipmanlar ve kullanıma hazır kamp setleri. Ağır ürünler için ayrı kargo sınıfı, fiyatlar baştan net.</p>
 <p><a class="btn" href="#urunler">Ürünleri Keşfet</a> &nbsp; <a class="btn o" href="#kargo">Kargo Bilgisi</a></p></div>
</div></div>
<div class="wrap trust">
 <div><b>🚚 Ağır Kargo Sınıfı</b>Çadır, sandalye ve setler için net ücret</div>
 <div><b>🔒 Güvenli Ödeme</b>Havale/EFT ve kapıda ödeme</div>
 <div><b>↩ 14 Gün İade</b>Açık iade/değişim koşulları</div>
 <div><b>❄ Sezon Kampanyası</b>Tarihleri belli, sürpriz yok</div>
</div>

<?php if ($flash): ?><div class="wrap" style="margin-top:30px"><div class="msg" role="status"><?= h($flash) ?></div></div><?php endif; ?>

<section id="urunler"><div class="wrap">
 <h2>Ürünler</h2><p style="color:var(--mu)">Her ürün için ölçü, ağırlık, malzeme ve stok bilgisi. Seçenekleri (beden, boyut, fermuar yönü) sepete eklerken seçin.</p>
 <div class="tabs"><button class="on" data-f="all">Tümü</button><?php foreach ($CATS as $k => $v): ?><button data-f="<?= $k ?>"><?= h($v) ?></button><?php endforeach; ?></div>
 <div class="grid">
 <?php foreach ($P as $id => $p): ?>
  <article class="card" data-c="<?= $p['c'] ?>">
   <?php if (!empty($p['badge'])): ?><span class="tag"><?= h($p['badge']) ?></span><?php endif; ?>
   <?php if (heavy($p)): ?><span class="tag h">Ağır Kargo</span><?php endif; ?>
   <div class="im"><?= photo($p, $id) ?></div>
   <div class="bd">
    <h3><?= h($p['n']) ?></h3>
    <div class="st">★ <?= $p['r'] ?> <span style="color:var(--mu)">(<?= $p['rc'] ?> değerlendirme)</span></div>
    <p style="margin:0;font-size:.92rem;color:var(--mu)"><?= h($p['d']) ?></p>
    <ul><?php foreach ($p['sp'] as $s): ?><li><?= h($s) ?></li><?php endforeach; ?></ul>
    <div class="price"><?php if ($campOn): ?><s><?= tl($p['p']) ?></s><?php endif; ?><?= tl(pr($p)) ?></div>
    <div class="stk <?= $p['stock'] < 15 ? 'lo' : '' ?>"><?= $p['stock'] < 15 ? 'Son ' . $p['stock'] . ' adet' : 'Stokta (' . $p['stock'] . ' adet)' ?></div>
    <form method="post" action="index.php#sepet">
     <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>"><input type="hidden" name="a" value="add"><input type="hidden" name="id" value="<?= h($id) ?>">
     <?php if ($p['o']): ?><select name="opt" aria-label="<?= h($p['ol']) ?>"><?php foreach ($p['o'] as $o): ?><option><?= h($o) ?></option><?php endforeach; ?></select><?php else: ?><div></div><?php endif; ?>
     <input type="number" name="q" value="1" min="1" max="<?= min(10, $p['stock']) ?>" aria-label="Adet">
     <button class="btn">Sepete Ekle</button>
    </form>
   </div>
  </article>
 <?php endforeach; ?>
 </div>
</div></section>

<section id="sepet" class="bg2"><div class="wrap">
 <h2>Sepet & Ödeme</h2>
 <?php if ($err): ?><div class="msg e" role="alert"><?= h($err) ?></div><?php endif; ?>
 <?php if (!$C['lines']): ?><div class="box">Sepetiniz boş. Yukarıdaki ürünlerden ekleyerek başlayın.</div>
 <?php else: ?>
 <div class="two">
  <form method="post" action="index.php#sepet" class="box">
   <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>"><input type="hidden" name="a" value="upd">
   <div style="overflow-x:auto"><table><tr><th>Ürün</th><th>Adet</th><th>Tutar</th></tr>
   <?php foreach ($C['lines'] as $l): $p = $P[$l['id']]; ?>
    <tr><td><?= h($p['n']) ?><br><small style="color:var(--mu)"><?= $l['opt'] ? h($p['ol']) . ': ' . h($l['opt']) . ' · ' : '' ?><?= heavy($p) ? 'Ağır kargo' : 'Standart kargo' ?></small></td>
    <td><input type="number" name="q[<?= h($l['k']) ?>]" value="<?= $l['q'] ?>" min="0" max="<?= $p['stock'] ?>"></td><td><?= tl($l['u'] * $l['q']) ?></td></tr>
   <?php endforeach; ?></table></div>
   <p><button class="btn o">Sepeti Güncelle</button> <small style="color:var(--mu)">(0 yazarak ürünü kaldırın)</small></p>
   <p>Ara toplam: <b><?= tl($C['sub']) ?></b><br>Kargo (<?= h($C['cls']) ?>): <b><?= $C['ship'] ? tl($C['ship']) : 'Ücretsiz' ?></b><br>
   <small style="color:var(--mu)">Tahmini teslimat: <?= $C['hv'] ? '3–5' : '1–3' ?> iş günü. Kapıda ödemede +<?= tl(COD_FEE) ?> hizmet bedeli eklenir.</small></p>
   <h3>Genel toplam: <?= tl($total0) ?></h3>
  </form>
  <form method="post" action="index.php#sepet" class="box">
   <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>"><input type="hidden" name="a" value="order">
   <h3>Teslimat Bilgileri</h3>
   <label for="ad">Ad Soyad</label><input id="ad" name="ad" required value="<?= h($_POST['ad'] ?? '') ?>">
   <label for="tel">Telefon</label><input id="tel" name="tel" type="tel" required value="<?= h($_POST['tel'] ?? '') ?>">
   <label for="em">E-posta</label><input id="em" name="eposta" type="email" required value="<?= h($_POST['eposta'] ?? '') ?>">
   <label for="il">İl / İlçe</label><input id="il" name="il" required value="<?= h($_POST['il'] ?? '') ?>">
   <label for="ads">Adres</label><textarea id="ads" name="adres" rows="3" required><?= h($_POST['adres'] ?? '') ?></textarea>
   <div class="pay"><label><input type="radio" name="odeme" value="havale" required> Havale / EFT</label><label><input type="radio" name="odeme" value="kapida"> Kapıda Ödeme (nakit / kart)</label></div>
   <label class="chk"><input type="checkbox" name="kvkk" value="1" required> <a data-m="satis">Mesafeli Satış Sözleşmesi</a>'ni ve <a data-m="kvkk">KVKK Aydınlatma Metni</a>'ni okudum, onaylıyorum.</label>
   <p><button class="btn">Siparişi Tamamla</button></p>
  </form>
 </div>
 <?php endif; ?>
</div></section>

<section id="kargo"><div class="wrap">
 <h2>Kargo Bölgeleri & Ücretler</h2>
 <div class="ship">
  <div class="box"><h3>📦 Standart Kargo</h3><p>Uyku tulumu, mat, sırt çantası gibi 3 kg altı ürünler.<br>Tüm Türkiye: <b><?= tl(FEE_STD) ?></b><br><b><?= tl(FREE_STD) ?> ve üzeri ücretsiz.</b><br>Teslimat: 1–3 iş günü.</p></div>
  <div class="box"><h3>🚛 Ağır Kargo Sınıfı</h3><p>Çadır, sandalye ve kamp setleri (3 kg ve üzeri).<br>Tüm Türkiye: <b><?= tl(FEE_HEAVY) ?></b><br><b><?= tl(FREE_HEAVY) ?> ve üzeri ücretsiz.</b><br>Teslimat: 3–5 iş günü.</p></div>
 </div>
 <p style="color:var(--mu)">Sepette ağır ürün varsa tüm sipariş ağır kargo sınıfında hesaplanır; ücret ödeme öncesinde sepette görünür.</p>
</div></section>

<section id="hakkimizda" class="bg2"><div class="wrap two">
 <div><h2>Hakkımızda</h2><p>Wild Camp, kamp ve doğa tutkunlarının ihtiyaç duyduğu ekipmanı tek bir yerden, anlaşılır bilgiyle almasını sağlamak için kuruldu. İstanbul Pendik'teki mağaza ve deposundan Türkiye'nin her yerine gönderim yapıyoruz.</p>
 <p>Hedefimiz: doğru ürünü seçmeyi kolaylaştırmak, set içeriklerini açıkça yazmak ve kargo ile iade koşullarında sürpriz bırakmamak.</p></div>
 <div class="box"><h3>Neden Wild Camp?</h3><ul><li>Kullanım senaryosuna göre hazırlanmış setler</li><li>Ölçü, ağırlık ve malzeme bilgisi her üründe</li><li>Ağır ürünler için şeffaf kargo sınıfı</li><li>Başlangıç ve bitiş tarihi belli sezon kampanyaları</li></ul></div>
</div></section>

<section id="sss"><div class="wrap"><h2>Sıkça Sorulan Sorular</h2>
 <details><summary>Kamp setinde neler var?</summary><p>2 kişilik çadır, 2 mumya tipi uyku tulumu (-5°C) ve 2 şişme kamp matı. Ürünler birbiriyle uyumludur.</p></details>
 <details><summary>Ağır kargo neden ayrı?</summary><p>Çadır, sandalye ve setler hacimli olduğu için farklı taşıma sınıfı kullanır. Ücreti sepette ödeme öncesi görürsünüz.</p></details>
 <details><summary>Hangi ödeme yöntemleri var?</summary><p>Havale/EFT ve kapıda ödeme. Kapıda ödemede <?= tl(COD_FEE) ?> hizmet bedeli uygulanır.</p></details>
 <details><summary>İade nasıl yapılır?</summary><p>Teslimden itibaren 14 gün içinde, kullanılmamış ürünü iade edebilirsiniz. Ayrıntı için <a data-m="iade">İade ve Cayma Koşulları</a>.</p></details>
 <details><summary>Kampanya ne zaman bitiyor?</summary><p><?= h($camp['name']) ?>, <?= date('d.m.Y', strtotime($camp['end'])) ?> tarihinde sona erer.</p></details>
</div></section>

<section id="iletisim" class="bg2"><div class="wrap two">
 <div><h2>İletişim</h2>
 <form method="post" action="index.php#iletisim"><input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>"><input type="hidden" name="a" value="contact">
  <label for="c1">Adınız</label><input id="c1" name="ad" required><label for="c2">E-posta</label><input id="c2" type="email" name="eposta" required>
  <label for="c3">Mesajınız</label><textarea id="c3" name="mesaj" rows="4" required></textarea><p><button class="btn">Gönder</button></p></form>
 <p style="color:var(--mu)">📍 Pendik / İstanbul (örnek adres, açık adresinizi yazın)<br>✉ sacikara0128@gmail.com · ☎ 0 (216) 000 00 00</p></div>
 <div><iframe title="Harita" loading="lazy" src="https://www.openstreetmap.org/export/embed.html?bbox=29.20%2C40.85%2C29.28%2C40.91&amp;layer=mapnik&amp;marker=40.8780%2C29.2330"></iframe></div>
</div></section>
</main>

<footer><div class="wrap">
 <p><a data-m="kvkk">KVKK Aydınlatma Metni</a><a data-m="cerez">Çerez Politikası</a><a data-m="satis">Mesafeli Satış Sözleşmesi</a><a data-m="iade">İade ve Cayma Koşulları</a></p>
 <p>© <?= date('Y') ?> Wild Camp. Tüm hakları saklıdır. Fiyatlara KDV dahildir.</p>
</div></footer>

<?php
$legal = [
 'kvkk' => ['KVKK Aydınlatma Metni', '6698 sayılı KVKK kapsamında veri sorumlusu Wild Camp\'tır. Ad, iletişim, adres ve sipariş bilgileriniz; siparişin işlenmesi, teslimatı, faturalandırma ve yasal yükümlülüklerin yerine getirilmesi amacıyla işlenir; yalnızca kargo ve ödeme hizmeti sağlayıcılarıyla paylaşılır. KVKK madde 11 uyarınca verilerinize erişme, düzeltme, silme ve itiraz haklarınız vardır; başvurular sacikara0128@gmail.com adresine yapılabilir.'],
 'cerez' => ['Çerez Politikası', 'Sitemiz oturum (sepet) çerezi ve tercihlerinizi hatırlayan zorunlu çerezler kullanır. Reklam amaçlı üçüncü taraf çerez kullanılmaz. Tarayıcı ayarlarınızdan çerezleri silebilir veya engelleyebilirsiniz; bu durumda sepet çalışmayabilir.'],
 'satis' => ['Mesafeli Satış Sözleşmesi', 'Satıcı: Wild Camp, Pendik/İstanbul. Alıcı, sipariş sırasında verdiği bilgilerle taraf olur. Ürünün temel nitelikleri, KDV dahil fiyatı, kargo ücreti ve ödeme yöntemi sipariş onayından önce gösterilir. Teslimat, sipariş tarihinden itibaren en geç 30 gün içinde yapılır. Alıcı, 6502 sayılı Kanun uyarınca cayma hakkına sahiptir. Uyuşmazlıklarda Tüketici Hakem Heyetleri ve Tüketici Mahkemeleri yetkilidir.'],
 'iade' => ['İade ve Cayma Koşulları', 'Ürünü teslim aldığınız tarihten itibaren 14 gün içinde gerekçe göstermeden cayabilirsiniz. Ürün kullanılmamış, ambalajı ve aksesuarları eksiksiz olmalıdır. Hijyen nedeniyle açılmış uyku tulumu ve matlarda iade kabul edilmeyebilir. Ağır kargo ürünlerinde iade kargo bedeli alıcıya aittir; ayıplı üründe tüm bedel Wild Camp\'a aittir. İade bedeli 14 gün içinde ödeme yöntemine göre iade edilir.'],
];
foreach ($legal as $k => $v): ?>
<dialog id="m-<?= $k ?>"><h2><?= h($v[0]) ?></h2><p><?= h($v[1]) ?></p><form method="dialog"><button class="btn">Kapat</button></form></dialog>
<?php endforeach; ?>
<div id="ck" role="dialog" aria-label="Çerez bildirimi">Bu site zorunlu çerezler kullanır. Ayrıntı: <a data-m="cerez">Çerez Politikası</a>. <button class="btn" id="ckb" style="padding:6px 14px;margin-left:8px">Tamam</button></div>

<script>
document.querySelectorAll('[data-m]').forEach(a=>{a.style.cursor='pointer';a.onclick=e=>{e.preventDefault();document.getElementById('m-'+a.dataset.m).showModal()}});
document.querySelectorAll('.tabs button').forEach(b=>b.onclick=()=>{document.querySelectorAll('.tabs button').forEach(x=>x.classList.remove('on'));b.classList.add('on');
 document.querySelectorAll('.card').forEach(c=>c.style.display=(b.dataset.f==='all'||c.dataset.c===b.dataset.f)?'':'none')});
const bt=document.getElementById('bt'),nv=document.getElementById('nv');bt.onclick=()=>nv.classList.toggle('open');nv.onclick=()=>nv.classList.remove('open');
const ck=document.getElementById('ck');try{if(!localStorage.getItem('wc_ck'))ck.style.display='block'}catch(e){}
document.getElementById('ckb').onclick=()=>{ck.style.display='none';try{localStorage.setItem('wc_ck','1')}catch(e){}};
<?php if ($campOn): ?>(function(){const end=new Date('<?= $camp['end'] ?>T23:59:59'),el=document.getElementById('cd');
function t(){const d=end-new Date();if(d<0){el.textContent='';return}el.textContent='Bitişe '+Math.floor(d/864e5)+' gün '+Math.floor(d%864e5/36e5)+' sa kaldı'}t();setInterval(t,60000)})();<?php endif; ?>
</script>
</body>
</html>
