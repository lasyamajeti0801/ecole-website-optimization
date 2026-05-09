# Ecole Globale — Page Speed & SEO Fix Implementation Guide
# ============================================================
# All fixes for: ecoleglobale.com/blog/top-21-boarding-schools-in-india/
# Prepared: May 2026
# ============================================================

## FILES IN THIS PACKAGE

| File | Purpose |
|------|---------|
| functions-fixes.php | Add to child theme functions.php |
| ec-performance.js | Upload to theme's /assets/js/ folder |
| ecole-seo-fixes-plugin.php | Upload as a WordPress plugin |
| htaccess-additions.txt | Add to .htaccess (above WordPress block) |

---

## STEP-BY-STEP INSTALLATION

### STEP 1 — Install the Plugin
1. Create folder: wp-content/plugins/ecole-seo-fixes/
2. Copy ecole-seo-fixes-plugin.php into that folder
3. Go to WP Admin → Plugins → Activate "Ecole Globale SEO & Speed Fixes"

### STEP 2 — Add to Child Theme functions.php
1. Open: wp-content/themes/oceanwp-child/functions.php
2. Copy the entire contents of functions-fixes.php
3. Paste at the BOTTOM of your child theme's functions.php (before the closing ?>)
4. Save

### STEP 3 — Upload Performance JS
1. Create folder: wp-content/themes/oceanwp-child/assets/js/
2. Copy ec-performance.js into that folder
3. The functions.php snippet already enqueues it automatically

### STEP 4 — Update .htaccess
1. Open: public_html/.htaccess (via cPanel File Manager or FTP)
2. Open htaccess-additions.txt
3. Copy ALL lines from htaccess-additions.txt
4. Paste ABOVE the "# BEGIN WordPress" line in your .htaccess
5. Save

### STEP 5 — LiteSpeed Cache Settings (WP Admin)
Go to WP Admin → LiteSpeed Cache → and apply these settings:

**Page Optimization tab:**
- CSS Minify: ON
- CSS Combine: ON
- JS Minify: ON
- JS Combine: ON
- Load JS Deferred: ON
- Critical CSS: ON (enable and let it generate per page)
- Remove Google Fonts: OFF (we handle display=swap ourselves)

**Media tab:**
- Lazy Load Images: ON
- Add Missing Image Dimensions: ON
- WebP Replacement: ON (already working — keep ON)
- Responsive Placeholder: ON

**Cache tab:**
- Enable Cache: ON
- Cache Logged-in Users: OFF
- Cache Commenters: OFF
- Login Cookies: leave default

**CDN tab (optional but recommended):**
- Enable CDN: ON if you have Cloudflare or BunnyCDN set up

---

## MANUAL FIXES REQUIRED IN WORDPRESS ADMIN

### Fix 1 — Author Consistency
Go to: WP Admin → Posts → Top 21 Boarding Schools → Edit
- Change the Post Author to "Sakshi Padiyar" (consistent with byline)
- Update the RankMath Author field to "Sakshi Padiyar"
- Remove "Nupur Mathur" from any author meta

### Fix 2 — RankMath Schema Settings
Go to: WP Admin → RankMath → Titles & Meta → Posts
- Disable the "Product" schema type for Posts (set to "Article")
- Enable "Article" schema only
- The plugin (Step 1) also strips Product schema automatically as a backup

### Fix 3 — Fix httpss:// in RankMath Settings
Go to: WP Admin → RankMath → General Settings → Webmaster Tools
- Check all URLs for "httpss://" and correct to "https://"
- The output buffer in the plugin fixes these on the fly, but fix at source too

### Fix 4 — Google Optimize Removal
Go to: WP Admin → Your GTM plugin or theme settings
- Remove any Google Optimize container ID
- If using GTM: log into tagmanager.google.com and remove the Optimize tag
- Google officially deprecated Optimize in September 2023

### Fix 5 — Tawk.to Plugin Settings
If using a Tawk.to WordPress plugin:
- Go to WP Admin → Tawk.to settings
- Disable "Load on page load" if the option exists
- Our ec-performance.js handles deferred loading

### Fix 6 — WPForms — Remove Duplicate Form Instances
In the page editor (Gutenberg or Classic):
- The enquiry form appears 4 times: header area, sidebar, footer, and modal
- Keep ONLY the sidebar instance and the modal instance
- Remove the header/top-of-page form instance
- Remove the duplicate footer form instance
- The modal (omw-15025) should use the same form — this is fine

---

## EXPECTED IMPROVEMENTS AFTER ALL FIXES

| Metric | Before | Expected After |
|--------|--------|---------------|
| PageSpeed (Mobile) | ~42/100 | 70–80/100 |
| PageSpeed (Desktop) | ~65/100 | 88–95/100 |
| LCP | ~4.5s | <2.5s |
| TBT (Total Blocking Time) | ~800ms | <200ms |
| CLS | ~0.15 | <0.1 |
| Page Weight (initial load) | ~5MB | ~1.5MB |
| JS loaded on page load | ~600KB | ~280KB |
| SEO Score (RankMath) | 71/100 | 88–92/100 |
| Structured Data Errors | 4 errors | 0 errors |

---

## VALIDATION CHECKLIST

After implementing all fixes, test with:

1. Google PageSpeed Insights: https://pagespeed.web.dev/
   → Target: Mobile > 70, Desktop > 90

2. Google Rich Results Test: https://search.google.com/test/rich-results
   → Should show: Article, FAQPage, BreadcrumbList — all valid
   → Should NOT show: Product schema errors

3. Schema Markup Validator: https://validator.schema.org/
   → Enter page URL → Should show 0 errors

4. Google Search Console → Core Web Vitals
   → Check for LCP, CLS, INP improvements after 28-day data collection

5. GTmetrix: https://gtmetrix.com/
   → Target: Grade B or above on first test (Grade A after CDN)

6. Broken Link Check:
   → Search page source for "httpss://" — should return 0 results

---

## NOTES FOR DEVELOPER

- The output buffer approach (process_output method in plugin) catches any
  remaining httpss:// instances that RankMath or theme code outputs dynamically.

- The JSON-LD in functions-fixes.php will only run on single post pages (is_single()).
  RankMath's conflicting schemas are suppressed via the rank_math/json_ld filter.

- The ec-performance.js OWL Carousel section uses matchMedia to avoid loading
  Owl on desktop. This alone saves ~32KB JS + ~15KB CSS on desktop.

- The Tawk.to widget ID in ec-performance.js (692969ae0d028919595450a1/1jb4s9l3s)
  was extracted from the original page source. Verify it matches your current
  Tawk.to widget ID in your Tawk.to dashboard.

- LiteSpeed Cache's Critical CSS feature will automatically extract and inline
  above-fold CSS once enabled. The critical CSS we output via PHP is a baseline
  that helps before LiteSpeed's AI-generated critical CSS kicks in.

---

Prepared by: Internship SEO/Dev Audit — May 2026
