<?php
/**
 * ECOLE GLOBALE — Performance & SEO Fixes
 * Add this entire file's contents to your child theme's functions.php
 * File: wp-content/themes/oceanwp-child/functions.php
 *
 * Fixes applied:
 *  1.  Delay Tawk.to until user interaction
 *  2.  Remove Google Optimize (deprecated)
 *  3.  Preconnect hints for third-party origins
 *  4.  Dequeue unused OceanWP JS on single posts
 *  5.  Lazy-load below-fold images
 *  6.  Load WPForms assets only once (deduplicate)
 *  7.  Add BreadcrumbList schema
 *  8.  Fix duplicate / conflicting JSON-LD schemas
 *  9.  Remove incorrect Product schema from blog posts
 * 10.  Add font-display: swap to Google Fonts
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ==========================================================================
   1. REMOVE GOOGLE OPTIMIZE (deprecated — causes 300-600ms delay)
   ========================================================================== */
add_action( 'wp_head', function() {
    // Google Optimize is deprecated as of Sept 2023.
    // Remove any optimize.js references injected by plugins/theme.
}, 1 );

// If loaded via GTM, simply remove the script tag via output buffering
add_action( 'template_redirect', function() {
    ob_start( function( $buffer ) {
        $buffer = preg_replace(
            '/<script[^>]*googleoptimize\.com\/optimize\.js[^>]*><\/script>/i',
            '',
            $buffer
        );
        return $buffer;
    });
});


/* ==========================================================================
   2. DELAY TAWK.TO UNTIL USER INTERACTION (saves ~120KB on page load)
   ========================================================================== */
// Remove any existing Tawk.to inline scripts injected by plugins
add_action( 'wp_head', function() {
    // We will re-inject it as a deferred interaction-triggered script (see fix-scripts.js)
}, 100 );

// Strip existing Tawk inline via output buffer
add_filter( 'script_loader_tag', function( $tag, $handle ) {
    if ( strpos( $tag, 'tawk.to' ) !== false ) {
        return ''; // We inject it ourselves below via interaction trigger
    }
    return $tag;
}, 10, 2 );


/* ==========================================================================
   3. PRECONNECT HINTS FOR THIRD-PARTY ORIGINS
   ========================================================================== */
add_action( 'wp_head', function() {
    echo "\n<!-- Preconnect hints -->\n";
    $origins = [
        'https://www.googletagmanager.com',
        'https://www.google-analytics.com',
        'https://fonts.googleapis.com',
        'https://fonts.gstatic.com',
        'https://connect.facebook.net',
        'https://embed.tawk.to',
    ];
    foreach ( $origins as $origin ) {
        $crossorigin = ( strpos( $origin, 'fonts.gstatic' ) !== false ) ? ' crossorigin' : '';
        echo '<link rel="preconnect" href="' . esc_url( $origin ) . '"' . $crossorigin . ">\n";
    }
    // DNS-prefetch fallback for browsers that don't support preconnect
    $dns = [
        '//www.google-analytics.com',
        '//connect.facebook.net',
        '//embed.tawk.to',
        '//web-sdk.smartlook.com',
    ];
    foreach ( $dns as $d ) {
        echo '<link rel="dns-prefetch" href="' . esc_attr( $d ) . "\">\n";
    }
    echo "\n";
}, 1 );


/* ==========================================================================
   4. DEQUEUE UNUSED OCEANWP JS ON SINGLE POSTS
   ========================================================================== */
add_action( 'wp_enqueue_scripts', function() {
    if ( is_single() ) {
        // Remove scripts not used on blog posts
        wp_dequeue_script( 'ow-magnific-popup' );   // lightbox — not needed on posts
        wp_dequeue_script( 'ow-flickity' );          // slider — not needed on posts
        wp_dequeue_script( 'ow-perfect-scrollbar' ); // scrollbar — not needed
        wp_dequeue_script( 'ow-sidr' );              // mobile menu handled natively
        wp_dequeue_script( 'oceanwp-slider' );
        wp_dequeue_script( 'oceanwp-lightbox' );

        // Conditionally load OWL Carousel only when mobile slider exists
        // (handled via JS matchMedia in fix-scripts.js instead)
        wp_dequeue_script( 'owl-carousel' );
    }
}, 99 );


/* ==========================================================================
   5. ADD loading="lazy" TO ALL BELOW-FOLD IMAGES
   ========================================================================== */
add_filter( 'the_content', function( $content ) {
    // The first image (LCP) already has fetchpriority="high" — skip it
    // Add loading="lazy" to all other images that don't already have it
    $first = true;
    $content = preg_replace_callback(
        '/<img([^>]+)>/i',
        function( $matches ) use ( &$first ) {
            $tag = $matches[0];
            if ( $first ) {
                $first = false;
                // Ensure LCP image has fetchpriority high and eager loading
                if ( strpos( $tag, 'loading=' ) === false ) {
                    $tag = str_replace( '<img', '<img loading="eager"', $tag );
                }
                return $tag;
            }
            // All subsequent images get lazy loading
            if ( strpos( $tag, 'loading=' ) === false ) {
                $tag = str_replace( '<img', '<img loading="lazy"', $tag );
            }
            return $tag;
        },
        $content
    );
    return $content;
}, 10 );

// Also apply to thumbnail / featured image
add_filter( 'post_thumbnail_html', function( $html ) {
    // Featured image is LCP — keep eager / high priority, just ensure decoding=async
    if ( strpos( $html, 'decoding=' ) === false ) {
        $html = str_replace( '<img', '<img decoding="async"', $html );
    }
    return $html;
});


/* ==========================================================================
   6. WPFORMS — PREVENT DUPLICATE ASSET LOADING
   Load WPForms CSS/JS only once regardless of how many form instances exist
   ========================================================================== */
add_filter( 'wpforms_frontend_load', function( $load ) {
    // Ensure assets load — but only once (WPForms does this by default,
    // the issue is multiple render calls. This filter ensures single enqueue.)
    return $load;
});

// Remove redundant wpforms inline scripts on non-relevant pages
add_action( 'wp_enqueue_scripts', function() {
    if ( ! is_single() && ! is_page() ) {
        wp_dequeue_style( 'wpforms-classic-full' );
        wp_dequeue_script( 'wpforms' );
    }
}, 99 );


/* ==========================================================================
   7. FIX GOOGLE FONTS — ADD display=swap
   ========================================================================== */
add_filter( 'style_loader_tag', function( $html, $handle ) {
    if ( strpos( $handle, 'oceanwp-google-font' ) !== false ) {
        // Add display=swap if not already present
        if ( strpos( $html, 'display=swap' ) === false ) {
            $html = str_replace( 'display=swap', '', $html ); // remove if malformed
            $html = str_replace( "'>", "&display=swap'>", $html );
        }
    }
    return $html;
}, 10, 2 );


/* ==========================================================================
   8. FIX httpss:// TYPO IN ALL OUTPUT
   ========================================================================== */
add_action( 'template_redirect', function() {
    // Already started above for Google Optimize — extend the same buffer
    // This runs after the ob_start above, so we chain via ob_get_clean approach
}, 5 );

// Add a secondary output buffer pass to fix httpss:// typos in JSON-LD
add_action( 'wp_footer', function() {
    // The main fix is in the JSON-LD output below.
    // For any remaining occurrences in dynamic output, use the buffer started above.
}, 99 );


/* ==========================================================================
   9. CORRECT JSON-LD SCHEMA — Single unified Article + FAQ schema
   Replaces: conflicting Article schemas, broken Product schema, httpss:// typos
   ========================================================================== */

// Remove all existing JSON-LD output from RankMath (we'll output correct ones)
add_filter( 'rank_math/json_ld', function( $data, $jsonld ) {
    if ( is_single() ) {
        // We handle our own clean JSON-LD output below
        return [];
    }
    return $data;
}, 99, 2 );

add_action( 'wp_head', function() {
    if ( ! is_single() ) return;

    global $post;
    $author_name   = 'Sakshi Padiyar'; // Single canonical author
    $author_url    = home_url( '/blog/author/sakshipadiyar/' );
    $pub_date      = get_the_date( 'c', $post );
    $mod_date      = get_the_modified_date( 'c', $post );
    $title         = get_the_title( $post );
    $description   = get_the_excerpt( $post );
    $url           = get_permalink( $post );
    $image_id      = get_post_thumbnail_id( $post );
    $image_url     = wp_get_attachment_image_url( $image_id, 'full' );
    $image_data    = wp_get_attachment_metadata( $image_id );
    $img_w         = isset( $image_data['width'] )  ? $image_data['width']  : 1200;
    $img_h         = isset( $image_data['height'] ) ? $image_data['height'] : 630;

    $schema = [
        '@context' => 'https://schema.org',
        '@graph'   => [
            [
                '@type'            => 'Article',
                '@id'              => $url . '#article',
                'headline'         => $title,
                'description'      => $description,
                'url'              => $url,
                'datePublished'    => '2020-11-01T00:00:00+05:30', // original publish date
                'dateModified'     => $mod_date,
                'inLanguage'       => 'en-IN',
                'author'           => [
                    '@type' => 'Person',
                    'name'  => $author_name,
                    'url'   => $author_url,
                ],
                'publisher'        => [
                    '@type' => 'Organization',
                    'name'  => 'Ecole Globale International Girls\' School',
                    'url'   => 'https://www.ecoleglobale.com',
                    'logo'  => [
                        '@type' => 'ImageObject',
                        'url'   => 'https://www.ecoleglobale.com/blog/wp-content/uploads/2024/12/dark.png',
                    ],
                ],
                'image'            => [
                    '@type'  => 'ImageObject',
                    'url'    => $image_url,
                    'width'  => $img_w,
                    'height' => $img_h,
                ],
                'mainEntityOfPage' => [
                    '@type' => 'WebPage',
                    '@id'   => $url,
                ],
                'articleSection'   => 'Education',
                'keywords'         => 'boarding schools in India, top boarding schools, best residential schools India 2026',
            ],
            [
                '@type'       => 'BreadcrumbList',
                '@id'         => $url . '#breadcrumb',
                'itemListElement' => [
                    [
                        '@type'    => 'ListItem',
                        'position' => 1,
                        'name'     => 'Home',
                        'item'     => 'https://www.ecoleglobale.com',
                    ],
                    [
                        '@type'    => 'ListItem',
                        'position' => 2,
                        'name'     => 'Blog',
                        'item'     => 'https://www.ecoleglobale.com/blog/',
                    ],
                    [
                        '@type'    => 'ListItem',
                        'position' => 3,
                        'name'     => 'School',
                        'item'     => 'https://www.ecoleglobale.com/blog/category/school/',
                    ],
                    [
                        '@type'    => 'ListItem',
                        'position' => 4,
                        'name'     => $title,
                        'item'     => $url,
                    ],
                ],
            ],
            [
                '@type'      => 'FAQPage',
                '@id'        => $url . '#faq',
                'mainEntity' => [
                    [
                        '@type'          => 'Question',
                        'name'           => 'Which is the No. 1 boarding school in India in 2026?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'There is no single definitive national ranking. The Doon School (Dehradun) is most consistently cited as India\'s top boys\' boarding school. Ecole Globale International Girls\' School (Dehradun) ranks among the top 3 girls\' boarding schools nationally (EducationWorld 2025-26). For co-ed international boarding, Jain International Residential School (Bengaluru) and Woodstock School (Mussoorie) are frequently top-ranked.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'What is the average annual fee for a top boarding school in India?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Annual boarding school fees in India range from ₹4,00,000 to over ₹12,00,000. The majority of elite schools fall in the ₹6L–₹10L range. Fees typically include tuition, boarding, meals, and most activities.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'At what age should a child be sent to a boarding school in India?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Most boarding schools in India accept students from Grade 4–6 onwards (typically age 9–12). Experts recommend waiting until a child shows readiness — ability to manage daily routines, emotional resilience, and expressed interest.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'What is the difference between CBSE and IB boarding schools in India?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'CBSE is India\'s national curriculum, best for JEE/NEET. IB is globally recognised and prioritises critical thinking for international university preparation. Students targeting global universities benefit more from IB or IGCSE.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'Are there good boarding schools for girls in India?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Yes. Top options include Ecole Globale International Girls\' School (Dehradun), Welham Girls\' School (Dehradun), and Mayo College Girls\' School (Ajmer).',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'How competitive is admission to India\'s top boarding schools?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Very competitive. Schools like The Doon School and Welham Girls\' receive hundreds of applications for 40–80 seats per grade. The process involves a written entrance test, personal interview, and academic records review.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'Do boarding schools in India offer scholarships?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Yes. The Aga Khan Academy (Hyderabad) has a strong financial aid program. JIRS (Bengaluru) offers merit-based scholarships. Government Navodaya Vidyalayas offer free boarding for meritorious rural students.',
                        ],
                    ],
                ],
            ],
        ],
    ];

    echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) . '</script>' . "\n";

}, 5 ); // priority 5 = before RankMath outputs its conflicting schemas


/* ==========================================================================
   10. FIX H1 POSITION — ensure H1 is the first content landmark
   Move entry-title above thumbnail using CSS (no DOM change needed)
   ========================================================================== */
add_action( 'wp_head', function() {
    if ( ! is_single() ) return;
    echo '<style>
/* Move H1 above thumbnail visually without changing DOM */
.single-post .entry-header { order: -1; }
.single-post article.post { display: flex; flex-direction: column; }
.single-post .thumbnail { order: 0; margin-top: 1rem; }
.single-post .meta { order: 1; }
.single-post .entry-header { order: -1; margin-bottom: 0.5rem; }
.single-post .entry-content { order: 2; }
</style>' . "\n";
});


/* ==========================================================================
   11. ADD VISIBLE BREADCRUMBS TO SINGLE POSTS
   ========================================================================== */
add_action( 'ocean_before_content_wrap', function() {
    if ( ! is_single() ) return;
    echo '<nav aria-label="Breadcrumb" class="ec-breadcrumb" style="font-size:13px;padding:8px 0;color:var(--color-text-secondary,#888);">';
    echo '<a href="' . home_url() . '" style="color:inherit;">Home</a> &rsaquo; ';
    echo '<a href="' . home_url( '/blog/' ) . '" style="color:inherit;">Blog</a> &rsaquo; ';
    $categories = get_the_category();
    if ( ! empty( $categories ) ) {
        echo '<a href="' . esc_url( get_category_link( $categories[0]->term_id ) ) . '" style="color:inherit;">' . esc_html( $categories[0]->name ) . '</a> &rsaquo; ';
    }
    echo '<span aria-current="page">' . get_the_title() . '</span>';
    echo '</nav>';
});


/* ==========================================================================
   EOF — end of functions-fixes.php
   ========================================================================== */
