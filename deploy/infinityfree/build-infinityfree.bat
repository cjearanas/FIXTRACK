@echo off
setlocal enabledelayedexpansion
REM ============================================================================
REM  FixTrack -> InfinityFree: builds a ready-to-upload folder.
REM  Run it from the Laragon terminal:   deploy\infinityfree\build-infinityfree.bat
REM  Your own project folder is NOT changed. Result: ..\fixtrack-infinityfree\htdocs
REM ============================================================================

set "HERE=%~dp0"
for %%I in ("%HERE%..\..") do set "ROOT=%%~fI"
for %%I in ("%ROOT%\..") do set "PARENT=%%~fI"
set "BUILD=%PARENT%\fixtrack-build"
set "OUT=%PARENT%\fixtrack-infinityfree"

echo.
echo Project : %ROOT%
echo Build   : %BUILD%
echo Output  : %OUT%
echo.

if not exist "%ROOT%\artisan" (
  echo ERROR: artisan was not found in %ROOT%. Run this file from inside the fixtrack project.
  exit /b 1
)

echo [1/6] Cleaning old build folders...
if exist "%BUILD%" rmdir /s /q "%BUILD%"
if exist "%OUT%" rmdir /s /q "%OUT%"

echo [2/6] Copying the project (without your database file, uploads, vendor, git)...
robocopy "%ROOT%" "%BUILD%" /E /NFL /NDL /NJH /NJS /NP ^
  /XD "%ROOT%\.git" "%ROOT%\node_modules" "%ROOT%\vendor" "%ROOT%\tests" "%ROOT%\deploy" "%ROOT%\docker" "%ROOT%\.idea" "%ROOT%\.vscode" "%ROOT%\public\uploads" "%ROOT%\storage\logs" "%ROOT%\storage\framework\sessions" "%ROOT%\storage\framework\views" "%ROOT%\storage\framework\cache" ^
  /XF .env database.sqlite database.sqlite-journal *.log Dockerfile .dockerignore start.sh hot
if errorlevel 8 (
  echo ERROR: copying failed.
  exit /b 1
)

echo [3/6] Installing the production packages (this needs internet and can take a few minutes)...
pushd "%BUILD%"
call composer install --no-dev --optimize-autoloader --no-interaction
if errorlevel 1 (
  popd
  echo ERROR: composer install failed.
  exit /b 1
)

echo [4/6] Making an application key...
set "APPKEY="
for /f "delims=" %%K in ('php artisan key:generate --show') do set "APPKEY=%%K"
popd
if "!APPKEY!"=="" (
  echo ERROR: could not make an application key.
  exit /b 1
)

echo [5/6] Laying out the htdocs folder...
mkdir "%OUT%\htdocs\laravel"
REM the public folder becomes htdocs itself
robocopy "%BUILD%\public" "%OUT%\htdocs" /E /NFL /NDL /NJH /NJS /NP /XF index.php .htaccess web.config
if errorlevel 8 ( echo ERROR: copying public failed. & exit /b 1 )
copy /y "%HERE%index.php" "%OUT%\htdocs\index.php" >nul
copy /y "%HERE%htdocs-htaccess.txt" "%OUT%\htdocs\.htaccess" >nul
REM the application goes into htdocs\laravel
robocopy "%BUILD%" "%OUT%\htdocs\laravel" /E /NFL /NDL /NJH /NJS /NP /XD "%BUILD%\public"
if errorlevel 8 ( echo ERROR: copying the application failed. & exit /b 1 )
copy /y "%HERE%laravel-htaccess.txt" "%OUT%\htdocs\laravel\.htaccess" >nul

REM folders Laravel writes into (a small file inside keeps them when uploading)
for %%D in ("htdocs\uploads" "htdocs\laravel\storage\logs" "htdocs\laravel\storage\framework\cache\data" "htdocs\laravel\storage\framework\sessions" "htdocs\laravel\storage\framework\views" "htdocs\laravel\storage\app\public" "htdocs\laravel\bootstrap\cache") do (
  if not exist "%OUT%\%%~D" mkdir "%OUT%\%%~D"
  echo keep> "%OUT%\%%~D\.keep"
)
copy /y "%HERE%uploads-htaccess.txt" "%OUT%\htdocs\uploads\.htaccess" >nul

echo [6/6] Writing the .env file (edit it before uploading)...
powershell -NoProfile -Command "(Get-Content -Raw '%HERE%env.production.txt') -replace '__APP_KEY__', '!APPKEY!' | Set-Content -Encoding ASCII '%OUT%\htdocs\laravel\.env'"

rmdir /s /q "%BUILD%"

echo.
echo ============================================================================
echo  DONE.   %OUT%\htdocs
echo.
echo  1. Open  %OUT%\htdocs\laravel\.env  and fill in APP_URL and the DB_ lines.
echo  2. Upload everything inside the "htdocs" folder to InfinityFree's htdocs folder (FileZilla).
echo ============================================================================
set /a COUNT=0
for /r "%OUT%" %%F in (*) do set /a COUNT+=1
echo  Files to upload: !COUNT!   (InfinityFree allows about 30,000)
echo.
endlocal
