#!/usr/bin/env bash
set -euo pipefail

VERSION="$1"
SECTION=$(awk -v h="## v$VERSION" '$0 == h {f = 1; next} /^## v/ {if (f) exit} f' CHANGELOG.md | sed -e '/./,$!d')

if [ -n "$(printf '%s' "$SECTION" | tr -d '[:space:]')" ]; then
  printf '%s\n' "$SECTION"
else
  PREV=$(git tag --list 'v*' --sort=-v:refname | grep -vx "v$VERSION" | head -n1 || true)
  echo "### Zmiany / Changes"
  if [ -n "$PREV" ]; then
    git log --no-merges --format='- %s' "$PREV..HEAD"
  else
    git log --no-merges --format='- %s' -n 20
  fi
fi

echo
echo "---"
echo
cat .github/RELEASE_NOTES.md
