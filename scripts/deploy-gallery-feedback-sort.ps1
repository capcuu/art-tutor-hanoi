# Gallery: sort by feedback Sent date (newest first).
# Run:      .\scripts\deploy-gallery-feedback-sort.ps1
# Rollback: .\scripts\deploy-gallery-feedback-sort.ps1 -Rollback

param(
    [switch]$Rollback
)

$ErrorActionPreference = 'Stop'

$repoRoot   = Split-Path -Parent $PSScriptRoot
$configPath = Join-Path $repoRoot '.vscode\sftp.json'
$pluginDir  = Join-Path $repoRoot 'wp-content\plugins\galleryFeedBackHozirontal'
$backupRoot = Join-Path $pluginDir 'backup\rollback-gallery-sort'

$deployFiles = @(
    'galleryFeedBackHozirontal.php'
)

if (-not (Test-Path $configPath)) {
    Write-Error "Missing FTP config: $configPath"
}

$config = Get-Content $configPath -Raw | ConvertFrom-Json
$remoteBase = '/wp-content/plugins/galleryFeedBackHozirontal'

function Get-FtpFile {
    param([string]$RemotePath, [string]$LocalPath)
    $uri = "ftp://$($config.host)$RemotePath"
    $request = [System.Net.FtpWebRequest]::Create($uri)
    $request.Method = [System.Net.WebRequestMethods+Ftp]::DownloadFile
    $request.Credentials = New-Object System.Net.NetworkCredential($config.username, $config.password)
    $request.UseBinary = $true
    $request.UsePassive = $true
    try {
        $response = $request.GetResponse()
        $stream = $response.GetResponseStream()
        $destDir = Split-Path $LocalPath -Parent
        if (-not (Test-Path $destDir)) { New-Item -ItemType Directory -Path $destDir -Force | Out-Null }
        $fileStream = [System.IO.File]::Create($LocalPath)
        $stream.CopyTo($fileStream)
        $fileStream.Close(); $stream.Close(); $response.Close()
        return $true
    } catch { return $false }
}

function Send-FtpFile {
    param([string]$LocalPath, [string]$RemotePath)
    $uri = "ftp://$($config.host)$RemotePath"
    $request = [System.Net.FtpWebRequest]::Create($uri)
    $request.Method = [System.Net.WebRequestMethods+Ftp]::UploadFile
    $request.Credentials = New-Object System.Net.NetworkCredential($config.username, $config.password)
    $request.UseBinary = $true
    $request.UsePassive = $true
    $bytes = [System.IO.File]::ReadAllBytes($LocalPath)
    $request.ContentLength = $bytes.Length
    $stream = $request.GetRequestStream()
    $stream.Write($bytes, 0, $bytes.Length)
    $stream.Close()
    $request.GetResponse().Close()
}

function Ensure-FtpDirectory {
    param([string]$RemoteDir)
    if ($RemoteDir -eq '/' -or [string]::IsNullOrWhiteSpace($RemoteDir)) { return }
    $parent = Split-Path $RemoteDir -Parent
    if ($parent -and $parent -ne '/') { Ensure-FtpDirectory $parent }
    try {
        $uri = "ftp://$($config.host)$RemoteDir"
        $request = [System.Net.FtpWebRequest]::Create($uri)
        $request.Method = [System.Net.WebRequestMethods+Ftp]::MakeDirectory
        $request.Credentials = New-Object System.Net.NetworkCredential($config.username, $config.password)
        $request.UsePassive = $true
        $request.GetResponse().Close()
    } catch { }
}

$listReq = [System.Net.FtpWebRequest]::Create("ftp://$($config.host)/")
$listReq.Method = [System.Net.WebRequestMethods+Ftp]::ListDirectory
$listReq.Credentials = New-Object System.Net.NetworkCredential($config.username, $config.password)
$listReq.UsePassive = $true
$listReq.GetResponse().Close()
Write-Host "FTP OK on $($config.host)" -ForegroundColor Green

$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$backupDir = Join-Path $backupRoot $stamp
$latestLink = Join-Path $backupRoot 'latest'

if ($Rollback) {
    if (-not (Test-Path $latestLink)) { Write-Error "No backup at $latestLink" }
    $backupDir = (Get-Content $latestLink -Raw).Trim()
    Write-Host "Rolling back from $backupDir ..." -ForegroundColor Yellow
    foreach ($rel in $deployFiles) {
        $localBackup = Join-Path $backupDir $rel
        if (-not (Test-Path $localBackup)) { continue }
        $remoteFile = "$remoteBase/$($rel.Replace('\','/'))".Replace('\','/')
        Ensure-FtpDirectory (Split-Path $remoteFile -Parent)
        Send-FtpFile -LocalPath $localBackup -RemotePath $remoteFile
        Write-Host "  restored $rel"
    }
    Write-Host "Rollback done. Purge all caches." -ForegroundColor Green
    exit 0
}

New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
foreach ($rel in $deployFiles) {
    $remoteFile = "$remoteBase/$($rel.Replace('\','/'))".Replace('\','/')
    if (Get-FtpFile -RemotePath $remoteFile -LocalPath (Join-Path $backupDir $rel)) {
        Write-Host "  backed up $rel"
    } else {
        Write-Warning "  no remote file to backup: $rel (first deploy?)"
    }
}
Set-Content -Path $latestLink -Value $backupDir -NoNewline
Set-Content -Path (Join-Path $backupRoot 'ROLLBACK.md') -Value @"
# Rollback — gallery sort by Sent date

Deployed: $stamp

## Quick rollback

``````powershell
.\scripts\deploy-gallery-feedback-sort.ps1 -Rollback
``````

Then purge Bluehost + Autoptimize cache.
"@

foreach ($rel in $deployFiles) {
    $local = Join-Path $pluginDir $rel
    if (-not (Test-Path $local)) { Write-Error "Missing local file: $local" }
    $remoteFile = "$remoteBase/$($rel.Replace('\','/'))".Replace('\','/')
    Ensure-FtpDirectory (Split-Path $remoteFile -Parent)
    Send-FtpFile -LocalPath $local -RemotePath $remoteFile
    Write-Host "  uploaded $rel"
}

Write-Host ""
Write-Host "Done. Backup: $backupDir" -ForegroundColor Green
Write-Host "Test: https://arttutorhanoi.com/free-art-feedback/ — Pavel (Sent 12/6) should be first." -ForegroundColor Green
Write-Host "Rollback: .\scripts\deploy-gallery-feedback-sort.ps1 -Rollback"
