<?php
/**
 * Plugin Name: Ecole Globale SEO & Speed Fixes
 * Description: Fixes image alt text, removes Product schema from posts,
 *              fixes httpss:// typos, improves Core Web Vitals.
 * Version:     1.0.0
 * Author:      Ecole Globale Dev Team
 *
 * INSTALLATION: Upload this file to wp-content/plugins/ecole-seo-fixes/
 *               then activate from WP Admin → Plugins.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class EcoleGlobaleSEOFixes {

    public function __construct() {
        // Schema fixes
        add_action( 'wp_head', [ $this, 'remove_product_schema_from_posts' ], 1 );
        add_filter( 'rank_math/json_ld', [ $this, 'clean_rankmath_schema' ], 99, 2 );

        // Fix httpss:// typos in output
        add_action( 'template_redirect', [ $this, 'start_output_buffer' ] );
        add_action( 'shutdown', [ $this, 'end_output_buffer' ] );

        // Image alt text improvement
        add_filter( 'the_content', [ $this, 'fix_image_alt_text' ], 20 );
        add_filter( 'wp_get_attachment_image_attributes', [ $this, 'fix_attachment_alt' ], 10, 3 );

        // Enqueue performance JS
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_performance_assets' ], 5 );

        // Dequeue Google Optimize
        add_action( 'wp_enqueue_scripts', [ $this, 'dequeue_deprecated_scripts' ], 99 );

        // Critical CSS inline for above-fold
        add_action( 'wp_head', [ $this, 'output_critical_css' ], 2 );

        // WPForms dedup
        add_filter( 'wpforms_frontend_assets_header', [ $this, 'wpforms_single_load' ] );
    }


    /* ------------------------------------------------------------------
       REMOVE PRODUCT SCHEMA FROM BLOG POSTS
       (Product schema belongs on product pages, not editorial articles)
       ------------------------------------------------------------------ */
    public function remove_product_schema_from_posts() {
        if ( ! is_single() ) return;
        // RankMath and inline Product schemas are stripped via output buffer below
    }

    public function clean_rankmath_schema( $data, $jsonld ) {
        if ( ! is_single() ) return $data;

        foreach ( $data as $key => $entity ) {
            // Remove Product schema from blog posts
            if ( isset( $entity['@type'] ) && $entity['@type'] === 'Product' ) {
                unset( $data[ $key ] );
            }
            // Remove duplicate Article schemas (we output one clean one in functions.php)
            if ( isset( $entity['@type'] ) && $entity['@type'] === 'Article' ) {
                unset( $data[ $key ] );
            }
        }
        return $data;
    }


    /* ------------------------------------------------------------------
       OUTPUT BUFFER — Fix httpss:// typos and clean inline scripts
       ------------------------------------------------------------------ */
    public function start_output_buffer() {
        ob_start( [ $this, 'process_output' ] );
    }

    public function process_output( $buffer ) {
        // Fix httpss:// typo throughout all output
        $buffer = str_replace( 'httpss://', 'https://', $buffer );

        // Remove Google Optimize script (deprecated Sept 2023)
        $buffer = preg_replace(
            '/<script[^>]*src=["\'][^"\']*googleoptimize\.com[^"\']*["\'][^>]*>.*?<\/script>/is',
            '<!-- Google Optimize removed: deprecated -->',
            $buffer
        );

        // Remove duplicate JSON-LD Product schema blocks from inline output
        $buffer = preg_replace_callback(
            '/<script type=["\']application\/ld\+json["\']>(.*?)<\/script>/is',
            function( $matches ) {
                $json = @json_decode( $matches[1], true );
                if ( $json && isset( $json['@type'] ) && $json['@type'] === 'Product' ) {
                    return '<!-- Product schema removed from blog post -->';
                }
                // Fix httpss in JSON-LD too
                $cleaned = str_replace( 'httpss://', 'https://', $matches[0] );
                return $cleaned;
            },
            $buffer
        );

        // Remove the second/third duplicate Article JSON-LD blocks
        // (keep only the first one — our clean one from functions.php)
        $article_count = 0;
        $buffer = preg_replace_callback(
            '/<script type=["\']application\/ld\+json["\']>(.*?)<\/script>/is',
            function( $matches ) use ( &$article_count ) {
                $json = @json_decode( $matches[1], true );
                if ( $json ) {
                    $type = $json['@type'] ?? ( $json['@graph'][0]['@type'] ?? '' );
                    if ( $type === 'Article' ) {
                        $article_count++;
                        if ( $article_count > 1 ) {
                            return '<!-- Duplicate Article schema removed -->';
                        }
                    }
                }
                return $matches[0];
            },
            $buffer
        );

        return $buffer;
    }

    public function end_output_buffer() {
        if ( ob_get_level() > 0 ) {
            ob_end_flush();
        }
    }


    /* ------------------------------------------------------------------
       FIX IMAGE ALT TEXT
       Applies descriptive alt text to known school images
       ------------------------------------------------------------------ */
    private function get_school_alt_map() {
        return [
            'ecole-globale-boarding-school-in-india'  => 'Ecole Globale International Girls School campus in Dehradun, Uttarakhand',
            'the-doon-school'                         => 'The Doon School campus on Mall Road, Dehradun — India\'s top boys boarding school',
            'bishop-cotton-school'                    => 'Bishop Cotton School buildings in Shimla, Himachal Pradesh — founded 1859',
            'Welham-Girls-School-in-india'            => 'Welham Girls School campus in Dalanwala, Dehradun',
            'MAYO-COLLEGE'                            => 'Mayo College heritage campus in Ajmer, Rajasthan — 187 acres',
            'THE-ASIAN-SCHOOL'                        => 'The Asian School campus in Vasant Vihar, Dehradun',
            'WOODSTOCK-SCHOOL'                        => 'Woodstock School on the Landour hills above Mussoorie, Uttarakhand',
            'JAIN-INTERNATIONAL-RESIDENTIAL-SCHOOL'  => 'Jain International Residential School 350-acre campus in Kanakapura, Karnataka',
            'THE-LAWRENCE-SCHOOL'                    => 'The Lawrence School Sanawar on the Kasauli hills, Himachal Pradesh',
            'GOOD-SHEPHERD-INTERNATIONAL-SCHOOL'     => 'Good Shepherd International School 150-acre campus in the Nilgiri hills, Ooty',
            'CANADIAN-INTERNATIONAL-SCHOOL'          => 'Canadian International School campus in Yelahanka, Bengaluru',
            'STONEHILL-INTERNATIONAL-SCHOOL'         => 'Stonehill International School campus in Jala Hobli, Bengaluru',
            'THE-INTERNATIONAL-SCHOOL'               => 'The International School Bangalore (TISB) campus near Whitefield',
            'KODAIKANAL-INTERNATIONAL-SCHOOL'        => 'Kodaikanal International School campus at Seven Roads Junction, Kodaikanal',
            'THE-AGA-KHAN-ACADEMY'                   => 'The Aga Khan Academy campus in Maheshwaram, Hyderabad',
            'SHAYADRI-SCHOOL'                        => 'Sahyadri School on Tiwai Hill near Pune, Maharashtra',
            'RISHI-VALLEY-SCHOOL-1'                  => 'Rishi Valley School campus in Chittoor District, Andhra Pradesh — founded 1926',
            'TRIO-WORLD-ACADEMY'                     => 'Trio World Academy campus in Sahakar Nagar, Bengaluru',
            'HEBRON-SCHOOL'                          => 'Hebron School at Lushington Hall, Ooty, Tamil Nadu — founded 1899',
            'SREENIDHI-INTERNATIONAL-SCHOOL'         => 'Sreenidhi International School campus near Moinabad, Hyderabad',
            'CANDOR-INTERNATIONAL-SCHOOL'            => 'Candor International School campus near Electronic City, Bengaluru',
        ];
    }

    public function fix_image_alt_text( $content ) {
        $alt_map = $this->get_school_alt_map();

        foreach ( $alt_map as $filename_key => $descriptive_alt ) {
            // Match img tags containing this filename
            $content = preg_replace_callback(
                '/<img([^>]*src=["\'][^"\']*' . preg_quote( $filename_key, '/' ) . '[^"\']*["\'][^>]*)>/i',
                function( $matches ) use ( $descriptive_alt ) {
                    $tag = $matches[0];
                    // Replace generic/empty alt with descriptive alt
                    if ( preg_match( '/alt=["\']["\']/', $tag ) || preg_match( '/alt=["\'][^"\']{0,30}["\']/', $tag ) ) {
                        $tag = preg_replace( '/alt=["\'][^"\']*["\']/', 'alt="' . esc_attr( $descriptive_alt ) . '"', $tag );
                    } elseif ( strpos( $tag, 'alt=' ) === false ) {
                        $tag = str_replace( '<img', '<img alt="' . esc_attr( $descriptive_alt ) . '"', $tag );
                    }
                    return $tag;
                },
                $content
            );
        }
        return $content;
    }

    public function fix_attachment_alt( $attr, $attachment, $size ) {
        $alt_map = $this->get_school_alt_map();
        $filename = basename( get_attached_file( $attachment->ID ) );

        foreach ( $alt_map as $key => $alt ) {
            if ( strpos( $filename, $key ) !== false ) {
                if ( empty( $attr['alt'] ) || strlen( $attr['alt'] ) < 20 ) {
                    $attr['alt'] = $alt;
                }
                break;
            }
        }
        return $attr;
    }


    /* ------------------------------------------------------------------
       ENQUEUE PERFORMANCE ASSETS
       ------------------------------------------------------------------ */
    public function enqueue_performance_assets() {
        // Deregister old OWL Carousel (we load it conditionally in ec-performance.js)
        wp_deregister_script( 'owl-carousel' );

        // Enqueue our performance JS (defer)
        wp_enqueue_script(
            'ecole-performance',
            get_stylesheet_directory_uri() . '/assets/js/ec-performance.js',
            [ 'jquery' ],
            '1.0.0',
            true // load in footer
        );
    }


    /* ------------------------------------------------------------------
       DEQUEUE DEPRECATED SCRIPTS
       ------------------------------------------------------------------ */
    public function dequeue_deprecated_scripts() {
        // Google Optimize — deprecated by Google
        wp_dequeue_script( 'google-optimize' );

        if ( is_single() ) {
            // Unused OceanWP components on blog posts
            wp_dequeue_script( 'ow-magnific-popup' );
            wp_dequeue_script( 'ow-flickity' );
            wp_dequeue_script( 'ow-perfect-scrollbar' );
            wp_dequeue_script( 'oceanwp-slider' );
            wp_dequeue_script( 'oceanwp-lightbox' );
        }
    }


    /* ------------------------------------------------------------------
       CRITICAL ABOVE-FOLD CSS
       Only styles needed before first paint — reduces render-blocking time
       ------------------------------------------------------------------ */
    public function output_critical_css() {
        if ( ! is_single() ) return;
        ?>
<style id="ecole-critical-css">
/* Critical above-fold styles — inlined to avoid render block */
body{font-family:Roboto,sans-serif;font-weight:300;font-size:16px;color:#212529;line-height:1.5;margin:0}
#site-header{position:sticky;top:0;z-index:999;background:#fff}
#site-logo img{max-width:250px;height:auto}
.entry-title{font-size:24px;font-family:Quicksand,sans-serif;line-height:1.5;margin:0 0 16px}
.thumbnail img{width:100%;height:auto;display:block}
/* Prevent layout shift for form */
.wpforms-form{min-height:220px}
/* Prevent CLS from images */
img{height:auto}
/* Breadcrumb */
.ec-breadcrumb{font-size:13px;padding:8px 0;color:#888;margin-bottom:8px}
.ec-breadcrumb a{color:#888;text-decoration:none}
/* Above-fold content area */
#content-wrap{max-width:1200px;margin:0 auto;padding:20px 15px}
</style>
        <?php
    }


    /* ------------------------------------------------------------------
       WPFORMS — Ensure assets load only once
       ------------------------------------------------------------------ */
    public function wpforms_single_load( $load ) {
        // WPForms already deduplicates by default; this ensures the filter is clean
        return $load;
    }
}

new EcoleGlobaleSEOFixes();
