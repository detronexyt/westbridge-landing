#!/usr/bin/env bash
# Builds the home.pl bundle: deploy/dist/public (upload into the domain folder)
# and deploy/dist/westbridge-private (upload one level ABOVE it).
# Usage: deploy/build.sh westbridge.pl     (domain without https://, optional)
set -euo pipefail
cd "$(dirname "$0")/.."
DOMAIN="${1:-}"
OUT=deploy/dist; PUB=$OUT/public
rm -rf "$OUT"; mkdir -p "$PUB" "$OUT/westbridge-private"

cp index.html polityka-prywatnosci.html deploy/404.html "$PUB/"
cp -r assets logo api "$PUB/"
cp deploy/htaccess "$PUB/.htaccess"
cp deploy/westbridge-private/config.example.php deploy/westbridge-private/.htaccess "$OUT/westbridge-private/"

# Live site may be indexed (GitHub Pages preview stays noindex)
for f in "$PUB/index.html" "$PUB/polityka-prywatnosci.html"; do
  sed -i '/<meta name="robots" content="noindex, nofollow">/d' "$f"
done

if [ -n "$DOMAIN" ]; then
  U="https://$DOMAIN"
  sed -i "s#<title>Westbridge Finance</title>#<title>Westbridge Finance</title>\n<link rel=\"canonical\" href=\"$U/\">\n<meta property=\"og:type\" content=\"website\">\n<meta property=\"og:site_name\" content=\"Westbridge Finance\">\n<meta property=\"og:title\" content=\"Westbridge Finance\">\n<meta property=\"og:url\" content=\"$U/\">\n<meta property=\"og:locale\" content=\"pl_PL\">#" "$PUB/index.html"
  sed -i "s#<title>Privacy policy · Westbridge Finance</title>#<title>Privacy policy · Westbridge Finance</title>\n<link rel=\"canonical\" href=\"$U/polityka-prywatnosci.html\">#" "$PUB/polityka-prywatnosci.html"
  printf 'User-agent: *\nAllow: /\nDisallow: /api/\n\nSitemap: %s/sitemap.xml\n' "$U" > "$PUB/robots.txt"
  printf '<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n  <url><loc>%s/</loc></url>\n  <url><loc>%s/polityka-prywatnosci.html</loc></url>\n</urlset>\n' "$U" "$U" > "$PUB/sitemap.xml"
  sed -i "s#https://DOMENA.pl#$U#; s#@DOMENA.pl#@$DOMAIN#g" "$OUT/westbridge-private/config.example.php"
else
  printf 'User-agent: *\nAllow: /\nDisallow: /api/\n' > "$PUB/robots.txt"
  echo "No domain given: canonical, og:url and sitemap skipped. Rebuild with the domain before launch."
fi

(cd "$OUT" && rm -f ../westbridge-homepl.zip && zip -qr ../westbridge-homepl.zip public westbridge-private)
echo "Bundle: deploy/westbridge-homepl.zip"
