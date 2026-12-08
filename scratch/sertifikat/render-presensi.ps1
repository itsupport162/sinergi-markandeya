Add-Type -AssemblyName System.Drawing
$base = $PSScriptRoot
$source = [Drawing.Bitmap]::new((Join-Path $base 'presensi-hi.png'))
$canvas = [Drawing.Bitmap]::new(1920,1080)
$g = [Drawing.Graphics]::FromImage($canvas)
$g.SmoothingMode = [Drawing.Drawing2D.SmoothingMode]::AntiAlias
$g.TextRenderingHint = [Drawing.Text.TextRenderingHint]::AntiAliasGridFit
function Color($hex) { [Drawing.ColorTranslator]::FromHtml($hex) }
function Brush($hex) { [Drawing.SolidBrush]::new((Color $hex)) }
function Box($x,$y,$w,$h,$hex) { $g.FillRectangle((Brush $hex),$x,$y,$w,$h) }
function Line($x1,$y1,$x2,$y2,$hex,$width) { $g.DrawLine([Drawing.Pen]::new((Color $hex),$width),$x1,$y1,$x2,$y2) }
function Label($value,$x,$y,$size,$font,$hex,$bold=$false) {
  $style = if ($bold) { [Drawing.FontStyle]::Bold } else { [Drawing.FontStyle]::Regular }
  $g.DrawString($value,[Drawing.Font]::new($font,$size,$style,[Drawing.GraphicsUnit]::Pixel),(Brush $hex),[single]$x,[single]$y)
}
Box 0 0 1920 1080 '#10233E'
Box 1168 0 752 1080 '#F4ECDC'
Box 1165 0 3 1080 '#C89B55'
Box 0 0 1920 12 '#D6AE68'
$arc = [Drawing.Pen]::new((Color '#263C58'),2)
foreach ($r in 175, 215, 255, 295) { $g.DrawEllipse($arc,(1080-$r),(1060-$r),($r*2),($r*2)) }
Box 103 106 44 5 '#D6AE68'
Label 'UNIVERSITAS MARKANDEYA' 160 86 31 'Segoe UI' '#F1D9AA' $true
Label 'Presensi' 88 191 126 'Georgia' '#FFFFFF'
Label 'Peserta' 94 334 126 'Georgia' '#FFFFFF'
Line 104 537 998 537 '#53647A' 2
Label 'Pelatihan Penulisan Proposal Penelitian' 93 577 39 'Segoe UI' '#FFFFFF' $true
Label 'dan Pengabdian kepada Masyarakat' 93 633 39 'Segoe UI' '#FFFFFF' $true
Label 'Hibah DIKTI bagi Dosen' 93 689 39 'Segoe UI' '#FFFFFF' $true
Label 'Kamis, 3 Desember 2026' 97 875 34 'Segoe UI' '#F1D9AA'
Box 1255 168 586 692 '#E3D4B8'
Box 1247 157 586 692 '#FFFFFF'
Label 'PINDAI QR PRESENSI' 1329 217 38 'Segoe UI' '#10233E' $true
# Locate the original dark symbol within the known area of the PDF.
$minX=$source.Width; $maxX=0; $minY=$source.Height; $maxY=0
for ($y=275; $y -lt 675; $y++) {
  for ($x=875; $x -lt 1260; $x++) {
    if ($source.GetPixel($x,$y).R -lt 110) {
      $minX=[Math]::Min($minX,$x); $maxX=[Math]::Max($maxX,$x)
      $minY=[Math]::Min($minY,$y); $maxY=[Math]::Max($maxY,$y)
    }
  }
}
if ($maxX -le $minX -or $maxY -le $minY) { throw 'QR source crop missing' }
$g.InterpolationMode = [Drawing.Drawing2D.InterpolationMode]::NearestNeighbor
$g.PixelOffsetMode = [Drawing.Drawing2D.PixelOffsetMode]::Half
$crop = [Drawing.Rectangle]::new($minX,$minY,($maxX-$minX+1),($maxY-$minY+1))
$target = [Drawing.Rectangle]::new(1325,306,430,430)
$g.DrawImage($source,$target,$crop,[Drawing.GraphicsUnit]::Pixel)
Label 'Arahkan kamera HP ke kode QR' 1329 780 28 'Segoe UI' '#273D55'
$canvas.Save((Join-Path $base 'Slide-Presensi-Markandeya.png'),[Drawing.Imaging.ImageFormat]::Png)
$g.Dispose(); $source.Dispose(); $canvas.Dispose()
