<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://products.wijnberg.dev
 * @since      1.0.0
 *
 * @package    Wdevs_Filter_Order_History
 * @subpackage Wdevs_Filter_Order_History/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Wdevs_Filter_Order_History
 * @subpackage Wdevs_Filter_Order_History/admin
 * @author     Wijnberg Developments <contact@wijnberg.dev>
 */
class Wdevs_Filter_Order_History_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * @since 1.0.3
	 */
	const AJAX_ACTION_FOOTER_RATED = 'wdevs_filter_order_history_footer_rated';

	/**
	 * @since 1.0.3
	 */
	const AJAX_NONCE_ACTION_FOOTER_RATED = 'wdevs-filter-order-history-footer-rated-nonce';

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';

		if ( $page === 'wc-settings' && $tab === 'wdevs_foh' ) {
			wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/wdevs-filter-order-history-admin.js', array('jquery', 'jquery-ui-sortable', 'jquery-blockui'), $this->version, false );
			
			wp_localize_script( $this->plugin_name, 'wdevs_foh_admin', array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( Wdevs_Filter_Order_History_Woocommerce::AJAX_NONCE_ACTION ),
				'update_order_action' => Wdevs_Filter_Order_History_Woocommerce::AJAX_ACTION_UPDATE_ORDER
			) );
		}

	}

	/**
	 * @since 1.0.0
	 */
	public function add_action_links( $actions ) {
		$links = array(
			'<a href="' . admin_url( 'admin.php?page=wc-settings&tab=wdevs_foh' ) . '">' . __( 'Settings', 'filter-order-history-for-woocommerce' ) . '</a>',
		);

		$actions = array_merge( $actions, $links );

		return $actions;
	}

	/**
	 * Hide the WooCommerce rating footer on the OrderFinder settings tab.
	 *
	 * @since 1.0.3
	 */
	public function hide_woocommerce_footer_text( $display ) {
		return Wdevs_Filter_Order_History_Woocommerce::is_settings_page() ? false : $display;
	}

	/**
	 * Change the admin footer text on OrderFinder settings pages.
	 *
	 * @see WC_Admin::admin_footer_text()
	 *
	 * @since 1.0.3
	 */
	public function admin_footer_text( $footer_text ) {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! Wdevs_Filter_Order_History_Woocommerce::is_settings_page() ) {
			return $footer_text;
		}

		if ( get_option( 'wdevs_filter_order_history_admin_footer_text_rated' ) ) {
			return '<span id="footer-thankyou">' . esc_html__( 'Thank you for using OrderFinder - Filter Order History for WooCommerce.', 'filter-order-history-for-woocommerce' ) . '</span>';
		}

		$footer_text = sprintf(
			/* translators: 1: OrderFinder - Filter Order History for WooCommerce 2: five stars */
			__( 'If you like %1$s please leave us a %2$s rating. A huge thanks in advance!', 'filter-order-history-for-woocommerce' ),
			sprintf( '<strong>%s</strong>', esc_html__( 'OrderFinder - Filter Order History for WooCommerce', 'filter-order-history-for-woocommerce' ) ),
			'<a href="https://wordpress.org/support/plugin/filter-order-history-for-woocommerce/reviews/?rate=5#new-post" target="_blank" rel="noopener" class="wdevs-filter-order-history-rating-link" aria-label="' . esc_attr__( 'five star', 'filter-order-history-for-woocommerce' ) . '" data-rated="' . esc_attr__( 'Thanks :)', 'filter-order-history-for-woocommerce' ) . '">&#9733;&#9733;&#9733;&#9733;&#9733;</a>'
		);

		$script = "
			(function() {
				'use strict';
				var ratingLink = document.querySelector('a.wdevs-filter-order-history-rating-link');
				if (!ratingLink) {
					return;
				}

				ratingLink.addEventListener('click', function(e) {
					var formData = new FormData();
					formData.append('action', '" . esc_js( self::AJAX_ACTION_FOOTER_RATED ) . "');
					formData.append('nonce', '" . esc_js( wp_create_nonce( self::AJAX_NONCE_ACTION_FOOTER_RATED ) ) . "');

					fetch('" . esc_js( admin_url( 'admin-ajax.php' ) ) . "', {
						method: 'POST',
						body: formData,
						credentials: 'same-origin'
					});

					if (e.currentTarget.parentElement) {
						e.currentTarget.parentElement.textContent = e.currentTarget.getAttribute('data-rated');
					}
				});
			})();
		";

		$handle = 'wdevs-filter-order-history-admin-footer-rating';
		wp_register_script( $handle, '', array(), $this->version, true );
		wp_enqueue_script( $handle );
		wp_add_inline_script( $handle, $script );

		return '<span id="footer-thankyou">' . $footer_text . '</span>';
	}

	/**
	 * Remember that the current user clicked the footer rating link.
	 *
	 * @since 1.0.3
	 */
	public function wdevs_filter_order_history_footer_rated_action() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), self::AJAX_NONCE_ACTION_FOOTER_RATED ) ) {
			wp_die( -1 );
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( -1 );
		}

		update_option( 'wdevs_filter_order_history_admin_footer_text_rated', 1 );
		wp_die();
	}

}
