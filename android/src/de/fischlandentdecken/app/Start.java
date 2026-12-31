// Fischland entdecken. Copyright 2026 André Knappik. SPDX-License-Identifier: GPL-3.0-or-later
package de.fischlandentdecken.app;

import android.Manifest;
import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.webkit.GeolocationPermissions;
import android.webkit.JavascriptInterface;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceRequest;
import android.webkit.WebResourceResponse;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Toast;
import java.io.ByteArrayInputStream;
import java.io.ByteArrayOutputStream;
import java.io.File;
import java.io.FileInputStream;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.HashMap;
import java.util.Map;

/** Zeigt Fischland entdecken. Holt beim Start den neuesten Stand, sonst gilt der letzte geladene oder der mitgelieferte. */
public class Start extends Activity {
    static final String HOST = "www.fischland-entdecken.de";
    static final String SEITE = "https://" + HOST + "/";
    static final String TEILE = "/blog/wp-content/plugins/fischland-entdecken/assets/";
    static final int STANDORT = 1;
    /** So lange kein frischerer Abruf: nach 30 Minuten im Hintergrund wird neu geladen. */
    static final long FRISCH = 30 * 60 * 1000L;

    private WebView web;
    private GeolocationPermissions.Callback frage;
    private String frageVon;
    private long weg;

    @Override
    protected void onCreate(Bundle b) {
        super.onCreate(b);
        web = new WebView(this);
        web.setBackgroundColor(0);
        setContentView(web);
        WebSettings s = web.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);
        s.setGeolocationEnabled(true);
        s.setAllowFileAccess(false);
        s.setAllowContentAccess(false);
        s.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        s.setSupportMultipleWindows(false);
        if (s.getTextZoom() > 150) s.setTextZoom(150);
        web.addJavascriptInterface(new Bruecke(), "FischlandApp");
        web.setWebViewClient(new Seiten());
        web.setWebChromeClient(new Rahmen());
        if (b == null || web.restoreState(b) == null) web.loadUrl(SEITE);
    }

    @Override
    protected void onSaveInstanceState(Bundle b) {
        super.onSaveInstanceState(b);
        web.saveState(b);
    }

    @Override
    protected void onPause() {
        super.onPause();
        web.onPause();
        weg = System.currentTimeMillis();
    }

    @Override
    protected void onResume() {
        super.onResume();
        web.onResume();
        if (weg > 0 && System.currentTimeMillis() - weg > FRISCH) web.loadUrl(SEITE);
        weg = 0;
    }

    @Override
    protected void onDestroy() {
        web.destroy();
        super.onDestroy();
    }

    @Override
    public void onBackPressed() {
        if (web.canGoBack()) web.goBack();
        else super.onBackPressed();
    }

    private void nachDraussen(Uri u) {
        String s = u.getScheme();
        if (!("https".equals(s) || "http".equals(s) || "tel".equals(s) || "mailto".equals(s) || "geo".equals(s))) return;
        Intent i = new Intent("tel".equals(s) ? Intent.ACTION_DIAL : "mailto".equals(s) ? Intent.ACTION_SENDTO : Intent.ACTION_VIEW, u);
        try {
            startActivity(i);
        } catch (ActivityNotFoundException e) {
            Toast.makeText(this, "Dafür ist auf dem Handy keine App eingerichtet.", Toast.LENGTH_LONG).show();
        }
    }

    /** Teilen-Menü des Handys. */
    class Bruecke {
        @JavascriptInterface
        public void teilen(final String text) {
            runOnUiThread(new Runnable() {
                @Override
                public void run() {
                    Intent i = new Intent(Intent.ACTION_SEND);
                    i.setType("text/plain");
                    i.putExtra(Intent.EXTRA_TEXT, text);
                    startActivity(Intent.createChooser(i, "Teilen mit"));
                }
            });
        }
    }

    class Rahmen extends WebChromeClient {
        @Override
        public void onGeolocationPermissionsShowPrompt(String von, GeolocationPermissions.Callback c) {
            if (!HOST.equals(Uri.parse(von).getHost())) {
                c.invoke(von, false, false);
                return;
            }
            if (checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
                    || checkSelfPermission(Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED) {
                c.invoke(von, true, false);
                return;
            }
            frage = c;
            frageVon = von;
            requestPermissions(new String[]{Manifest.permission.ACCESS_COARSE_LOCATION, Manifest.permission.ACCESS_FINE_LOCATION}, STANDORT);
        }
    }

    @Override
    public void onRequestPermissionsResult(int nr, String[] was, int[] antwort) {
        if (nr != STANDORT || frage == null) return;
        boolean ja = false;
        for (int a : antwort) if (a == PackageManager.PERMISSION_GRANTED) ja = true;
        frage.invoke(frageVon, ja, false);
        frage = null;
    }

    class Seiten extends WebViewClient {
        @Override
        @SuppressWarnings("deprecation")
        public boolean shouldOverrideUrlLoading(WebView v, String url) {
            Uri u = Uri.parse(url);
            if ("https".equals(u.getScheme()) && HOST.equals(u.getHost()) && "/".equals(u.getPath())) return false;
            nachDraussen(u);
            return true;
        }

        @Override
        public WebResourceResponse shouldInterceptRequest(WebView v, WebResourceRequest r) {
            Uri u = r.getUrl();
            if (!HOST.equals(u.getHost()) || !"GET".equals(r.getMethod())) return null;
            String p = u.getPath() == null ? "/" : u.getPath();
            if (r.isForMainFrame() && "/".equals(p)) return antwort("text/html", "utf-8", new ByteArrayInputStream(seite()));
            if (p.startsWith(TEILE)) {
                String n = p.substring(TEILE.length());
                if (n.indexOf('/') < 0) try {
                    return antwort(typ(n), null, getAssets().open(n));
                } catch (IOException e) {
                    return null;
                }
            }
            return null;
        }
    }

    private static WebResourceResponse antwort(String typ, String code, InputStream i) {
        Map<String, String> h = new HashMap<String, String>();
        h.put("Cache-Control", "no-store");
        return new WebResourceResponse(typ, code, 200, "OK", h, i);
    }

    private static String typ(String n) {
        if (n.endsWith(".woff2")) return "font/woff2";
        if (n.endsWith(".jpg")) return "image/jpeg";
        if (n.endsWith(".png")) return "image/png";
        if (n.endsWith(".svg")) return "image/svg+xml";
        return "application/octet-stream";
    }

    /** Läuft nicht im Hauptthread, darf also aufs Netz warten. */
    private byte[] seite() {
        File f = new File(getFilesDir(), "seite.html");
        byte[] s = holen();
        if (s != null) {
            File neu = new File(getFilesDir(), "seite.neu");
            try {
                FileOutputStream o = new FileOutputStream(neu);
                try {
                    o.write(s);
                } finally {
                    o.close();
                }
                neu.renameTo(f);
            } catch (IOException e) {
                neu.delete();
            }
            return fertig(s);
        }
        if (f.isFile() && f.lastModified() > einbau()) try {
            return fertig(alles(new FileInputStream(f)));
        } catch (IOException e) {
            f.delete();
        }
        try {
            return fertig(alles(getAssets().open("seite.html")));
        } catch (IOException e) {
            return new byte[0];
        }
    }

    private long einbau() {
        try {
            return getPackageManager().getPackageInfo(getPackageName(), 0).lastUpdateTime;
        } catch (PackageManager.NameNotFoundException e) {
            return 0;
        }
    }

    private byte[] holen() {
        HttpURLConnection c = null;
        try {
            c = (HttpURLConnection) new URL(SEITE).openConnection();
            c.setConnectTimeout(4000);
            c.setReadTimeout(5000);
            c.setInstanceFollowRedirects(true);
            c.setRequestProperty("User-Agent", "FischlandApp/2.71 Android/" + Build.VERSION.RELEASE);
            if (c.getResponseCode() != 200 || !HOST.equals(c.getURL().getHost())) return null;
            byte[] s = alles(c.getInputStream());
            String t = new String(s, StandardCharsets.UTF_8);
            return t.contains("window.FDZ={") && t.trim().endsWith("</html>") ? s : null;
        } catch (IOException e) {
            return null;
        } finally {
            if (c != null) c.disconnect();
        }
    }

    private static byte[] fertig(byte[] s) {
        String t = new String(s, StandardCharsets.UTF_8);
        t = t.replace("window.FDZ={", "navigator.share=async d=>FischlandApp.teilen(d.text+' '+d.url);window.FDZ={");
        t = t.replace("\"sw\":\"/sw.js\"", "\"sw\":\"\"");
        return t.getBytes(StandardCharsets.UTF_8);
    }

    private static byte[] alles(InputStream i) throws IOException {
        try {
            ByteArrayOutputStream o = new ByteArrayOutputStream();
            byte[] p = new byte[16384];
            int n;
            while ((n = i.read(p)) > 0) {
                o.write(p, 0, n);
                if (o.size() > 8000000) throw new IOException("zu groß");
            }
            return o.toByteArray();
        } finally {
            i.close();
        }
    }
}
