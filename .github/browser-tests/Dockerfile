# The browser tests of TryPost. SOURCE names a repository and a commit: the original for the target
# original, the demo fork for the target cdp.

FROM composer:2.11.2@sha256:cd3a90dc5624c59a2f9ddf80dad08569f06416db31de519024f249d63bca554b AS composer
FROM node:24.24.0-trixie-slim@sha256:fc3d17e5f2086c620cceb5410af6a7b1e44e6e3079865fbd991101784c896fe6 AS node
FROM mlocati/php-extension-installer:2@sha256:584fcc217b94a10187367552f6571cd8680ee4bf22bd752f1087a7d55e35e7de AS extensions

FROM php:8.5.13-cli-trixie@sha256:e33c9c494e41d56e18c4e9609b98dbdeac68682916cd7d2917582492a6e15618 AS project
SHELL ["/bin/bash", "-euo", "pipefail", "-c"]
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY --from=extensions /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
 && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
 && apt-get -qq update \
 && apt-get -qq install -y --no-install-recommends git unzip procps openssh-client postgresql redis-server > /dev/null \
 && npx --yes playwright@1.65.1 install-deps chromium > /dev/null \
 && rm -rf /var/lib/apt/lists/* /root/.npm \
 && install-php-extensions bcmath exif gd imagick intl pcntl pdo_mysql pdo_pgsql redis sockets zip > /dev/null \
 && echo 'memory_limit=2G' > /usr/local/etc/php/conf.d/browser-tests.ini \
 && useradd --create-home tester && install -d -o tester /project /output
USER tester
ENV HOME=/home/tester PATH=/usr/lib/postgresql/17/bin:$PATH PGDATA=/home/tester/postgres \
    PLAYWRIGHT_BROWSERS_PATH=/home/tester/playwright CDP_BROWSER_PATH=/home/tester/cdp-browser \
    COMPOSER_NO_INTERACTION=1 COMPOSER_PROCESS_TIMEOUT=0 npm_config_audit=false npm_config_fund=false npm_config_update_notifier=false
RUN initdb --username=postgres --auth=trust --encoding=UTF8 --locale=C.UTF-8 > /dev/null
WORKDIR /project
ARG SOURCE
ADD --chown=tester --keep-git-dir=true ${SOURCE} .
ENV DATABASE=trypost_test DB_USERNAME=postgres TESTS="tests/Browser --no-tia"
RUN cp .env.ci .env && composer install --no-progress --prefer-dist && php artisan key:generate && php artisan passport:keys --force
RUN npm ci && npm run build

FROM project AS original
RUN npx playwright install --only-shell chromium
COPY run.php /tests/
ENTRYPOINT ["php", "/tests/run.php", "original"]

FROM original AS cdp
RUN test ! -e vendor/pestphp/pest-plugin-browser
# Both packages run the version of Chrome that the Playwright of the project installs.
RUN chrome=$(find "$PLAYWRIGHT_BROWSERS_PATH" -name '*headless*shell' -type f -executable) \
 && vendor/bin/cdp-browser pin "$("$chrome" --version | grep -oE '[0-9]+(\.[0-9]+){3}')" \
 && vendor/bin/cdp-browser install \
 && rm -rf "$PLAYWRIGHT_BROWSERS_PATH" node_modules/playwright node_modules/playwright-core
ENTRYPOINT ["php", "/tests/run.php", "cdp"]
