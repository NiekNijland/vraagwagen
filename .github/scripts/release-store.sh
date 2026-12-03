#!/usr/bin/env bash
set -euo pipefail

usage()
{
    echo "usage: release-store.sh put <file> <key> | get <key> <file>" >&2
    exit 2
}

[ "$#" -eq 3 ] || usage

for variable in R2_RELEASES_ENDPOINT R2_RELEASES_BUCKET R2_RELEASES_ACCESS_KEY_ID R2_RELEASES_SECRET_ACCESS_KEY; do
    if [ -z "${!variable:-}" ]; then
        echo "${variable} is not set. The release store needs the R2_RELEASES_* secrets and variables." >&2
        exit 1
    fi
done

curl_version="$(curl --version | head -1 | awk '{print $2}')"
if [ "$(printf '%s\n7.75.0\n' "$curl_version" | sort -V | head -1)" != "7.75.0" ]; then
    echo "curl ${curl_version} is too old for --aws-sigv4 (needs 7.75.0)." >&2
    exit 1
fi

endpoint="${R2_RELEASES_ENDPOINT%/}"
empty_sha256="e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855"

signed_curl()
{
    printf 'user = "%s:%s"\n' "$R2_RELEASES_ACCESS_KEY_ID" "$R2_RELEASES_SECRET_ACCESS_KEY" \
        | curl --config - --fail-with-body --silent --show-error --retry 3 --retry-all-errors \
            --aws-sigv4 "aws:amz:auto:s3" "$@"
}

case "$1" in
    put)
        file="$2"
        key="$3"
        sha256="$(sha256sum "$file" | cut -d' ' -f1)"
        size="$(wc -c < "$file" | tr -d ' ')"
        url="${endpoint}/${R2_RELEASES_BUCKET}/${key}"
        signed_curl -H "x-amz-content-sha256: ${sha256}" -T "$file" "$url" > /dev/null
        stored="$(signed_curl -H "x-amz-content-sha256: ${empty_sha256}" --head "$url" | tr -d '\r' | awk 'tolower($1)=="content-length:" {print $2}')"
        if [ "$stored" != "$size" ]; then
            echo "Stored ${key} is ${stored:-unknown} bytes, expected ${size}." >&2
            exit 1
        fi
        echo "Stored ${key} (${size} bytes, sha256 ${sha256})."
        ;;
    get)
        key="$2"
        file="$3"
        url="${endpoint}/${R2_RELEASES_BUCKET}/${key}"
        signed_curl -H "x-amz-content-sha256: ${empty_sha256}" -o "$file" "$url"
        echo "Fetched ${key} ($(wc -c < "$file" | tr -d ' ') bytes)."
        ;;
    *)
        usage
        ;;
esac
