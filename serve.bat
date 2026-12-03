@echo off
rem Starts FunAsia with PHP 8.4 from any terminal: .\serve.bat
set "PATH=%USERPROFILE%\php84;%PATH%"
cd /d "%~dp0"
php artisan serve %*
