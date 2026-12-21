#!/usr/bin/env bash
set -euo pipefail

# Build a Moodle Plugins Directory compliant release ZIP archive.
# Root folder inside the ZIP MUST be "qratt/" (matching mod_qratt).

PLUGIN_NAME="qratt"
VERSION_TAG="${1:-}"
OUT_DIR="dist"

if [ -z "$VERSION_TAG" ]; then
    VERSION_TAG=$(php -r 'define("MOODLE_INTERNAL", true); define("MATURITY_ALPHA", 50); define("MATURITY_BETA", 100); define("MATURITY_RC", 150); define("MATURITY_STABLE", 200); $plugin = new stdClass(); include "version.php"; echo $plugin->release;')
fi

ZIP_NAME="mod_${PLUGIN_NAME}_v${VERSION_TAG#v}.zip"
STAGE_DIR="build/${PLUGIN_NAME}"

rm -rf build "${OUT_DIR}/${ZIP_NAME}"
mkdir -p "${STAGE_DIR}" "${OUT_DIR}"

rsync -av --exclude-from=.distignore ./ "${STAGE_DIR}/"

(
    cd build
    zip -rq "../${OUT_DIR}/${ZIP_NAME}" "${PLUGIN_NAME}"
)

rm -rf build

echo "Built release package: ${OUT_DIR}/${ZIP_NAME}"
