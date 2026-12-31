# Runs the browser tests of TryPost in Docker with both packages and compares the runs.

ORIGINAL ?= https://github.com/trypostit/trypost.git\#42e7a2c63bdbe1bcf9a00db7d1154f7969d11316
FORK     ?= https://github.com/sorge-it/trypost-pest-browser-cdp-demo.git\#$(shell git rev-parse HEAD)
IMAGE    := trypost-pest-browser-cdp-demo
BUILD     = docker build --quiet
RUN       = docker run --rm --init --name $(IMAGE) --cpus 4 --memory 8g --shm-size 1g --volume "$(CURDIR)/output:/output"

.PHONY: all build run compare

all: build run compare

build:
	$(BUILD) --build-arg SOURCE='$(ORIGINAL)' --target original --tag $(IMAGE):original .
	$(BUILD) --build-arg SOURCE='$(FORK)' --target cdp --tag $(IMAGE):cdp .

# One run after the other: they do not share the CPUs.
run:
	rm -rf output
	install -d -m 777 output
	$(RUN) $(IMAGE):original
	$(RUN) $(IMAGE):cdp

compare:
	@$(RUN) --volume "$(CURDIR):/tests:ro" --entrypoint php $(IMAGE):cdp /tests/compare.php /output /tests/README.md
