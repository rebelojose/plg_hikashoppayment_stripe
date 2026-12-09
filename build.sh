#!/usr/bin/env bash
# Constrói dist/plg_hikashoppayment_stripe-<versão>.zip a partir de src/plg_hikashoppayment_stripe
set -euo pipefail
cd "$(dirname "$0")"
SRC=src/plg_hikashoppayment_stripe
VER=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' "$SRC/stripe.xml" | head -1)
mkdir -p dist
rm -f "dist/plg_hikashoppayment_stripe-$VER.zip"
(cd "$SRC" && zip -qr -X "$OLDPWD/dist/plg_hikashoppayment_stripe-$VER.zip" . -x '.*' -x '*/.*')
echo "dist/plg_hikashoppayment_stripe-$VER.zip"
