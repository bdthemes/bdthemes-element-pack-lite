<?php

namespace ElementPack;

use Elementor\Plugin;
use ElementPack\Includes\Element_Pack_WPML;
use Elementor\Core\Kits\Documents\Kit;
use ElementPack\Includes\ElementPack_FB_Access_Token_Generator_Control;
use ElementPack\Includes\ElementPack_JSON_File_Upload_Control;
use ElementPack\Includes\SVG_Support;
use ElementPack\Includes\Pro_Widget_Map;

if (!defined('ABSPATH')) {
    exit;
} // Exit if accessed directly


/**
 * Main class for element pack
 */
class Element_Pack_Loader {

    /**
     * @var Element_Pack_Loader
     */
    private static $_instance;
    public $_modules_manager;

    public $elements_data = [
        'sections' => [],
        'columns'  => [],
        'widgets'  => [],
    ];

    private function get_upload_dir() {
        return trailingslashit(wp_upload_dir()['basedir']) . 'element-pack/minified/';
    }

    private function get_upload_url() {
        return trailingslashit(wp_upload_dir()['baseurl']) . 'element-pack/minified/';
    }

    /**
     * @return string
     * @deprecated
     *
     */
    public function get_version() {
        return BDTEP_VER;
    }

    /**
     * return active theme
     */
    public function get_theme() {
        return wp_get_theme();
    }

    /**
     * Throw error on object clone
     *
     * The whole idea of the singleton design pattern is that there is a single
     * object therefore, we don't want the object to be cloned.
     *
     * @return void
     * @since 1.0.0
     */
    public function __clone() {
        // Cloning instances of the class is forbidden
        _doing_it_wrong(__FUNCTION__, esc_html__('Cheatin&#8217; huh?', 'bdthemes-element-pack-lite'), '1.6.0');
    }

    /**
     * Disable unserializing of the class
     *
     * @return void
     * @since 1.0.0
     */
    public function __wakeup() {
        // Unserializing instances of the class is forbidden
        _doing_it_wrong(__FUNCTION__, esc_html__('Cheatin&#8217; huh?', 'bdthemes-element-pack-lite'), '1.6.0');
    }

    /**
     * @return Plugin
     */

    public static function elementor() {
        return Plugin::$instance;
    }

    /**
     * @return Element_Pack_Loader
     */
    public static function instance() {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }

        return self::$_instance;
    }


    /**
     * we loaded module manager + admin php from here
     * @return [type] [description]
     */
    private function _includes() {

        $live_copy        = element_pack_option('live-copy', 'element_pack_other_settings', 'off');
        $template_library = element_pack_option('template-library', 'element_pack_other_settings', 'off');
        $duplicator       = element_pack_option('duplicator', 'element_pack_other_settings', 'off');

        // Admin settings controller
        require_once BDTEP_ADMIN_PATH . 'module-settings.php';
        // React admin dashboard: REST API layer + dashboard mount
        require_once BDTEP_INC_PATH . 'react-admin-init.php';
        //Assets Manager
        require_once 'admin/optimizer/asset-minifier-manager.php';

        // Dynamic Select control
        require_once BDTEP_INC_PATH . 'controls/select-input/dynamic-select-input-module.php';
        require_once BDTEP_INC_PATH . 'controls/select-input/dynamic-select.php';

        // Global Controls
        require_once BDTEP_PATH . 'traits/global-widget-controls.php';
        require_once BDTEP_PATH . 'traits/global-swiper-controls.php';
        require_once BDTEP_PATH . 'traits/global-mask-controls.php';
        require_once BDTEP_PATH . 'traits/global-controls-functions.php';

        // json upload support for wordpress
        require_once BDTEP_INC_PATH . 'class-json-file-upload-control.php';
        // svg support for full wordpress site
        require_once BDTEP_INC_PATH . 'class-svg-support.php';
        // Keeps UIkit component attributes out of content saved by users without unfiltered_html
        require_once BDTEP_INC_PATH . 'class-content-guard.php';
        Includes\Content_Guard::init();
        // Suggested privacy policy text for the cookies the widgets set
        require_once BDTEP_INC_PATH . 'class-privacy.php';
        Includes\Privacy::init();
        // Loads UIkit/helper only where Element Pack is used, combines per-page assets
        require_once BDTEP_INC_PATH . 'class-asset-cache.php';
        require_once BDTEP_INC_PATH . 'class-page-assets.php';
        Includes\Asset_Cache::init();
        Includes\Page_Assets::init();
        // All modules loading from here
        require_once BDTEP_INC_PATH . 'modules-manager.php';
        // wpml compatibility class for wpml support
        require_once BDTEP_INC_PATH . 'class-elements-wpml-compatibility.php';
        // For changelog file parse
        require_once BDTEP_INC_PATH . 'class-parsedown.php';

        // Live copy paste from demo website
        if ($live_copy == 'on') {
            require_once BDTEP_INC_PATH . 'live-copy/class-live-copy.php';
        }

        // register the elementor template loading widget in widgets
        require_once BDTEP_INC_PATH . 'widgets/elementor-template.php';

        // Facebook access token generator control for editor
        require_once BDTEP_INC_PATH . 'class-fb-access-token-generator-control.php';

        require_once BDTEP_INC_PATH . 'class-google-recaptcha.php';

        if ($duplicator == 'on') {
            require_once BDTEP_INC_PATH . 'class-duplicator.php';
        }

        // Rooten theme header footer compatibility
        if ('Rooten' === $this->get_theme()->name or 'Rooten' === $this->get_theme()->parent_theme) {
            if (!class_exists('RootenCustomTemplate')) {
                require_once BDTEP_INC_PATH . 'class-rooten-theme-compatibility.php';
            }
        }

		/**
		 * Editor template library
		 */
		if ( ! defined( 'BDTEP_CH' ) and $template_library == 'on' ) {
			require_once BDTEP_INC_PATH . 'template-library/editor/init.php';
			require_once BDTEP_INC_PATH . 'template-library/template-library-base.php';
			require_once BDTEP_INC_PATH . 'template-library/editor/manager/api.php';
		}
    }

    /**
     * Autoloader function for all classes files
     *
     * @param  [type] class [description]
     *
     * @return [type]        [description]
     */
    public function autoload($class) {
        if (0 !== strpos($class, __NAMESPACE__)) {
            return;
        }


        $class_to_load = $class;

        if (!class_exists($class_to_load)) {
            $filename = strtolower(
                preg_replace(
                    ['/^' . __NAMESPACE__ . '\\\/', '/([a-z])([A-Z0-9])/', '/_/', '/\\\/'],
                    ['', '$1-$2', '-', DIRECTORY_SEPARATOR],
                    $class_to_load
                )
            );

            $filename = BDTEP_PATH . $filename . '.php';

            if (is_readable($filename)) {
                include($filename);
            }
        }
    }

    /**
     * Register Popper 2 and Tippy 6 for the Tooltip extension and the tooltip widgets.
     *
     * Some themes (Hairly, Bootstrap 4 themes) load Popper 1 under the plain "popper"
     * handle and the global `window.Popper`. Tippy 6 needs Popper 2's `createPopper`, so
     * either one broke every tooltip with "createPopper is not a function": a theme
     * that registered "popper" first made WordPress drop ours, and a theme global loaded
     * in between replaced ours before Tippy read it. So the libraries use our own
     * handles, Tippy depends on Popper, and Tippy is handed our Popper 2 while the
     * theme's `window.Popper` is put back for the theme's own code.
     *
     * The old "popper" and "tippyjs" handles stay as aliases for code that still
     * enqueues them; when a theme already owns one, the theme keeps it.
     *
     * @return void
     */
    public static function register_tooltip_scripts() {
        if (wp_script_is('bdt-tippyjs', 'registered')) {
            return;
        }

        wp_register_script('bdt-popper', BDTEP_ASSETS_URL . 'vendor/js/popper.min.js', [], BDTEP_VER, true);
        wp_add_inline_script('bdt-popper', 'window.bdtPopperPrev=window.Popper;', 'before');
        wp_add_inline_script('bdt-popper', 'window.bdtPopper=window.Popper;if(window.bdtPopperPrev){window.Popper=window.bdtPopperPrev;}', 'after');

        wp_register_script('bdt-tippyjs', BDTEP_ASSETS_URL . 'vendor/js/tippy.all.min.js', ['jquery', 'bdt-popper'], BDTEP_VER, true);
        wp_add_inline_script('bdt-tippyjs', 'window.bdtPopperPrev=window.Popper;window.Popper=window.bdtPopper;', 'before');
        wp_add_inline_script('bdt-tippyjs', 'if(window.bdtPopperPrev){window.Popper=window.bdtPopperPrev;}', 'after');

        wp_register_script('popper', false, ['bdt-popper'], BDTEP_VER, true);
        wp_register_script('tippyjs', false, ['bdt-tippyjs'], BDTEP_VER, true);
    }

    /**
     * Register all script that need for any specific widget on call basis.
     * @return [type] [description]
     */
    public function register_site_scripts() {

        $suffix       = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';
        $api_settings = get_option('element_pack_api_settings');

        if ( element_pack_is_widget_enabled( 'social-share' ) ) {
			wp_register_script( 'goodshare', BDTEP_ASSETS_URL . 'vendor/js/goodshare.min.js', [ 'jquery' ], '6.3.0', true );
		}
        if (element_pack_is_widget_enabled('progress-pie')) {
            wp_register_script('aspieprogress', BDTEP_ASSETS_URL . 'vendor/js/jquery-asPieProgress.min.js', ['jquery'], '0.4.7', true);
        }
        if (element_pack_is_widget_enabled('cookie-consent')) {
            wp_register_script('cookieconsent', BDTEP_ASSETS_URL . 'vendor/js/cookieconsent.min.js', ['jquery'], '3.1.0', true);
        }
        if (element_pack_is_widget_enabled('static-grid-tab')) {
            wp_register_script('gridtab', BDTEP_ASSETS_URL . 'vendor/js/gridtab.min.js', ['jquery'], '2.1.1', true);
        }
        if (element_pack_is_widget_enabled('user-register') or element_pack_is_widget_enabled('contact-form')) {
            wp_register_script('recaptcha', 'https://www.google.com/recaptcha/api.js', ['jquery'], '2.0', true);
        }
        if (element_pack_is_widget_enabled('open-street-map')) {
            wp_register_script('leaflet', BDTEP_ASSETS_URL . 'vendor/js/leaflet.min.js', ['jquery'], '1.9.4', true);
        }
        if (element_pack_is_widget_enabled('panel-slider')) {
            wp_register_script('bdt-parallax', BDTEP_ASSETS_URL . 'vendor/js/parallax.min.js', ['jquery'], '3.1.0', true);
        }
        if (element_pack_is_widget_enabled('image-magnifier')) {
            wp_register_script('imagezoom', BDTEP_ASSETS_URL . 'vendor/js/jquery.imagezoom.min.js', ['jquery'], BDTEP_VER, true);
        }
        if (element_pack_is_widget_enabled('logo-grid')) {
            self::register_tooltip_scripts();
        }
        //advanced-image-gallery
        if (element_pack_is_widget_enabled('custom-gallery') or element_pack_is_widget_enabled('tutor-lms-course-grid')) {
            wp_register_script('tilt', BDTEP_ASSETS_URL . 'vendor/js/vanilla-tilt.min.js', ['jquery'], '1.8.1', true);
        }
        if (element_pack_is_widget_enabled('reading-progress')) {
            wp_register_script('progressHorizontal', BDTEP_ASSETS_URL . 'vendor/js/jquery.progressHorizontal.min.js', ['jquery'], '2.0.2', true);
            // wp_register_script('progressScroll', BDTEP_ASSETS_URL . 'vendor/js/jquery.progressScroll.min.js', ['jquery'], '2.0.2', true);
        }
        if (element_pack_is_widget_enabled('image-compare')) {
            wp_register_script('image-compare-viewer', BDTEP_ASSETS_URL . 'vendor/js/image-compare-viewer.min.js', ['jquery'], '1.6.2', true);
        }
        if (element_pack_is_widget_enabled('business-hours')) {
            // The Business Hours widget lists 'jclock' in get_script_depends(), and
            // its module script bails with "jclock library is not loaded" when the
            // plugin is missing. The library ships with the plugin but the handle
            // was never registered, so the dynamic clock never ran.
            wp_register_script('jclock', BDTEP_ASSETS_URL . 'vendor/js/jquery.jclock.min.js', ['jquery'], '2.4.3', true);
        }
        if (element_pack_is_widget_enabled('calendly')) {
            wp_register_script('calendly', BDTEP_ASSETS_URL . 'vendor/js/calendly.min.js', ['jquery'], '0.0.1', true);
        }

        if ( element_pack_is_widget_enabled( 'review-card' )
			or element_pack_is_widget_enabled( 'review-card-carousel' )
			or element_pack_is_widget_enabled( 'testimonial-grid' ) ) {
			wp_register_script( 'ep-text-read-more-toggle', BDTEP_ASSETS_URL . 'vendor/js/ep-text-read-more-toggle.min.js', ['jquery', 'bdt-uikit'], BDTEP_VER, true );
		}
    }

    public function register_site_styles() {
        $direction_suffix = is_rtl() ? '.rtl' : '';

        // third party widget css
        if (element_pack_is_widget_enabled('image-magnifier')) {
            wp_register_style('imagezoom', BDTEP_ASSETS_URL . 'css/imagezoom' . $direction_suffix . '.css', [], BDTEP_VER);
        }

        /**
         * ?TODO: Need to separate wc widget css
         */
        wp_register_style('ep-tutor-lms', BDTEP_ASSETS_URL . 'css/ep-tutor-lms.css', [], BDTEP_VER);
        // Vendor style register
        wp_register_style('tippy', BDTEP_ASSETS_URL . 'css/tippy.css', [], BDTEP_VER);
    }

    /**
     * Loading site related style from here.
     * @return [type] [description]
     */
    public function enqueue_site_styles() {

        $direction_suffix = is_rtl() ? '.rtl' : '';

        wp_register_style('bdt-uikit', BDTEP_ASSETS_URL . 'css/bdt-uikit' . $direction_suffix . '.css', [], '3.21.7');
        wp_register_style('ep-helper', BDTEP_ASSETS_URL . 'css/ep-helper.css', [], BDTEP_VER);

        // On the front end these are pulled in by the widgets that need them (see
        // Includes\Page_Assets). Only the editor preview needs them up front.
        if (Includes\Page_Assets::is_editor()) {
            wp_enqueue_style('bdt-uikit');
            wp_enqueue_style('ep-helper');
        }
    }


    /**
     * Registers UIkit and the helper script. They are enqueued by the widgets that
     * need them, and always in the editor preview.
     * @return [type] [description]
     */
    public function enqueue_site_scripts() {

        $suffix           = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';

		wp_register_script('bdt-uikit', BDTEP_ASSETS_URL . 'js/bdt-uikit.min.js', ['jquery'], '3.21.7', true);
		wp_register_script('element-pack-helper', BDTEP_ASSETS_URL . 'js/common/helper.min.js', ['jquery', 'bdt-uikit'], BDTEP_VER, true);

        if (Includes\Page_Assets::is_editor()) {
            wp_enqueue_script('bdt-uikit');

            // With the Asset Manager on, the editor's combined bundle already holds the helper.
            if (!element_pack_is_asset_optimization_enabled()) {
                wp_enqueue_script('element-pack-helper');
            }
        }


        $script_config = [
            'ajaxurl'       => admin_url('admin-ajax.php'),
            'nonce'         => wp_create_nonce('element-pack-site'),
            'data_table'    => [
                'language' => [
                    /* translators: %s: DataTables placeholder replaced with the page length dropdown. */
                    'lengthMenu' => sprintf(esc_html_x('Show %s Entries', 'DataTable String', 'bdthemes-element-pack-lite'), '_MENU_'),
                    /* translators: 1: First entry number on the page. 2: Last entry number on the page. 3: Total number of entries. */
                    'info'       => sprintf(esc_html_x('Showing %1$s to %2$s of %3$s entries', 'DataTable String', 'bdthemes-element-pack-lite'), '_START_', '_END_', '_TOTAL_'),
                    'search'     => esc_html_x('Search :', 'DataTable String', 'bdthemes-element-pack-lite'),
                    'paginate'   => [
                        'previous' => esc_html_x('Previous', 'DataTable String', 'bdthemes-element-pack-lite'),
                        'next'     => esc_html_x('Next', 'DataTable String', 'bdthemes-element-pack-lite'),
                    ],
                ],
            ],
            'contact_form'  => [
                'sending_msg' => esc_html_x('Sending message please wait...', 'Contact Form String', 'bdthemes-element-pack-lite'),
                'captcha_nd'  => esc_html_x('Invisible captcha not defined!', 'Contact Form String', 'bdthemes-element-pack-lite'),
                'captcha_nr'  => esc_html_x('Could not get invisible captcha response!', 'Contact Form String', 'bdthemes-element-pack-lite'),

            ],
            'mailchimp'     => [
                'subscribing' => esc_html_x('Subscribing you please wait...', 'Mailchimp String', 'bdthemes-element-pack-lite'),
            ],
            'search'        => [ 
                'more_result'   => esc_html_x( 'More Results', 'Search Widget String', 'bdthemes-element-pack-lite' ),
                'search_result' => esc_html_x( 'SEARCH RESULT', 'Search Widget String', 'bdthemes-element-pack-lite' ),
                'not_found'     => esc_html_x( 'not found', 'Search Widget String', 'bdthemes-element-pack-lite' ),
            ],
            'words_limit'     => [ 
				'read_more' => esc_html_x( '[read more]', 'Read More String', 'bdthemes-element-pack-lite' ),
				'read_less' => esc_html_x( '[read less]', 'Read Less String', 'bdthemes-element-pack-lite' ),
			],
            'elements_data' => $this->elements_data,
        ];


        // localize for user login widget ajax login script

        // if (!defined('ICL_LANGUAGE_CODE')) {
        //  define('ICL_LANGUAGE_CODE', null);
        // }
        // ICL_LANGUAGE_CODE = '';
        // TODO Language dynamic for ajax call

        wp_localize_script(
            'bdt-uikit',
            'element_pack_ajax_login_config',
            array(
                'ajaxurl'        => admin_url('admin-ajax.php'),
                'language'       => substr(get_locale(), 0, 2),
                'loadingmessage' => esc_html_x('Sending user info, please wait...', 'User Login and Register', 'bdthemes-element-pack-lite'),
                'unknownerror'   => esc_html_x('Unknown error, make sure access is correct!', 'User Login and Register', 'bdthemes-element-pack-lite'),
            )
        );

        $script_config = apply_filters('element_pack/frontend/localize_settings', $script_config);

        // TODO for editor script
        wp_localize_script('bdt-uikit', 'ElementPackConfig', $script_config);
    }

    public function enqueue_editor_scripts() {

        $suffix = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';

		wp_register_script(
            'element-pack',
            BDTEP_ASSETS_URL . 'js/ep-editor' . $suffix . '.js',
            [
                'backbone-marionette',
                'elementor-common-modules',
                'elementor-editor-modules',
            ],
            BDTEP_VER,
            true
        );

		wp_enqueue_script( 'element-pack' );

        $localize_data = [
            'pro_installed'  => element_pack_pro_installed(),
            'promotional_widgets'   => [],
            'elementPackDynamicTags' => [
                'enabled' => true,
                'isProActive' => element_pack_pro_installed(),
                'upgradeUrl' => 'https://elementpack.pro/pricing/',
                'proFeatures' => [
                    'title' => esc_html__('Element Pack Pro', 'bdthemes-element-pack-lite'),
                    'content' => esc_html__('Unlock advanced dynamic content features with Element Pack Pro. Access dozens of dynamic tags to create more personalized and dynamic sites.', 'bdthemes-element-pack-lite'),
                    'upgradeText' => esc_html__('Upgrade to Pro', 'bdthemes-element-pack-lite')
                ]
            ]
        ];

        if (!element_pack_pro_installed()) {
            $pro_widget_map = new Pro_Widget_Map();
            $localize_data['promotional_widgets'] = $pro_widget_map->get_pro_widget_map();
        }

        wp_localize_script(
            'element-pack',
            'ElementPackConfig',
            $localize_data
        );

        // $locale_settings = [
        //  'i18n' => [],
        //  'urls' => [
        //      'modules' => BDTEP_MODULES_URL,
        //  ],
        // ];

        // $locale_settings = apply_filters( 'element_pack/editor/localize_settings', $locale_settings );

        // wp_localize_script(
        //  'element-pack',
        //  'ElementPackConfig',
        //  $locale_settings
        // );f
    }

    /**
     * Load editor editor related style from here
     * @return [type] [description]
     */
    public function enqueue_preview_styles() {

        wp_enqueue_style('ep-preview', BDTEP_ASSETS_URL . 'css/ep-preview.css', '', BDTEP_VER);
    }


    public function enqueue_editor_styles() {

        wp_register_style('ep-editor', BDTEP_ASSETS_URL . 'css/ep-editor.css', '', BDTEP_VER);
        wp_enqueue_style('ep-editor');
    }


    public function enqueue_minified_css() {

        $upload_dir = $this->get_upload_dir() . 'css/ep-styles.css';
        $version    = get_option('element-pack-minified-asset-manager-version');

        if (element_pack_is_asset_optimization_enabled() && file_exists($upload_dir)) {
            $upload_url = $this->get_upload_url() . 'css/ep-styles.css';
            wp_register_style('ep-styles', $upload_url, [], $version);
        } else {
            wp_register_style('ep-styles', BDTEP_URL . 'assets/css/ep-styles.css', [], BDTEP_VER);
        }

        // Widgets list this as a style dependency, so it is registered in both modes.
        wp_register_style('ep-font', BDTEP_ASSETS_URL . 'css/ep-font.css', [], BDTEP_VER);

		/**
		 * Must load into Editor for Extension Support
		 * 
		 * by U-011
		 */
		if ( Element_Pack_Loader::elementor()->preview->is_preview_mode() || Element_Pack_Loader::elementor()->editor->is_edit_mode() ) {
			wp_enqueue_style( 'ep-styles' );
		}
    }

    public function enqueue_minified_js() {
        $suffix = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';

        $upload_dir = $this->get_upload_dir() . 'js/ep-scripts.js';
        $version    = get_option('element-pack-minified-asset-manager-version');

        if (element_pack_is_asset_optimization_enabled() && file_exists($upload_dir)) {
            $upload_url = $this->get_upload_url() . 'js/ep-scripts.js';

            wp_register_script('ep-scripts', $upload_url, ['jquery'], $version, true);
        } else {
            wp_register_script('ep-scripts', BDTEP_URL . 'assets/js/ep-scripts' . $suffix . '.js', ['jquery'], BDTEP_VER, true);
        }

		/**
		 * Must load into Editor for Extension Support
		 * 
		 * by U-011
		 */
		if ( Element_Pack_Loader::elementor()->preview->is_preview_mode() || Element_Pack_Loader::elementor()->editor->is_edit_mode() ) {
			wp_enqueue_script( 'ep-scripts' );
		}
    }

    /**
     * Callback to shortcodes template
     * @param array $atts attributes for shortcode.
     */
    public function shortcode_template($atts) {

        $atts = shortcode_atts(
            array(
                'id' => '',
            ),
            $atts,
            'rooten_custom_template'
        );

        $id = !empty($atts['id']) ? intval($atts['id']) : '';

        if (empty($id)) {
            return '';
        }

        // Shortcode attributes are author-controlled: only render what the viewer may read.
        // Passes false for $with_css to keep this shortcode's existing output unchanged.
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor renders and escapes this document markup itself; escaping again would corrupt the output.
        return element_pack_render_template($id, false);
    }


    /**
     * Add element_pack_ajax_login() function with wp_ajax_nopriv_ function
     * @return [type] [description]
     */
    public function element_pack_ajax_login_init() {
        // Enable the user with no privileges to run element_pack_ajax_login() in AJAX
        add_action('wp_ajax_nopriv_element_pack_ajax_login', [$this, "element_pack_ajax_login"]);
    }

    /**
     * For ajax login
     * @return [type] [description]
     */
    public function element_pack_ajax_login() {
        // First check the nonce, if it fails the function will break
        check_ajax_referer('ajax-login-nonce', 'bdt-user-login-sc');

        // Nonce is checked, get the POST data and sign user on
        $access_info                  = [];
        $access_info['user_login']    = !empty($_POST['user_login']) ? sanitize_text_field(wp_unslash($_POST['user_login'])) : "";
        // The password is deliberately passed through untouched: unslashing or
        // sanitizing it would corrupt legitimate credentials. This mirrors how
        // wp_signon() reads $_POST['pwd'] in wp-login.php.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw password required by wp_signon().
        $access_info['user_password'] = !empty($_POST['user_password']) ? $_POST['user_password'] : "";
        $access_info['remember']      = !empty($_POST['rememberme']) ? true : false;
        $user_signon                  = wp_signon($access_info, false);

        if (!is_wp_error($user_signon)) {
            echo wp_json_encode(
                [
                    'loggedin' => true,
                    'message'  => esc_html_x('Login successful, Redirecting...', 'User Login and Register', 'bdthemes-element-pack-lite')
                ]
            );
        } else {
            echo wp_json_encode(
                [
                    'loggedin' => false,
                    'message'  => esc_html_x('Oops! Wrong username or password!', 'User Login and Register', 'bdthemes-element-pack-lite')
                ]
            );
        }

        die();
    }



    // Load WPML compatibility instance
    public function wpml_compatiblity() {
        return Element_Pack_WPML::get_instance();
    }


    /**
     * initialize the category
     * @return void
     */
    public function element_pack_init() {

        $this->_modules_manager = new Manager();

        do_action('bdthemes_element_pack/init');
    }

    function ElementPack_Json_File_Import_register_controls() {
        $controls_manager = Plugin::$instance->controls_manager;
        $controls_manager->register(new ElementPack_JSON_File_Upload_Control());
    }



    function ElementPack_FB_Token_Register_Controls() {

        $controls_manager = Plugin::$instance->controls_manager;
        $controls_manager->register(new ElementPack_FB_Access_Token_Generator_Control());
    }

    /**
     * initialize the category
     * @return [type] [description]
     */
    public function element_pack_category_register() {

        $elementor = Plugin::$instance;

        // Add element category in panel
        $elementor->elements_manager->add_category(BDTEP_SLUG, ['title' => BDTEP_TITLE, 'icon' => 'font']);
    }

    public function element_pack_svg_support() {

        return SVG_Support::get_instance();
    }

    /**
     * Widgets that print another plugin's form. After a failed or non-AJAX
     * submission those plugins print the submitted values back into the form.
     * See escape_form_shortcodes().
     */
    const FORM_WIDGETS = [
        'bdt-contact-form-7',
        'bdt-fluent-forms',
        'bdt-formidable-forms',
        'bdt-forminator-forms',
        'bdt-ninja-form',
        'bdt-we-form',
    ];

    /**
     * `elementor/widget/render_content`: escape the square brackets in the output
     * of FORM_WIDGETS.
     *
     * Elementor output is part of the_content, and core runs do_shortcode() on it
     * afterwards. A visitor's submitted value that the form plugin prints back
     * would otherwise run as a shortcode in the page they get back. The form
     * plugin's own shortcode output is never scanned for shortcodes again. The
     * entities display as the same characters. A site that relies on shortcodes
     * inside form markup can return false from
     * `element_pack/forms/escape_shortcode_brackets`.
     *
     * @param string                 $content Rendered widget HTML.
     * @param \Elementor\Widget_Base $widget  The widget.
     * @return string
     */
    public static function escape_form_shortcodes( $content, $widget ) {
        if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) || ! in_array( $widget->get_name(), self::FORM_WIDGETS, true ) ) {
            return $content;
        }

        if ( ! apply_filters( 'element_pack/forms/escape_shortcode_brackets', true, $widget ) ) {
            return $content;
        }

        return element_pack_escape_shortcode_brackets_in_html( $content );
    }

    private function setup_hooks() {

        add_action('elementor/controls/register', [$this, 'ElementPack_Json_File_Import_register_controls']);
        add_action('elementor/controls/register', [$this, 'ElementPack_FB_Token_Register_Controls']);
        add_action('elementor/elements/categories_registered', [$this, 'element_pack_category_register']);
        add_action('elementor/init', [$this, 'element_pack_init']);

        add_action('elementor/editor/after_enqueue_styles', [$this, 'enqueue_editor_styles']);

        add_action('wp_enqueue_scripts', [$this, 'register_site_styles'], 99999);
        add_action('wp_enqueue_scripts', [$this, 'register_site_scripts'], 99999);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_site_styles'], 99999);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_site_scripts'], 99999);

        add_action('elementor/preview/enqueue_styles', [$this, 'enqueue_preview_styles']);
        add_action('elementor/editor/after_enqueue_scripts', [$this, 'enqueue_editor_scripts']);

        add_filter( 'elementor/widget/render_content', [ __CLASS__, 'escape_form_shortcodes' ], 10, 2 );

        
        // For frontend css load
        add_action('elementor/frontend/after_enqueue_styles', [$this, 'enqueue_minified_css']);
        add_action('elementor/frontend/after_enqueue_scripts', [$this, 'enqueue_minified_js']);


        // Element_Pack_Rooten_Theme_Compatibility registers this same shortcode
        // (with Elementor's CSS enabled) when the Rooten theme is active. Register
        // the generic fallback only when that class is not in play, so the tag has
        // exactly one owner.
        if (!class_exists('\ElementPack\Includes\Element_Pack_Rooten_Theme_Compatibility')) {
            add_shortcode('rooten_custom_template', [$this, 'shortcode_template']);
        }


        // When user not login add this action
        if (!is_user_logged_in()) {
            add_action('elementor/init', [$this, 'element_pack_ajax_login_init']);
        }
    }

	/**
	 * Load files on init
	 */
	public function init() {
		if ( is_admin() ) {
            // Notice class
			require_once BDTEP_ADMIN_PATH . 'admin.php';
			new Admin();

            require_once( BDTEP_ADMIN_PATH . 'admin-biggopti.php' );
		}
	}

    /**
     * Element_Pack_Loader constructor.
     */
    private function __construct() {
        // Register class automatically
        spl_autoload_register([$this, 'autoload']);
        // Include some backend files
        $this->_includes();

        // Finally hooked up all things here
        $this->setup_hooks();

        $svg_support = element_pack_option( 'svg-support', 'element_pack_other_settings', 'on' );

        if ( 'on' === $svg_support ) {
            $this->element_pack_svg_support()->init();
        }

        $this->wpml_compatiblity()->init();

		add_action( 'init', [ $this, 'init' ] );
    }
}

if (!defined('BDTEP_TESTS')) {
    // In tests we run the instance manually.
    Element_Pack_Loader::instance();
}
// handy function for push data
function element_pack_config() {
    return Element_Pack_Loader::instance();
}
