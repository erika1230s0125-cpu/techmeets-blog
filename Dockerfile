# ステージ1: ビルドステージ
FROM composer:latest AS composer-builder
WORKDIR /app
COPY src/composer.json src/composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-scripts

# ステージ2: Node.jsビルド
FROM node:20 AS node-builder
WORKDIR /app
COPY src/package*.json ./
RUN npm ci
COPY src/resources ./resources
# Vite・Tailwind・PostCSS の設定ファイル（Breeze が作るもの）もコピーする
COPY src/vite.config.js src/tailwind.config.js src/postcss.config.js ./
RUN npm run build

# Nginx用イメージ: public/ とビルド済みアセットを焼き込む
FROM nginx:alpine AS web
COPY src/public /var/www/html/public
COPY --from=node-builder /app/public/build /var/www/html/public/build

# ステージ4: 最終イメージ（PHP）
FROM php:8.2-fpm-alpine

# ① ヘルスチェック用の fcgi と画像ライブラリを入れ、PHP拡張 pdo_mysql・gd をビルドする
RUN apk add --no-cache fcgi libpng libjpeg-turbo libwebp \
    && apk add --no-cache --virtual .build-deps libpng-dev libjpeg-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql gd \
    && apk del .build-deps

# ② アップロード上限を10MBにする（開発用 docker/php/Dockerfile と同じ1行）
RUN printf "upload_max_filesize=10M\npost_max_size=10M\n" > /usr/local/etc/php/conf.d/uploads.ini

# ③ php-fpm の ping 機能を有効にする（Section 7）
RUN echo "ping.path = /ping" >> /usr/local/etc/php-fpm.d/zz-docker.conf

# ④ rootではないユーザーを作る（Section 3 の2行）
RUN addgroup -g 1000 appuser && \
    adduser -D -u 1000 -G appuser appuser

# ⑤ 作業ディレクトリ
WORKDIR /var/www/html

# ⑥ ファイルをコピーする（3つ。src/ には --chown を付ける）
COPY --from=composer-builder /app/vendor ./vendor
COPY --from=node-builder /app/public/build ./public/build
COPY --chown=appuser:appuser src/ /var/www/html

# ⑦ Laravel が書き込むフォルダだけ権限を広げる
RUN chmod -R 775 storage bootstrap/cache

# ⑧ ここから下は appuser で動く
USER appuser

# ⑨ ヘルスチェック（Section 7 の HEALTHCHECK、3行）
HEALTHCHECK --interval=30s --timeout=3s --retries=3 \
  CMD SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET \
      cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q pong || exit 1

# ⑩ 起動コマンド（必ず一番最後）
CMD ["php-fpm"]
