@echo off
chcp 65001 >nul
where php >nul 2>nul || (echo PHP nao encontrado. Instale o PHP 8.2+ e coloque no PATH. & pause & exit /b 1)
php bin\setup.php
pause
