#!/bin/sh
set -e
php db/run_migrations.php
exec php-fpm
