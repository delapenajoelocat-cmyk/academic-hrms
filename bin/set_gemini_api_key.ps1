$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $PSScriptRoot
$envPath = Join-Path $projectRoot '.env'
if (-not (Test-Path -LiteralPath $envPath -PathType Leaf)) {
    throw 'The project .env file was not found. Create it from the project setup instructions first.'
}

$secureKey = Read-Host 'Paste your Google Gemini API key (input is hidden)' -AsSecureString
$keyPointer = [IntPtr]::Zero
$apiKey = $null

try {
    $keyPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureKey)
    $apiKey = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($keyPointer).Trim()
    if ([string]::IsNullOrWhiteSpace($apiKey)) {
        throw 'No API key was entered. The .env file was not changed.'
    }
    if ($apiKey -notmatch '^[A-Za-z0-9_-]{20,}$') {
        throw 'The value does not look like a Gemini API key. Copy the key itself from Google AI Studio; the .env file was not changed.'
    }

    $updatedLines = New-Object 'System.Collections.Generic.List[string]'
    $keyWritten = $false
    foreach ($line in [System.IO.File]::ReadAllLines($envPath)) {
        if ($line -match '^\s*GEMINI_API_KEY\s*=') {
            if (-not $keyWritten) {
                $updatedLines.Add('GEMINI_API_KEY=' + $apiKey)
                $keyWritten = $true
            }
            continue
        }
        $updatedLines.Add($line)
    }

    if (-not $keyWritten) {
        $updatedLines.Add('GEMINI_API_KEY=' + $apiKey)
    }

    [System.IO.File]::WriteAllLines($envPath, $updatedLines, [System.Text.UTF8Encoding]::new($false))
    Write-Output 'Google Gemini API key saved to .env. Format checked; Google was not contacted. The key was not displayed.'
}
finally {
    if ($keyPointer -ne [IntPtr]::Zero) {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($keyPointer)
    }
    if ($null -ne $secureKey) {
        $secureKey.Dispose()
    }
    $apiKey = $null
}
