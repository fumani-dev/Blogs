FROM node:24-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY index.html login.html signup.html vite.config.js ./
COPY err/code_*.html err/
COPY public/ public/
COPY src/ src/
RUN npm run build

FROM php:8.4-apache-bookworm
RUN docker-php-ext-install pdo_mysql
COPY --from=frontend /app/dist/ /var/www/html/
COPY server/login.php server/signup.php server/session.php server/signout.php server/database.php /var/www/blog/server/
COPY server/public/api/blogs.php /var/www/blog/server/public/api/
COPY docker/blog.conf /etc/apache2/conf-enabled/blog.conf
