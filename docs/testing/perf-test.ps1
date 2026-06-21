# ============================================================================
#  AdminView API — Performance Measurement Script
#  Measures average response time (ms) over N runs for key endpoints.
#  Produces a report-ready table for the PFE "Performance" section.
#
#  USAGE (from this folder):
#    powershell -ExecutionPolicy Bypass -File .\perf-test.ps1
#    powershell -ExecutionPolicy Bypass -File .\perf-test.ps1 -Base "https://adminview-api.onrender.com"
#    powershell -ExecutionPolicy Bypass -File .\perf-test.ps1 -Email "you@test.com" -Password "secret"
# ============================================================================

param(
    [string]$Base = "http://127.0.0.1:8000",
    [string]$Email = "test@example.com",
    [string]$Password = "password",
    [int]$Runs = 5
)

$ErrorActionPreference = "Stop"

function Measure-Endpoint {
    param(
        [string]$Name,
        [string]$Method,
        [string]$Url,
        [hashtable]$Headers = @{},
        [string]$Body = $null,
        [int]$Runs = 5
    )

    $times = @()
    $lastStatus = "n/a"

    for ($i = 1; $i -le $Runs; $i++) {
        try {
            $sw = [System.Diagnostics.Stopwatch]::StartNew()
            $params = @{
                Method      = $Method
                Uri         = $Url
                Headers     = $Headers
                TimeoutSec  = 60
                UseBasicParsing = $true
            }
            if ($Body) {
                $params["Body"] = $Body
                $params["ContentType"] = "application/json"
            }
            $resp = Invoke-WebRequest @params
            $sw.Stop()
            $times += $sw.ElapsedMilliseconds
            $lastStatus = $resp.StatusCode
        }
        catch {
            $sw.Stop()
            $times += $sw.ElapsedMilliseconds
            if ($_.Exception.Response) {
                $lastStatus = [int]$_.Exception.Response.StatusCode
            } else {
                $lastStatus = "ERR"
            }
        }
        Start-Sleep -Milliseconds 150
    }

    $avg = [math]::Round(($times | Measure-Object -Average).Average, 0)
    $min = ($times | Measure-Object -Minimum).Minimum
    $max = ($times | Measure-Object -Maximum).Maximum

    return [PSCustomObject]@{
        Endpoint = $Name
        Status   = $lastStatus
        "Avg(ms)"= $avg
        "Min(ms)"= $min
        "Max(ms)"= $max
        Runs     = $Runs
    }
}

Write-Host ""
Write-Host "=== AdminView API Performance Test ===" -ForegroundColor Cyan
Write-Host "Target : $Base"
Write-Host "Runs   : $Runs per endpoint"
Write-Host ""

$jsonHeaders = @{ "Accept" = "application/json" }

# 1) Health check
$results = @()
$results += Measure-Endpoint -Name "GET /up" -Method "GET" -Url "$Base/up" -Headers $jsonHeaders -Runs $Runs

# 2) Login (also captures token for authenticated calls)
$loginBody = @{ email = $Email; password = $Password } | ConvertTo-Json
$results += Measure-Endpoint -Name "POST /api/auth/login" -Method "POST" -Url "$Base/api/auth/login" -Headers $jsonHeaders -Body $loginBody -Runs $Runs

# Grab a real token once for the authenticated endpoint
$token = $null
try {
    $loginResp = Invoke-RestMethod -Method POST -Uri "$Base/api/auth/login" -Headers $jsonHeaders -Body $loginBody -ContentType "application/json" -TimeoutSec 60
    $token = $loginResp.access_token
}
catch {
    Write-Host "WARN: Could not log in to measure authenticated endpoint. Check -Email / -Password." -ForegroundColor Yellow
}

# 3) Plans (authenticated)
if ($token) {
    $authHeaders = @{ "Accept" = "application/json"; "Authorization" = "Bearer $token" }
    $results += Measure-Endpoint -Name "GET /api/plans (auth)" -Method "GET" -Url "$Base/api/plans" -Headers $authHeaders -Runs $Runs
}
else {
    $results += [PSCustomObject]@{ Endpoint = "GET /api/plans (auth)"; Status = "SKIPPED"; "Avg(ms)" = "-"; "Min(ms)" = "-"; "Max(ms)" = "-"; Runs = 0 }
}

Write-Host ""
$results | Format-Table -AutoSize

# Markdown table for the report
Write-Host ""
Write-Host "=== Copy into report (Markdown) ===" -ForegroundColor Green
Write-Host "| Endpoint | Status | Avg (ms) | Min (ms) | Max (ms) |"
Write-Host "|----------|--------|----------|----------|----------|"
foreach ($r in $results) {
    Write-Host ("| {0} | {1} | {2} | {3} | {4} |" -f $r.Endpoint, $r.Status, $r.'Avg(ms)', $r.'Min(ms)', $r.'Max(ms)')
}
Write-Host ""
