# Merakit folder deploy/htdocs yang siap di-upload ke InfinityFree.
# Jalankan dari folder project:  powershell -ExecutionPolicy Bypass -File scripts\build-deploy.ps1
# Project asli tidak diubah (vendor dev tetap ada), kecuali public/build hasil npm run build.

$ErrorActionPreference = 'Stop'

$root     = Split-Path $PSScriptRoot -Parent
$template = Join-Path $root 'deploy-template'
$htdocs   = Join-Path $root 'deploy\htdocs'
$app      = Join-Path $htdocs 'app_spera'

# --- Cari php, composer, dan npm (PATH dulu, lalu lokasi bawaan Laragon) ---
function Find-Tool($name, $fallbackPattern) {
    $cmd = Get-Command $name -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    $hit = Get-ChildItem $fallbackPattern -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($hit) { return $hit.FullName }
    throw "$name tidak ditemukan. Jalankan skrip ini dari terminal Laragon."
}

$php      = Find-Tool 'php.exe' 'C:\laragon\bin\php\php-8.3*\php.exe'
$composer = Find-Tool 'composer.phar' 'C:\laragon\bin\composer\composer.phar'
$npm      = Find-Tool 'npm.cmd' 'C:\laragon\bin\nodejs\node-v*\npm.cmd'

# composer menjalankan "php artisan package:discover", jadi php dan node harus ada di PATH
$env:PATH = (Split-Path $php) + ';' + (Split-Path $npm) + ';' + $env:PATH

function Copy-Folder($from, $to, [string[]]$extra = @()) {
    robocopy $from $to /E /NFL /NDL /NJH /NJS /NP @extra | Out-Null
    if ($LASTEXITCODE -ge 8) { throw "Gagal menyalin $from" }
}

# --- 1. Simpan .env produksi lama agar APP_KEY tidak berganti saat update ---
$envLama = $null
if (Test-Path "$app\.env") { $envLama = Get-Content "$app\.env" -Raw }
if (Test-Path $htdocs) { Remove-Item $htdocs -Recurse -Force }
New-Item -ItemType Directory -Force $app | Out-Null

# --- 2. Build aset (Tailwind + Alpine + font + ikon) ---
Write-Host '[1/5] npm run build'
Push-Location $root
& $npm run build
if ($LASTEXITCODE -ne 0) { Pop-Location; throw 'npm run build gagal' }
Pop-Location

# --- 3. Salin kode Laravel ke app_spera ---
Write-Host '[2/5] Menyalin kode ke app_spera'
foreach ($folder in 'app', 'config', 'database', 'routes') {
    Copy-Folder "$root\$folder" "$app\$folder"
}
Copy-Folder "$root\resources\views" "$app\resources\views"
# bootstrap/cache/*.php lokal memuat paket dev, jadi tidak ikut (dibuat ulang oleh composer)
Copy-Folder "$root\bootstrap" "$app\bootstrap" @('/XF', '*.php', '/XD', "$root\bootstrap\cache")
Copy-Item "$root\bootstrap\app.php", "$root\bootstrap\providers.php" "$app\bootstrap\"
New-Item -ItemType Directory -Force "$app\bootstrap\cache" | Out-Null
Copy-Item "$root\bootstrap\cache\.gitignore" "$app\bootstrap\cache\"
# storage: hanya struktur folder (file .gitignore), tanpa log, sesi, view hasil kompilasi
robocopy "$root\storage" "$app\storage" .gitignore /S /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { throw 'Gagal menyalin storage' }
Copy-Item "$root\artisan", "$root\composer.json", "$root\composer.lock" $app
Copy-Item "$template\app_spera\.htaccess" $app

# --- 4. vendor versi produksi ---
# vendor lokal disalin dulu, lalu composer hanya membuang paket dev (tanpa unduh ulang;
# PHP Laragon tidak memuat ekstensi zip sehingga unduhan baru akan lewat git clone yang lambat)
Write-Host '[3/5] composer install --no-dev --optimize-autoloader'
if (-not (Test-Path "$root\vendor\autoload.php")) { throw 'vendor/ lokal belum ada. Jalankan composer install di project dulu.' }
Copy-Folder "$root\vendor" "$app\vendor"
Push-Location $app
& $php $composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { Pop-Location; throw 'composer install gagal' }
Pop-Location

# --- 5. .env produksi (APP_KEY baru hanya jika belum ada) ---
Write-Host '[4/5] Menyiapkan .env produksi'
if ($envLama) {
    [IO.File]::WriteAllText("$app\.env", $envLama)
    Write-Host '      .env lama dipakai ulang (APP_KEY tetap).'
} else {
    $key = (& $php "$app\artisan" key:generate --show).Trim()
    $isi = (Get-Content "$template\.env.production.example" -Raw) -replace '(?m)^APP_KEY=.*$', "APP_KEY=$key"
    [IO.File]::WriteAllText("$app\.env", $isi)
    Write-Host '      .env baru dibuat. Isi DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD sebelum upload.'
}

# --- 6. Isi root htdocs ---
Write-Host '[5/5] Menyiapkan root htdocs'
Copy-Item "$template\htdocs\index.php", "$template\htdocs\.htaccess" $htdocs
Copy-Item "$root\public\favicon.ico", "$root\public\robots.txt" $htdocs
Copy-Folder "$root\public\build" "$htdocs\build"
New-Item -ItemType Directory -Force "$htdocs\uploads\menu" | Out-Null
Copy-Item "$template\htdocs\uploads\.htaccess" "$htdocs\uploads\"
# Gambar menu lokal (jika ada) ikut dipindah ke uploads/menu
if (Test-Path "$root\storage\app\public\menu") {
    Get-ChildItem "$root\storage\app\public\menu" -File | Copy-Item -Destination "$htdocs\uploads\menu"
}

# --- Ringkasan ---
$semua  = Get-ChildItem $htdocs -Recurse -File -Force
$vendor = Get-ChildItem "$app\vendor" -Recurse -File -Force
Write-Host ''
Write-Host ('Selesai: {0}' -f $htdocs)
Write-Host ('Jumlah file : {0} (vendor: {1})' -f $semua.Count, $vendor.Count)
Write-Host ('Ukuran      : {0:N1} MB' -f (($semua | Measure-Object Length -Sum).Sum / 1MB))
