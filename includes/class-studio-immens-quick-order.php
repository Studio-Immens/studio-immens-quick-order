<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://studioimmens.com
 * @since      1.0.0
 *
 * @package    SIQO_Plugin
 * @subpackage SIQO_Plugin/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    SIQO_Plugin
 * @subpackage SIQO_Plugin/includes
 * @author     Mauro Arnone - Studio Immens <info@studioimmens.com>
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
class SIQO_Plugin {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      SIQO_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'STUDIO_IMMENS_QUICK_ORDER_VERSION' ) ) {
			$this->version = STUDIO_IMMENS_QUICK_ORDER_VERSION;
		} else {
			$this->version = '1.0.0';
		}
		$this->plugin_name = 'studio-immens-quick-order';

		$this->load_dependencies();
		$this->set_locale();
		SIQO_Management::init();
		SIQO_Documents::init();
		SIQO_Table_Sessions::init();
		SIQO_Plan_Layout::init();
		SIQO_Term_Surcharge::init();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - SIQO_Loader. Orchestrates the hooks of the plugin.
	 * - SIQO_i18n. Defines internationalization functionality.
	 * - SIQO_Admin. Defines all hooks for the admin area.
	 * - SIQO_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {

		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-studio-immens-quick-order-loader.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-studio-immens-quick-order-i18n.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-meta-db.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-settings.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-management.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-cashier.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-documents.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-table-sessions.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-plan-layout.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-term-surcharge.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-siqo-audit.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/siqo-payment-tenders.php';

		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-studio-immens-quick-order-admin.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/studio-immens-quick-order-admin.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-studio-immens-quick-order-public.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/studio-immens-quick-order-public.php';

		$this->loader = new SIQO_Loader();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the SIQO_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {
		// WordPress loads plugin translations automatically since 4.6.
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {

		$plugin_admin = new SIQO_Admin( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {

		$plugin_public = new SIQO_Public( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    SIQO_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}
}
