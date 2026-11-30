<?php
	
	namespace ElementPack\Modules\UserRegister;
	
	use ElementPack\Base\Element_Pack_Module_Base;
	
	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	} // Exit if accessed directly
	
	class Module extends Element_Pack_Module_Base {
		
		public function get_name() {
			return 'user-register';
		}
		
		public function get_widgets() {
			
			$widgets = [
				'User_Register',
			];
			
			return $widgets;
		}
		
		/**
		 * Validates and then completes the new user signup process if all went well.
		 *
		 * @param string $email The new user's email address
		 * @param string $first_name The new user's first name
		 * @param string $last_name The new user's last name
		 *
		 * @return \WP_Error         The id of the user that was created, or error if failed.
		 */
		protected function element_pack_register_user( $email, $password, $is_password_required, $first_name, $last_name, $terms ) {
			$errors = new \WP_Error();
			
			// Email address is used as both username and email. It is also the only
			// parameter we need to validate
			if ( ! is_email( $email ) ) {
				$errors->add( 'email', __( 'The email address you entered is not valid.', 'bdthemes-element-pack-lite' ) );
				
				return $errors;
			}
			
			if ( username_exists( $email ) || email_exists( $email ) ) {
				$errors->add( 'email_exists', __( 'An account exists with this email address.', 'bdthemes-element-pack-lite' ) );
				
				return $errors;
			}
			
			if ( ! empty( $is_password_required ) && empty( $password ) ) {
				$errors->add( 'empty_password', __( 'Please enter password.', 'bdthemes-element-pack-lite' ) );
				
				return $errors;
			}
			
			/** Recaptcha*/
			// The nonce is verified by element_pack_do_register_user() before this runs.
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Verified in element_pack_do_register_user().
			$post_id   = isset($_REQUEST['page_id']) ? (int) $_REQUEST['page_id'] : 0;
			$widget_id = isset($_REQUEST['widget_id']) ? sanitize_text_field( wp_unslash( $_REQUEST['widget_id'] ) ) : 0;
			
			if ( $this->is_recaptcha_required( $post_id, $widget_id, 'show_recaptcha_checker', 'bdt-user-register' ) ) {
				$gRecaptcha = isset($_REQUEST['g-recaptcha-response']) ? sanitize_text_field( wp_unslash($_REQUEST['g-recaptcha-response']) ) : '';
				if ( ! apply_filters( 'element_pack_google_recaptcha_validation', $gRecaptcha ) ) {
					$errors->add( 'recaptcha_invalid', __( 'reCAPTCHA is invalid!.', 'bdthemes-element-pack-lite' ) );
					
					return $errors;
				}
				
			}
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
			
			if ( empty( $is_password_required ) ) {
				$password = wp_generate_password( 12, false );
			}
			
			// Generate the password so that the subscriber will have to check email...
			
			$user_data = array(
				'user_login' => $email,
				'user_email' => $email,
				'user_pass'  => $password,
				'first_name' => $first_name,
				'last_name'  => $last_name,
				'nickname'   => $first_name,
				'meta_input' => [ 'accepted_terms' => $terms ]
			);
			
			$user_data = apply_filters( 'elementor_pack_user_register_insert_data', $user_data );
			
			
			$result = wp_insert_user( $user_data );
			$notify = 'both';
			
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook, fired deliberately.
			do_action( 'edit_user_created_user', $result, $notify );
			
			return $result;
		}


		
		
		/**
		 * Handles the registration of a new user.
		 * @return [type] [description]
		 */
		public function element_pack_do_register_user() {
			
			check_ajax_referer( 'ajax-login-nonce', 'security' );
			
			if ( isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] == 'POST' ) {
				if ( ! get_option( 'users_can_register' ) ) {
					// Registration closed, display error
					echo wp_json_encode(
						[
							'registered' => false,
							'message'    => __( 'Registering new users is currently not allowed.', 'bdthemes-element-pack-lite' )
						] );
				} else {
					
					$post_id   = isset($_REQUEST['page_id']) ? (int) $_REQUEST['page_id'] : 0;
					$widget_id = isset($_REQUEST['widget_id']) ? sanitize_text_field( wp_unslash( $_REQUEST['widget_id'] ) ) : 0;

					$terms = isset($_REQUEST['user_terms']) ? sanitize_text_field( wp_unslash( $_REQUEST['user_terms'] ) ) : '';
					
					$settings = $this->get_request_form_settings( $post_id, $widget_id, 'bdt-user-register' );
					
					$email                = isset($_REQUEST['email']) ? sanitize_email( wp_unslash( $_REQUEST['email'] ) ) : '';
					// The password is intentionally left unfiltered and slashed: wp-login.php, wp_signon()
					// and this plugin's ajax login all check the slashed form, so hashing the unslashed
					// one locked out passwords containing ' " or \. wp_insert_user() hashes it as given.
					// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw, slashed password, as wp_signon() checks it.
					$password             = isset( $_REQUEST['password'] ) && is_string( $_REQUEST['password'] ) ? $_REQUEST['password'] : NULL;
					// Whether the form has a password field comes from the saved form, never from the
					// request: otherwise anyone could set the password of an account created for an
					// e-mail address they do not own on a form that only asks for the address.
					$is_password_required = ( is_array( $settings ) && isset( $settings['is_needed_password_input'] ) && 'yes' === $settings['is_needed_password_input'] ) ? 'yes' : '';
					$first_name           = isset($_REQUEST['first_name']) ? sanitize_text_field( wp_unslash( $_REQUEST['first_name'] ) ) : '';
					$last_name            = isset($_REQUEST['last_name']) ? sanitize_text_field( wp_unslash( $_REQUEST['last_name'] ) ) : '';
					
					$result = $this->element_pack_register_user( $email, $password, $is_password_required, $first_name, $last_name, $terms );
					
					if ( is_wp_error( $result ) ) {
						// Parse errors into a string and append as parameter to redirect
						$errors = $result->get_error_message();
						echo wp_json_encode( [ 'registered' => false, 'message' => $errors ] );
					} else {
						// Success
						/* translators: %s: Site name */
						$message = sprintf( __( 'You have successfully registered to <strong>%s</strong>.', 'bdthemes-element-pack-lite' ), get_bloginfo( 'name' ) );
						
						
						if ( isset( $settings['auto_login_after_register'] ) && $settings['auto_login_after_register'] == 'yes' ) {
							$user = get_user_by( 'email', $email );
							wp_set_current_user( $user->ID );
							wp_set_auth_cookie( $user->ID );
							
							// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook, fired deliberately.
							do_action( 'wp_login', $user->user_login, $user );
						}

						echo wp_json_encode( [ 'registered' => true, 'message' => $message ] );
						die();
						
					}
				}
				exit;
			}
		}
		
		public function __construct() {
			parent::__construct();
			
			add_action( 'wp_ajax_nopriv_element_pack_ajax_register', [ $this, 'element_pack_do_register_user' ] );
		}
	}
