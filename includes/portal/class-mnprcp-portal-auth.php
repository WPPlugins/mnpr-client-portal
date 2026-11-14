<?php
/**
 * Portal login, logout, password reset and My account.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portal authentication screens.
 */
class MNPRCP_Portal_Auth {

	/**
	 * Set while the portal is sending a reset email, so the link points to the portal.
	 *
	 * @var bool
	 */
	private static $sending_reset = false;

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'retrieve_password_notification_email', array( __CLASS__, 'reset_email' ), 10, 4 );
	}

	/**
	 * Login screen.
	 */
	public static function login() {
		$redirect = isset( $_REQUEST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ), '' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

		if ( is_user_logged_in() && MNPRCP_Roles::can_use_portal() ) {
			wp_safe_redirect( $redirect ? $redirect : MNPRCP_Portal::url() );
			exit;
		}

		$error = '';
		$login = '';
		if ( MNPRCP_Portal::is_post() ) {
			$nonce_ok = isset( $_POST['_mnprcp_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mnprcp_nonce'] ) ), 'mnprcp_login' );
			$login    = isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '';
			if ( ! $nonce_ok ) {
				$error = __( 'Your session timed out. Please try again.', 'mnpr-client-portal' );
			} else {
				$user = wp_signon(
					array(
						'user_login'    => $login,
						'user_password' => isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- passwords are not sanitised.
						'remember'      => ! empty( $_POST['rememberme'] ),
					),
					is_ssl()
				);
				if ( is_wp_error( $user ) ) {
					$error = '' === $login
						? __( 'Enter your email address or username and your password.', 'mnpr-client-portal' )
						: __( 'Those details didn\'t match. Check them and try again.', 'mnpr-client-portal' );
				} else {
					wp_safe_redirect( $redirect ? $redirect : MNPRCP_Portal::url() );
					exit;
				}
			}
		}

		MNPRCP_Portal_View::render(
			'login',
			array(
				'title'    => __( 'Log in', 'mnpr-client-portal' ),
				'error'    => $error,
				'login'    => $login,
				'redirect' => $redirect,
				'notice'   => isset( $_GET['reset'] ) ? __( 'Your password has been changed. You can log in now.', 'mnpr-client-portal' ) : ( isset( $_GET['loggedout'] ) ? __( 'You\'ve been logged out.', 'mnpr-client-portal' ) : '' ), // phpcs:ignore WordPress.Security.NonceVerification
			)
		);
	}

	/**
	 * Log out (POST only, so links can't log people out by accident).
	 */
	public static function logout() {
		if ( MNPRCP_Portal::is_post() && isset( $_POST['_mnprcp_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mnprcp_nonce'] ) ), 'mnprcp_logout' ) ) {
			wp_logout();
			MNPRCP_Portal::redirect( 'login', array( 'loggedout' => 1 ) );
		}
		MNPRCP_Portal::redirect();
	}

	/**
	 * "Forgotten your password?" screen.
	 */
	public static function lost_password() {
		$sent  = false;
		$error = '';
		if ( MNPRCP_Portal::is_post() ) {
			if ( ! ( isset( $_POST['_mnprcp_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mnprcp_nonce'] ) ), 'mnprcp_lost_password' ) ) ) {
				$error = __( 'Your session timed out. Please try again.', 'mnpr-client-portal' );
			} else {
				$login = isset( $_POST['user_login'] ) ? sanitize_text_field( wp_unslash( $_POST['user_login'] ) ) : '';
				if ( '' === $login ) {
					$error = __( 'Enter your email address or username.', 'mnpr-client-portal' );
				} else {
					self::$sending_reset = true;
					retrieve_password( $login );
					self::$sending_reset = false;
					// Always show the same message, so the form can't be used to find out who has an account.
					$sent = true;
				}
			}
		}
		MNPRCP_Portal_View::render(
			'lost-password',
			array(
				'title' => __( 'Reset your password', 'mnpr-client-portal' ),
				'sent'  => $sent,
				'error' => $error,
			)
		);
	}

	/**
	 * Point reset emails at the portal for portal users and portal requests.
	 *
	 * @param array   $email      Email parts (to, subject, message, headers).
	 * @param string  $key        Reset key.
	 * @param string  $user_login User login.
	 * @param WP_User $user       User.
	 * @return array
	 */
	public static function reset_email( $email, $key, $user_login, $user ) {
		if ( ! self::$sending_reset && ! MNPRCP_Roles::is_portal_only( $user->ID ) ) {
			return $email;
		}
		$url              = MNPRCP_Portal::url(
			'reset-password',
			array(
				'key'   => $key,
				'login' => rawurlencode( $user_login ),
			)
		);
		$email['subject'] = sprintf(
			/* translators: %s: portal name. */
			__( 'Reset your password for %s', 'mnpr-client-portal' ),
			MNPRCP_Settings::portal_name()
		);
		$email['message'] = sprintf(
			/* translators: 1: portal name, 2: reset link. */
			__( "Someone asked to reset the password for your %1\$s account.\n\nIf that was you, use this link to choose a new password:\n\n%2\$s\n\nIf it wasn't you, you can ignore this email and your password will stay the same.", 'mnpr-client-portal' ),
			MNPRCP_Settings::portal_name(),
			$url
		);
		return $email;
	}

	/**
	 * Choose a new password from a reset link.
	 */
	public static function reset_password() {
		$key   = isset( $_REQUEST['key'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$login = isset( $_REQUEST['login'] ) ? sanitize_user( rawurldecode( wp_unslash( $_REQUEST['login'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$user  = check_password_reset_key( $key, $login );
		$error = '';

		if ( is_wp_error( $user ) ) {
			MNPRCP_Portal_View::render(
				'reset-password',
				array(
					'title'   => __( 'Reset your password', 'mnpr-client-portal' ),
					'expired' => true,
				)
			);
		}

		if ( MNPRCP_Portal::is_post() ) {
			$nonce_ok = isset( $_POST['_mnprcp_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mnprcp_nonce'] ) ), 'mnprcp_reset_' . $user->ID );
			$pass1    = isset( $_POST['pass1'] ) ? (string) wp_unslash( $_POST['pass1'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Passwords are not sanitised.
			$pass2    = isset( $_POST['pass2'] ) ? (string) wp_unslash( $_POST['pass2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Passwords are not sanitised.
			$error    = self::password_problem( $pass1, $pass2 );
			if ( ! $nonce_ok ) {
				$error = __( 'Your session timed out. Please try again.', 'mnpr-client-portal' );
			}
			if ( '' === $error ) {
				reset_password( $user, $pass1 );
				MNPRCP_Portal::redirect( 'login', array( 'reset' => 1 ) );
			}
		}

		MNPRCP_Portal_View::render(
			'reset-password',
			array(
				'title'   => __( 'Choose a new password', 'mnpr-client-portal' ),
				'expired' => false,
				'error'   => $error,
				'key'     => $key,
				'login'   => $login,
				'user_id' => $user->ID,
			)
		);
	}

	/**
	 * My account: name, email and password.
	 */
	public static function account() {
		$user   = wp_get_current_user();
		$errors = array();
		$saved  = isset( $_GET['saved'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$values = array(
			'display_name' => $user->display_name,
			'user_email'   => $user->user_email,
		);

		if ( MNPRCP_Portal::is_post() ) {
			if ( ! ( isset( $_POST['_mnprcp_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mnprcp_nonce'] ) ), 'mnprcp_account' ) ) ) {
				$errors['form'] = __( 'Your session timed out. Please try again.', 'mnpr-client-portal' );
			} else {
				$values['display_name'] = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
				$values['user_email']   = isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '';
				$current                = isset( $_POST['current_pass'] ) ? (string) wp_unslash( $_POST['current_pass'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				$pass1                  = isset( $_POST['pass1'] ) ? (string) wp_unslash( $_POST['pass1'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				$pass2                  = isset( $_POST['pass2'] ) ? (string) wp_unslash( $_POST['pass2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

				if ( '' === $values['display_name'] ) {
					$errors['display_name'] = __( 'Enter your name.', 'mnpr-client-portal' );
				}
				if ( ! is_email( $values['user_email'] ) ) {
					$errors['user_email'] = __( 'Enter a valid email address.', 'mnpr-client-portal' );
				} else {
					$owner = email_exists( $values['user_email'] );
					if ( $owner && (int) $owner !== $user->ID ) {
						$errors['user_email'] = __( 'Another account already uses that email address.', 'mnpr-client-portal' );
					}
				}

				$email_changed = strtolower( $values['user_email'] ) !== strtolower( $user->user_email );
				$pass_changing = '' !== $pass1 || '' !== $pass2;
				if ( ( $email_changed || $pass_changing ) && ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
					$errors['current_pass'] = __( 'Enter your current password to change your email or password.', 'mnpr-client-portal' );
				}
				if ( $pass_changing ) {
					$problem = self::password_problem( $pass1, $pass2 );
					if ( '' !== $problem ) {
						$errors['pass1'] = $problem;
					}
				}

				if ( ! $errors ) {
					$update = array(
						'ID'           => $user->ID,
						'display_name' => $values['display_name'],
						'user_email'   => $values['user_email'],
					);
					if ( $pass_changing ) {
						$update['user_pass'] = $pass1;
					}
					$result = wp_update_user( $update );
					if ( is_wp_error( $result ) ) {
						$errors['form'] = $result->get_error_message();
					} else {
						if ( $pass_changing ) {
							// Changing the password logs the user out; log them straight back in.
							wp_set_auth_cookie( $user->ID, false, is_ssl() );
						}
						MNPRCP_Portal::redirect( 'account', array( 'saved' => 1 ) );
					}
				}
			}
		}

		MNPRCP_Portal_View::render(
			'account',
			array(
				'title'  => __( 'My account', 'mnpr-client-portal' ),
				'values' => $values,
				'errors' => $errors,
				'saved'  => $saved,
			)
		);
	}

	/**
	 * What's wrong with a new password, if anything.
	 *
	 * @param string $pass1 Password.
	 * @param string $pass2 Confirmation.
	 * @return string Empty when fine.
	 */
	private static function password_problem( $pass1, $pass2 ) {
		if ( strlen( $pass1 ) < 8 ) {
			return __( 'Use at least 8 characters.', 'mnpr-client-portal' );
		}
		if ( $pass1 !== $pass2 ) {
			return __( 'The two passwords don\'t match.', 'mnpr-client-portal' );
		}
		if ( false !== strpos( $pass1, '\\' ) ) {
			return __( 'Passwords can\'t contain a backslash (\\).', 'mnpr-client-portal' );
		}
		return '';
	}
}
