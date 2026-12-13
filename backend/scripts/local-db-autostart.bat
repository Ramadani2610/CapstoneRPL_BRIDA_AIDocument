@echo off
REM Starts the local PostgreSQL used by DB_PROFILE=auto.
REM Runs from the Startup folder so the local DB is up after logon.

set "BASH=C:\Program Files\Git\bin\bash.exe"
set "SCRIPT=%~dp0local-db.sh"

if not exist "%BASH%" exit /b 1
if not exist "%SCRIPT%" exit /b 1

REM Detach so the calling shell is never held open by the postgres children.
start "" /b "%BASH%" "%SCRIPT%" start
exit /b 0
