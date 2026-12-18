#!/usr/bin/env bash
set -euo pipefail

repo_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
container_name="cmms-nginx-header-test-$$"
tmp_dir="$(mktemp -d)"

cleanup() {
    docker rm -f "$container_name" >/dev/null 2>&1 || true
    rm -rf "$tmp_dir"
}
trap cleanup EXIT

cat > "$tmp_dir/default.conf" <<'NGINX'
include /etc/nginx/forwarded-headers.conf;

server {
    listen 80;
    server_name _;

    location / {
        default_type text/plain;
        return 200 "$cmms_forwarded_proto|$cmms_forwarded_for|$realip_remote_addr";
    }
}
NGINX

docker run -d --name "$container_name" \
    -p 127.0.0.1::80 \
    -v "$repo_root/docker/nginx/forwarded-headers.conf:/etc/nginx/forwarded-headers.conf:ro" \
    -v "$tmp_dir/default.conf:/etc/nginx/conf.d/default.conf:ro" \
    nginx:1.27-alpine >/dev/null

mapped_port="$(docker port "$container_name" 80/tcp | head -n 1 | awk -F: '{print $NF}')"
probe_url="http://127.0.0.1:${mapped_port}/"

for _ in $(seq 1 20); do
    if curl -fsS "$probe_url" >/dev/null 2>&1; then
        break
    fi
    sleep 0.2
done

probe() {
    curl -fsS "$@"
}

# $realip_remote_addr is the peer address before CF-Connecting-IP processing,
# so fallback comparisons do not assume a particular Docker bridge IP.
actual_peer_ip="$(probe "$probe_url" | awk -F'|' '{print $3}')"

assert_eq() {
    if [ "$1" != "$2" ]; then
        echo "FAIL: $3" >&2
        echo "  expected: $2" >&2
        echo "  actual:   $1" >&2
        exit 1
    fi
}

non_cf="$(probe \
    -H 'X-Forwarded-Proto: https' \
    -H 'X-Forwarded-For: 198.51.100.9' \
    -H 'CF-Connecting-IP: 203.0.113.7' \
    "$probe_url")"
assert_eq "$non_cf" "http|${actual_peer_ip}|${actual_peer_ip}" \
    "non-Cloudflare request must fall back to scheme and actual remote peer ($actual_peer_ip)"

valid_cf="$(probe \
    -H 'CF-Ray: test-ray' \
    -H 'X-Forwarded-Proto: https' \
    -H 'X-Forwarded-For: 198.51.100.9' \
    -H 'CF-Connecting-IP: 203.0.113.5' \
    "$probe_url")"
assert_eq "$valid_cf" "https|203.0.113.5|${actual_peer_ip}" \
    "valid Cloudflare client IP and HTTPS proto must be used"

missing_cf_ip="$(probe \
    -H 'CF-Ray: test-ray' \
    "$probe_url")"
assert_eq "$missing_cf_ip" "http|${actual_peer_ip}|${actual_peer_ip}" \
    "missing CF-Connecting-IP must fall back to actual remote peer"

malformed_cf_ip="$(probe \
    -H 'CF-Ray: test-ray' \
    -H 'CF-Connecting-IP: not-an-ip' \
    "$probe_url")"
assert_eq "$malformed_cf_ip" "http|${actual_peer_ip}|${actual_peer_ip}" \
    "malformed CF-Connecting-IP must fall back to actual remote peer"

unexpected_proto="$(probe \
    -H 'CF-Ray: test-ray' \
    -H 'X-Forwarded-Proto: ftp' \
    -H 'CF-Connecting-IP: 203.0.113.5' \
    "$probe_url")"
assert_eq "$unexpected_proto" "http|203.0.113.5|${actual_peer_ip}" \
    "unexpected forwarded proto must fall back to scheme"

grep -Fq 'fastcgi_param REMOTE_ADDR $realip_remote_addr;' "$repo_root/docker/nginx/default.conf"
grep -Fq 'fastcgi_param HTTP_X_FORWARDED_PROTO $cmms_forwarded_proto;' "$repo_root/docker/nginx/default.conf"
grep -Fq 'fastcgi_param HTTP_X_FORWARDED_FOR $cmms_forwarded_for;' "$repo_root/docker/nginx/default.conf"
grep -Fq 'fastcgi_param HTTP_X_FORWARDED_HOST "";' "$repo_root/docker/nginx/default.conf"
grep -Fq 'fastcgi_param HTTP_X_FORWARDED_PORT "";' "$repo_root/docker/nginx/default.conf"

echo "Nginx forwarded-header checks passed (actual remote peer: ${actual_peer_ip})."
