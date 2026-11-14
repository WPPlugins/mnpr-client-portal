<?php
/**
 * The plain coming soon / maintenance page shown to visitors.
 *
 * @package MNPR_Client_Portal
 * @var array $data name, logo, message, heading, background, text, image, portal.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_bg   = sanitize_hex_color( $data['background'] ) ? sanitize_hex_color( $data['background'] ) : '#111827';
$mnprcp_text = sanitize_hex_color( $data['text'] ) ? sanitize_hex_color( $data['text'] ) : '#ffffff';
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $data['heading'] . ' | ' . $data['name'] ); ?></title>
<?php wp_site_icon(); ?>
<style>
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;min-height:100%}
body{min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:40px 20px;background:<?php echo esc_html( $mnprcp_bg ); ?>;color:<?php echo esc_html( $mnprcp_text ); ?>;font:400 18px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;text-align:center}
<?php if ( $data['image'] ) : ?>
body{background:linear-gradient(rgba(0,0,0,.55),rgba(0,0,0,.55)),url("<?php echo esc_url( $data['image'] ); ?>") center/cover no-repeat <?php echo esc_html( $mnprcp_bg ); ?>}
<?php endif; ?>
main{width:min(640px,100%)}
.logo{display:block;max-width:min(420px,100%);max-height:220px;width:auto;height:auto;margin:0 auto 28px}
h1{margin:0 0 6px;font-size:clamp(2rem,6vw,3.2rem);line-height:1.15;letter-spacing:-.01em;overflow-wrap:anywhere}
.tag{margin:0 0 22px;font-size:.85rem;font-weight:600;letter-spacing:.14em;text-transform:uppercase;opacity:.75}
.msg{margin:0;font-size:1.1rem;opacity:.9;overflow-wrap:anywhere}
footer{margin-top:48px;font-size:.85rem;opacity:.7}
footer a{color:inherit}
</style>
</head>
<body>
<main>
	<?php if ( $data['logo'] ) : ?>
		<h1><img class="logo" src="<?php echo esc_url( $data['logo'] ); ?>" alt="<?php echo esc_attr( $data['name'] ); ?>"></h1>
	<?php else : ?>
		<h1><?php echo esc_html( $data['name'] ); ?></h1>
	<?php endif; ?>
	<p class="tag"><?php echo esc_html( $data['heading'] ); ?></p>
	<p class="msg"><?php echo nl2br( esc_html( $data['message'] ) ); ?></p>
</main>
<?php if ( $data['portal'] ) : ?>
	<footer><a href="<?php echo esc_url( $data['portal'] ); ?>"><?php esc_html_e( 'Client login', 'mnpr-client-portal' ); ?></a></footer>
<?php endif; ?>
</body>
</html>
