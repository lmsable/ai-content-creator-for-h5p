#!/bin/sh
# Downloads the H5P library packages of the 5 supported content types (plus their
# dependencies, which are bundled in each package) from the official H5P Hub API
# into ./libs. They are not part of the plugin and not committed.
set -e
cd "$(dirname "$0")"
mkdir -p libs
for t in H5P.MultiChoice H5P.TrueFalse H5P.Blanks H5P.Dialogcards H5P.Accordion; do
	curl -fsSL -o "libs/$t.h5p" "https://api.h5p.org/v1/content-types/$t"
	echo "libs/$t.h5p"
done
