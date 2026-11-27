# Vérification du code des plugins TKD Claira avant déploiement (06/10/2026).
#
# Usage (depuis ce dossier « outils ») :
#   .\verifier.ps1                 tout vérifier
#   .\verifier.ps1 -Rapide         seulement la syntaxe PHP et JavaScript (quelques secondes)
#
# Avant une mise à jour de WordPress ou de PHP (27/11/2026, chantier surveillance) :
#   .\verifier.ps1 -CibleWP 7.2    analyse PHPStan avec les définitions de WordPress 7.2 (fonctions
#                                  supprimées ou modifiées) ; celles du dossier sont remises en place à la fin
#   .\verifier.ps1 -CiblePHP 8.5   compatibilité avec PHP 8.5 (au lieu de 8.4, version de la prod)
#   Les deux se combinent. Ensuite : mise à jour sur le site de test, contrôle dans
#   Outils → Surveillance du site (mu-plugin tkd-surveillance), et seulement après la prod.
#
# Prérequis : PHP 8.4, Node.js et les dépendances installées par « composer install » ici.
# Rien de ce dossier n'est jamais copié sur le site.

param( [switch] $Rapide, [string] $CibleWP = '', [string] $CiblePHP = '' )

$ErrorActionPreference = 'Continue'
$env:Path   = [Environment]::GetEnvironmentVariable('Path', 'Machine') + ';' + [Environment]::GetEnvironmentVariable('Path', 'User')
$racine     = Split-Path $PSScriptRoot -Parent
# sp_build : copie à côté des add-ons si elle existe, sinon le dépôt sp-build (RefontePlugin\sp-build).
$sp_build   = Join-Path $racine 'sp_build'
if ( -not ( Test-Path $sp_build ) ) { $sp_build = Join-Path ( Split-Path ( Split-Path $racine -Parent ) -Parent ) 'sp-build' }
$plugins    = @( $sp_build ) + ( 'sp-compta', 'tkd-cotisations', 'claira-tkd-parcours', 'tkd-gala', 'tkd-projets', 'mu-plugins' | ForEach-Object { Join-Path $racine $_ } )
$exclus     = '\\(vendor|node_modules|tests)\\'
$problemes  = 0
$plugins    = @( $plugins | Where-Object { Test-Path $_ } )

# Composer : commande « composer », sinon composer.phar du poste (dans %USERPROFILE%\bin).
function Composer-Lancer {
    if ( Get-Command composer -ErrorAction SilentlyContinue ) { & composer @args }
    elseif ( Test-Path "$env:USERPROFILE\bin\composer.phar" ) { & php "$env:USERPROFILE\bin\composer.phar" @args }
    else { Write-Host 'Composer introuvable.' -ForegroundColor Yellow; $global:LASTEXITCODE = 1 }
}

function Titre( $t ) { Write-Host "`n=== $t ===" -ForegroundColor Cyan }

Titre 'Syntaxe PHP (php -l)'
$fichiers = Get-ChildItem -Recurse -Filter *.php -Path $plugins | Where-Object { $_.FullName -notmatch $exclus }
$ko = 0
foreach ( $f in $fichiers ) {
    $sortie = php -l $f.FullName 2>&1
    if ( $LASTEXITCODE -ne 0 ) { $ko++; Write-Host ( $sortie | Out-String ) -ForegroundColor Red }
}
Write-Host "$($fichiers.Count) fichiers, $ko en erreur"
$problemes += $ko

Titre 'Syntaxe JavaScript (node --check)'
if ( -not ( Get-Command node -ErrorAction SilentlyContinue ) ) {
    Write-Host 'Node.js absent de ce poste : vérification JavaScript non faite.' -ForegroundColor Yellow
} else {
    $fichiers = Get-ChildItem -Recurse -Filter *.js -Path $plugins | Where-Object { $_.FullName -notmatch $exclus -and $_.Name -notlike '*.min.js' }
    $ko = 0
    foreach ( $f in $fichiers ) {
        $sortie = node --check $f.FullName 2>&1
        if ( $LASTEXITCODE -ne 0 ) { $ko++; Write-Host ( $sortie | Out-String ) -ForegroundColor Red }
    }
    Write-Host "$($fichiers.Count) fichiers, $ko en erreur"
    $problemes += $ko
}

if ( -not $Rapide ) {
    Push-Location $PSScriptRoot

    # Configuration PHPStan générée avec les vrais chemins (sp_build peut être ailleurs, voir plus haut) ;
    # le reste des réglages vient de phpstan-base.neon.
    New-Item -ItemType Directory -Force .cache | Out-Null
    $chemins = ( $plugins | ForEach-Object { '        - ' + ( $_ -replace '\\', '/' ) } ) -join "`n"
    $neon    = "includes:`n    - ../phpstan-base.neon`nparameters:`n    paths:`n$chemins`n"
    [IO.File]::WriteAllText( ( Join-Path $PSScriptRoot '.cache\phpstan-verifier.neon' ), $neon )

    $stubsChanges = $false
    if ( $CibleWP -ne '' ) {
        Titre "Définitions de WordPress $CibleWP (téléchargées le temps de l'analyse)"
        Copy-Item composer.json .cache\composer.json.avant -Force
        Copy-Item composer.lock .cache\composer.lock.avant -Force
        $stubsChanges = $true
        # --ignore-platform-req=php : ces définitions ne sont qu'un fichier de description, la version
        # de PHP du poste (parfois plus ancienne que celle demandée par PHPUnit) n'a pas d'importance.
        Composer-Lancer require --dev --no-interaction --no-progress -W --ignore-platform-req=php "php-stubs/wordpress-stubs:$CibleWP.*"
        if ( $LASTEXITCODE -ne 0 ) {
            Write-Host "Téléchargement des définitions de WordPress $CibleWP impossible (version pas encore publiée ? détail ci-dessus) : analyse avec celles du dossier." -ForegroundColor Yellow
            $problemes++
        }
    }
    try {
        $suffixe = $( if ( $CibleWP -ne '' ) { " — WordPress $CibleWP" } else { '' } )
        Titre "PHPStan (erreurs franches : code inexistant, variables non définies…)$suffixe"
        & .\vendor\bin\phpstan.bat analyse --no-progress --memory-limit=1G -c .cache\phpstan-verifier.neon
        if ( $LASTEXITCODE -ne 0 ) { $problemes++ }
    } finally {
        if ( $stubsChanges ) {
            Copy-Item .cache\composer.json.avant composer.json -Force
            Copy-Item .cache\composer.lock.avant composer.lock -Force
            Composer-Lancer install --no-interaction --no-progress --ignore-platform-req=php 2>&1 | Out-Null
            Write-Host 'Définitions de WordPress du dossier remises en place.'
        }
    }

    Titre 'Tests automatiques des calculs (verdict des passages, IK, catégories d''âge) — tests\'
    $versionPhp = [int] ( php -r 'echo PHP_MAJOR_VERSION * 100 + PHP_MINOR_VERSION;' )
    if ( $versionPhp -lt 803 ) {
        Write-Host "PHP $( [math]::Floor( $versionPhp / 100 ) ).$( $versionPhp % 100 ) sur ce poste : tests non lancés (PHPUnit demande PHP 8.3 ou plus)." -ForegroundColor Yellow
    } else {
        & .\vendor\bin\phpunit.bat --no-progress
        if ( $LASTEXITCODE -ne 0 ) { $problemes++ }
    }

    $php = $( if ( $CiblePHP -ne '' ) { $CiblePHP } else { '8.4' } )
    Titre "PHP_CodeSniffer (sécurité + compatibilité PHP $php) — résumé par fichier"
    & .\vendor\bin\phpcs.bat --report=summary --runtime-set testVersion "$php-" @plugins   # chemins réels : ceux de phpcs.xml.dist peuvent manquer sur ce poste
    if ( $LASTEXITCODE -ne 0 ) { $problemes++ }
    Pop-Location
}

Titre 'Bilan'
if ( $problemes -eq 0 ) { Write-Host 'Aucun problème détecté.' -ForegroundColor Green }
else { Write-Host 'Des problèmes ont été détectés (détail ci-dessus).' -ForegroundColor Yellow }
