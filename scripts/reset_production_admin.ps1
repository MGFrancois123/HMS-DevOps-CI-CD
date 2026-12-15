$ErrorActionPreference = 'Stop'

function ConvertTo-PlainText([System.Security.SecureString] $value) {
    $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($value)
    try {
        return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
    } finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer)
    }
}

$projectRoot = Split-Path -Parent $PSScriptRoot
$previousTursoUrl = $env:TURSO_URL
$previousTursoAuthToken = $env:TURSO_AUTH_TOKEN
$secureToken = $null
$securePassword = $null
$secureConfirmation = $null
$token = $null
$password = $null
$confirmation = $null
$passwordBytes = $null
Push-Location $projectRoot

try {
    if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
        throw 'Docker is required to run the Turso PHP client securely from this Windows machine.'
    }

    $url = Read-Host 'Turso database URL'
    if ([string]::IsNullOrWhiteSpace($url)) {
        throw 'A Turso database URL is required.'
    }
    Write-Host "Target Turso database: $url"
    if ((Read-Host 'Type RESET to continue') -cne 'RESET') {
        throw 'Reset cancelled.'
    }

    $secureToken = Read-Host 'Turso authentication token' -AsSecureString
    $securePassword = Read-Host 'New admin password (minimum 12 characters)' -AsSecureString
    $secureConfirmation = Read-Host 'Confirm new admin password' -AsSecureString
    $token = ConvertTo-PlainText $secureToken
    $password = ConvertTo-PlainText $securePassword
    $confirmation = ConvertTo-PlainText $secureConfirmation

    $passwordCharacterCount = [System.Globalization.StringInfo]::ParseCombiningCharacters($password).Length
    if ($passwordCharacterCount -lt 12) {
        throw 'Password must be at least 12 characters. Docker was not started.'
    }
    if (-not [string]::Equals($password, $confirmation, [System.StringComparison]::Ordinal)) {
        throw 'Password confirmation does not match. Docker was not started.'
    }
    if ($password.IndexOfAny([char[]]@("`r", "`n")) -ge 0 -or $confirmation.IndexOfAny([char[]]@("`r", "`n")) -ge 0) {
        throw 'Password inputs cannot contain newline characters. Docker was not started.'
    }

    $lineTerminatedInput = $password + "`n" + $confirmation + "`n"
    $utf8NoBom = New-Object System.Text.UTF8Encoding($false, $true)
    $passwordBytes = $utf8NoBom.GetBytes($lineTerminatedInput)
    $newlineCount = 0
    foreach ($byte in $passwordBytes) {
        if ($byte -eq 10) {
            $newlineCount++
        }
    }
    if ($newlineCount -ne 2 -or $passwordBytes.Length -eq 0 -or $passwordBytes[$passwordBytes.Length - 1] -ne 10) {
        throw 'Password input was not encoded as exactly two newline-terminated lines. Docker was not started.'
    }
    if (-not [string]::Equals($utf8NoBom.GetString($passwordBytes), $lineTerminatedInput, [System.StringComparison]::Ordinal)) {
        throw 'Password input could not be round-tripped as UTF-8. Docker was not started.'
    }

    & docker build -t hms-admin-reset .
    if ($LASTEXITCODE -ne 0) {
        throw "Docker image build failed with exit code $LASTEXITCODE."
    }

    $env:TURSO_URL = $url
    $env:TURSO_AUTH_TOKEN = $token
    $processInfo = New-Object System.Diagnostics.ProcessStartInfo
    $processInfo.FileName = 'docker'
    $processInfo.Arguments = 'run --rm --interactive --env TURSO_URL --env TURSO_AUTH_TOKEN hms-admin-reset php scripts/create_admin.php admin --turso'
    $processInfo.WorkingDirectory = $projectRoot
    $processInfo.UseShellExecute = $false
    $processInfo.RedirectStandardInput = $true

    $dockerProcess = New-Object System.Diagnostics.Process
    $dockerProcess.StartInfo = $processInfo
    $dockerProcessStarted = $false
    $standardInputClosed = $false
    try {
        if (-not $dockerProcess.Start()) {
            throw 'Could not start Docker for the Turso admin reset.'
        }
        $dockerProcessStarted = $true
        try {
            $inputStream = $dockerProcess.StandardInput.BaseStream
            $inputStream.Write($passwordBytes, 0, $passwordBytes.Length)
            $inputStream.Flush()
        } finally {
            $dockerProcess.StandardInput.Close()
            $standardInputClosed = $true
        }
        $dockerProcess.WaitForExit()
        $resetExitCode = $dockerProcess.ExitCode
    } finally {
        if ($dockerProcessStarted) {
            if (-not $standardInputClosed) {
                $dockerProcess.StandardInput.Close()
            }
            if (-not $dockerProcess.HasExited) {
                $dockerProcess.WaitForExit()
            }
        }
        $dockerProcess.Dispose()
    }

    if ($resetExitCode -ne 0) {
        throw "Docker admin reset command failed with exit code $resetExitCode."
    }

    Write-Host 'The admin password was reset in the selected Turso database.'
} finally {
    if ($null -eq $previousTursoUrl) {
        Remove-Item Env:TURSO_URL -ErrorAction SilentlyContinue
    } else {
        $env:TURSO_URL = $previousTursoUrl
    }
    if ($null -eq $previousTursoAuthToken) {
        Remove-Item Env:TURSO_AUTH_TOKEN -ErrorAction SilentlyContinue
    } else {
        $env:TURSO_AUTH_TOKEN = $previousTursoAuthToken
    }
    if ($null -ne $secureToken) {
        $secureToken.Dispose()
    }
    if ($null -ne $securePassword) {
        $securePassword.Dispose()
    }
    if ($null -ne $secureConfirmation) {
        $secureConfirmation.Dispose()
    }
    $token = $null
    $password = $null
    $confirmation = $null
    if ($null -ne $passwordBytes) {
        [Array]::Clear($passwordBytes, 0, $passwordBytes.Length)
    }
    $passwordBytes = $null
    Pop-Location
}
