# Denonbay live SEO/HTTP check. Run from repo root:  powershell -File tests\seo\live.ps1
# Read-only GET/HEAD requests against production. Does not modify anything.
$base = 'https://denonbay.com'
$expect = @(
  @{u='http://denonbay.com/';            code=301; loc='https://denonbay.com/'},
  @{u='http://www.denonbay.com/';        code=301; loc='https://denonbay.com/'},
  @{u='https://www.denonbay.com/';       code=301; loc='https://denonbay.com/'},
  @{u='https://denonbay.com/';           code=200},
  @{u='https://denonbay.com/index.php';  code=301; loc='https://denonbay.com/'},
  @{u="$base/robots.txt";                code=200},
  @{u="$base/sitemap.xml";               code=200},
  @{u="$base/room-details.php?id=99999"; code=404},
  @{u="$base/destination-details.php?slug=nope"; code=404},
  @{u="$base/no-such-page";              code=404},
  @{u="$base/config/database.php";       code=403},
  @{u="$base/database/denvonbay.sqlite"; code=403},
  @{u="$base/tests/seo/audit.php";       code=403},
  @{u="$base/includes/seo.php";          code=403}
)
$bad = 0
foreach ($e in $expect) {
  $h = curl.exe -s -I --max-time 20 $e.u
  $code = [int](($h | Select -First 1) -replace '^HTTP/\S+ (\d+).*','$1')
  $loc  = (($h | Where-Object { $_ -match '^(?i)location:' }) -replace '^(?i)location:\s*','').Trim()
  $ok = ($code -eq $e.code) -and (-not $e.loc -or $loc -eq $e.loc)
  if (-not $ok) { $bad++ }
  '{0}  {1} -> {2} {3}  (expected {4})' -f ($(if($ok){'PASS'}else{'FAIL'})), $e.u, $code, $loc, $e.code
}
# Sitemap: every URL must return 200 and be absolute https non-www
$xml = [xml](curl.exe -s "$base/sitemap.xml")
foreach ($u in $xml.urlset.url) {
  $c = curl.exe -s -o NUL -w '%{http_code}' $u.loc
  if ($c -ne '200') { $bad++; "FAIL sitemap url $($u.loc) -> $c" }
}
"Sitemap URLs checked: $($xml.urlset.url.Count)"
"Failures: $bad"; exit $(if ($bad) {1} else {0})
