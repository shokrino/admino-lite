#!/usr/bin/env bash
# Double-click to build a production zip next to the plugin folder: ../<PLUGIN>-<version>.zip
# Reuse for another plugin: copy to its root and edit the config block below.

# ─── config ───────────────────────────────────────────────────────

# Plugin slug: zip root folder and main file name (<PLUGIN>.php).
PLUGIN="admino-lite"

# Brand tag in the zip file name: <PLUGIN>-<BRAND>-V<version>.zip
BRAND="shokrino"

# Paths (relative to plugin root) left OUT of the zip.
EXCLUDE=(
)

# ionCube: only these files are encoded; everything else is copied as-is.
# Empty = no encoding (admino-lite ships plain).
# Keep the list small (a large set crashes the ionCube loader at shutdown).
# Never encode the main plugin file (WordPress reads its header).
ENCODE=(
)

# PHP versions to bundle. Available here: 74 81 82 83 84 (no 8.5 encoder yet).
PHP_TARGETS=( 74 81 82 83 84 )

# Encoder generation. Empty = newest found (15.0). Set "14.0" if the server loader is older.
# gen 14 runs on BOTH ionCube Loader 14 and 15 (15 is backward-compatible); gen 15 needs Loader 15.
ENCODER_GEN="14.0"

# Extra encoder flags, e.g. ( --obfuscate all --optimise max ).
ENCODER_OPTS=(
)

ENCODER_APP="/Applications/ionCube PHP Encoder.app/Contents/MacOS"

# ─── build ────────────────────────────────────────────────────────

set -euo pipefail

# Junk stripped at any depth (dotfiles cover .git/.idea/.vscode/.DS_Store/._*).
JUNK=( '.*' '__MACOSX' 'Thumbs.db' 'desktop.ini' 'node_modules' '*.log' '*.zip' "$(basename "$0")" )

root="$(cd "$(dirname "$0")" && pwd)"
main="$root/$PLUGIN.php"
[ -f "$main" ] || { echo "✖ $PLUGIN.php not found; check PLUGIN."; exit 1; }

version="$(sed -n 's/^[[:space:]*]*Version:[[:space:]]*\([^[:space:]]*\).*/\1/p' "$main" | head -1)"
[ -n "$version" ] || { echo "✖ No Version: header in $PLUGIN.php."; exit 1; }
zip_file="$(dirname "$root")/$PLUGIN${BRAND:+-$BRAND}${version:+-V$version}.zip"

# 1) Copy plugin to a staging dir, minus EXCLUDE and junk.
rsync_args=( -a --prune-empty-dirs )
for path in ${EXCLUDE[@]+"${EXCLUDE[@]}"}; do rsync_args+=( --exclude "/${path#/}" ); done
for pattern in "${JUNK[@]}"; do rsync_args+=( --exclude "$pattern" ); done

stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
clean="$stage/clean/$PLUGIN"
mkdir -p "$clean"
rsync "${rsync_args[@]}" "$root/" "$clean/"

# 2) ionCube: encode the listed files (bundled across PHP_TARGETS), leave the rest plain.
pack="$stage/clean"
if [ "${#ENCODE[@]}" -gt 0 ]; then
    [ -d "$ENCODER_APP" ] || { echo "✖ ionCube encoder not found: $ENCODER_APP"; exit 1; }

    # Pick ENCODER_GEN, else the newest generation present for all targets.
    pick_gen() {
        local gens g t ok
        if [ -n "$ENCODER_GEN" ]; then echo "$ENCODER_GEN"; return; fi
        gens="$(ls "$ENCODER_APP" | grep -oE '_[0-9.]+$' | tr -d _ | sort -rn -t. -k1,1 -k2,2 | uniq)"
        for g in $gens; do
            ok=1
            for t in "${PHP_TARGETS[@]}"; do
                [ -x "$ENCODER_APP/ioncube_encoder${t}_${g}" ] || { ok=0; break; }
            done
            [ "$ok" = 1 ] && { echo "$g"; return; }
        done
        return 1
    }
    gen="$(pick_gen)" || { echo "✖ No encoder generation covers all of: ${PHP_TARGETS[*]}"; exit 1; }

    for t in "${PHP_TARGETS[@]}"; do
        [ -x "$ENCODER_APP/ioncube_encoder${t}_${gen}" ] || {
            echo "✖ Encoder for PHP $t (gen $gen) missing. Available:"
            ls "$ENCODER_APP" | grep -oE 'ioncube_encoder[0-9]+_[0-9.]+' | sed 's/ioncube_encoder//' | sort -u | tr '\n' ' '; echo
            exit 1
        }
    done

    enc="$stage/enc/$PLUGIN"
    mkdir -p "$enc"
    rsync -a "$clean/" "$enc/"

    echo "⟳ Encoding (gen $gen) for PHP: ${PHP_TARGETS[*]}"
    for item in "${ENCODE[@]}"; do
        item="${item#/}"; item="${item%/}"
        src="$clean/$item"
        [ -e "$src" ] || { echo "✖ ENCODE item not found: $item"; exit 1; }
        echo "   ⟳ $item"

        out="$stage/item"; rm -rf "$out"; mkdir -p "$out"
        target="$out/$(basename "$item")"
        first=1
        for t in "${PHP_TARGETS[@]}"; do
            bundle_flag=( -A ); [ "$first" = 1 ] && bundle_flag=( -B )
            "$ENCODER_APP/ioncube_encoder${t}_${gen}" "$src" -o "$target" --create-target \
                "${bundle_flag[@]}" ${ENCODER_OPTS[@]+"${ENCODER_OPTS[@]}"} >/dev/null 2>"$stage/enc.err" || {
                    echo "✖ Encoding \"$item\" for PHP $t failed:"; cat "$stage/enc.err"; exit 1; }
            first=0
        done

        if [ -d "$src" ]; then rsync -a "$target/" "$enc/$item/"; else cp -f "$target" "$enc/$item"; fi
    done
    pack="$stage/enc"
fi

# 3) PHP syntax check of what ships (skipped if no php on PATH).
if command -v php >/dev/null 2>&1; then
    bad=0
    while IFS= read -r -d '' f; do
        head -c 64 "$f" | grep -q 'ionCube' && continue   # encoded files
        php -l "$f" >/dev/null 2>"$stage/lint.err" || { echo "✖ Syntax error: ${f#$pack/}"; cat "$stage/lint.err"; bad=1; }
    done < <(find "$pack/$PLUGIN" -name '*.php' -print0)
    [ "$bad" = 0 ] || exit 1
fi

# 4) Zip it.
rm -f "$zip_file"
( cd "$pack" && COPYFILE_DISABLE=1 zip -rqX9 "$zip_file" "$PLUGIN" )

enc_note=""; [ "${#ENCODE[@]}" -gt 0 ] && enc_note=", encoded (PHP ${PHP_TARGETS[*]})"
echo "✓ Built $(basename "$zip_file") ($(du -h "$zip_file" | cut -f1), $(unzip -Z1 "$zip_file" | grep -vc '/$') files$enc_note)"
open -R "$zip_file"
