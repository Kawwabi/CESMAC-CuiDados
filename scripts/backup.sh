#!/usr/bin/env bash
# Backup do banco do CuiDados (Projeto Integrador VI-B · Vinícius Stanley)
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p backups && chmod 700 backups
tmp="$(mktemp)"
if command -v sqlite3 >/dev/null; then sqlite3 data/canal.sqlite ".backup '$tmp'"; else cp data/canal.sqlite "$tmp"; fi
out="backups/canal-$(date +%F-%H%M).tar.gz"
tar czf "$out" -C "$(dirname "$tmp")" --transform "s|$(basename "$tmp")|canal.sqlite|" "$(basename "$tmp")"
rm -f "$tmp"; chmod 600 "$out"
echo "Backup criado: $out"
echo "Lembre-se: a chave mestra (CANAL_SEGURO_KEY ou data/app.key) deve ser guardada separadamente."
