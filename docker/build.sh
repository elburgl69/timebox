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
#
# Every flavour gets two images: <registry>/timebox:<flavour> (nginx, PHP and the scheduler) and
# <registry>/timebox:<flavour>-allinone (with MariaDB inside), plus <version>-<flavour>... with --version.
# <registry>/timebox:latest is the Alpine app image.
#
# Without --push the images are built for this machine's platform and loaded into the local Docker. With --push they
# are built for linux/amd64 and linux/arm64 and pushed: log in first (docker login ghcr.io, docker login for Docker
# Hub), and on an amd64 machine install arm64 emulation once with:
#   docker run --privileged --rm tonistiigi/binfmt --install arm64

set -euo pipefail

push=false
version=""
app_name="Timebox"
registries=()
flavours=()

while [ $# -gt 0 ]; do
    case "$1" in
        --push) push=true ;;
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
[ ${#flavours[@]} -gt 0 ] || flavours=(alpine ubuntu)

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
    for target in app allinone; do
        suffix="$flavour"
        [ "$target" = app ] || suffix="$flavour-allinone"

        tags=()
        for registry in "${registries[@]}"; do
            tags+=(--tag "$registry/timebox:$suffix")
            [ -z "$version" ] || tags+=(--tag "$registry/timebox:$version-$suffix")
            [ "$suffix" != alpine ] || tags+=(--tag "$registry/timebox:latest")
        done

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
