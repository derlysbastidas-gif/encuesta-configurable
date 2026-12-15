# Prepara y levanta el proyecto. Se puede ejecutar varias veces sin perder datos.
# Uso: powershell -ExecutionPolicy Bypass -File .\preparar.ps1
# (Mensajes sin tildes: Windows PowerShell 5.1 las muestra mal en archivos UTF-8.)

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

function Invoke-Paso {
    param([string]$Mensaje, [scriptblock]$Comando)
    Write-Host "`n== $Mensaje" -ForegroundColor Cyan
    & $Comando
    if ($LASTEXITCODE -ne 0) {
        Write-Host "ERROR en: $Mensaje" -ForegroundColor Red
        exit 1
    }
}

foreach ($programa in 'docker', 'npm') {
    if (-not (Get-Command $programa -ErrorAction SilentlyContinue)) {
        Write-Host "ERROR: falta instalar $programa." -ForegroundColor Red
        exit 1
    }
}

Invoke-Paso 'Comprobar que Docker esta en marcha' { docker version --format '{{.Server.Version}}' }

if (-not (Test-Path 'backend/.env')) {
    Copy-Item 'backend/.env.example' 'backend/.env'
    Write-Host 'Creado backend/.env a partir de .env.example'
}

Invoke-Paso 'Construir la imagen de la API' { docker compose build api }
Invoke-Paso 'Instalar dependencias de Laravel' { docker compose run --rm --no-deps api composer install --no-interaction --no-progress }

if (-not (Select-String -Path 'backend/.env' -Pattern '^APP_KEY=\S+' -Quiet)) {
    Invoke-Paso 'Generar la clave de Laravel' { docker compose run --rm --no-deps api php artisan key:generate }
}

Invoke-Paso 'Levantar la base de datos y la API' { docker compose up -d --wait }
Invoke-Paso 'Aplicar las migraciones y los datos iniciales' { docker compose exec -T api php artisan migrate --seed --force }
Invoke-Paso 'Instalar dependencias del frontend' { npm install --prefix frontend }

Write-Host "`nAPI:      http://localhost:8000/up" -ForegroundColor Green
Write-Host 'Frontend: http://localhost:5173' -ForegroundColor Green

if (Get-NetTCPConnection -LocalPort 5173 -State Listen -ErrorAction SilentlyContinue) {
    Write-Host 'El puerto 5173 ya esta en uso; si es el frontend, no hace falta nada mas.'
    exit 0
}

Write-Host 'Pulsa Ctrl+C para detener el frontend. Para detener lo demas: docker compose down'
npm run dev --prefix frontend
