@echo off
rem Opens the price checker full screen (kiosk mode) in Chrome, or Edge if Chrome is missing.
rem Usage: start-kiosk.cmd [url]      default url: http://price/
rem Starts OSPanel first if it is not running. It is looked for in the folder that holds
rem this project (OSPanel\home\project or OSPanel\domains\project); for another place set
rem the OSPANEL_DIR environment variable, e.g. D:\OSPanel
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

call :start_ospanel

rem After boot the web server (OSPanel) may not be up yet: wait up to 90 seconds.
powershell -NoProfile -ExecutionPolicy Bypass -Command "for($i=0;$i -lt 90;$i++){try{Invoke-WebRequest -UseBasicParsing -TimeoutSec 2 '%URL%'|Out-Null;break}catch{if($_.Exception.Response){break};Start-Sleep 1}}"

if defined KIOSK_DRYRUN (
  echo "%BROWSER%" %FLAGS% "%URL%"
  exit /b 0
)
start "" "%BROWSER%" %FLAGS% "%URL%"
exit /b 0

:start_ospanel
set "OSP=%OSPANEL_DIR%"
if not defined OSP for %%D in ("%~dp0..\..\..") do set "OSP=%%~fD"
set "OSP_EXE="
rem Version 6 is bin\ospanel.exe, version 5 has its program in the main folder.
for %%E in (
  "%OSP%\bin\ospanel.exe"
  "%OSP%\Open Server Panel.exe"
  "%OSP%\Open Server x64.exe"
  "%OSP%\Open Server x86.exe"
  "%OSP%\Open Server.exe"
) do if not defined OSP_EXE if exist %%E set "OSP_EXE=%%~E"
if not defined OSP_EXE (
  echo OSPanel topilmadi: "%OSP%"
  exit /b 0
)
for %%E in ("%OSP_EXE%") do set "OSP_NAME=%%~nxE"
"%SystemRoot%\System32\tasklist.exe" /FI "IMAGENAME eq %OSP_NAME%" /FO CSV /NH 2>nul | "%SystemRoot%\System32\find.exe" /i "%OSP_NAME%" >nul && (
  echo OSPanel ishlayapti.
  exit /b 0
)
echo OSPanel ishga tushirilmoqda: "%OSP_EXE%"
if defined KIOSK_DRYRUN exit /b 0
for %%E in ("%OSP_EXE%") do start "" /D "%%~dpE." "%OSP_EXE%"
exit /b 0
