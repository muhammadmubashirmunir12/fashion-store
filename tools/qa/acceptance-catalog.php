<?php
/**
 * Final acceptance catalogue for Fashion Store release QA.
 *
 * This file does not boot WordPress, place an order, or open a database.
 * Integrated rows stay NOT RUN until the integrator supplies the release SHA.
 *
 * @package FashionStoreQA
 */

if ( 'cli' !== php_sapi_name() ) {
	exit;
}

/**
 * One acceptance row.
 *
 * @param string              $id        Case id.
 * @param array<int, string>  $groups    Coverage groups.
 * @param string              $owner     Owning role.
 * @param string              $execution pure, static, integrated, or blocked.
 * @param string              $steps     How to run it.
 * @param string              $expected  Observable result.
 * @param string              $gap       Missing criterion, or an empty string.
 * @return array<string, mixed>
 */
function qa_acceptance_case( $id, $groups, $owner, $execution, $steps, $expected, $gap = '' ) {
	return array(
		'id'        => $id,
		'groups'    => $groups,
		'owner'     => $owner,
		'execution' => $execution,
		'steps'     => $steps,
		'expected'  => $expected,
		'gap'       => $gap,
	);
}

$isolated = 'Use database fashion_store_agent_c only. Label products [QA-C] and SKUs QA-C-. Do not open ports 8080, 8081, or 8082. Do not read or write orders 58, 29, 337, or 470.';

return array(
	qa_acceptance_case(
		'REG-SKU-01',
		array( 'previous-defects', 'sku-search' ),
		'catalogue',
		'integrated',
		'On the isolated site, search for the published parent SKU QA-C-RING-001 with post_type=product.',
		'The results show that parent product and do not show a draft or hidden product. The pure helper keeps the SKU term and does not query $wpdb directly.',
		''
	),
	qa_acceptance_case(
		'REG-SKU-02',
		array( 'previous-defects', 'sku-search' ),
		'catalogue',
		'integrated',
		'Search for variation SKU QA-C-RING-001-14.',
		'The published parent is listed. The result is not an empty grid and not a bare variation document.',
		''
	),
	qa_acceptance_case(
		'REG-PREV-01',
		array( 'previous-defects', 'quick-preview' ),
		'catalogue',
		'integrated',
		'Open Quick preview on a simple in-stock [QA-C] product. Activate Add to cart. Close the dialog with Escape.',
		'The dialog shows the same title and price as the product page, an absolute http(s) storefront add-to-cart URL, and the cart gains one line. Focus returns to the preview button.',
		''
	),
	qa_acceptance_case(
		'REG-PREV-02',
		array( 'previous-defects', 'quick-preview' ),
		'catalogue',
		'integrated',
		'Open Quick preview on a variable product, including an out-of-stock combination.',
		'An unspecified variation is not added. An out-of-stock combination cannot be added. The product page remains the place a variation is chosen when the dialog does not offer one.',
		''
	),
	qa_acceptance_case(
		'REG-HOME-01',
		array( 'previous-defects' ),
		'storefront',
		'integrated',
		'Publish one product with recorded sales above zero and one newer product with no sales. Load the homepage twice.',
		'Best sellers lists the sold product and does not copy New arrivals. Sale lists only a product whose sale price is numerically below its regular price. A section with no qualifying product is omitted. Navigation records do not multiply.',
		''
	),
	qa_acceptance_case(
		'REG-GAL-01',
		array( 'previous-defects', 'gallery' ),
		'catalogue',
		'integrated',
		'Open a product whose only image is the WooCommerce placeholder, then a product with one local test image.',
		'The placeholder product does not offer a fullscreen gallery control. The real image opens the gallery without a console exception. Variation images follow the selected variation when one is mapped.',
		''
	),
	qa_acceptance_case(
		'REG-NAV-01',
		array( 'previous-defects' ),
		'storefront',
		'integrated',
		'Load the homepage, reload it, and count header and footer navigation landmarks at 360px and 1440px.',
		'One header and one footer are present. The menu button is the mobile control. Astra does not print a second primary menu or a second footer menu.',
		''
	),
	qa_acceptance_case(
		'REG-STYLE-01',
		array( 'previous-defects', 'accessibility' ),
		'catalogue',
		'integrated',
		'Inspect Save, Quick preview, and catalogue filter controls on a product and the shop.',
		'Those controls use the storefront palette tokens. They are not the browser-default blue link treatment. Focus remains visible.',
		''
	),
	qa_acceptance_case(
		'REG-WIDTH-01',
		array( 'previous-defects', 'mobile-360' ),
		'storefront',
		'integrated',
		'Set the viewport to 360px on the homepage, a category, a product, the cart, and checkout.',
		'On each page document scrollWidth equals clientWidth. The earlier 368px document width does not return.',
		''
	),
	qa_acceptance_case(
		'REG-EMOJI-01',
		array( 'previous-defects', 'performance' ),
		'integrator',
		'integrated',
		'View the homepage source and the network list on the isolated site.',
		'The document does not request s.w.org. No paid analytics host is requested while the analytics id is empty.',
		''
	),
	qa_acceptance_case(
		'REG-PAY-01',
		array( 'previous-defects', 'guest-cod' ),
		'checkout',
		'integrated',
		'Open checkout with an empty bank-transfer account, then with a fixture account on the isolated database only. Remove the fixture before finishing.',
		'Cash on delivery is offered. Bank transfer stays hidden until a verified account is saved. No other payment gateway is offered. No payment gateway class is added.',
		''
	),
	qa_acceptance_case(
		'REG-FEAT-01',
		array( 'previous-defects' ),
		'catalogue',
		'integrated',
		'On a copy of the isolated site, set features.swatches, features.wishlist, features.quick_preview, and features.recently_viewed to no. View a product. Restore the integrator values afterwards.',
		'Those four controls are absent while the switch is no. This row does not change inc/config.php in Git.',
		''
	),
	qa_acceptance_case(
		'REG-CON-01',
		array( 'previous-defects', 'accessibility' ),
		'storefront',
		'integrated',
		'Read the computed colour of the featured lede and of normal body text on the homepage.',
		'Normal text is at least 4.5:1. The previous 4.33:1 muted lede does not return. Non-text focus is at least 3:1.',
		''
	),
	qa_acceptance_case(
		'REG-PKG-01',
		array( 'previous-defects' ),
		'release',
		'static',
		'List dist/*.zip without building an archive.',
		'The 28 November archives are not treated as the release. This session does not run tools/package-release.ps1 and does not upload a zip.',
		''
	),
	qa_acceptance_case(
		'REG-KEEP-01',
		array( 'previous-defects' ),
		'catalogue',
		'integrated',
		'On the isolated catalogue, apply the Gold colour filter, choose a swatch, save a guest wishlist, view a second product, and open the published size-guide and care pages.',
		'The filter narrows the grid. The swatch selects the same variation as the dropdown. The guest wishlist survives a refresh. Recently viewed shows at most four products and excludes the current one. Size guide and care links return 200 when those pages are published.',
		''
	),
	qa_acceptance_case(
		'CF1-01',
		array( 'cf1' ),
		'integrator',
		'blocked',
		'Do not invent a procedure.',
		'No expected result can be written until CF1 is defined.',
		'CF1 is not defined in FINAL_HANDOFF.md, FEATURE_MATRIX.md, or FINAL_PRODUCT_REQUIREMENTS.md.'
	),
	qa_acceptance_case(
		'CF2-01',
		array( 'cf2' ),
		'integrator',
		'blocked',
		'Do not invent a procedure.',
		'No expected result can be written until CF2 is defined.',
		'CF2 is not defined in FINAL_HANDOFF.md, FEATURE_MATRIX.md, or FINAL_PRODUCT_REQUIREMENTS.md.'
	),
	qa_acceptance_case(
		'CF3-01',
		array( 'cf3' ),
		'integrator',
		'blocked',
		'Do not invent a procedure.',
		'No expected result can be written until CF3 is defined.',
		'CF3 is not defined in FINAL_HANDOFF.md, FEATURE_MATRIX.md, or FINAL_PRODUCT_REQUIREMENTS.md.'
	),
	qa_acceptance_case(
		'CF4-01',
		array( 'cf4' ),
		'storefront',
		'integrated',
		'With contact, shipping, returns, and terms left as drafts, view the homepage, footer, and both menus while logged out. Request each draft slug directly.',
		'No link points at a draft policy page. A direct request does not show the draft body. Published pages such as About may still be linked.',
		''
	),
	qa_acceptance_case(
		'CF4-02',
		array( 'cf4', 'guest-cod' ),
		'checkout',
		'integrated',
		'Publish only the terms page on the isolated site and point WooCommerce at that page. Try to place a COD order without accepting the terms, then accept them.',
		'Checkout shows the terms control and refuses the order until it is accepted. When the terms page is unpublished, checkout does not link to the draft.',
		''
	),
	qa_acceptance_case(
		'CF5-01',
		array( 'cf5' ),
		'integrator',
		'blocked',
		'Do not invent a procedure.',
		'No expected result can be written until CF5 is defined.',
		'CF5 is not defined in FINAL_HANDOFF.md, FEATURE_MATRIX.md, or FINAL_PRODUCT_REQUIREMENTS.md.'
	),
	qa_acceptance_case(
		'CF6-01',
		array( 'cf6' ),
		'operations',
		'integrated',
		'Load the homepage with an empty owner meta description, then with one supplied description, then with another SEO plugin active on the isolated site only.',
		'There is at most one meta name=description, and og:description uses that same text. An empty owner description either prints nothing or a fallback taken only from the existing site title or brand name. The fallback does not invent an address, phone, price, or legal claim, and it is not printed beside a different owner description. An active SEO plugin suppresses the operations description and a second JSON-LD graph.',
		'The fallback sentence itself is not specified in the requirements. The test accepts only a title or brand fallback, or no description.'
	),
	qa_acceptance_case(
		'SRCH-01',
		array( 'sku-search' ),
		'catalogue',
		'integrated',
		'Search the exact [QA-C] product name, a colour filter that matches it, and the string zz-no-such-sku.',
		'The name resolves to the product. The filter narrows and a reset restores the archive. The unknown string explains that nothing matched, with no PHP notice.',
		''
	),
	qa_acceptance_case(
		'PREV-01',
		array( 'quick-preview' ),
		'catalogue',
		'integrated',
		'From the homepage card, open and close Quick preview with the pointer and with the keyboard.',
		'Title and price match the product page. The dialog is labelled, focus moves inside it, and Close or Escape restores focus. The cart is unchanged if Add to cart was not used.',
		''
	),
	qa_acceptance_case(
		'LOOK-01',
		array( 'complete-the-look' ),
		'catalogue',
		'integrated',
		'On an isolated garment, set WooCommerce upsells to a published jewellery parent. Put that garment in the cart.',
		'The product page shows those upsells and the cart shows the cross-sells, at most four. Both stay on WooCommerce. No second relationship store is written. A product with no upsells omits the product-page block. The cap does not remove the upsell or cross-sell surface.',
		'The parallel storefront task also names Wear It With. FINAL_HANDOFF.md does not. Wear It With is not an acceptance criterion unless the integrator adds it.'
	),
	qa_acceptance_case(
		'OCC-01',
		array( 'shop-by-occasion' ),
		'catalogue',
		'integrated',
		'Create one pa_occasion term on the isolated site, assign a published product, and leave a second term with no products.',
		'There is one global attribute, pa_occasion. The collection page for the used term lists that product. The empty term stays hidden. No occasion name is hard-coded in the storefront, and no second occasion attribute exists.',
		'The catalogue task names Mehndi, Barat, Walima, Nikah, Eid, Office, Party, and Everyday. FINAL_HANDOFF.md says the owner creates the terms. Those eight names stay unconfirmed.'
	),
	qa_acceptance_case(
		'COL-01',
		array( 'shop-by-colour' ),
		'catalogue',
		'integrated',
		'Record the existing pa_colour terms, add one isolated colour, and open the colour filter and any colour collection.',
		'The new colour uses pa_colour and the catalogue filter. Existing colour terms keep their names and slugs. No second colour attribute or storefront colour list appears. A colour with no products is hidden.',
		''
	),
	qa_acceptance_case(
		'BOOK-01',
		array( 'lookbooks' ),
		'storefront',
		'integrated',
		'Leave the lookbook page unpublished, then publish one content-module page that stores the exact IDs of two published [QA-C] products and one draft product.',
		'No lookbook link is shown while the page is unpublished. The published page links only to the two published products, by those IDs, and does not link the draft. No remote gallery host is used.',
		'No sample lookbook copy or photographs are specified. The test uses [QA-C] products only.'
	),
	qa_acceptance_case(
		'GIFT-01',
		array( 'gifting' ),
		'catalogue',
		'integrated',
		'Create one native grouped product whose children are isolated catalogue products. Leave gift price bands blank, then save one explicit WooCommerce price band on the isolated site only.',
		'The collection shows the linked native products. A blank price does not become a band and does not become free. No second catalogue is created. The band saved during the test is removed with the isolated database.',
		'No production gift price is specified.'
	),
	qa_acceptance_case(
		'COD-G-01',
		array( 'guest-cod' ),
		'checkout',
		'integrated',
		'While logged out, add an in-stock [QA-C] product, enter a fictional Pakistani customer and a city inside a priced isolated zone, and place Cash on Delivery. Submit once with an empty phone and empty city before that.',
		'The empty submission creates no order. The valid order reaches the thank-you page, stores Cash on Delivery, and totals the product plus the configured zone. A blank zone cost adds no rate. The WhatsApp number stays empty, so no wa.me link is introduced.',
		''
	),
	qa_acceptance_case(
		'COD-R-01',
		array( 'registered-cod', 'isolation' ),
		'checkout',
		'integrated',
		'Create two isolated customers. Place a COD order as the first. Open My Account as the first, then as the second, then while logged out.',
		'The first customer sees that order and can use WooCommerce order again on it. The second customer and the logged-out visitor do not see it. Guest checkout remains available.',
		''
	),
	qa_acceptance_case(
		'STK-01',
		array( 'stock' ),
		'catalogue',
		'integrated',
		'Record the stock of an isolated simple product. Order a quantity of two with COD. Cancel that order in wp-admin. Also try an out-of-stock variation.',
		'Stock falls by two after the order and returns after cancellation. The out-of-stock variation cannot be added. Orders 58, 29, 337, and 470 are not opened.',
		''
	),
	qa_acceptance_case(
		'ISO-01',
		array( 'isolation', 'security' ),
		'checkout',
		'pure',
		'Run the guest-tracking and account-view checks in tools/qa/regression-locks.php.',
		'A track request needs the email, the order key, and the order number. The public summary omits email, phone, and address. Only the matching positive customer id can view the account order.',
		''
	),
	qa_acceptance_case(
		'MOB360-01',
		array( 'mobile-360' ),
		'storefront',
		'integrated',
		'At 360px, while logged out, open the menu, a category, a variable product, choose an in-stock variation, add it, update the cart quantity, and reach checkout.',
		'The menu opens and closes, focus returns to the menu button, and there is no horizontal page scroll. Variation controls, quantity, and the place-order button are usable. One header and one footer remain.',
		''
	),
	qa_acceptance_case(
		'MOB390-01',
		array( 'mobile-390' ),
		'storefront',
		'integrated',
		'Repeat MOB360-01 at 390px, including the COD place-order control without submitting a second order if MOB360-01 already placed one.',
		'The same journey fits the viewport. The menu button is at least 44 by 44 CSS pixels. Checkout fields and the payment choice are usable.',
		''
	),
	qa_acceptance_case(
		'SEC-01',
		array( 'security' ),
		'release',
		'integrated',
		'On the isolated site, request wp-config.php, .git/config, .env, and any phpinfo script. Place a test order while logged out. Confirm the repository scan from tools/qa/static-gate.php.',
		'Those paths do not return secrets. WP_DEBUG_DISPLAY is off. Admin writes for catalogue, checkout, and operations use a nonce and manage_woocommerce. The repository contains no wp-config.php and no live customer export.',
		''
	),
	qa_acceptance_case(
		'SEC-02',
		array( 'security' ),
		'release',
		'blocked',
		'Inspect a public InfinityFree tree for modes 755 and 644, HTTPS, and DISALLOW_FILE_EDIT.',
		'Directories are 755 and files are 644, or the host equivalent. HTTP redirects to HTTPS. The file editor is disabled.',
		'No public host has been supplied. This row stays blocked after the release SHA until that host exists.'
	),
	qa_acceptance_case(
		'BAK-01',
		array( 'backup' ),
		'release',
		'integrated',
		'Run tools/qa/isolated-backup.ps1. Separately, dump and restore only fashion_store_agent_c with tools/qa/isolated-agent-c.ps1 after the SHA is supplied.',
		'The throwaway container returns its seeded row and is removed. The agent database restore returns its own seeded row. Ports 8080, 8081, and 8082 and their databases are not opened. Tag pre-phase5 remains the code rollback point.',
		''
	),
	qa_acceptance_case(
		'PHP-01',
		array( 'php84' ),
		'release',
		'static',
		'Run php tools/check-theme.php, tools/qa/static-gate.php, the catalogue check, and the checkout and operations pure checks with PHP 8.4.',
		'Each command exits 0 on the SHA under test. Preparation on an older SHA is not this result.',
		''
	),
	qa_acceptance_case(
		'PERF-01',
		array( 'performance' ),
		'release',
		'integrated',
		'On one quiet isolated load, record homepage and product transferred bytes, request counts, TTFB, FCP, LCP, CLS, and INP at 360px and at 390px.',
		'The numbers are recorded and labelled laboratory, not field data. A custom PHP or JS file at or above 1 MB fails. A script for a feature whose switch is off is not loaded. LCP at or below 2.5 s, CLS at or below 0.1, and INP at or below 200 ms are the targets where the browser exposes them.',
		''
	),
	qa_acceptance_case(
		'A11Y-01',
		array( 'accessibility' ),
		'storefront',
		'integrated',
		'Tab from the top of the homepage through the header, menu, search, and a product card, then through checkout. Inspect image alt text and reload with prefers-reduced-motion: reduce.',
		'Focus is visible and every control can be reached. Informative images have alt text. Essential content is visible without waiting for motion. Contrast follows REG-CON-01.',
		''
	),
);
