$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
if (-not (Get-Command docker -ErrorAction SilentlyContinue)) { throw 'Установите и запустите Docker Desktop.' }
if (-not (Test-Path '.env')) {
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    $keyBytes = New-Object byte[] 32
    $passwordBytes = New-Object byte[] 32
    $rng.GetBytes($keyBytes)
    $rng.GetBytes($passwordBytes)
    $appKey = [Convert]::ToBase64String($keyBytes)
    $dbPassword = [BitConverter]::ToString($passwordBytes).Replace('-', '').ToLowerInvariant()
    $contents = "APP_KEY=base64:$appKey`nDB_PASSWORD=$dbPassword`nAPP_PORT=8080`nMAIL_UI_PORT=8025`n"
    [System.IO.File]::WriteAllText((Join-Path (Get-Location) '.env'), $contents, (New-Object System.Text.UTF8Encoding($false)))
    $rng.Dispose()
}
docker compose up -d --build
if ($LASTEXITCODE -ne 0) { throw 'Не удалось собрать или запустить контейнеры.' }
docker compose exec -T --user www-data backend php artisan migrate --seed --force
if ($LASTEXITCODE -ne 0) { throw 'Не удалось выполнить миграции и начальное заполнение.' }
Write-Host 'Приложение готово: http://localhost:8080 (или APP_PORT из .env)'
Write-Host 'Письма восстановления: http://localhost:8025 (или MAIL_UI_PORT из .env)'
Write-Host 'Создание администратора: docker compose exec backend php artisan app:create-admin'
