@echo off
rem Makes the price checker open in kiosk mode when this Windows user logs in.
rem Usage: install-autostart.cmd [url]      default url: http://price/
rem        install-autostart.cmd /remove    removes it again
setlocal
set "LNK=%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\Pricer kiosk.lnk"

if /i "%~1"=="/remove" (
  del "%LNK%" 2>nul
  echo Avtomatik ishga tushirish o'chirildi.
  exit /b 0
)

set "URL=%~1"
if "%URL%"=="" set "URL=http://price/"

powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$s=(New-Object -ComObject WScript.Shell).CreateShortcut($env:LNK);" ^
  "$s.TargetPath='%~dp0start-kiosk.cmd'; $s.Arguments='%URL%';" ^
  "$s.WorkingDirectory='%~dp0'; $s.WindowStyle=7; $s.Save()"

echo Tayyor. Kompyuter yoqilganda %URL% kiosk rejimida ochiladi.
echo Hozir tekshirish uchun: "%~dp0start-kiosk.cmd" %URL%
echo Kiosk rejimidan chiqish: Alt+F4
