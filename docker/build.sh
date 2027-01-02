#!/usr/bin/env bash
# Timebox
# Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)
#
# This program is free software: you can redistribute it and/or modify
# it under the terms of the GNU Affero General Public License as published
# by the Free Software Foundation, either version 3 of the License, or
# (at your option) any later version.
#
# This program is distributed in the hope that it will be useful,
# but WITHOUT ANY WARRANTY; without even the implied warranty of
# MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
# GNU Affero General Public License for more details.
#
# You should have received a copy of the GNU Affero General Public License
# along with this program.  If not, see <https://www.gnu.org/licenses/>.

# Build the Timebox images, and with --push publish them to one or more registries.
#
#   docker/build.sh [--push] [--version 1.0.0] [--registry ghcr.io/elburgl69 ...] [--app-name Timebox] [alpine|ubuntu|all]
#   docker/build.sh --plesk [--save] [--push] [--version 1.0.0] [--registry ...] [alpine|ubuntu|all]
#
# Every flavour gets two images: <registry>/timebox:<flavour> (nginx, PHP and the scheduler) and
# <registry>/timebox:<flavour>-allinone (with MariaDB inside), plus <version>-<flavour>... with --version.
# <registry>/timebox:latest is the Alpine app image.
#
# --plesk builds only the image for Plesk's Docker extension instead (Alpine unless a flavour is given):
# <registry>/timebox:<flavour>-plesk, <registry>/timebox:plesk for Alpine, and locally also plesk_image. --save then
# writes plesk_image to docker/dist/plesk_image.tar, to copy to the server and load there (docker load -i).
#
# Without --push the images are built for this machine's platform and loaded into the local Docker. With --push they
# are built for linux/amd64 and linux/arm64 and pushed: log in first (docker login ghcr.io, docker login for Docker
# Hub), and on an amd64 machine install arm64 emulation once with:
#   docker run --privileged --rm tonistiigi/binfmt --install arm64

set -euo pipefail

push=false
plesk=false
save=false
version=""
app_name="Timebox"
registries=()
flavours=()

while [ $# -gt 0 ]; do
    case "$1" in
        --push) push=true ;;
        --plesk) plesk=true ;;
        --save) save=true ;;
        --version) version="$2"; shift ;;
        --registry) registries+=("$2"); shift ;;
        --app-name) app_name="$2"; shift ;;
        alpine|ubuntu) flavours+=("$1") ;;
        all) flavours=(alpine ubuntu) ;;
        -h|--help) sed -n '/^# Build the Timebox/,/^$/p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        *) echo "Unknown argument: $1 (see --help)" >&2; exit 1 ;;
    esac
    shift
done

[ ${#registries[@]} -gt 0 ] || registries=(ghcr.io/elburgl69)
if $plesk; then
    targets=(plesk)
    [ ${#flavours[@]} -gt 0 ] || flavours=(alpine)
else
    targets=(app allinone)
    [ ${#flavours[@]} -gt 0 ] || flavours=(alpine ubuntu)
fi

if $save && { ! $plesk || $push; }; then
    echo "--save needs --plesk and can't be combined with --push" >&2
    exit 1
fi

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

if $push; then
    # Building for several platforms at once needs a builder of the docker-container driver.
    docker buildx inspect timebox-builder > /dev/null 2>&1 \
        || docker buildx create --name timebox-builder --driver docker-container > /dev/null
    output=(--builder timebox-builder --platform linux/amd64,linux/arm64 --push)
else
    output=(--load)
fi

for flavour in "${flavours[@]}"; do
    for target in "${targets[@]}"; do
        suffix="$flavour"
        [ "$target" = app ] || suffix="$flavour-$target"

        tags=()
        for registry in "${registries[@]}"; do
            tags+=(--tag "$registry/timebox:$suffix")
            [ -z "$version" ] || tags+=(--tag "$registry/timebox:$version-$suffix")
            [ "$suffix" != alpine ] || tags+=(--tag "$registry/timebox:latest")
            [ "$suffix" != alpine-plesk ] || tags+=(--tag "$registry/timebox:plesk")
        done

        # The local name to upload to or load on a Plesk server: the first flavour built.
        if [ "$target" = plesk ] && ! $push && [ "$flavour" = "${flavours[0]}" ]; then
            tags+=(--tag plesk_image:latest)
        fi

        echo "Building timebox:$suffix"
        docker buildx build \
            --file "$root/docker/$flavour/Dockerfile" \
            --target "$target" \
            --build-arg "VERSION=${version:-dev}" \
            --build-arg "APP_NAME=$app_name" \
            "${tags[@]}" \
            "${output[@]}" \
            "$root"
    done
done

if $save; then
    mkdir -p "$root/docker/dist"
    docker save --output "$root/docker/dist/plesk_image.tar" plesk_image:latest
    echo "Saved plesk_image to docker/dist/plesk_image.tar ($(du -h "$root/docker/dist/plesk_image.tar" | cut -f1))"
fi
