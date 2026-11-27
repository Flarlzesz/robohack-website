# Sidewalk Hazard Monitor website for Render (free web service, runtime: Docker).
# Settings come from Render's Environment Variables: SUPABASE_URL, SUPABASE_KEY (publishable key), MAP_API_KEY (optional).
FROM php:8.3-apache

# .htaccess (front controller + blocked source folders) needs mod_rewrite and AllowOverride
RUN a2enmod rewrite \
 && sed -ri 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && echo 'ServerName localhost' >> /etc/apache2/apache2.conf

# Render tells the app which port to use in $PORT (10000 by default)
ENV PORT=10000
RUN sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

COPY . /var/www/html/
RUN rm -f /var/www/html/config/local.php && chown -R www-data:www-data /var/www/html
