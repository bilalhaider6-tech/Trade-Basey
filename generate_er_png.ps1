Add-Type -AssemblyName System.Drawing

$output = Join-Path (Get-Location) "er_diagram.png"
$width = 1600
$height = 1000

$bitmap = New-Object System.Drawing.Bitmap $width, $height
$graphics = [System.Drawing.Graphics]::FromImage($bitmap)
$graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$graphics.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit

$pageBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(245, 247, 251))
$boxBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
$inkBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(31, 41, 55))
$mutedBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(100, 116, 139))
$whiteBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
$borderPen = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(203, 213, 225)), 2
$linePen = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(71, 85, 105)), 3

$titleFont = New-Object System.Drawing.Font "Arial", 28, ([System.Drawing.FontStyle]::Bold)
$subtitleFont = New-Object System.Drawing.Font "Arial", 15
$entityTitleFont = New-Object System.Drawing.Font "Arial", 16, ([System.Drawing.FontStyle]::Bold)
$fieldFont = New-Object System.Drawing.Font "Arial", 13
$keyFont = New-Object System.Drawing.Font "Arial", 13, ([System.Drawing.FontStyle]::Bold)
$labelFont = New-Object System.Drawing.Font "Arial", 12, ([System.Drawing.FontStyle]::Bold)
$noteFont = New-Object System.Drawing.Font "Arial", 11

$colors = @{
    user = [System.Drawing.Color]::FromArgb(15, 118, 110)
    trade = [System.Drawing.Color]::FromArgb(37, 99, 235)
    hold = [System.Drawing.Color]::FromArgb(124, 58, 237)
    pay = [System.Drawing.Color]::FromArgb(194, 65, 12)
    bank = [System.Drawing.Color]::FromArgb(4, 120, 87)
}

function Draw-ArrowLine {
    param($g, $pen, [float]$x1, [float]$y1, [float]$x2, [float]$y2)

    $g.DrawLine($pen, $x1, $y1, $x2, $y2)

    $angle = [Math]::Atan2($y2 - $y1, $x2 - $x1)
    $size = 14
    $spread = 0.55

    $p1x = [float]($x2 - ($size * [Math]::Cos($angle - $spread)))
    $p1y = [float]($y2 - ($size * [Math]::Sin($angle - $spread)))
    $p2x = [float]($x2 - ($size * [Math]::Cos($angle + $spread)))
    $p2y = [float]($y2 - ($size * [Math]::Sin($angle + $spread)))
    $p1 = [System.Drawing.PointF]::new($p1x, $p1y)
    $p2 = [System.Drawing.PointF]::new($p2x, $p2y)

    $g.DrawLine($pen, $x2, $y2, $p1.X, $p1.Y)
    $g.DrawLine($pen, $x2, $y2, $p2.X, $p2.Y)
}

function Draw-Entity {
    param(
        $g,
        [int]$x,
        [int]$y,
        [int]$w,
        [int]$h,
        [string]$name,
        [System.Drawing.Color]$color,
        [string[]]$fields,
        [string[]]$keys,
        [string]$note = ""
    )

    $headerBrush = New-Object System.Drawing.SolidBrush $color
    $rect = New-Object System.Drawing.Rectangle $x, $y, $w, $h
    $header = New-Object System.Drawing.Rectangle $x, $y, $w, 48

    $g.FillRectangle($script:boxBrush, $rect)
    $g.DrawRectangle($script:borderPen, $rect)
    $g.FillRectangle($headerBrush, $header)
    $g.DrawString($name, $script:entityTitleFont, $script:whiteBrush, ($x + 18), ($y + 14))

    $fy = $y + 70
    foreach ($field in $fields) {
        $font = $script:fieldFont
        foreach ($key in $keys) {
            if ($field.StartsWith($key)) {
                $font = $script:keyFont
            }
        }
        $g.DrawString($field, $font, $script:inkBrush, ($x + 18), $fy)
        $fy += 27
    }

    if ($note -ne "") {
        $g.DrawString($note, $script:noteFont, $script:mutedBrush, ($x + 18), ($h + $y - 28))
    }

    $headerBrush.Dispose()
}

$graphics.FillRectangle($pageBrush, 0, 0, $width, $height)
$graphics.DrawString("TradeBase ER Diagram", $titleFont, $inkBrush, 60, 36)
$graphics.DrawString("Database: test2    Source schema: database_setup.sql", $subtitleFont, $mutedBrush, 64, 78)

Draw-ArrowLine $graphics $linePen 430 290 670 230
$graphics.DrawString("1 to many", $labelFont, $mutedBrush, 515, 210)
Draw-ArrowLine $graphics $linePen 430 380 670 610
$graphics.DrawString("1 to many", $labelFont, $mutedBrush, 515, 505)
Draw-ArrowLine $graphics $linePen 1010 230 1250 190
$graphics.DrawString("0 or 1", $labelFont, $mutedBrush, 1095, 170)
Draw-ArrowLine $graphics $linePen 1010 350 1250 620
$graphics.DrawString("0 or 1", $labelFont, $mutedBrush, 1095, 500)

Draw-Entity $graphics 90 170 340 315 "registration" $colors.user @(
    "PK id : INT",
    "firstName : VARCHAR(50)",
    "lastName : VARCHAR(50)",
    "UK email : VARCHAR(100)",
    "number : VARCHAR(15)",
    "password : VARCHAR(255)",
    "gender : CHAR(1)",
    "created_at : TIMESTAMP"
) @("PK", "UK")

Draw-Entity $graphics 670 130 340 365 "transactions" $colors.trade @(
    "PK id : INT",
    "FK user_email : VARCHAR(255)",
    "transaction_type : ENUM",
    "item_type : ENUM",
    "item_symbol : VARCHAR(20)",
    "quantity : DECIMAL(10,2)",
    "price_per_unit : DECIMAL(10,2)",
    "total_amount : DECIMAL(10,2)",
    "transaction_date : TIMESTAMP",
    "status : ENUM"
) @("PK", "FK")

Draw-Entity $graphics 670 570 340 260 "user_holdings" $colors.hold @(
    "PK id : INT",
    "FK user_email : VARCHAR(255)",
    "item_type : ENUM",
    "item_symbol : VARCHAR(20)",
    "quantity : DECIMAL(10,2)",
    "purchase_price : DECIMAL(10,2)"
) @("PK", "FK") "Unique: user_email + item_type + item_symbol"

Draw-Entity $graphics 1250 115 300 255 "payment_details" $colors.pay @(
    "PK id : INT",
    "FK transaction_id : INT",
    "payment_method : ENUM",
    "card_number : VARCHAR(255)",
    "expiry_date : VARCHAR(7)",
    "cvv : VARCHAR(255)",
    "status : ENUM"
) @("PK", "FK")

Draw-Entity $graphics 1250 545 300 255 "bank_details" $colors.bank @(
    "PK id : INT",
    "FK transaction_id : INT",
    "bank_name : VARCHAR(255)",
    "account_number : VARCHAR(255)",
    "ifsc_code : VARCHAR(20)",
    "account_holder_name : VARCHAR(255)",
    "status : ENUM"
) @("PK", "FK")

$bitmap.Save($output, [System.Drawing.Imaging.ImageFormat]::Png)

$graphics.Dispose()
$bitmap.Dispose()
$pageBrush.Dispose()
$boxBrush.Dispose()
$inkBrush.Dispose()
$mutedBrush.Dispose()
$whiteBrush.Dispose()
$borderPen.Dispose()
$linePen.Dispose()
$titleFont.Dispose()
$subtitleFont.Dispose()
$entityTitleFont.Dispose()
$fieldFont.Dispose()
$keyFont.Dispose()
$labelFont.Dispose()
$noteFont.Dispose()

Write-Output "Created $output"
