@echo off
chcp 65001 >nul
cd /d "%~dp0"

set "PHP=C:\xampp\php\php.exe"
if exist "%PHP%" goto run
set "PHP=php"

:run
echo Запуск «ВольтСнаб» на http://127.0.0.1:8080 ...
echo Сайт:           http://127.0.0.1:8080/
echo Эмулятор 1С:   http://127.0.0.1:8080/1c/
start "VoltSnab PHP server" "%PHP%" -S 127.0.0.1:8080 -t public public\router.php
timeout /t 2 /nobreak >nul
start "" http://127.0.0.1:8080/
