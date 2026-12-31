<?php
/**
 * Plugin Name: Fischland entdecken
 * Description: Zeigt die Website und App "Fischland entdecken" unter fischland-entdecken.de. Mit Terminen, Notdienst, Kino, Tipps und Besucherzähler.
 * Version: 2.75
 * Author: André Knappik
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 */
if (!defined('ABSPATH')) exit;
const FDZ_VER = '2.75';

/* ---------- Inhalte: jeder Baustein ist ein Beitrag vom Typ fdz_teil ---------- */
add_action('init', function () {
    register_post_type('fdz_teil', [
        'labels' => ['name' => 'Bausteine', 'singular_name' => 'Baustein'],
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'fischland', 'show_in_rest' => false,
        'supports' => ['title', 'editor', 'revisions'],
    ]);
    register_post_type('fdz_tipp', [
        'labels' => ['name' => 'Tipps', 'singular_name' => 'Tipp'],
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'fischland', 'show_in_rest' => false,
        'supports' => ['title', 'editor'], 'capabilities' => ['create_posts' => 'do_not_allow'], 'map_meta_cap' => true,
    ]);
});
add_filter('user_can_richedit', function ($r) {
    return function_exists('get_current_screen') && ($s = get_current_screen()) && $s->post_type === 'fdz_teil' ? false : $r;
});
add_filter('wp_revisions_to_keep', function ($n, $p) { return $p->post_type === 'fdz_teil' ? 15 : $n; }, 10, 2);

register_activation_hook(__FILE__, function () {
    foreach (glob(__DIR__ . '/start/*.txt') as $f) {
        $name = basename($f, '.txt');
        if (fdz_teil($name)) continue;
        kses_remove_filters();
        wp_insert_post(wp_slash([
            'post_type' => 'fdz_teil', 'post_status' => 'publish', 'post_title' => $name, 'post_name' => $name,
            'post_content' => file_get_contents($f),
        ]));
        kses_init();
    }
    if (!get_option('fdz_schluessel')) update_option('fdz_schluessel', wp_generate_password(20, false), false);
    add_option('fdz_online', '0');
    fdz_pruefen();
});

function fdz_teile() {
    global $wpdb;
    $r = [];
    foreach ($wpdb->get_results("SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_type='fdz_teil' AND post_status='publish' ORDER BY post_title, ID") as $p) {
        $r[$p->post_title] = $p;
    }
    return $r;
}
function fdz_teil($name) { $t = fdz_teile(); return isset($t[$name]) ? $t[$name] : null; }

/* Neue Inhalte werden erst geprüft. Nur was in Ordnung ist, geht auf die Seite. Sonst bleibt der letzte gute Stand. */
function fdz_pruefen() {
    $gut = get_option('fdz_gut', []);
    if (!is_array($gut)) $gut = [];
    $m = []; $seite = []; $frei = ''; $termine = [];
    foreach (fdz_teile() as $n => $p) {
        $c = str_replace("\r\n", "\n", $p->post_content);
        if (preg_match('/^seite-\d+$/', $n)) { $seite[] = $c; continue; }
        if ($n === 'seite-freigabe') { $frei = strtolower(trim($c)); continue; }
        $d = json_decode($c, true);
        $f = fdz_fehler($n, $d);
        if ($f === '') { $gut[$n] = $d; $m[$n] = 'ok'; } else $m[$n] = 'FEHLER, alter Stand bleibt: ' . $f;
        if (strpos($n, 'termine-') === 0) $termine[] = $n;
    }
    foreach (array_keys($gut) as $n) if (strpos($n, 'termine-') === 0 && !in_array($n, $termine, true)) unset($gut[$n]);
    $s = implode("\n", $seite); $h = hash('sha256', $s);
    if ($h === $frei && substr(rtrim($s), -7) === '</html>' && strpos($s, '/*EV*/') && strpos($s, '/*KINO*/') && strpos($s, '/*NOTDIENST*/')) {
        update_option('fdz_seite', $s, false); $m['seite'] = 'ok';
    } else $m['seite'] = 'wartet auf Freigabe, alter Stand bleibt. seite-freigabe muss lauten: ' . $h;
    $m['geprueft'] = wp_date('Y-m-d H:i:s');
    update_option('fdz_gut', $gut, false);
    update_option('fdz_pruefung', $m, false);
    return $m;
}
function fdz_fehler($n, $d) {
    if (!is_array($d)) return 'kein gültiges JSON (' . json_last_error_msg() . ')';
    $tag = '/^\d{4}-\d\d-\d\d$/';
    if ($n === 'notdienst') {
        foreach ($d as $i => $a) if (!is_array($a) || count($a) !== 7 || !preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d$/', $a[0]) || !preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d$/', $a[1]) || !is_numeric($a[5]) || !is_numeric($a[6])) return 'Zeile ' . ($i + 1);
        return '';
    }
    if ($n === 'kino') {
        if (!isset($d['stand'], $d['k'], $d['kw']) || !preg_match($tag, $d['stand']) || !is_array($d['k']) || !is_array($d['kw'])) return 'stand, k oder kw fehlt';
        foreach ($d['k'] as $i => $a) if (!is_array($a) || count($a) !== 5 || !preg_match($tag, $a[1])) return 'k Zeile ' . ($i + 1);
        foreach ($d['kw'] as $i => $a) if (!is_array($a) || count($a) !== 4 || !preg_match($tag, $a[1]) || !is_array($a[3])) return 'kw Zeile ' . ($i + 1);
        return '';
    }
    if (preg_match('/^termine-\d{4}-\d\d$/', $n)) {
        foreach ($d as $i => $e) {
            if (!is_array($e) || empty($e['o']) || empty($e['n']) || !isset($e['s']) || !preg_match($tag, isset($e['d']) ? $e['d'] : '')) return 'Zeile ' . ($i + 1) . ': d, o, n oder s fehlt';
            if (!empty($e['u']) && !preg_match('#^https?://#', $e['u'])) return 'Zeile ' . ($i + 1) . ': Quelle ist keine Adresse';
        }
        return '';
    }
    return 'unbekannter Baustein';
}
add_action('save_post_fdz_teil', function ($id) { if (!wp_is_post_revision($id)) fdz_pruefen(); }, 20);
add_action('trashed_post', function ($id) { if (get_post_type($id) === 'fdz_teil') fdz_pruefen(); });

/* ---------- Ausliefern ---------- */
function fdz_js($x) { return wp_json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); }
function fdz_pfad() { return rtrim((string) wp_parse_url(site_url(), PHP_URL_PATH), '/'); }
function fdz_host() { return 'https://' . wp_parse_url(site_url(), PHP_URL_HOST); }
function fdz_wurzel() {
    $p = fdz_pfad(); $a = rtrim(wp_normalize_path(ABSPATH), '/');
    return $p !== '' && substr($a, -strlen($p)) === $p ? substr($a, 0, -strlen($p)) : '';
}
function fdz_eingerichtet() { $w = fdz_wurzel(); return $w && is_file("$w/index.php") && strpos((string) @file_get_contents("$w/index.php"), 'FDZ_WURZEL') !== false; }
function fdz_vorschau_link() { return (fdz_eingerichtet() ? fdz_host() . '/' : home_url('/')) . '?vorschau=' . get_option('fdz_schluessel'); }

function fdz_seiten() {
    $s = [
        '' => ['Fischland entdecken: Strände, Termine, Restaurants', 'Strände, Termine, Restaurants, Kino und Notdienste auf Fischland, Darß und Zingst, in Ribnitz-Damgarten, Graal-Müritz, Barth und Marlow. Kostenlos und ohne Werbung.', null],
        'termine' => ['Veranstaltungen auf Fischland, Darß und Zingst', 'Konzerte, Feste, Märkte und Flohmärkte in elf Orten, von Graal-Müritz bis Barth und Marlow.', ['cal']],
        'karte' => ['Karte von Fischland, Darß und Zingst', 'Strände, Restaurants, Museen und Parkplätze auf einer Karte.', ['map']],
        'orte' => ['Alle Orte auf Fischland, Darß und Zingst', 'Elf Orte von Graal-Müritz bis Barth und Marlow im Überblick.', ['orte']],
        'straende' => ['Strände mit Hund, FKK und Parken', 'Alle Strandabschnitte mit Angaben zu Hund, FKK und Parken.', ['str']],
        'restaurants' => ['Restaurants auf Fischland, Darß und Zingst', 'Alle Restaurants und Gaststätten, gleich gelistet und ohne bezahlte Plätze.', ['ess', '']],
        'parken' => ['Parken auf Fischland, Darß und Zingst', 'Kostenlose Parkplätze und Parkplätze mit Gebühr in allen Orten.', ['park', '']],
        'aktivitaeten' => ['Aktivitäten auf Fischland, Darß und Zingst', 'Kanu, Reiten, Schiffsfahrten, Vogelpark und mehr, auch für Regentage.', ['akt', '']],
        'museen' => ['Museen auf Fischland, Darß und Zingst', 'Bernstein, Kunst und Natur: Museen mit Öffnungszeiten.', ['list', 'm']],
        'kino' => ['Kinoprogramm der Region', 'Was läuft in Ribnitz-Damgarten, Prerow, Rostock und Stralsund?', ['kino']],
        'notdienste' => ['Apothekennotdienst und Notrufnummern', 'Welche Apotheke hat heute Notdienst rund um Ribnitz-Damgarten, Darß und Zingst?', ['apo', '']],
        'wetter' => ['Wetter auf Fischland, Darß und Zingst', 'Aktuelle Temperatur und Wind in elf Orten von Graal-Müritz bis Barth und Marlow.', ['wet']],
        'webcams' => ['Webcams an der Ostsee', 'Live-Kameras auf Fischland, Darß und Zingst.', ['cam']],
        'abfallkalender' => ['Abfallkalender', 'Wann wird die Tonne abgeholt?', ['muell']],
        'impressum' => ['Impressum', 'Impressum von Fischland entdecken.', ['info', 'impr']],
        'datenschutz' => ['Datenschutz', 'Datenschutzerklärung von Fischland entdecken.', ['info', 'dat']],
    ];
    foreach (['Graal-Müritz', 'Ribnitz-Damgarten', 'Marlow', 'Dierhagen', 'Wustrow', 'Ahrenshoop', 'Born', 'Wieck', 'Prerow', 'Zingst', 'Barth'] as $o) {
        $s['ort/' . sanitize_title(str_replace('ü', 'ue', $o))] = ["$o: Termine, Restaurants und Tipps", "Was ist los in $o? Termine, Restaurants, Parken, Kurtaxe und Ämter.", ['ort', $o]];
    }
    return $s;
}

function fdz_zahl() {
    $z = get_option('fdz_zaehler', []); $h = wp_date('Y-m-d');
    return ['heute' => isset($z['tage'][$h]) ? (int) $z['tage'][$h] : 0, 'gesamt' => isset($z['gesamt']) ? (int) $z['gesamt'] : 0];
}

function fdz_ausliefern($pfad = null, $wurzel = true) {
    if ($pfad === null) $pfad = trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');
    $basis = $wurzel ? '/' : fdz_pfad() . '/';
    $url = fdz_host() . ($wurzel ? '/' : $basis);
    $online = get_option('fdz_online') === '1';
    $k = (string) get_option('fdz_schluessel'); $test = false;
    if ($k !== '') {
        if (isset($_GET['vorschau']) && hash_equals($k, (string) wp_unslash($_GET['vorschau']))) {
            setcookie('fdz_vorschau', $k, ['expires' => time() + 30 * DAY_IN_SECONDS, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
            $test = true;
        } elseif (isset($_COOKIE['fdz_vorschau']) && hash_equals($k, (string) wp_unslash($_COOKIE['fdz_vorschau']))) $test = true;
    }
    if (isset($_GET['fdz'])) { fdz_empfang((string) $_GET['fdz'], $online || $test, $test); exit; }
    status_header(200);
    header_remove('X-Pingback');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    $a = (string) wp_parse_url(plugins_url('assets/', __FILE__), PHP_URL_PATH);
    if ($pfad === 'app.apk') {
        $f = __DIR__ . '/app/fischland-entdecken.apk';
        if ((!$online && !$test) || !is_file($f)) { status_header(404); exit; }
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/vnd.android.package-archive'); header('Content-Disposition: attachment; filename="fischland-entdecken-2.75.apk"');
        header('Content-Length: ' . filesize($f)); header('Cache-Control: no-cache'); readfile($f); exit;
    }
    if ($pfad === 'robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        echo $online ? "User-agent: *\nDisallow: " . fdz_pfad() . "/wp-admin/\n\nSitemap: {$url}sitemap.xml\n" : "User-agent: *\nDisallow: /\n"; exit;
    }
    if ($pfad === 'sitemap.xml' && $online) {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach (fdz_seiten() as $p => $x) if (!in_array($p, ['impressum', 'datenschutz'], true)) echo '<url><loc>' . esc_url($url . $p) . '</loc></url>';
        echo '</urlset>'; exit;
    }
    if ($pfad === 'app.webmanifest') {
        header('Content-Type: application/manifest+json; charset=utf-8');
        echo wp_json_encode(['id' => $basis, 'name' => 'Fischland entdecken', 'short_name' => 'Fischland', 'description' => 'Strände, Termine und Tipps für Fischland, Darß und Zingst', 'lang' => 'de', 'start_url' => $basis, 'scope' => $basis, 'display' => 'standalone', 'background_color' => '#0f5673', 'theme_color' => '#0f5673', 'icons' => [
            ['src' => $a . 'icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'], ['src' => $a . 'icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'], ['src' => $a . 'icon-maske.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit;
    }
    if ($pfad === 'sw.js') {
        header('Content-Type: text/javascript; charset=utf-8'); header('Cache-Control: no-cache');
        echo "const C='fdz-" . FDZ_VER . "',A='" . $a . "',W='" . fdz_pfad() . "/';\n";
        echo <<<'JS'
addEventListener('install',e=>e.waitUntil(caches.open(C).then(c=>c.addAll(['/',...['strand.jpg','familjen-700.woff2','figtree-400.woff2','figtree-600.woff2','figtree-700.woff2','icon-192.png'].map(x=>A+x)])).then(()=>skipWaiting())));
addEventListener('activate',e=>e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x.startsWith('fdz-')&&x!=C).map(x=>caches.delete(x)))).then(()=>clients.claim())));
addEventListener('fetch',e=>{const u=new URL(e.request.url);if(e.request.method!='GET'||u.origin!=location.origin||u.search)return;
if(u.pathname.startsWith(A)){e.respondWith(caches.match(e.request).then(r=>r||fetch(e.request).then(r=>{if(r.ok){const k=r.clone();caches.open(C).then(c=>c.put(e.request,k))}return r})));return}
if(e.request.mode!='navigate'||u.pathname.startsWith(W))return;
e.respondWith(fetch(e.request).then(r=>{if(r.ok&&u.pathname=='/'){const k=r.clone();caches.open(C).then(c=>c.put('/',k))}return r}).catch(()=>caches.match('/')))});
JS;
        exit;
    }
    $alle = fdz_seiten();
    $da = isset($alle[$pfad]);
    [$titel, $beschr, $start] = $da ? $alle[$pfad] : $alle[''];
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-cache');
    if (!$da) status_header(404); else status_header(200);
    $seite = (string) get_option('fdz_seite');
    if (!$online && !$test || $seite === '') {
        header('X-Robots-Tag: noindex');
        echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Fischland entdecken</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0f5673;color:#fff;font:19px/1.5 system-ui,sans-serif;text-align:center}img{width:130px}h1{font-size:38px;line-height:1.1;margin:22px 0 8px}p{margin:0;padding:0 20px}a{color:#ffd27a}</style></head><body><div><img src="' . esc_url($a . 'logo.svg') . '" alt=""><h1>Fischland entdecken</h1><p>Hier entsteht gerade etwas Neues.</p></div></body></html>';
        exit;
    }
    if ($test && !$online) header('X-Robots-Tag: noindex');
    $gut = get_option('fdz_gut', []); $ev = []; ksort($gut);
    foreach ($gut as $n => $d) if (strpos($n, 'termine-') === 0) $ev = array_merge($ev, $d);
    usort($ev, function ($x, $y) { return strcmp($x['d'] . (isset($x['z']) ? $x['z'] : ''), $y['d'] . (isset($y['z']) ? $y['z'] : '')); });
    $kino = isset($gut['kino']) ? $gut['kino'] : ['stand' => wp_date('Y-m-d'), 'k' => [], 'kw' => []];
    $fdz = ['zahl' => fdz_zahl(), 'start' => $start, 'sw' => $wurzel && $online ? '/sw.js' : '', 'test' => $test, 'wetter' => fdz_wetter(false)];
    if (!$da) $titel = 'Seite nicht gefunden: Fischland entdecken';
    elseif ($pfad !== '' && strpos($titel, 'Fischland') === false) $titel .= ' | Fischland entdecken';
    $aus = strtr($seite, [
        '{{TITEL}}' => esc_html($titel), '{{BESCHR}}' => esc_attr($beschr), '{{URL}}' => esc_url($url . ($da ? $pfad : '')), '{{WURZEL}}' => esc_url(fdz_host()),
        '{{ROBOTS}}' => $online && $da ? '' : '<meta name="robots" content="noindex">' . "\n",
        '{{MANIFEST}}' => $wurzel ? '<link rel="manifest" href="/app.webmanifest">' . "\n" : '', '{{A}}' => esc_url($a), '{{FDZ}}' => fdz_js($fdz),
        '/*EV*/' => fdz_js($ev), '/*NOTDIENST*/' => fdz_js(isset($gut['notdienst']) ? array_values($gut['notdienst']) : []),
        '/*KINO*/' => 'const KSTAND=' . fdz_js($kino['stand']) . ',K=' . fdz_js($kino['k']) . ',KW=' . fdz_js($kino['kw']) . ';',
    ]);
    if (!ini_get('zlib.output_compression') && function_exists('gzencode') && strpos(isset($_SERVER['HTTP_ACCEPT_ENCODING']) ? $_SERVER['HTTP_ACCEPT_ENCODING'] : '', 'gzip') !== false && !ob_get_length()) {
        while (ob_get_level()) ob_end_clean();
        header('Content-Encoding: gzip'); header('Vary: Accept-Encoding');
        $aus = gzencode($aus, 6);
    }
    echo $aus; exit;
}

/* ---------- Wetter: der Server holt es höchstens alle 25 Minuten für alle Orte ---------- */
function fdz_wetter($holen) {
    $w = get_option('fdz_wetter', null);
    if (!is_array($w) || !isset($w['t'], $w['o'])) $w = null;
    if (!$holen || ($w && time() - $w['t'] < 1500) || get_transient('fdz_wetter_lauf')) return $w;
    set_transient('fdz_wetter_lauf', 1, 5 * MINUTE_IN_SECONDS);
    $orte = ['Ribnitz-Damgarten' => [54.245, 12.431], 'Graal-Müritz' => [54.252, 12.245], 'Dierhagen' => [54.291, 12.345], 'Wustrow' => [54.346, 12.394], 'Ahrenshoop' => [54.38, 12.42], 'Born' => [54.386, 12.53], 'Wieck' => [54.4075, 12.594], 'Prerow' => [54.444, 12.575], 'Zingst' => [54.436, 12.688], 'Barth' => [54.3685, 12.725], 'Marlow' => [54.153, 12.573]];
    $fragen = [];
    foreach ($orte as $n => $p) $fragen[$n] = ['url' => "https://api.brightsky.dev/current_weather?lat=$p[0]&lon=$p[1]&tz=Europe/Berlin", 'type' => 'GET'];
    $kl = class_exists('WpOrg\\Requests\\Requests') ? 'WpOrg\\Requests\\Requests' : 'Requests';
    $neu = []; $fehler = '';
    try {
        $r = $kl::request_multiple($fragen, ['timeout' => 7, 'connect_timeout' => 4, 'useragent' => 'fischland-entdecken.de', 'verify' => ABSPATH . WPINC . '/certificates/ca-bundle.crt']);
        foreach ($r as $n => $a) {
            if (!is_object($a) || !isset($a->status_code) || (int) $a->status_code !== 200) { $fehler = is_object($a) && method_exists($a, 'getMessage') ? $a->getMessage() : 'HTTP ' . (isset($a->status_code) ? $a->status_code : '?'); continue; }
            $x = json_decode($a->body, true); $x = isset($x['weather']) ? $x['weather'] : null;
            if (!is_array($x) || !isset($x['temperature']) || !is_numeric($x['temperature']) || empty($x['timestamp']) || time() - strtotime($x['timestamp']) > 3 * HOUR_IN_SECONDS) { $fehler = 'keine frischen Werte'; continue; }
            $wind = null;
            foreach (['wind_speed_10', 'wind_speed_30', 'wind_speed_60'] as $k) if (isset($x[$k]) && is_numeric($x[$k])) { $wind = (int) round($x[$k]); break; }
            $neu[$n] = [(int) round($x['temperature']) + 0, isset($x['icon']) ? preg_replace('/[^a-z-]/', '', (string) $x['icon']) : 'cloudy', $wind];
        }
    } catch (\Throwable $e) { $fehler = $e->getMessage(); }
    update_option('fdz_wetter_status', ['zeit' => wp_date('Y-m-d H:i:s'), 'orte' => count($neu), 'fehler' => $fehler], false);
    if (count($neu) >= 1) { $w = ['t' => time(), 'o' => $neu]; update_option('fdz_wetter', $w, false); }
    return $w;
}

/* ---------- Tipps und Zähler ---------- */
function fdz_empfang($was, $darf, $test) {
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    $o = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
    $nein = function ($c) { status_header($c); echo '{"ok":false}'; };
    if ($was === 'wetter' && $darf) { echo wp_json_encode(fdz_wetter(true) ?: ['o' => null], JSON_UNESCAPED_UNICODE); return; }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$darf) return $nein(403);
    if ($o !== '' && preg_replace('/^www\./', '', (string) wp_parse_url($o, PHP_URL_HOST)) !== preg_replace('/^www\./', '', (string) wp_parse_url(site_url(), PHP_URL_HOST))) return $nein(403);
    if ($was === 'zaehlen') {
        $b = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        if (!$test && $b !== '' && !preg_match('/bot|crawl|spider|preview|headless|lighthouse/i', $b)) {
            $z = get_option('fdz_zaehler', []); $h = wp_date('Y-m-d');
            $z['gesamt'] = (isset($z['gesamt']) ? $z['gesamt'] : 0) + 1;
            $z['tage'][$h] = (isset($z['tage'][$h]) ? $z['tage'][$h] : 0) + 1;
            if (count($z['tage']) > 400) $z['tage'] = array_slice($z['tage'], -400, null, true);
            update_option('fdz_zaehler', $z, false);
        }
        echo '{"ok":true}'; return;
    }
    if ($was !== 'tipp') return $nein(404);
    $kennung = 'fdz_' . substr(hash_hmac('sha256', (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '') . wp_date('Ymd'), wp_salt()), 0, 24);
    $n = (int) get_transient($kennung); $ges = (int) get_transient('fdz_tipps_stunde');
    if ($n >= 8 || $ges >= 60) return $nein(429);
    $d = json_decode((string) file_get_contents('php://input', false, null, 0, 6000), true);
    $f = function ($k, $l) use ($d) { return is_array($d) && isset($d[$k]) && is_string($d[$k]) ? mb_substr(sanitize_textarea_field($d[$k]), 0, $l) : ''; };
    $t = $f('t', 500); $name = $f('n', 150); $ort = $f('o', 60);
    if ($t === '') return $nein(400);
    set_transient($kennung, $n + 1, HOUR_IN_SECONDS); set_transient('fdz_tipps_stunde', $ges + 1, HOUR_IN_SECONDS);
    $titel = $name !== '' ? "$name ($ort): $t" : $t;
    $id = wp_insert_post(wp_slash(['post_type' => 'fdz_tipp', 'post_status' => 'private', 'post_title' => mb_substr($titel, 0, 180), 'post_content' => $titel]));
    if (!$id) return $nein(500);
    wp_mail(get_option('admin_email'), 'Neuer Tipp für Fischland entdecken', "Es ist ein Tipp eingegangen:\n\n$titel\n\nAlle Tipps: " . admin_url('edit.php?post_type=fdz_tipp'));
    echo '{"ok":true}';
}

/* ---------- WordPress selbst: Besucher landen auf der App ---------- */
add_action('template_redirect', function () {
    if (is_user_logged_in() && (is_preview() || is_customize_preview())) return;
    $p = trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');
    $b = trim(fdz_pfad(), '/');
    $innen = $b !== '' && strpos($p . '/', $b . '/') === 0;
    if ($innen) $p = trim(substr($p, strlen($b)), '/');
    if (strpos($p, 'wp-json') === 0 || strpos($p, '.well-known') !== false || isset($_GET['rest_route'])) return;
    // Kommt die Anfrage schon über die Hauptadresse, wird direkt ausgeliefert. So kann nie eine Schleife entstehen.
    if (!$innen && $b !== '') fdz_ausliefern($p, true);
    if (fdz_eingerichtet()) { wp_redirect(fdz_host() . '/' . (isset(fdz_seiten()[$p]) ? $p : ''), 302); exit; }
    fdz_ausliefern($p, false);
}, 0);

/* ---------- Verwaltung ---------- */
add_action('admin_menu', function () {
    add_menu_page('Fischland', 'Fischland', 'manage_options', 'fischland', 'fdz_verwaltung', 'dashicons-palmtree', 3);
    add_submenu_page('fischland', 'Übersicht', 'Übersicht', 'manage_options', 'fischland', 'fdz_verwaltung', 0);
});
function fdz_fremde_regeln($w) {
    return is_file("$w/.htaccess") ? trim((string) preg_replace('/# BEGIN Fischland entdecken.*?# END Fischland entdecken\s*/s', '', (string) file_get_contents("$w/.htaccess"))) : '';
}
/* Nach einem Update des Plugins die Dateien im Hauptordner einmal erneuern */
add_action('admin_init', function () {
    if (get_option('fdz_stand') === FDZ_VER || !current_user_can('manage_options')) return;
    update_option('fdz_stand', FDZ_VER, false);
    if (fdz_eingerichtet()) fdz_einrichten();
});
function fdz_einrichten() {
    $w = fdz_wurzel();
    if (!$w || !is_dir($w) || !is_writable($w)) return 'Der Hauptordner ist nicht beschreibbar. Es wurde nichts geändert.';
    $p = trim(fdz_pfad(), '/');
    foreach (['index.html', 'index.htm', 'index.php'] as $f) {
        if (is_file("$w/$f") && strpos((string) file_get_contents("$w/$f"), 'FDZ_WURZEL') === false) {
            if (!@rename("$w/$f", "$w/$f.alt-" . wp_date('YmdHis'))) return "Die alte Datei $f ließ sich nicht umbenennen. Es wurde nichts weiter geändert.";
        }
    }
    $php = "<?php\n// Fischland entdecken: zeigt die App unter der Hauptadresse. WordPress liegt im Ordner $p.\ndefine('FDZ_WURZEL', true);\nrequire __DIR__ . '/$p/wp-load.php';\nif (function_exists('fdz_ausliefern')) fdz_ausliefern();\nhttp_response_code(503);\nheader('Content-Type: text/html; charset=utf-8');\necho '<!DOCTYPE html><html lang=\"de\"><meta charset=\"utf-8\"><title>Fischland entdecken</title><p>Wir sind gleich wieder da.</p></html>';\n";
    if (file_put_contents("$w/index.php", $php) === false) return 'index.php ließ sich nicht schreiben.';
    $q = preg_quote($p, '#');
    if (is_file("$w/.htaccess")) copy("$w/.htaccess", "$w/.htaccess.alt-" . wp_date('YmdHis'));
    // Unser Block steht ganz oben, damit ältere Weiterleitungen in den Ordner von WordPress nicht dazwischenkommen.
    $rest = fdz_fremde_regeln($w);
    $block = "# BEGIN Fischland entdecken\nDirectoryIndex index.php index.html\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteRule ^$q(/|$) - [END]\nRewriteRule ^\\.well-known/ - [END]\nRewriteRule ^index\\.php$ - [END]\nRewriteRule ^$ /index.php [END]\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteCond %{REQUEST_FILENAME} !-d\nRewriteRule . /index.php [END]\n</IfModule>\n# END Fischland entdecken\n";
    $ok = file_put_contents("$w/.htaccess", $block . ($rest === '' ? '' : "\n" . $rest . "\n")) !== false;
    update_option('fdz_diagnose', ['fremde_regeln' => $rest, 'dateien' => array_values(array_diff((array) scandir($w), ['.', '..'])), 'version' => FDZ_VER], false);
    return $ok ? '' : 'Die Startseite steht, aber .htaccess ließ sich nicht schreiben. Unterseiten wie /impressum gehen dann nicht.';
}
function fdz_zuruecksetzen() { $w = fdz_wurzel(); if (fdz_eingerichtet()) { $rest = fdz_fremde_regeln($w); @unlink("$w/index.php"); file_put_contents("$w/.htaccess", $rest === '' ? '' : $rest . "\n"); } }
add_action('admin_post_fdz', function () {
    if (!current_user_can('manage_options')) wp_die('Nicht erlaubt.');
    check_admin_referer('fdz');
    $w = isset($_POST['was']) ? sanitize_key($_POST['was']) : ''; $m = '';
    if ($w === 'einrichten') $m = fdz_einrichten();
    elseif ($w === 'online') { if (fdz_eingerichtet()) update_option('fdz_online', '1'); else $m = 'Bitte zuerst Schritt 1 machen.'; }
    elseif ($w === 'offline') update_option('fdz_online', '0');
    elseif ($w === 'zurueck') { update_option('fdz_online', '0'); fdz_zuruecksetzen(); }
    elseif ($w === 'pruefen') fdz_pruefen();
    set_transient('fdz_meldung', $m === '' ? 'Erledigt.' : $m, 60);
    wp_safe_redirect(admin_url('admin.php?page=fischland')); exit;
});
function fdz_knopf($was, $text, $haupt = true) {
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block;margin:0 8px 8px 0">';
    wp_nonce_field('fdz');
    echo '<input type="hidden" name="action" value="fdz"><input type="hidden" name="was" value="' . esc_attr($was) . '"><button class="button ' . ($haupt ? 'button-primary button-hero' : '') . '">' . esc_html($text) . '</button></form>';
}
function fdz_verwaltung() {
    $ein = fdz_eingerichtet(); $on = get_option('fdz_online') === '1'; $z = fdz_zahl(); $m = get_option('fdz_pruefung', []);
    echo '<div class="wrap" style="max-width:760px;font-size:15px"><h1>Fischland entdecken ' . esc_html(FDZ_VER) . '</h1>';
    if ($t = get_transient('fdz_meldung')) { delete_transient('fdz_meldung'); echo '<div class="notice ' . ($t === 'Erledigt.' ? 'notice-success' : 'notice-error') . '"><p>' . esc_html($t) . '</p></div>'; }
    echo '<div class="card" style="max-width:none"><h2>1. Hauptadresse einrichten</h2>';
    if ($ein) echo '<p>✓ Fertig. Die Seite liegt unter <a href="' . esc_url(fdz_host()) . '/" target="_blank">' . esc_html(fdz_host()) . '</a>, WordPress bleibt im Ordner ' . esc_html(fdz_pfad()) . '.</p>';
    else { echo '<p>Dieser Knopf sorgt dafür, dass die Seite direkt unter ' . esc_html(fdz_host()) . ' erscheint. Fremde sehen danach zunächst nur „Hier entsteht gerade etwas Neues“.</p>'; fdz_knopf('einrichten', 'Hauptadresse einrichten'); }
    echo '</div><div class="card" style="max-width:none"><h2>2. Ansehen</h2><p>Mit diesem Link siehst nur du die fertige Seite, auch auf dem Handy:</p><p><a class="button button-hero" target="_blank" href="' . esc_url(fdz_vorschau_link()) . '">Seite ansehen</a></p>';
    if ($ein) { $l = fdz_host() . '/app.apk?vorschau=' . get_option('fdz_schluessel'); echo '<p>Die Android-App lädst du mit diesem Link direkt auf dein Handy. Du kannst ihn dir per Mail oder WhatsApp schicken:</p><p><input type="text" readonly onclick="this.select()" style="width:100%" value="' . esc_attr($l) . '"></p>'; }
    echo '</div>';
    echo '<div class="card" style="max-width:none"><h2>3. Für alle öffnen</h2>';
    if ($on) { echo '<p>✓ Die Seite ist online. Jeder kann sie sehen.</p>'; fdz_knopf('offline', 'Wieder verstecken', false); }
    else { echo '<p>Erst drücken, wenn das Impressum stimmt und dir alles gefällt.</p>'; fdz_knopf('online', 'Seite online schalten'); }
    echo '</div><div class="card" style="max-width:none"><h2>Besucher</h2><p><b>' . (int) $z['heute'] . '</b> heute, <b>' . (int) $z['gesamt'] . '</b> insgesamt</p></div>';
    echo '<div class="card" style="max-width:none"><h2>Daten</h2><ul>';
    foreach ($m as $k => $v) echo '<li>' . ($v === 'ok' ? '✓ ' : '') . esc_html($k) . ($v === 'ok' ? '' : ': ' . esc_html($v)) . '</li>';
    echo '</ul>'; fdz_knopf('pruefen', 'Neu prüfen', false); if ($ein) fdz_knopf('zurueck', 'Hauptadresse zurücksetzen', false); echo '</div></div>';
}
