# Syntax-check every PHP file:  powershell -File tests\seo\lint.ps1 [path\to\php.exe]
param([string]$php = 'C:\xampp\New folder\php\php.exe')
$n = 0; $bad = 0
Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '\\(vendor|node_modules|\.git)\\' } | ForEach-Object {
  $o = & $php -l $_.FullName 2>&1
  if ($LASTEXITCODE -ne 0) { $bad++; "FAIL $($_.FullName): $o" } else { $n++ }
}
"Syntax OK: $n files, errors: $bad"; exit $(if ($bad) {1} else {0})
