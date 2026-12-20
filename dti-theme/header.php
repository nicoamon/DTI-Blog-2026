<!DOCTYPE html>
<html <?php language_attributes(); ?> class="no-js">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width,initial-scale=1.0">
	<?php if ( is_singular() && pings_open( get_queried_object() ) ) : ?>
	<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>">
	<?php endif; ?>
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php if ( function_exists( 'wp_body_open' ) ) { wp_body_open(); } ?>

<header id="header" class="dti-header">
	<div class="dti-header__inner">
		<a class="dti-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="DTI Blog">
			<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/dti-logo.png' ); ?>" alt="DTI" />
		</a>

		<nav class="dti-nav" aria-label="Main">
			<?php
			if ( has_nav_menu( 'dti_primary' ) ) {
				wp_nav_menu( array(
					'theme_location' => 'dti_primary',
					'container'      => false,
					'menu_class'     => 'dti-menu',
					'depth'          => 2,
				) );
			} else {
				dti_blog_default_menu();
			}
			?>
		</nav>

		<div class="dti-header__actions" style="display:flex;align-items:center;gap:16px;">
			<a class="dti-header__cta" href="/id/kontak">Hubungi Kami</a>
			<button class="dti-header__toggle" aria-label="Menu" aria-expanded="false"
				onclick="var h=this.closest('.dti-header');var o=h.classList.toggle('is-open');this.setAttribute('aria-expanded',o);">
				<span></span><span></span><span></span>
			</button>
		</div>
	</div>
</header>

<!-- Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-0ZFWTMD8SL"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-0ZFWTMD8SL');
  // cta_leadmagnet_click (amon-dti-marketing brief + Nico's choice, 19 Des 2026): a click on the link inside a lead-magnet
  // box marked data-cta="leadmagnet" (post 5663 from 19 Des) sends post + resource from the box's data-* attributes.
  // Only the link counts (a click on the box background does not navigate); a middle click (new tab) counts too.
  // No transport option: GA4's gtag already sends queued hits with sendBeacon/keepalive when the page unloads (a
  // transport_type field would only arrive as an extra ep.transport_type parameter). One listener per event type on
  // document, so boxes added later are covered and each click sends exactly one event.
  // Wrapped in an IIFE so the handler does not become a global (window.ctaLeadmagnetClick).
  (function () {
    var ctaLeadmagnetClick = function (e) {
      // A left click arrives as click (button 0), a middle click as auxclick (button 1). Older Firefox also fires click
      // for the middle button, so click is limited to button 0 and one middle click never counts twice.
      if (e.type === 'click' && e.button !== 0) return;
      if (e.type === 'auxclick' && e.button !== 1) return;
      var a = e.target && e.target.closest ? e.target.closest('[data-cta="leadmagnet"] a[href]') : null;
      if (!a) return;
      var box = a.closest('[data-cta="leadmagnet"]');
      gtag('event', 'cta_leadmagnet_click', {
        post: box.getAttribute('data-post') || '',
        resource: box.getAttribute('data-resource') || ''
      });
    };
    document.addEventListener('click', ctaLeadmagnetClick);
    document.addEventListener('auxclick', ctaLeadmagnetClick);
  })();
</script>
