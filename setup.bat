@echo off
rem Windows : double-cliquez sur ce fichier. "setup.bat --reset" remet les donnees de demo a zero.
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0setup.ps1" %*
pause
