$ErrorActionPreference = 'Stop'

function Read-SecretValue {
    param([Parameter(Mandatory = $true)][string]$Prompt)

    $secureValue = Read-Host -Prompt $Prompt -AsSecureString

    try {
        return [System.Net.NetworkCredential]::new('', $secureValue).Password
    }
    finally {
        $secureValue.Dispose()
    }
}

$phpModules = & php -m
if ($LASTEXITCODE -ne 0 -or $phpModules -notcontains 'pdo_mysql') {
    throw 'PHP CLI must have the pdo_mysql extension enabled before running this script.'
}

$environmentNames = @(
    'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_NAME',
    'DB_USERNAME', 'DB_PASSWORD', 'DB_SSL_VERIFY_SERVER_CERT', 'APP_KEY',
    'APP_ENV', 'APP_DEBUG', 'CACHE_STORE', 'SESSION_DRIVER',
    'QUEUE_CONNECTION', 'LOG_CHANNEL'
)

$previousEnvironment = @{}
foreach ($name in $environmentNames) {
    $previousEnvironment[$name] = [System.Environment]::GetEnvironmentVariable($name, 'Process')
}

try {
    Write-Host 'This connects your local Laravel project to the Wasmer managed MySQL database.'
    Write-Host 'Get the connection values from Wasmer > App > Databases. Do not paste them into Git.'
    Write-Host ''

    $env:DB_CONNECTION = 'mysql'
    $env:DB_HOST = Read-Host 'DB_HOST'
    $portText = Read-Host 'DB_PORT'
    [int]$parsedPort = 0
    if (-not [int]::TryParse($portText, [ref]$parsedPort) -or $parsedPort -lt 1 -or $parsedPort -gt 65535) {
        throw 'DB_PORT must be a valid TCP port.'
    }
    $env:DB_PORT = [string]$parsedPort

    $env:DB_DATABASE = Read-Host 'DB_NAME'
    $env:DB_NAME = $env:DB_DATABASE
    $env:DB_USERNAME = Read-Host 'DB_USERNAME'
    $env:DB_PASSWORD = Read-SecretValue -Prompt 'DB_PASSWORD'
    $env:DB_SSL_VERIFY_SERVER_CERT = 'false'
    $env:APP_KEY = Read-SecretValue -Prompt 'APP_KEY (the same key configured in Wasmer secrets)'
    $env:APP_ENV = 'production'
    $env:APP_DEBUG = 'false'
    $env:CACHE_STORE = 'database'
    $env:SESSION_DRIVER = 'database'
    $env:QUEUE_CONNECTION = 'sync'
    $env:LOG_CHANNEL = 'stderr'

    Write-Host ''
    Write-Host 'Running pending migrations against the Wasmer database...'
    & php artisan migrate --force

    if ($LASTEXITCODE -ne 0) {
        throw "Laravel migrations failed with exit code $LASTEXITCODE."
    }

    Write-Host ''
    Write-Host 'Database migrations completed successfully.'
}
finally {
    foreach ($name in $environmentNames) {
        $oldValue = $previousEnvironment[$name]

        if ($null -eq $oldValue) {
            Remove-Item -Path "Env:\$name" -ErrorAction SilentlyContinue
        }
        else {
            [System.Environment]::SetEnvironmentVariable($name, $oldValue, 'Process')
        }
    }
}
