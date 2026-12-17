#!/usr/bin/env bash
# LTWD zip hygiene: no ._*, .DS_Store, .git, node_modules, .cursor*, backups or secrets in any zip built here.
[ -r "$HOME/wordpress-plugins/_shared/zip-hygiene.sh" ] && . "$HOME/wordpress-plugins/_shared/zip-hygiene.sh"
# =============================================================================
# Create WordPress.org Plugin Submission Zip
# =============================================================================
# Plugin: LandTech Self Storage API
# Slug:   landtech-self-storage-api
# 
# Run this script from the plugin root directory.
# Produces a zip with one root folder (plugin slug) and no restricted/hidden
# or development-only files.
# =============================================================================

set -e

# Avoid macOS AppleDouble / resource-fork files polluting the staging copy.
export COPYFILE_DISABLE=1

# Plugin root = directory where this script lives.
PLUGIN_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_DIR="$(basename "$PLUGIN_ROOT")"

# Zip name and root folder: all lowercase, spaces to hyphens (matches WordPress.org slug, e.g. landtech-self-storage-api).
SLUG="$(echo "$PLUGIN_DIR" | tr '[:upper:]' '[:lower:]' | tr ' ' '-')"
ZIP_NAME="${SLUG}.zip"
OUTPUT_ZIP="${PLUGIN_ROOT}/../${ZIP_NAME}"
TEMP_DIR="$(dirname "$PLUGIN_ROOT")/.zip-build-${SLUG}"

echo "Plugin root: ${PLUGIN_ROOT}"
echo "Plugin dir:  ${PLUGIN_DIR}"
echo "Zip name:    ${ZIP_NAME} (root folder: ${SLUG}/)"
echo ""

# Copy plugin into a temp dir with lowercase folder name, excluding restricted files.
mkdir -p "$TEMP_DIR"
rsync -a --exclude='.cursorrules' --exclude='.cursor/' --exclude='.git/' --exclude='.github/' \
  --exclude='.gitignore' --exclude='.gitattributes' --exclude='.DS_Store' \
  --exclude='node_modules/' --exclude='vendor/' --exclude='assets/src/' \
  --exclude='tests/' --exclude='phpunit.xml' --exclude='phpcs.xml' --exclude='phpcs-security.xml' \
  --exclude='.deploy-trigger' --exclude='.deploy-test' --exclude='*.zip' --exclude='*.sh' \
  --exclude='*.md' --exclude='create-plugin-zip.sh' --exclude='.vscode/' --exclude='.idea/' \
  --exclude='*.swp' --exclude='*.swo' --exclude='*~' --exclude='*.tmp' --exclude='*.temp' \
  --exclude='*.log' --exclude='.cache/' --exclude='dist/' --exclude='build/' \
  --exclude='composer.json' --exclude='composer.lock' --exclude='package.json' --exclude='package-lock.json' \
  --exclude='PLUGIN-IDENTIFIER.txt' \
  --exclude='.landtech-shared-secret.local' \
  --exclude='.woo-rest-credentials.local' \
  --exclude='.github-pat.local' \
  "${PLUGIN_ROOT}/" "${TEMP_DIR}/${SLUG}/"

# Strip stray Finder / AppleDouble junk before archiving.
find "${TEMP_DIR}/${SLUG}" -name '.DS_Store' -delete 2>/dev/null || true
find "${TEMP_DIR}/${SLUG}" -name '._*' -delete 2>/dev/null || true

# Create zip with lowercase root folder.
# IMPORTANT: zip -r updates an existing archive and does NOT remove old paths.
# Always remove a previous zip so stale .git / vendor / dev files cannot persist.
cd "$TEMP_DIR"
rm -f "$OUTPUT_ZIP"
zip -r "$OUTPUT_ZIP" "$SLUG" -q -x "*.DS_Store" "*__MACOSX*" "*/._*" "*.sh" "*.md"

# Remove temp dir.
rm -rf "$TEMP_DIR"

echo ""
echo "Created: ${OUTPUT_ZIP}"
echo ""
echo "Verify contents (no .cursorrules, .git, vendor, etc.):"
unzip -l "$OUTPUT_ZIP" | head -30
echo ""
if unzip -l "$OUTPUT_ZIP" | grep -qE '(\.cursorrules|/\.git/|/vendor/|\.DS_Store|__MACOSX|/\.vscode/|PLUGIN-IDENTIFIER\.txt|composer\.(json|lock)|\.sh$|phpcs\.xml)'; then
  echo "WARNING: Zip may contain excluded files. Review the list above."
else
  echo "OK: No excluded patterns found in zip."
fi
