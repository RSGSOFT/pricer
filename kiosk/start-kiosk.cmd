@echo off
rem Opens the price checker full screen (kiosk mode) in Chrome, or Edge if Chrome is missing.
rem Usage: start-kiosk.cmd [url]      default url: http://price/
rem Exit kiosk mode with Alt+F4.
setlocal

set "URL=%~1"
if "%URL%"=="" set "URL=http://price/"

rem Separate profile, so kiosk mode works even if the browser is already open.
set "PROFILE=%LOCALAPPDATA%\PricerKiosk"
set "FLAGS=--kiosk --no-first-run --no-default-browser-check --disable-pinch --overscroll-history-navigation=0 --disable-session-crashed-bubble --disable-translate --noerrdialogs --user-data-dir="%PROFILE%""

set "BROWSER="
for %%B in (
  "%ProgramFiles%\Google\Chrome\Application\chrome.exe"
  "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
  "%LOCALAPPDATA%\Google\Chrome\Application\chrome.exe"
) do if not defined BROWSER if exist %%B set "BROWSER=%%~B"

if not defined BROWSER for %%B in (
  "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe"
  "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe"
) do if not defined BROWSER if exist %%B (
  set "BROWSER=%%~B"
  set "FLAGS=%FLAGS% --edge-kiosk-type=fullscreen"
)

if not defined BROWSER (
  echo Chrome yoki Edge topilmadi.
  pause
  exit /b 1
)

rem After boot the web server (OSPanel) may not be up yet: wait up to 90 seconds.
powershell -NoProfile -ExecutionPolicy Bypass -Command "for($i=0;$i -lt 90;$i++){try{Invoke-WebRequest -UseBasicParsing -TimeoutSec 2 '%URL%'|Out-Null;break}catch{if($_.Exception.Response){break};Start-Sleep 1}}"

if defined KIOSK_DRYRUN (
  echo "%BROWSER%" %FLAGS% "%URL%"
  exit /b 0
)
start "" "%BROWSER%" %FLAGS% "%URL%"
