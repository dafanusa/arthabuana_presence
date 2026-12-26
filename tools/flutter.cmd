@echo off
setlocal
for %%I in ("%~dp0..\.tooling\flutter") do set "FLUTTER_ROOT=%%~fI"
set "GIT_CONFIG_COUNT=1"
set "GIT_CONFIG_KEY_0=safe.directory"
set "GIT_CONFIG_VALUE_0=%FLUTTER_ROOT:\=/%"
set "ANDROID_SDK_ROOT=C:\android\sdk"
set "FLUTTER_SUPPRESS_ANALYTICS=true"
set "DART_SUPPRESS_ANALYTICS=true"
for %%I in ("%~dp0..\.tooling\appdata") do set "APPDATA=%%~fI"
if not exist "%APPDATA%" mkdir "%APPDATA%"
set "PATH=%FLUTTER_ROOT%\bin;%PATH%"
call "%FLUTTER_ROOT%\bin\flutter.bat" %*
exit /b %ERRORLEVEL%
