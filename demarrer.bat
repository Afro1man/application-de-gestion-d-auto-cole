@echo off
rem =====================================================================
rem  Lanceur de l'application - AUTO_ECOLE_G11
rem ---------------------------------------------------------------------
rem  Double-cliquez sur ce fichier : il demarre le serveur PHP et ouvre
rem  l'application dans votre navigateur.
rem
rem  Pourquoi un lanceur ? Parce qu'une page PHP ne peut pas etre ouverte
rem  en double-cliquant sur un fichier, contrairement a une page .html.
rem  PHP est un langage execute PAR UN SERVEUR : c'est le serveur qui lit
rem  le code, interroge MariaDB et envoie au navigateur du HTML tout pret.
rem  Sans serveur, Chrome recevrait le code source au lieu de la page.
rem
rem  Pour arreter le serveur : fermez cette fenetre, ou Ctrl+C.
rem
rem  Groupe n 11 - Djibo Tahirou Mariam, Saley Issa Abdoul Malik
rem =====================================================================

rem Affiche correctement les accents dans cette fenetre.
chcp 65001 >nul
title Auto-ecole G11 - serveur local

rem Se placer dans le dossier du projet, quel que soit l'endroit d'ou le
rem fichier est lance (%~dp0 = dossier contenant ce .bat).
cd /d "%~dp0"

rem ---------------------------------------------------------------------
rem Emplacement de PHP. A modifier si XAMPP est installe ailleurs.
rem ---------------------------------------------------------------------
set "PHP=C:\xampp\php\php.exe"
set "PORT=8000"

if not exist "%PHP%" (
    echo.
    echo  [ERREUR] PHP est introuvable a cet emplacement :
    echo           %PHP%
    echo.
    echo  Installez XAMPP, ou corrigez la ligne "set PHP=..." dans ce
    echo  fichier avec le chemin reel de php.exe sur ce poste.
    echo.
    pause
    exit /b 1
)

if not exist "config\config.php" (
    echo.
    echo  [ERREUR] Le fichier config\config.php est absent.
    echo.
    echo  Ce fichier contient les identifiants de la base de donnees ; il
    echo  n'est pas versionne, chaque poste a le sien. Copiez le modele :
    echo.
    echo      copy config\config.example.php config\config.php
    echo.
    pause
    exit /b 1
)

echo.
echo  =====================================================
echo   AUTO-ECOLE - Groupe n 11
echo  =====================================================
echo.
echo   Adresse : http://localhost:%PORT%/
echo.
echo   Avant de commencer, verifiez que MySQL est demarre
echo   dans le panneau de controle XAMPP.
echo.
echo   Pour arreter : fermez cette fenetre.
echo  =====================================================
echo.

rem Ouvrir le navigateur deux secondes plus tard, le temps que le serveur
rem soit pret a repondre. "ping -n 3" sert ici de minuterie : il effectue
rem trois envois espaces d'une seconde, soit environ deux secondes.
start "" /min cmd /c "ping -n 3 127.0.0.1 >nul & start http://localhost:%PORT%/"

rem Demarrage du serveur. Le dernier argument, public/index.php, en fait
rem le routeur : sans lui, une adresse comme /categories renverrait une
rem erreur 404 faute de fichier portant ce nom.
"%PHP%" -S localhost:%PORT% -t public public/index.php
