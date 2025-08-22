FROM php:7.4-apache

# Install mysqli extension
RUN docker-php-ext-install mysqli

# Copy application files
COPY dist/ /var/www/html/

# Create dbparms.php using printf for better reliability
RUN printf '<?php\n$lp_dashboard = new stdClass();\n$lp_dashboard->{"dbH"} = getenv("DB_HOST");\n$lp_dashboard->{"dbU"} = getenv("DB_USER");\n$lp_dashboard->{"dbP"} = getenv("DB_PASSWORD");\n$lp_dashboard->{"dbN"} = getenv("DB_NAME");\n?>' > /var/www/dbparms.php

# Add Azure's CA certificate for MySQL SSL connections and enable the mysqli extension
ADD https://dl.cacerts.digicert.com/DigiCertGlobalRootCA.crt.pem /etc/ssl/certs/DigiCertGlobalRootCA.crt.pem
RUN chmod 644 /etc/ssl/certs/DigiCertGlobalRootCA.crt.pem


# Set BASE_PATH environment variable
ENV BASE_PATH /var/www/html

# Expose port 80
EXPOSE 80
