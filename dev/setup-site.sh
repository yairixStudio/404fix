#!/bin/bash
# Provision the 404Fix dev/test WordPress site.
# Usage: ./setup-site.sh   (containers from docker-compose.yml must be up)
set -euo pipefail

WP="docker exec 404fix-cli wp"

echo "== Waiting for WordPress files =="
for i in $(seq 1 60); do
  if docker exec 404fix-cli test -f /var/www/html/wp-load.php 2>/dev/null; then break; fi
  sleep 2
done

echo "== Core install =="
$WP core install \
  --url="http://localhost:8888" \
  --title="Roast & Ritual" \
  --admin_user=admin \
  --admin_password=pass1234 \
  --admin_email=dev@example.com \
  --skip-email || true

$WP option update blogdescription "Specialty coffee for home brewers"
$WP rewrite structure '/%postname%/' --hard

echo "== Theme: Astra =="
$WP theme install astra --activate

echo "== Dummy content: pages =="
ABOUT=$($WP post create --post_type=page --post_status=publish --post_title="About Us" --post_content="<p>Roast &amp; Ritual was founded by coffee obsessives. We source single-origin beans and teach brewing.</p>" --porcelain)
CONTACT=$($WP post create --post_type=page --post_status=publish --post_title="Contact" --post_content="<p>Email us at hello@roastritual.test or visit our Tel Aviv roastery.</p>" --porcelain)
SHIPPING=$($WP post create --post_type=page --post_status=publish --post_title="Shipping &amp; Returns" --post_content="<p>Free shipping over 200 ILS. Returns within 30 days.</p>" --porcelain)
FAQ=$($WP post create --post_type=page --post_status=publish --post_title="Brewing FAQ" --post_content="<p>Common questions about grind size, water temperature and ratios.</p>" --porcelain)

echo "== Dummy content: posts =="
P1=$($WP post create --post_status=publish --post_title="How to Brew Pour Over Coffee" --post_content="<p>A step-by-step V60 guide: 15g coffee, 250g water at 93C, 30s bloom.</p>" --porcelain)
P2=$($WP post create --post_status=publish --post_title="Espresso Dialing In for Beginners" --post_content="<p>Start at 1:2 ratio in 28 seconds and adjust grind until sweet.</p>" --porcelain)
P3=$($WP post create --post_status=publish --post_title="Cold Brew vs Iced Coffee" --post_content="<p>Cold brew steeps 18 hours; iced coffee is brewed hot and chilled.</p>" --porcelain)
P4=$($WP post create --post_status=publish --post_title="Single Origin Ethiopia Guide" --post_content="<p>Yirgacheffe brings florals; Guji brings stone fruit and body.</p>" --porcelain)
P5=$($WP post create --post_status=publish --post_title="Best Grinders of 2026" --post_content="<p>Flat vs conical burrs, and why grind consistency beats everything.</p>" --porcelain)
P6=$($WP post create --post_status=publish --post_title="Milk Frothing Techniques" --post_content="<p>Stretch to 37C, texture to 60C, and pour latte art with confidence.</p>" --porcelain)

echo "== Menu =="
MENU=$($WP menu create "Main Menu" --porcelain || $WP menu list --fields=term_id --format=csv | tail -1)
$WP menu item add-post "$MENU" "$ABOUT" || true
$WP menu item add-post "$MENU" "$CONTACT" || true
$WP menu item add-post "$MENU" "$FAQ" || true
$WP menu location assign "$MENU" primary || true

echo "== WooCommerce + products =="
$WP plugin install woocommerce --activate
W1=$($WP post create --post_type=product --post_status=publish --post_title="Ethiopia Yirgacheffe Beans 250g" --post_content="<p>Floral, citrus, tea-like body.</p>" --porcelain)
W2=$($WP post create --post_type=product --post_status=publish --post_title="Ceramic V60 Dripper" --post_content="<p>Classic cone dripper for pour over.</p>" --porcelain)
W3=$($WP post create --post_type=product --post_status=publish --post_title="Gooseneck Kettle 1L" --post_content="<p>Precise pouring control for manual brewing.</p>" --porcelain)
for PID in "$W1" "$W2" "$W3"; do
  $WP post meta update "$PID" _price "89"
  $WP post meta update "$PID" _regular_price "89"
  $WP post meta update "$PID" _stock_status "instock"
  $WP wc product update "$PID" --regular_price="89" --user=admin >/dev/null 2>&1 || true
done

echo "== Store IDs for test scenarios =="
$WP option update 404fix_test_ids --format=json "{\"posts\":[$P1,$P2,$P3,$P4,$P5,$P6],\"pages\":[$ABOUT,$CONTACT,$SHIPPING,$FAQ],\"products\":[$W1,$W2,$W3]}" || true

echo "== Done. Site: http://localhost:8888 (admin / pass1234) =="
