param(
    [int]$Width = 390,
    [int]$Height = 844,
    [string]$TitleMatch = 'TicketClub'
)

Add-Type @"
using System;
using System.Text;
using System.Runtime.InteropServices;
public class Win {
    [DllImport("user32.dll")] public static extern bool SetWindowPos(IntPtr hWnd, IntPtr after, int X, int Y, int cx, int cy, uint flags);
    [DllImport("user32.dll")] public static extern bool ShowWindow(IntPtr hWnd, int nCmdShow);
    [DllImport("user32.dll")] public static extern bool IsWindowVisible(IntPtr hWnd);
    [DllImport("user32.dll")] public static extern uint GetWindowThreadProcessId(IntPtr hWnd, out uint procId);
    [DllImport("user32.dll")] public static extern bool EnumWindows(EnumProc cb, IntPtr l);
    [DllImport("user32.dll")] public static extern bool GetWindowRect(IntPtr hWnd, out RECT r);
    [DllImport("user32.dll")] public static extern int GetClassName(IntPtr hWnd, StringBuilder s, int max);
    [DllImport("user32.dll")] public static extern int GetWindowText(IntPtr hWnd, StringBuilder s, int max);
    public delegate bool EnumProc(IntPtr hWnd, IntPtr l);
    public struct RECT { public int Left, Top, Right, Bottom; }
}
"@ -ErrorAction SilentlyContinue

$found = New-Object System.Collections.ArrayList
$cb = [Win+EnumProc]{
    param($h, $l)
    if ([Win]::IsWindowVisible($h)) {
        $cn = New-Object System.Text.StringBuilder 256
        [void][Win]::GetClassName($h, $cn, 256)
        if ($cn.ToString() -eq 'Chrome_WidgetWin_1') {
            $tb = New-Object System.Text.StringBuilder 512
            [void][Win]::GetWindowText($h, $tb, 512)
            $r = New-Object Win+RECT
            [void][Win]::GetWindowRect($h, [ref]$r)
            $procId = 0
            [void][Win]::GetWindowThreadProcessId($h, [ref]$procId)
            [void]$found.Add([pscustomobject]@{
                Handle = $h; Title = $tb.ToString()
                W = $r.Right - $r.Left; H = $r.Bottom - $r.Top
            })
        }
    }
    return $true
}
[void][Win]::EnumWindows($cb, [IntPtr]::Zero)

$target = $found | Where-Object { $_.Title -like "*$TitleMatch*" } | Sort-Object { $_.W * $_.H } -Descending | Select-Object -First 1
if (-not $target) {
    Write-Output "NOTFOUND"
    $found | ForEach-Object { Write-Output ("  [{0}] {1}x{2}" -f $_.Title, $_.W, $_.H) }
    exit 1
}

[void][Win]::ShowWindow($target.Handle, 9)
Start-Sleep -Milliseconds 300
[void][Win]::SetWindowPos($target.Handle, [IntPtr]::Zero, 0, 0, $Width, $Height, 0x0040)
Start-Sleep -Milliseconds 600
$r = New-Object Win+RECT
[void][Win]::GetWindowRect($target.Handle, [ref]$r)
Write-Output ("OK|'{0}'|actual={1}x{2}" -f $target.Title, ($r.Right - $r.Left), ($r.Bottom - $r.Top))
