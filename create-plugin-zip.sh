#!/usr/bin/env bash
# =============================================================================
# Create WordPress.org Plugin Submission Zip
# =============================================================================
# Run this script from the plugin root directory (e.g. Self-Storage-API).
# Produces a zip with one root folder (plugin slug) and no restricted/hidden
# or development-only files.
# =============================================================================

set -e

# Plugin root = directory where this script lives.
PLUGIN_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_DIR="$(basename "$PLUGIN_ROOT")"

# Zip name and root folder: all lowercase, spaces to hyphens (e.g. Self-Storage-API -> self-storage-api).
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
  "${PLUGIN_ROOT}/" "${TEMP_DIR}/${SLUG}/"

# Create zip with lowercase root folder.
cd "$TEMP_DIR"
zip -r "$OUTPUT_ZIP" "$SLUG" -q

# Remove temp dir.
rm -rf "$TEMP_DIR"

echo ""
echo "Created: ${OUTPUT_ZIP}"
echo ""
echo "Verify contents (no .cursorrules, .git, vendor, etc.):"
unzip -l "$OUTPUT_ZIP" | head -30
echo ""
if unzip -l "$OUTPUT_ZIP" | grep -qE '(\.cursorrules|/\.git/|/vendor/|\.DS_Store)'; then
  echo "WARNING: Zip may contain excluded files. Review the list above."
else
  echo "OK: No excluded patterns found in zip."
fi
