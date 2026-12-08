@echo off
REM LankaBus Finder - database backup for XAMPP on Windows (double-click to run)
REM Saves to C:\xampp\lankabus_backups (outside the web folder, so nobody can download it)
set MYSQLDUMP=C:\xampp\mysql\bin\mysqldump.exe
set OUT=C:\xampp\lankabus_backups
if not exist "%OUT%" mkdir "%OUT%"
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyy-MM-dd_HHmm"') do set STAMP=%%i
"%MYSQLDUMP%" -u root --databases lankabus --single-transaction --routines > "%OUT%\lankabus_%STAMP%.sql"
if %ERRORLEVEL% neq 0 (echo BACKUP FAILED - is MySQL running? If root has a password add: -p) else (echo Backup saved: %OUT%\lankabus_%STAMP%.sql)
pause
REM RESTORE:  C:\xampp\mysql\bin\mysql.exe -u root ^< C:\xampp\lankabus_backups\lankabus_DATE.sql
