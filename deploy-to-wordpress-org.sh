#!/usr/bin/env bash
# =============================================================================
# Deploy LandTech Self Storage API to WordPress.org SVN
# =============================================================================
# SVN: https://plugins.svn.wordpress.org/landtech-self-storage-api/
#
# Prerequisites:
#   - Subversion (svn) installed
#   - WordPress.org credentials (username + password or app password)
#
# Run from the free plugin root (local folder: landtech-self-storage-api). You will be prompted to commit at the end.
# =============================================================================

set -e

PLUGIN_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SLUG="landtech-self-storage-api"
SVN_URL="https://plugins.svn.wordpress.org/${SLUG}"
SVN_DIR="$(dirname "$PLUGIN_ROOT")/${SLUG}-svn"
VERSION="1.0.3"

echo "Plugin root: ${PLUGIN_ROOT}"
echo "SVN URL:    ${SVN_URL}"
echo "SVN dir:    ${SVN_DIR}"
echo "Version:    ${VERSION}"
echo ""

# Checkout or update SVN
if [[ -d "$SVN_DIR/.svn" ]]; then
	echo "Updating existing SVN checkout..."
	svn update "$SVN_DIR"
else
	echo "Checking out SVN repository..."
	rm -rf "$SVN_DIR"
	svn checkout "$SVN_URL" "$SVN_DIR"
fi

# Sync plugin files to trunk (same exclusions as zip script)
echo "Syncing files to trunk..."
rsync -a --delete \
  --exclude='.cursorrules' --exclude='.cursor/' --exclude='.git/' --exclude='.github/' \
  --exclude='.gitignore' --exclude='.gitattributes' --exclude='.DS_Store' \
  --exclude='node_modules/' --exclude='vendor/' --exclude='assets/src/' \
  --exclude='tests/' --exclude='phpunit.xml' --exclude='phpcs.xml' --exclude='phpcs-security.xml' \
  --exclude='.deploy-trigger' --exclude='.deploy-test' --exclude='*.zip' --exclude='*.sh' \
  --exclude='*.md' --exclude='create-plugin-zip.sh' --exclude='deploy-to-wordpress-org.sh' \
  --exclude='.vscode/' --exclude='.idea/' \
  --exclude='*.swp' --exclude='*.swo' --exclude='*~' --exclude='*.tmp' --exclude='*.temp' \
  --exclude='*.log' --exclude='.cache/' --exclude='dist/' --exclude='build/' \
  --exclude='composer.json' --exclude='composer.lock' --exclude='package.json' --exclude='package-lock.json' \
  --exclude='PLUGIN-IDENTIFIER.txt' \
  --exclude='.landtech-shared-secret.local' \
  --exclude='.woo-rest-credentials.local' \
  --exclude='.github-pat.local' \
  "${PLUGIN_ROOT}/" "${SVN_DIR}/trunk/"

# Copy trunk to tags/1.0.0 for the release
echo "Creating tag ${VERSION}..."
mkdir -p "${SVN_DIR}/tags"
rm -rf "${SVN_DIR}/tags/${VERSION}"
cp -r "${SVN_DIR}/trunk" "${SVN_DIR}/tags/${VERSION}"

# Add new files to SVN
cd "$SVN_DIR"
svn add --force trunk
svn add --force "tags/${VERSION}"

# Remove deleted files from SVN
DELETED=$(svn status | grep '^!' | awk '{print $2}')
if [[ -n "$DELETED" ]]; then
	echo "$DELETED" | xargs svn delete
fi

echo ""
echo "SVN status:"
svn status

echo ""
echo "============================================================================="
echo "Next steps:"
echo "  1. Review the status above."
echo "  2. Commit and push to WordPress.org:"
echo ""
echo "     cd ${SVN_DIR}"
echo "     svn commit -m 'Publish version ${VERSION}'"
echo ""
echo "  3. Enter your WordPress.org username and password when prompted."
echo "     (Use an Application Password if you have 2FA: https://wordpress.org/support/article/using-the-wordpress.org-api/)"
echo "============================================================================="
