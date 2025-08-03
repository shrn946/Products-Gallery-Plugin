<?php
/*
Plugin Name: Products Gallery Plugin
Description: Loads specific JS and CSS files without changing their file path.
Version: 1.0
Author: WP Desing Lab
*/

defined('ABSPATH') || exit;

add_action('wp_enqueue_scripts', 'custom_assets_loader_plugin_scripts');

function custom_assets_loader_plugin_scripts() {
    $plugin_url = plugin_dir_url(__FILE__);

    // CSS
    wp_enqueue_style('main-base-css', $plugin_url . 'css/main.css');

    // Google Fonts (external)
    wp_enqueue_style('custom-google-fonts', 'https://fonts.googleapis.com/css?family=Playfair+Display:400,700', [], null);

    // JS
    wp_enqueue_script('custom-imagesloaded', $plugin_url . 'js/imagesloaded.pkgd.min.js', [], null, true);
    wp_enqueue_script('custom-anime', $plugin_url . 'js/anime.min.js', [], null, true);
    wp_enqueue_script('custom-main', $plugin_url . 'js/main.js', ['custom-imagesloaded', 'custom-anime'], null, true);
}


add_shortcode('products_gallery', 'custom_products_gallery_shortcode');

function custom_products_gallery_shortcode($atts) {
    if (is_admin()) return '';

    ob_start();

    $atts = shortcode_atts(array(
        'limit'    => 10,
        'category' => '',
        'ids'      => '',
        'featured' => 'false',
        'on_sale'  => 'false',
    ), $atts, 'products_gallery');

    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => intval($atts['limit']),
        'post_status'    => 'publish',
    );

    // Show products by IDs
    if (!empty($atts['ids'])) {
        $ids = array_map('intval', explode(',', $atts['ids']));
        $args['post__in'] = $ids;
        $args['orderby'] = 'post__in';
    }

    // Show products from specific categories
    if (!empty($atts['category'])) {
        $args['tax_query'][] = array(
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => array_map('sanitize_title', explode(',', $atts['category'])),
        );
    }

    // Show only featured products
    if ($atts['featured'] === 'true') {
        $args['tax_query'][] = array(
            'taxonomy' => 'product_visibility',
            'field'    => 'name',
            'terms'    => 'featured',
            'operator' => 'IN',
        );
    }

    // Show only on-sale products
    if ($atts['on_sale'] === 'true') {
        $product_ids_on_sale = wc_get_product_ids_on_sale();
        if (!empty($product_ids_on_sale)) {
            $args['post__in'] = !empty($args['post__in']) ?
                array_intersect($args['post__in'], $product_ids_on_sale) :
                $product_ids_on_sale;
        } else {
            $args['post__in'] = array(0); // Force empty result if no products on sale
        }
    }

    $loop = new WP_Query($args);
    ?>
    <div class="outer-six">
        <main>
            <div class="content">
                <div class="grid">
                    <?php if ($loop->have_posts()) : ?>
                        <?php while ($loop->have_posts()) : $loop->the_post(); global $product; ?>
                            <div class="grid__item">
                                <div class="product">
                                    <div class="product__bg"></div>
                                    <img class="product__img" src="<?php echo esc_url(get_the_post_thumbnail_url(get_the_ID(), 'full')); ?>" alt="<?php the_title_attribute(); ?>" />
                                    <h2 class="product__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                                    <h3 class="product__subtitle">
                                        <?php
                                        if (!$product) $product = wc_get_product(get_the_ID());
                                        echo $product ? $product->get_price_html() : '';
                                        ?>
                                    </h3>
                                    <div class="product__description">
                                        <div class="ex"><?php echo esc_html(wp_strip_all_tags(get_the_excerpt())); ?></div>
                                        <div class="bt-m">
                                            <a href="<?php the_permalink(); ?>" class="btn">View Product</a>
                                        </div>
                                    </div>
                                    <div class="product__price"></div>
                                </div>
                            </div>
                        <?php endwhile; wp_reset_postdata(); ?>
                    <?php else : ?>
                        <p>No products found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <?php

    return ob_get_clean();
}



add_action('admin_menu', 'shortcode_instructions_menu');

function shortcode_instructions_menu() {
    add_options_page(
        'Product Shortcode Help',
        'Product Shortcodes',
        'manage_options',
        'product-shortcodes-help',
        'render_shortcode_instructions_page'
    );
}

function render_shortcode_instructions_page() {
    ?>
    <div class="wrap">
    <h2>How to Use the <code>[products_gallery]</code> Shortcode</h2>

    <p>This shortcode lets you display WooCommerce products in a custom grid layout. You can control what products appear by using the attributes listed below.</p>

    <h3>Available Attributes</h3>
    <table class="widefat fixed striped">
        <thead>
            <tr>
                <th>Attribute</th>
                <th>Description</th>
                <th>Example</th>
                <th>Default</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><code>limit</code></td>
                <td>Number of products to display</td>
                <td><code>limit="8"</code></td>
                <td><code>10</code></td>
            </tr>
            <tr>
                <td><code>category</code></td>
                <td>Comma-separated slugs of product categories</td>
                <td><code>category="tshirts,hoodies"</code></td>
                <td><code>""</code> (All products)</td>
            </tr>
            <tr>
                <td><code>ids</code></td>
                <td>Comma-separated product IDs to display</td>
                <td><code>ids="23,45,90"</code></td>
                <td><code>""</code></td>
            </tr>
            <tr>
                <td><code>featured</code></td>
                <td>Show only featured products</td>
                <td><code>featured="true"</code></td>
                <td><code>false</code></td>
            </tr>
            <tr>
                <td><code>on_sale</code></td>
                <td>Show only products currently on sale</td>
                <td><code>on_sale="true"</code></td>
                <td><code>false</code></td>
            </tr>
        </tbody>
    </table>

    <h3>Usage Examples</h3>
    <ul>
        <li><strong>Show all products (default):</strong><br>
            <code>[products_gallery]</code>
        </li>
        <li><strong>Limit to 5 products:</strong><br>
            <code>[products_gallery limit="5"]</code>
        </li>
        <li><strong>Products from a category:</strong><br>
            <code>[products_gallery category="tshirts"]</code>
        </li>
        <li><strong>Specific product IDs:</strong><br>
            <code>[products_gallery ids="23,45,67"]</code>
        </li>
        <li><strong>Only featured products:</strong><br>
            <code>[products_gallery featured="true"]</code>
        </li>
        <li><strong>Only on-sale products:</strong><br>
            <code>[products_gallery on_sale="true"]</code>
        </li>
        <li><strong>Featured + Category + Limit:</strong><br>
            <code>[products_gallery featured="true" category="shoes" limit="4"]</code>
        </li>
        <li><strong>On Sale + Product IDs:</strong><br>
            <code>[products_gallery on_sale="true" ids="12,34,56"]</code>
        </li>
    </ul>

    <h3>Notes</h3>
    <ul>
        <li>If both <code>ids</code> and <code>on_sale</code> are used, only matching IDs that are on sale will be shown.</li>
        <li>If no products match the criteria, it will show: <strong>"No products found."</strong></li>
    </ul>
</div>

    <?php
}
