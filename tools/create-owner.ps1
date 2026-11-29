$securePassword = Read-Host 'Choose owner password (at least 5 characters)' -AsSecureString
$passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
try {
    $env:PORTFOLIO_OWNER_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
    php (Join-Path $PSScriptRoot 'create-owner.php')
} finally {
    Remove-Item Env:PORTFOLIO_OWNER_PASSWORD -ErrorAction SilentlyContinue
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
}
