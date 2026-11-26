@echo off
set "PROJECT_DIR=%~dp0"
start "PropertyLink Local Server" cmd /k "cd /d ""%PROJECT_DIR%"" && npm.cmd run dev"
timeout /t 5 /nobreak >nul
start "" "http://localhost:3000/"
