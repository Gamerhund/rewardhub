#!/usr/bin/env bash
# Baut das App-Store-Paket rewardhub-<version>.tar.gz aus dem committeten Stand (HEAD).
# Es landen nur getrackte Dateien im Paket, private Dateien wie notizen.md oder
# BIG_BRAIN.md sind nie getrackt und damit ausgeschlossen. Was zusätzlich fehlt,
# steht in .gitattributes (export-ignore).
#
# Aufruf:  scripts/build-release.sh [Pfad/zum/rewardhub.key]
# Mit Schlüssel wird zusätzlich die Signatur für den App Store ausgegeben.
set -euo pipefail

cd "$(dirname "$0")/.."

if [ -n "$(git status --porcelain)" ]; then
	echo "Abbruch: Es gibt nicht committete Änderungen. Erst committen." >&2
	exit 1
fi

version=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' appinfo/info.xml | head -n1)
if [ -z "$version" ]; then
	echo "Abbruch: Version in appinfo/info.xml nicht gefunden." >&2
	exit 1
fi

mkdir -p build
archive="build/rewardhub-${version}.tar.gz"
git archive --format=tar.gz --prefix=rewardhub/ -o "$archive" HEAD

for private in notizen.md BIG_BRAIN.md; do
	if tar -tzf "$archive" | grep -q "/${private}$"; then
		echo "Abbruch: ${private} ist im Paket gelandet." >&2
		rm -f "$archive"
		exit 1
	fi
done

echo "Paket: $archive"
tar -tzf "$archive" | sed 's/^/  /'

if [ "${1:-}" != "" ]; then
	echo
	echo "Signatur für den App Store (in das Feld \"Signature\" kopieren):"
	openssl dgst -sha512 -sign "$1" "$archive" | openssl base64
fi
