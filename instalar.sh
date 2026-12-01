#!/bin/sh
command -v php >/dev/null 2>&1 || { echo "PHP não encontrado. Instale o PHP 8.2+."; exit 1; }
php bin/setup.php
