#!/usr/bin/env bash
# WP101 production build. Makes the same zip locally and in CI.
#
# Usage:
#   bash bin/build-release.sh [VERSION]
#
# VERSION defaults to the WP101_VERSION constant in wp101.php. The files that
# ship are the "files" list in package.json, so there is one list to keep.
#
# Output:
#   dist/staging/wp101/      the plugin folder (what goes to wp.org trunk)
#   dist/wp101-VERSION.zip   the same folder, zipped

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

SLUG="wp101"
STAGE_PARENT="dist/staging"
STAGE="${STAGE_PARENT}/${SLUG}"

VERSION="${1:-}"
if [ -z "$VERSION" ]; then
	VERSION=$(sed -nE "s/.*define\( *'WP101_VERSION', *'([^']+)'.*/\1/p" wp101.php)
fi
if [ -z "$VERSION" ]; then
	echo "Error: no version given and none found in wp101.php" >&2
	exit 1
fi
echo "Building ${SLUG} ${VERSION}"

# 1. Build JS and CSS, then check the output is complete.
[ -d node_modules ] || npm ci
npm run build
node bin/check-build.js

# 2. Copy the shipped files into a clean staging folder.
rm -rf "${STAGE_PARENT}"
mkdir -p "${STAGE}"
node -e 'console.log(require("./package.json").files.join("\n"))' | while read -r entry; do
	cp -R "$entry" "${STAGE}/"
done
find "${STAGE}" \( -name '.DS_Store' -o -name 'Thumbs.db' -o -name '*.map' -o -name '.gitkeep' \) -delete

# 3. Stamp the version into the staged copy only. Perl keeps readme.txt's
#    CRLF line endings intact.
perl -pi -e "s/^( \* Version:\s*).*?(\r?)\$/\${1}${VERSION}\${2}/" "${STAGE}/wp101.php"
perl -pi -e "s/define\( 'WP101_VERSION', '[^']*' \)/define( 'WP101_VERSION', '${VERSION}' )/" "${STAGE}/wp101.php"
if [[ "$VERSION" != *-* ]]; then
	perl -pi -e "s/^(Stable tag:\s*).*?(\r?)\$/\${1}${VERSION}\${2}/" "${STAGE}/readme.txt"
fi

# 4. Zip it, with the wp101/ folder at the top as WordPress expects.
ZIP="dist/${SLUG}-${VERSION}.zip"
rm -f "$ZIP"
( cd "${STAGE_PARENT}" && zip -rq "../${SLUG}-${VERSION}.zip" "${SLUG}" )
echo "Built ${ZIP}"
