@echo off
rem Double-click this file to push the project to GitHub
cd /d "%~dp0"

where git >nul 2>&1
if errorlevel 1 (
    echo Git is not installed. Install it, then run this file again.
    start https://git-scm.com/download/win
    pause
    exit /b 1
)

if not exist ".git" git init

git config user.name >nul 2>&1 || git config user.name "mikethailand65"
git config user.email >nul 2>&1 || git config user.email "mikethailand65@users.noreply.github.com"

git add -A
git diff --cached --quiet || git commit -m "Update hotel booking project"
git branch -M main

git remote remove origin >nul 2>&1
git remote add origin https://github.com/mikethailand65/hotel_booking.git

git push -u origin main
if errorlevel 1 (
    echo.
    echo PUSH FAILED. Please take a screenshot of this window.
) else (
    echo.
    echo DONE. See https://github.com/mikethailand65/hotel_booking
)
pause
