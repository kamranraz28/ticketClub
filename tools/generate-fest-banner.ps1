<#
.SYNOPSIS
    Generates the BCS ICT Fest 2026 event banner.

.DESCRIPTION
    Drawn with GDI+ so the asset is a real raster PNG: the admin upload rules
    allow only jpeg/png/jpg/webp, and the ticket PDF renderer is not reliable
    with SVG. Output lands in public/images/events/, which is deployed with the
    app, so the seeder can publish it into storage on a fresh install.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File tools/generate-fest-banner.ps1
#>

[CmdletBinding()]
param(
    [int]    $Width  = 1600,
    [int]    $Height = 900,
    [string] $Out
)

Add-Type -AssemblyName System.Drawing
$ErrorActionPreference = 'Stop'

if (-not $Out) {
    $root = if ($PSScriptRoot) { Split-Path -Parent $PSScriptRoot } else { (Get-Location).Path }
    $Out  = Join-Path $root 'public\images\events\bcs-ict-fest-2026.png'
}

# ---------------------------------------------------------------- palette ---
$Ink     = [System.Drawing.Color]::FromArgb(6, 11, 24)
$Ink3    = [System.Drawing.Color]::FromArgb(4, 8, 18)
$Green   = [System.Drawing.Color]::FromArgb(34, 197, 94)
$Red     = [System.Drawing.Color]::FromArgb(225, 29, 72)
$Gold    = [System.Drawing.Color]::FromArgb(250, 204, 21)
$Cyan    = [System.Drawing.Color]::FromArgb(34, 211, 238)
$Fuchsia = [System.Drawing.Color]::FromArgb(232, 121, 249)
$White   = [System.Drawing.Color]::FromArgb(255, 255, 255)
$Muted   = [System.Drawing.Color]::FromArgb(178, 192, 216)

$FS = [System.Drawing.FontStyle]
$LGM = [System.Drawing.Drawing2D.LinearGradientMode]
# ------------------------------------------------------------------ setup ---
$bmp = New-Object System.Drawing.Bitmap -ArgumentList @($Width, $Height, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
$g = [System.Drawing.Graphics]::FromImage($bmp)
$g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::AntiAliasGridFit
$g.CompositingQuality = [System.Drawing.Drawing2D.CompositingQuality]::HighQuality
$g.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
$g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic

function New-Solid([System.Drawing.Color]$C) { New-Object System.Drawing.SolidBrush -ArgumentList @($C) }
function New-Pen([System.Drawing.Color]$C, [single]$W) { New-Object System.Drawing.Pen -ArgumentList @($C, $W) }
function New-Font([string]$N, [single]$S, [System.Drawing.FontStyle]$St) { New-Object System.Drawing.Font -ArgumentList @($N, $S, $St, [System.Drawing.GraphicsUnit]::Pixel) }
function New-Pt([single]$X, [single]$Y) { New-Object System.Drawing.PointF -ArgumentList @($X, $Y) }

# Point-to-point linear gradient: (c1, c2, x1, y1, x2, y2)
function New-LinXY {
    param([System.Drawing.Color]$C1, [System.Drawing.Color]$C2,
          [single]$X1, [single]$Y1, [single]$X2, [single]$Y2)
    New-Object System.Drawing.Drawing2D.LinearGradientBrush -ArgumentList @(
        (New-Pt $X1 $Y1), (New-Pt $X2 $Y2), $C1, $C2)
}

# Vertical fade across a rect: (c1, c2, x, y, w, h)
function New-LinV {
    param([System.Drawing.Color]$C1, [System.Drawing.Color]$C2,
          [single]$X, [single]$Y, [single]$W, [single]$H)
    $r = New-Object System.Drawing.RectangleF -ArgumentList @($X, $Y, $W, $H)
    New-Object System.Drawing.Drawing2D.LinearGradientBrush -ArgumentList @($r, $C1, $C2, $LGM::Vertical)
}

# Soft radial glow.
function Add-Glow {
    param([single]$Cx, [single]$Cy, [single]$Rx, [single]$Ry,
          [System.Drawing.Color]$Color, [int]$Alpha)
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $path.AddEllipse($Cx - $Rx, $Cy - $Ry, 2 * $Rx, 2 * $Ry)
    $br = New-Object System.Drawing.Drawing2D.PathGradientBrush -ArgumentList @($path)
    $br.CenterPoint = New-Pt $Cx $Cy
    $br.CenterColor = [System.Drawing.Color]::FromArgb($Alpha, $Color)
    $br.SurroundColors = @([System.Drawing.Color]::FromArgb(0, $Color))
    $g.FillPath($br, $path)
    $br.Dispose()
    $path.Dispose()
}

function Write-Text([string]$Text, $Font, [System.Drawing.Brush]$Brush, [single]$X, [single]$Y) {
    $g.DrawString($Text, $Font, $Brush, $X, $Y)
}

# ============================================================ 1. base fill ===
$bg = New-LinXY $Ink $Ink3 0 0 ($Width * 0.35) $Height
$g.FillRectangle($bg, 0, 0, $Width, $Height)
$bg.Dispose()

# ============================================================= 2. auroras ===
Add-Glow ($Width * 0.10) ($Height * 0.92) 640 540 $Green   100
Add-Glow ($Width * 0.88) ($Height * 0.12) 620 520 $Red      96
Add-Glow ($Width * 0.52) ($Height * 1.04) 800 430 $Cyan     50
Add-Glow ($Width * 0.70) ($Height * 0.02) 440 320 $Gold     44
Add-Glow ($Width * 0.30) ($Height * 0.30) 480 420 $Fuchsia  36

# ================================================================ 3. grid ===
$gridPen = New-Pen ([System.Drawing.Color]::FromArgb(20, 150, 190, 255)) 1
for ($x = 0; $x -le $Width; $x += 40)  { $g.DrawLine($gridPen, $x, 0, $x, $Height) }
for ($y = 0; $y -le $Height; $y += 40) { $g.DrawLine($gridPen, 0, $y, $Width, $y) }
$gridPen.Dispose()

$dotHot  = New-Solid ([System.Drawing.Color]::FromArgb(48, 190, 220, 255))
$dotCool = New-Solid ([System.Drawing.Color]::FromArgb(24, 190, 220, 255))
for ($y = 24; $y -lt $Height; $y += 28) {
    for ($x = 24; $x -lt $Width; $x += 28) {
        if ($x -lt ($Width * 0.52)) { $g.FillEllipse($dotHot,  $x, $y, 2.4, 2.4) }
        else                        { $g.FillEllipse($dotCool, $x, $y, 2.0, 2.0) }
    }
}
$dotHot.Dispose(); $dotCool.Dispose()

# ======================================================== 4. light beams ===
function Add-Beam([single]$XA, [single]$XB, [single]$YBottom, [System.Drawing.Color]$Color, [int]$Alpha) {
    $span = $XB - $XA
    $pts = New-Object System.Drawing.PointF[] 4
    $pts[0] = New-Pt $XA 0
    $pts[1] = New-Pt $XB 0
    $pts[2] = New-Pt ($XA + $span * 1.15) $YBottom
    $pts[3] = New-Pt ($XA - $span * 0.15) $YBottom
    $b = New-LinV ([System.Drawing.Color]::FromArgb($Alpha, $Color)) ([System.Drawing.Color]::FromArgb(0, $Color)) 0 0 $Width $YBottom
    $g.FillPolygon($b, $pts)
    $b.Dispose()
}
Add-Beam ($Width * 0.19) ($Width * 0.28) ($Height * 0.72) ([System.Drawing.Color]::FromArgb(125, 211, 252)) 30
Add-Beam ($Width * 0.57) ($Width * 0.64) ($Height * 0.72) $Gold 24

# =================================================== 5. venue motif (right) ==
$vx = [single]($Width * 0.615)
$vy = [single]($Height * 0.235)
$vw = [single]($Width * 0.335)
$vh = [single]($Height * 0.50)

$screen = New-LinV ([System.Drawing.Color]::FromArgb(255, 18, 30, 58)) ([System.Drawing.Color]::FromArgb(255, 8, 14, 30)) $vx $vy $vw $vh
$g.FillRectangle($screen, $vx, $vy, $vw, $vh)
$screen.Dispose()

$g.DrawRectangle((New-Pen ([System.Drawing.Color]::FromArgb(150, 56, 189, 248)) 3), $vx, $vy, $vw, $vh)

# Screen content: a hall-plan grid echoing the real day/hall/slot schedule.
$pad = 26.0
$cx0 = $vx + $pad; $cy0 = $vy + $pad
$cw  = $vw - (2 * $pad); $ch = $vh - (2 * $pad)
$hallPen = New-Pen ([System.Drawing.Color]::FromArgb(56, 125, 211, 252)) 1
for ($i = 1; $i -lt 6; $i++) {
    $gx = [single]($cx0 + ($cw * $i / 6))
    $g.DrawLine($hallPen, $gx, $cy0, $gx, [single]($cy0 + $ch))
}
for ($i = 1; $i -lt 4; $i++) {
    $gy = [single]($cy0 + ($ch * $i / 4))
    $g.DrawLine($hallPen, $cx0, $gy, [single]($cx0 + $cw), $gy)
}
$hallPen.Dispose()

# Seats, thinning out so the room reads as filling up.
$seatHot  = New-Solid ([System.Drawing.Color]::FromArgb(200, 34, 197, 94))
$seatWarm = New-Solid ([System.Drawing.Color]::FromArgb(110, 250, 204, 21))
$seed = 7
for ($r = 0; $r -lt 9; $r++) {
    for ($c = 0; $c -lt 13; $c++) {
        $seed = [int](($seed * 1103515245 + 12345) -band 0x7fffffff)
        $t = ($seed -band 0xff) / 255.0
        $px = [single]($cx0 + 12 + ($c * (($cw - 24) / 12)))
        $py = [single]($cy0 + 14 + ($r * (($ch - 28) / 8)))
        if     ($t -lt 0.62) { $g.FillEllipse($seatHot,  $px, $py, 8, 8) }
        elseif ($t -lt 0.88) { $g.FillEllipse($seatWarm, $px, $py, 8, 8) }
    }
}
$seatHot.Dispose(); $seatWarm.Dispose()

# Stage lip
$stage = New-LinV ([System.Drawing.Color]::FromArgb(240, 225, 29, 72)) ([System.Drawing.Color]::FromArgb(240, 124, 15, 42)) ($vx - 18) ($vy + $vh) ($vw + 36) 26
$g.FillRectangle($stage, ($vx - 18), ($vy + $vh), ($vw + 36), 26)
$stage.Dispose()

# Audience rows
$aud = New-Solid ([System.Drawing.Color]::FromArgb(215, 2, 6, 16))
for ($r = 0; $r -lt 2; $r++) {
    for ($c = 0; $c -lt 22; $c++) {
        $px = [single]($vx - 40 + ($c * 40))
        $py = [single]($vy + $vh + 58 + ($r * 34))
        $g.FillEllipse($aud, $px, $py, 24, 24)
        $g.FillRectangle($aud, ($px - 4), ($py + 22), 32, 26)
    }
}
$aud.Dispose()

# ============================================================== 6. copy ====
$left = 96.0
$fb = New-Font 'Segoe UI Semibold' 21 $FS::Bold
Write-Text 'B A N G L A D E S H   C O M P U T E R   S O C I E T Y' $fb (New-Solid $Green) $left ($vy - 6)
$fb.Dispose()

$ft = New-Font 'Segoe UI Black' 126 $FS::Bold
Write-Text 'BCS ICT FEST' $ft (New-Solid $White) $left ($vy + 38)
$ft.Dispose()

$fyr = New-Font 'Segoe UI Black' 116 $FS::Bold
$yearBrush = New-LinXY $Gold $Red $left ($vy + 184) ($left + 330) ($vy + 184)
Write-Text '2026' $fyr $yearBrush $left ($vy + 190)
$yearBrush.Dispose(); $fyr.Dispose()

$rule = New-LinXY $Gold ([System.Drawing.Color]::FromArgb(0, 250, 204, 21)) $left ($vy + 324) ($left + 430) ($vy + 324)
$g.FillRectangle($rule, $left, ($vy + 322), 430, 5)
$rule.Dispose()

$fd = New-Font 'Segoe UI Semibold' 40 $FS::Bold
Write-Text '01 - 03 OCTOBER 2026' $fd (New-Solid $Muted) $left ($vy + 352)
$fd.Dispose()

$fsub = New-Font 'Segoe UI' 25 $FS::Regular
Write-Text 'Bangladesh-China Friendship Conference Center   .   Dhaka' $fsub (New-Solid $Muted) $left ($vy + 406)
$fsub.Dispose()

# Stat chips
$chipY = [single]($Height - 118)
$chips = @(
    @{ t = '15 MODULES'; c = $Cyan },
    @{ t = '11 HALLS';   c = $Green },
    @{ t = '3 DAYS';     c = $Gold }
)
$fc = New-Font 'Segoe UI Semibold' 23 $FS::Bold
$cxp = [single]$left
foreach ($chip in $chips) {
    $tw = $g.MeasureString($chip.t, $fc).Width
    $boxW = [single]($tw + 44)

    $box = New-LinV ([System.Drawing.Color]::FromArgb(56, $chip.c)) ([System.Drawing.Color]::FromArgb(16, $chip.c)) $cxp $chipY $boxW 44
    $g.FillRectangle($box, $cxp, $chipY, $boxW, 44)
    $box.Dispose()
    $g.DrawRectangle((New-Pen ([System.Drawing.Color]::FromArgb(125, $chip.c)) 1.5), $cxp, $chipY, $boxW, 44)

    Write-Text $chip.t $fc (New-Solid $chip.c) ([single]($cxp + 22)) ([single]($chipY + 9))
    $cxp = [single]($cxp + $boxW + 14)
}
$fc.Dispose()

# =========================================================== 7. vignette ===
$ringPath = New-Object System.Drawing.Drawing2D.GraphicsPath
$ringPath.AddEllipse([single](-($Width * 0.20)), [single](-($Height * 0.30)), [single]($Width * 1.40), [single]($Height * 1.60))
$vig = New-Object System.Drawing.Drawing2D.PathGradientBrush -ArgumentList @($ringPath)
$vig.CenterColor = [System.Drawing.Color]::FromArgb(0, 0, 0, 0)
$vig.SurroundColors = @([System.Drawing.Color]::FromArgb(175, 0, 0, 0))
$vig.CenterPoint = New-Pt ($Width / 2) ($Height / 2)
$g.FillRectangle($vig, 0, 0, $Width, $Height)
$vig.Dispose()
$ringPath.Dispose()

# ============================================================= 8. output ===
$dir = Split-Path -Parent $Out
if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Path $dir -Force | Out-Null }
$bmp.Save($Out, [System.Drawing.Imaging.ImageFormat]::Png)
$g.Dispose()
$bmp.Dispose()

$kb = (Get-Item $Out).Length / 1KB
Write-Output ("Wrote {0}  ({1}x{2}, {3:N0} KB)" -f $Out, $Width, $Height, $kb)
