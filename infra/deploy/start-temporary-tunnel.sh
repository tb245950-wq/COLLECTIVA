#!/usr/bin/env bash

# Start a separate, temporary user-level Cloudflare Tunnel connector.
# The token is entered locally, kept only in the user's runtime directory,
# and removed when the 24-hour connector expires.

set -euo pipefail
set +x

readonly tunnel_unit="collectiva-beta-tunnel"
readonly expiry_unit="collectiva-beta-tunnel-expiry"
readonly runtime_dir="${XDG_RUNTIME_DIR:-/run/user/$(id -u)}"
readonly script_path="$(readlink -f "$0")"
readonly token_file="$runtime_dir/collectiva-beta-tunnel.token"

expire_tunnel() {
    systemctl --user stop "$tunnel_unit.service" >/dev/null 2>&1 || true
    rm -f -- "$token_file"
    exit 0
}

if [[ "${1:-}" == "--expire" ]]; then
    expire_tunnel
fi

if [[ ! -d "$runtime_dir" || ! -w "$runtime_dir" ]]; then
    echo "Direktori runtime pengguna tidak tersedia. Login ke sesi desktop/systemd pengguna terlebih dahulu."
    exit 1
fi

if ! command -v cloudflared >/dev/null 2>&1 || ! command -v systemd-run >/dev/null 2>&1; then
    echo "cloudflared atau systemd-run tidak tersedia."
    exit 1
fi

if systemctl --user is-active --quiet "$tunnel_unit.service"; then
    echo "Tunnel beta PLAI sudah berjalan sebagai service pengguna."
    exit 0
fi

umask 077
IFS= read -r -s -p "Masukkan token tunnel BARU yang sudah dirotasi: " tunnel_token
printf '\n'
if [[ -z "$tunnel_token" ]]; then
    echo "Token kosong; tidak ada perubahan."
    exit 1
fi
printf '%s' "$tunnel_token" > "$token_file"
unset tunnel_token
chmod 600 "$token_file"

cleanup_on_error() {
    systemctl --user stop "$tunnel_unit.service" >/dev/null 2>&1 || true
    systemctl --user stop "$expiry_unit.timer" >/dev/null 2>&1 || true
    rm -f -- "$token_file"
}
trap cleanup_on_error ERR INT TERM

systemd-run --user --unit="$tunnel_unit" --collect \
    --property=RuntimeMaxSec=24h \
    --property=Restart=no \
    "$(command -v cloudflared)" tunnel run --token-file "$token_file" >/dev/null

# RuntimeMaxSec stops the connector at 24 hours. This timer also removes its
# short-lived token file after the service has stopped.
systemd-run --user --on-active=24h --unit="$expiry_unit" --collect \
    "$script_path" --expire >/dev/null

trap - ERR INT TERM
echo "Tunnel PLAI dijalankan di background; kedaluwarsa otomatis dalam 24 jam."
echo "Status: systemctl --user status $tunnel_unit.service"
echo "Hentikan lebih awal: $script_path --expire"
