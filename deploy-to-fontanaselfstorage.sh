#!/usr/bin/env bash
# Sync free + Premium Self Storage plugins to fontanaselfstorage.com (see _shared/deploy-fontanaselfstorage.sh).
exec "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/../_shared/deploy-fontanaselfstorage.sh" "$@"