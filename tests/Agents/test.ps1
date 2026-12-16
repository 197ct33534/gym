param(
    [string] $Tools = (Join-Path (Split-Path -Qualifier $PSScriptRoot) '\Codex-tmp\gym'),
    [switch] $Install
)
$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

function Invoke-FitCheck {
    param([string] $Program, [string[]] $Parameters)
    & $Program @Parameters
    if ($LASTEXITCODE -ne 0) { throw "$Program exited with status $LASTEXITCODE" }
}

$Tools = [IO.Path]::GetFullPath($Tools)
$Root = (Resolve-Path "$PSScriptRoot/../..").Path
if ([IO.Path]::GetPathRoot($Tools) -ne [IO.Path]::GetPathRoot($Root) -or
    $Tools.StartsWith($Root, [StringComparison]::OrdinalIgnoreCase)) {
    throw 'Use a separate tools folder on the same drive as FIT90.'
}
$commits = @{
    'web-agent-testers' = 'a7a4dcbd9dfffdeec39d8103a4a917d91e15bfef'
    'mobile-agent-testers' = '9c921cbf3fcb0012d61cb6aa94cc4f94e1714cac'
}
$python = "$Tools/mobilepy/Scripts/python.exe"
if ([version](node -p 'process.versions.node') -lt [version]'22.18.0') {
    $nodeBin = "$Tools/qa-js/node_modules/node-win-x64/bin"
    if ($Install -and !(Test-Path "$nodeBin/node.exe")) {
        Invoke-FitCheck npm.cmd @('install','--prefix',"$Tools/qa-js",'--ignore-scripts','--no-fund','--no-audit','node-win-x64@22.22.0')
    }
    if (!(Test-Path "$nodeBin/node.exe")) { throw 'Run with -Install to get a compatible Node version.' }
    $env:Path = "$nodeBin;$env:Path"
}
$web = "$Tools/web-agent-testers"
$env:PLAYWRIGHT_BROWSERS_PATH = "$Tools/pw"
$env:UV_CACHE_DIR = "$Tools/uv"
foreach ($name in $commits.Keys) {
    $folder = Join-Path $Tools $name
    if ($Install -and !(Test-Path -LiteralPath $folder)) {
        Invoke-FitCheck git @('clone','--no-checkout',"https://github.com/pierridotite/$name.git",$folder)
        Invoke-FitCheck git @('-C',$folder,'checkout','--detach',$commits[$name])
    }
    if (!(Test-Path "$folder/.git")) { throw "Missing $name, run with -Install first." }
    $head = git -C $folder rev-parse HEAD
    if ($head -ne $commits[$name] -or (git -C $folder status --porcelain --untracked-files=no)) {
        throw "Unexpected revision or modified sources in $folder"
    }
}
if ($Install) {
    Invoke-FitCheck npm.cmd @('ci','--prefix',$web,'--ignore-scripts','--no-audit','--no-fund')
    Invoke-FitCheck node @("$web/node_modules/playwright/cli.js",'install','chromium','--only-shell')
    if (!(Test-Path $python)) {
        Invoke-FitCheck uv @('venv',"$Tools/mobilepy",'--python','3.13')
    }
    Invoke-FitCheck uv @('pip','install','--python',$python,'playwright==1.58.0','pillow==13.0.0')
    Invoke-FitCheck $python @('-m','playwright','install','chromium','--only-shell','webkit')
}
Push-Location $Root
try {
    Invoke-FitCheck npm.cmd @('run','build')
    Invoke-FitCheck $python @('-X','utf8',"$PSScriptRoot/run.py",$Tools)
} finally {
    Pop-Location
}
