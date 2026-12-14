# Generates the WooCommerce catalogue CSV files and checks demonstration-data rules.
# Run from any directory:
#   powershell -File wp-content\plugins\fashion-store-catalogue\tools\New-CatalogueCsv.ps1

$ErrorActionPreference = 'Stop'

$pluginRoot = Split-Path -Parent $PSScriptRoot
$importDir  = Join-Path $pluginRoot 'import'
$attributeFile = Join-Path $pluginRoot 'includes\data-attributes.php'
$categoryFile  = Join-Path $pluginRoot 'includes\data-categories.php'

$Columns = @(
    'ID',
    'Type',
    'SKU',
    'Name',
    'Published',
    'Is featured?',
    'Visibility in catalog',
    'Short description',
    'Description',
    'Date sale price starts',
    'Date sale price ends',
    'Tax status',
    'Tax class',
    'In stock?',
    'Stock',
    'Low stock amount',
    'Backorders allowed?',
    'Sold individually?',
    'Weight (kg)',
    'Length (cm)',
    'Width (cm)',
    'Height (cm)',
    'Allow customer reviews?',
    'Purchase note',
    'Sale price',
    'Regular price',
    'Categories',
    'Tags',
    'Shipping class',
    'Images',
    'Download limit',
    'Download expiry days',
    'Parent',
    'Grouped products',
    'Upsells',
    'Cross-sells',
    'External URL',
    'Button text',
    'Position',
    'Attribute 1 name',
    'Attribute 1 value(s)',
    'Attribute 1 visible',
    'Attribute 1 global',
    'Attribute 1 default',
    'Attribute 2 name',
    'Attribute 2 value(s)',
    'Attribute 2 visible',
    'Attribute 2 global',
    'Attribute 2 default',
    'Attribute 3 name',
    'Attribute 3 value(s)',
    'Attribute 3 visible',
    'Attribute 3 global',
    'Attribute 3 default',
    'Attribute 4 name',
    'Attribute 4 value(s)',
    'Attribute 4 visible',
    'Attribute 4 global',
    'Attribute 4 default',
    'meta:fs_catalogue_data',
    'meta:fs_catalogue_fabric',
    'meta:fs_catalogue_pieces',
    'meta:fs_catalogue_stitching',
    'meta:fs_catalogue_dimensions',
    'meta:fs_catalogue_inclusions',
    'meta:fs_catalogue_size_spec',
    'meta:fs_catalogue_care',
    'meta:fs_catalogue_base_metal',
    'meta:fs_catalogue_finish',
    'meta:fs_catalogue_stone',
    'meta:fs_catalogue_jewellery_dimensions',
    'meta:fs_catalogue_jewellery_weight',
    'meta:fs_catalogue_closure',
    'meta:fs_catalogue_set_contents',
    'meta:fs_catalogue_garment_guide',
    'meta:fs_catalogue_ring_guide',
    'meta:fs_catalogue_bangle_guide'
)

function New-CatalogueRow {
    param([hashtable]$Fields)

    $defaults = @{
        'Is featured?'              = '0'
        'Visibility in catalog'     = 'hidden'
        'Short description'         = 'DEMONSTRATION DATA. Not a real listing.'
        'Tax status'                = 'taxable'
        'Backorders allowed?'       = '0'
        'Sold individually?'        = '0'
        'Allow customer reviews?'   = '1'
        'Purchase note'             = 'DEMONSTRATION DATA. Not a real purchase.'
        'Published'                 = '-1'
        'Attribute 1 name'          = 'Size'
        'Attribute 1 visible'       = '1'
        'Attribute 1 global'        = '1'
        'Attribute 2 name'          = 'Colour'
        'Attribute 2 visible'       = '1'
        'Attribute 2 global'        = '1'
        'Attribute 3 name'          = 'Material'
        'Attribute 3 visible'       = '1'
        'Attribute 3 global'        = '1'
        'meta:fs_catalogue_data'    = 'demonstration'
    }

    $merged = @{}
    foreach ($key in $defaults.Keys) {
        $merged[$key] = $defaults[$key]
    }
    foreach ($key in $Fields.Keys) {
        $merged[$key] = $Fields[$key]
    }

    $ordered = New-Object System.Collections.Specialized.OrderedDictionary
    foreach ($column in $script:Columns) {
        if ($merged.ContainsKey($column) -and $null -ne $merged[$column]) {
            $ordered[$column] = [string]$merged[$column]
        }
        else {
            $ordered[$column] = ''
        }
    }
    return $ordered
}

function Get-DemoDescription {
    param([string]$TestCase)
    $TestCase = $TestCase.Trim().TrimEnd('.')
    return "DEMONSTRATION DATA. Sample catalogue row for import testing only. Not a real product, price, or stock figure. Do not publish. Test case: $TestCase."
}

function ConvertTo-CatalogueLine {
    param($Row)
    $cells = foreach ($column in $script:Columns) {
        $value = [string]$Row[$column]
        '"' + ($value -replace '"', '""') + '"'
    }
    return ($cells -join ',')
}

function Write-CatalogueCsv {
    param(
        [string]$Path,
        [string[]]$Lines
    )
    $content = ($Lines -join "`r`n") + "`r`n"
    $encoding = New-Object System.Text.UTF8Encoding $true
    [System.IO.File]::WriteAllText($Path, $content, $encoding)
}

$rows = @(
    (New-CatalogueRow @{
        Type = 'simple'; SKU = 'DEMO-JW-EAR-001'; Name = '[DEMONSTRATION] Sample Earrings'; Position = '10'
        'In stock?' = '1'; Stock = '6'; 'Low stock amount' = '2'; 'Regular price' = '1000'
        Categories = 'Jewellery > Earrings'
        Description = (Get-DemoDescription 'simple in-stock earrings')
        'Attribute 1 value(s)' = 'Free Size'; 'Attribute 2 value(s)' = 'Gold'; 'Attribute 3 value(s)' = 'Alloy'
    }),
    (New-CatalogueRow @{
        Type = 'simple'; SKU = 'DEMO-JW-NEC-001'; Name = '[DEMONSTRATION] Sample Necklace'; Position = '11'
        'In stock?' = '1'; Stock = '3'; 'Low stock amount' = '2'; 'Regular price' = '1000'
        Categories = 'Jewellery > Necklaces'
        Description = (Get-DemoDescription 'simple in-stock necklace')
        'Attribute 1 value(s)' = 'Free Size'; 'Attribute 2 value(s)' = 'Gold'; 'Attribute 3 value(s)' = 'Kundan'
    }),
    (New-CatalogueRow @{
        Type = 'simple'; SKU = 'DEMO-JW-SET-001'; Name = '[DEMONSTRATION] Sample Jewellery Set'; Position = '12'
        'In stock?' = '1'; Stock = '1'; 'Low stock amount' = '2'; 'Regular price' = '1000'; 'Sale price' = '800'
        Categories = 'Jewellery > Jewellery Sets'
        'Cross-sells' = 'DEMO-JW-EAR-001, DEMO-JW-NEC-001'
        Description = (Get-DemoDescription 'simple jewellery set below the low-stock threshold, with a sale price and cross-sells')
        'Attribute 1 value(s)' = 'Free Size'; 'Attribute 2 value(s)' = 'Gold'; 'Attribute 3 value(s)' = 'Kundan'
    }),
    (New-CatalogueRow @{
        Type = 'simple'; SKU = 'DEMO-GAR-RTW-001'; Name = '[DEMONSTRATION] Sample Ready-to-Wear'; Position = '5'
        'In stock?' = '1'; Stock = '2'; 'Low stock amount' = '2'; 'Regular price' = '1000'; 'Sale price' = '800'
        'Date sale price starts' = '2026-12-01'; 'Date sale price ends' = '2026-12-15'
        Categories = 'Garments > Ready-to-Wear'
        Description = (Get-DemoDescription 'simple ready-to-wear garment with a scheduled sale price')
        'Attribute 1 value(s)' = 'M'; 'Attribute 2 value(s)' = 'Black'; 'Attribute 3 value(s)' = 'Chiffon'
    }),
    (New-CatalogueRow @{
        Type = 'simple'; SKU = 'DEMO-GAR-MEN-001'; Name = "[DEMONSTRATION] Sample Men's Clothing"; Position = '1'
        'In stock?' = '1'; Stock = '5'; 'Low stock amount' = '2'; 'Regular price' = '1000'
        Categories = "Garments > Men's Clothing"
        'Cross-sells' = 'DEMO-JW-SET-001'
        Description = (Get-DemoDescription 'simple in-stock menswear with a cross-sell')
        'Attribute 1 value(s)' = 'M'; 'Attribute 2 value(s)' = 'Navy'; 'Attribute 3 value(s)' = 'Cotton'
    }),
    (New-CatalogueRow @{
        Type = 'variable'; SKU = 'DEMO-GAR-WMN-001'; Name = "[DEMONSTRATION] Sample Women's Clothing"; Position = '2'
        'In stock?' = '1'
        Categories = "Garments > Women's Clothing"
        Upsells = 'DEMO-GAR-RTW-001'
        Description = (Get-DemoDescription 'variable womenswear parent. Size and colour differ by variation. Material is the same on every variation.')
        'Attribute 1 value(s)' = 'S, M'; 'Attribute 1 default' = 'S'
        'Attribute 2 value(s)' = 'Maroon, Ivory'; 'Attribute 2 default' = 'Maroon'
        'Attribute 3 value(s)' = 'Lawn'; 'Attribute 3 default' = 'Lawn'
    }),
    (New-CatalogueRow @{
        Type = 'variation'; SKU = 'DEMO-GAR-WMN-001-S-MAROON'; Name = "[DEMONSTRATION] Sample Women's Clothing - S / Maroon"
        Published = '1'; 'Visibility in catalog' = 'visible'; Position = '1'; Parent = 'DEMO-GAR-WMN-001'
        'In stock?' = '1'; Stock = '4'; 'Low stock amount' = '2'; 'Regular price' = '1000'; 'Sale price' = '800'
        Description = (Get-DemoDescription 'variation with an open sale price')
        'Attribute 1 value(s)' = 'S'; 'Attribute 2 value(s)' = 'Maroon'; 'Attribute 3 value(s)' = 'Lawn'
    }),
    (New-CatalogueRow @{
        Type = 'variation'; SKU = 'DEMO-GAR-WMN-001-M-IVORY'; Name = "[DEMONSTRATION] Sample Women's Clothing - M / Ivory"
        Published = '1'; 'Visibility in catalog' = 'visible'; Position = '2'; Parent = 'DEMO-GAR-WMN-001'
        'In stock?' = '1'; Stock = '3'; 'Low stock amount' = '2'; 'Regular price' = '1000'
        Description = (Get-DemoDescription 'variation at the regular demonstration price')
        'Attribute 1 value(s)' = 'M'; 'Attribute 2 value(s)' = 'Ivory'; 'Attribute 3 value(s)' = 'Lawn'
    }),
    (New-CatalogueRow @{
        Type = 'simple'; SKU = 'DEMO-GAR-KID-001'; Name = "[DEMONSTRATION] Sample Kids' Clothing"; Position = '3'
        'In stock?' = '0'; Stock = '0'; 'Low stock amount' = '2'; 'Regular price' = '1000'
        Categories = "Garments > Kids' Clothing"
        Description = (Get-DemoDescription 'simple out-of-stock kids garment')
        'Attribute 1 value(s)' = '5-6 Years'; 'Attribute 2 value(s)' = 'Blue'; 'Attribute 3 value(s)' = 'Jersey'
    }),
    (New-CatalogueRow @{
        Type = 'simple'; SKU = 'DEMO-GAR-UNS-001'; Name = '[DEMONSTRATION] Sample Unstitched Clothing'; Position = '4'
        'In stock?' = '1'; Stock = '8'; 'Low stock amount' = '2'; 'Regular price' = '1000'
        Categories = "Garments > Unstitched Clothing, Garments > Women's Clothing"
        Description = (Get-DemoDescription 'simple unstitched length filed in two categories')
        'Attribute 1 value(s)' = '3 Metre'; 'Attribute 2 value(s)' = 'Peach'; 'Attribute 3 value(s)' = 'Lawn'
    }),
    (New-CatalogueRow @{
        Type = 'variable'; SKU = 'DEMO-JW-RING-001'; Name = '[DEMONSTRATION] Sample Ring'; Position = '13'
        'In stock?' = '1'
        Categories = 'Jewellery > Rings'
        Description = (Get-DemoDescription 'variable ring parent. Size differs by variation.')
        'Attribute 1 value(s)' = '12, 14, 16'; 'Attribute 1 default' = '14'
        'Attribute 2 value(s)' = 'Silver'; 'Attribute 2 default' = 'Silver'
        'Attribute 3 value(s)' = 'Sterling Silver'; 'Attribute 3 default' = 'Sterling Silver'
    }),
    (New-CatalogueRow @{
        Type = 'variation'; SKU = 'DEMO-JW-RING-001-12'; Name = '[DEMONSTRATION] Sample Ring - Size 12'
        Published = '1'; 'Visibility in catalog' = 'visible'; Position = '1'; Parent = 'DEMO-JW-RING-001'
        'In stock?' = '1'; Stock = '2'; 'Low stock amount' = '2'; 'Regular price' = '1000'
        Description = (Get-DemoDescription 'ring variation at the regular demonstration price')
        'Attribute 1 value(s)' = '12'; 'Attribute 2 value(s)' = 'Silver'; 'Attribute 3 value(s)' = 'Sterling Silver'
    }),
    (New-CatalogueRow @{
        Type = 'variation'; SKU = 'DEMO-JW-RING-001-14'; Name = '[DEMONSTRATION] Sample Ring - Size 14'
        Published = '1'; 'Visibility in catalog' = 'visible'; Position = '2'; Parent = 'DEMO-JW-RING-001'
        'In stock?' = '1'; Stock = '2'; 'Low stock amount' = '2'; 'Regular price' = '1000'; 'Sale price' = '800'
        Description = (Get-DemoDescription 'default ring variation with an open sale price')
        'Attribute 1 value(s)' = '14'; 'Attribute 2 value(s)' = 'Silver'; 'Attribute 3 value(s)' = 'Sterling Silver'
    }),
    (New-CatalogueRow @{
        Type = 'variation'; SKU = 'DEMO-JW-RING-001-16'; Name = '[DEMONSTRATION] Sample Ring - Size 16'
        Published = '1'; 'Visibility in catalog' = 'visible'; Position = '3'; Parent = 'DEMO-JW-RING-001'
        'In stock?' = '0'; Stock = '0'; 'Low stock amount' = '2'; 'Regular price' = '1000'
        Description = (Get-DemoDescription 'out-of-stock ring variation')
        'Attribute 1 value(s)' = '16'; 'Attribute 2 value(s)' = 'Silver'; 'Attribute 3 value(s)' = 'Sterling Silver'
    }),
    (New-CatalogueRow @{
        Type = 'simple'; SKU = 'DEMO-JW-BRC-001'; Name = '[DEMONSTRATION] Sample Bracelet'; Position = '14'
        'In stock?' = '0'; Stock = '0'; 'Low stock amount' = '2'; 'Backorders allowed?' = 'notify'; 'Regular price' = '1000'
        Categories = 'Jewellery > Bracelets'
        Description = (Get-DemoDescription 'simple bracelet with backorders set to notify')
        'Attribute 1 value(s)' = 'Adjustable'; 'Attribute 2 value(s)' = 'Rose Gold'; 'Attribute 3 value(s)' = 'Brass'
    }),
    (New-CatalogueRow @{
        Type = 'variable'; SKU = 'DEMO-JW-BAN-001'; Name = '[DEMONSTRATION] Sample Bangles'; Position = '15'
        'In stock?' = '1'
        Categories = 'Jewellery > Bangles'
        Description = (Get-DemoDescription 'variable bangle parent. Bangle size differs by variation.')
        'Attribute 1 value(s)' = '2.4, 2.6, 2.8'; 'Attribute 1 default' = '2.6'
        'Attribute 2 value(s)' = 'Maroon'; 'Attribute 2 default' = 'Maroon'
        'Attribute 3 value(s)' = 'Alloy'; 'Attribute 3 default' = 'Alloy'
    }),
    (New-CatalogueRow @{
        Type = 'variation'; SKU = 'DEMO-JW-BAN-001-24'; Name = '[DEMONSTRATION] Sample Bangles - Size 2.4'
        Published = '1'; 'Visibility in catalog' = 'visible'; Position = '1'; Parent = 'DEMO-JW-BAN-001'
        'In stock?' = '1'; Stock = '2'; 'Low stock amount' = '2'; 'Regular price' = '1000'
        Description = (Get-DemoDescription 'bangle variation at the regular demonstration price')
        'Attribute 1 value(s)' = '2.4'; 'Attribute 2 value(s)' = 'Maroon'; 'Attribute 3 value(s)' = 'Alloy'
    }),
    (New-CatalogueRow @{
        Type = 'variation'; SKU = 'DEMO-JW-BAN-001-26'; Name = '[DEMONSTRATION] Sample Bangles - Size 2.6'
        Published = '1'; 'Visibility in catalog' = 'visible'; Position = '2'; Parent = 'DEMO-JW-BAN-001'
        'In stock?' = '1'; Stock = '2'; 'Low stock amount' = '2'; 'Regular price' = '1000'; 'Sale price' = '800'
        Description = (Get-DemoDescription 'default bangle variation with an open sale price')
        'Attribute 1 value(s)' = '2.6'; 'Attribute 2 value(s)' = 'Maroon'; 'Attribute 3 value(s)' = 'Alloy'
    }),
    (New-CatalogueRow @{
        Type = 'variation'; SKU = 'DEMO-JW-BAN-001-28'; Name = '[DEMONSTRATION] Sample Bangles - Size 2.8'
        Published = '1'; 'Visibility in catalog' = 'visible'; Position = '3'; Parent = 'DEMO-JW-BAN-001'
        'In stock?' = '1'; Stock = '1'; 'Low stock amount' = '2'; 'Regular price' = '1000'
        Description = (Get-DemoDescription 'bangle variation below the low-stock threshold')
        'Attribute 1 value(s)' = '2.8'; 'Attribute 2 value(s)' = 'Maroon'; 'Attribute 3 value(s)' = 'Alloy'
    })
)

$failures = New-Object System.Collections.Generic.List[string]
$attributePhp = Get-Content -Raw -Path $attributeFile
$categoryPhp = Get-Content -Raw -Path $categoryFile
$skus = @{}
$parents = @{}

foreach ($row in $rows) {
    if ($row['Type'] -in @('simple', 'variable')) {
        $parents[$row['SKU']] = $row
    }
}

foreach ($row in $rows) {
    $sku = $row['SKU']
    $label = "$sku"

    if ($skus.ContainsKey($sku)) {
        $failures.Add("$label uses a duplicate SKU.")
    }
    $skus[$sku] = $true

    if ($sku -notlike 'DEMO-*') {
        $failures.Add("$label SKU must start with DEMO-.")
    }
    if ($row['Name'] -notlike '[[]DEMONSTRATION]*') {
        $failures.Add("$label name must start with [DEMONSTRATION].")
    }
    if ($row['Description'] -notlike 'DEMONSTRATION DATA*') {
        $failures.Add("$label description must start with DEMONSTRATION DATA.")
    }
    if ($row['Short description'] -notlike 'DEMONSTRATION DATA*') {
        $failures.Add("$label short description must start with DEMONSTRATION DATA.")
    }
    if ($row['meta:fs_catalogue_data'] -ne 'demonstration') {
        $failures.Add("$label meta flag must be demonstration.")
    }
    if ($row['Images'] -ne '') {
        $failures.Add("$label must leave Images empty so the sample never downloads photography.")
    }
    foreach ($factColumn in @(
        'meta:fs_catalogue_fabric',
        'meta:fs_catalogue_pieces',
        'meta:fs_catalogue_stitching',
        'meta:fs_catalogue_dimensions',
        'meta:fs_catalogue_inclusions',
        'meta:fs_catalogue_size_spec',
        'meta:fs_catalogue_care',
        'meta:fs_catalogue_base_metal',
        'meta:fs_catalogue_finish',
        'meta:fs_catalogue_stone',
        'meta:fs_catalogue_jewellery_dimensions',
        'meta:fs_catalogue_jewellery_weight',
        'meta:fs_catalogue_closure',
        'meta:fs_catalogue_set_contents',
        'meta:fs_catalogue_garment_guide',
        'meta:fs_catalogue_ring_guide',
        'meta:fs_catalogue_bangle_guide'
    )) {
        if ($row[$factColumn] -ne '') {
            $failures.Add("$label must leave $factColumn empty. Demonstration rows cannot invent materials, care, or measurements.")
        }
    }
    if ($row['ID'] -ne '') {
        $failures.Add("$label must leave ID empty.")
    }
    if ($row['Is featured?'] -ne '0') {
        $failures.Add("$label must not be featured.")
    }
    foreach ($pair in @(
        @('Attribute 1 name', 'Size'),
        @('Attribute 2 name', 'Colour'),
        @('Attribute 3 name', 'Material')
    )) {
        if ($row[$pair[0]] -ne $pair[1]) {
            $failures.Add("$label $($pair[0]) must be $($pair[1]).")
        }
    }
    foreach ($flagColumn in @('Attribute 1 global', 'Attribute 2 global', 'Attribute 3 global', 'Attribute 1 visible', 'Attribute 2 visible', 'Attribute 3 visible')) {
        if ($row[$flagColumn] -ne '1') {
            $failures.Add("$label $flagColumn must be 1.")
        }
    }
    foreach ($occasionColumn in @('Attribute 4 name', 'Attribute 4 value(s)', 'Attribute 4 visible', 'Attribute 4 global', 'Attribute 4 default')) {
        if ($row[$occasionColumn] -ne '') {
            $failures.Add("$label must leave $occasionColumn empty. Demonstration rows do not assign an occasion.")
        }
    }

    $values = @()
    foreach ($valueColumn in @('Attribute 1 value(s)', 'Attribute 2 value(s)', 'Attribute 3 value(s)', 'Attribute 1 default', 'Attribute 2 default', 'Attribute 3 default')) {
        foreach ($part in ($row[$valueColumn] -split ',')) {
            $part = $part.Trim()
            if ($part -ne '') {
                $values += $part
            }
        }
    }
    foreach ($value in $values) {
        $needle = "'" + $value + "'"
        if (-not $attributePhp.Contains($needle)) {
            $failures.Add("$label uses attribute value '$value', which is not a quoted term in data-attributes.php.")
        }
    }

    if ($row['Type'] -eq 'variation') {
        if ($row['Published'] -ne '1') {
            $failures.Add("$label variation must be Published 1 so WooCommerce enables it under the draft parent.")
        }
        if ($row['Visibility in catalog'] -ne 'visible') {
            $failures.Add("$label variation must stay visible so a later staging test can purchase it.")
        }
        if (-not $parents.ContainsKey($row['Parent'])) {
            $failures.Add("$label parent $($row['Parent']) is missing or is not listed before validation.")
        }
        else {
            $parent = $parents[$row['Parent']]
            for ($index = 1; $index -le 3; $index++) {
                $allowed = @()
                foreach ($part in ($parent["Attribute $index value(s)"] -split ',')) {
                    $part = $part.Trim()
                    if ($part -ne '') { $allowed += $part }
                }
                $actual = $row["Attribute $index value(s)"].Trim()
                if ($allowed -notcontains $actual) {
                    $failures.Add("$label attribute $index value '$actual' is not on its parent.")
                }
            }
        }
        if ($row['Regular price'] -eq '') {
            $failures.Add("$label variation needs a regular price.")
        }
    }
    elseif ($row['Type'] -in @('simple', 'variable')) {
        if ($row['Published'] -ne '-1') {
            $failures.Add("$label must be a draft (Published -1).")
        }
        if ($row['Visibility in catalog'] -ne 'hidden') {
            $failures.Add("$label must be hidden.")
        }
        if ($row['Categories'] -eq '') {
            $failures.Add("$label needs a category.")
        }
        foreach ($category in ($row['Categories'] -split ',')) {
            foreach ($segment in ($category -split '>')) {
                $segment = $segment.Trim()
                if ($segment -ne '' -and -not $categoryPhp.Contains($segment)) {
                    $failures.Add("$label category segment '$segment' is not in data-categories.php.")
                }
            }
        }
        if ($row['Type'] -eq 'simple' -and $row['Regular price'] -eq '') {
            $failures.Add("$label simple product needs a regular price.")
        }
        if ($row['Type'] -eq 'variable' -and $row['Regular price'] -ne '') {
            $failures.Add("$label variable parent must leave Regular price empty.")
        }
        if ($row['Type'] -eq 'variable' -and $row['Stock'] -ne '') {
            $failures.Add("$label variable parent must leave Stock empty so each variation carries its own stock.")
        }
    }
    else {
        $failures.Add("$label has an unsupported type $($row['Type']).")
    }

    if ($row['Sale price'] -ne '' -and $row['Regular price'] -ne '') {
        if ([decimal]$row['Sale price'] -ge [decimal]$row['Regular price']) {
            $failures.Add("$label sale price must be lower than the regular price.")
        }
    }
    if ($row['Date sale price starts'] -ne '' -or $row['Date sale price ends'] -ne '') {
        $start = [datetime]::ParseExact($row['Date sale price starts'], 'yyyy-MM-dd', $null)
        $end = [datetime]::ParseExact($row['Date sale price ends'], 'yyyy-MM-dd', $null)
        if ($end -le $start) {
            $failures.Add("$label sale end date must be after the start date.")
        }
    }
    foreach ($linkColumn in @('Upsells', 'Cross-sells')) {
        foreach ($linked in ($row[$linkColumn] -split ',')) {
            $linked = $linked.Trim()
            if ($linked -eq '') { continue }
            $known = $false
            foreach ($candidate in $rows) {
                if ($candidate['SKU'] -eq $linked -and $candidate['Type'] -ne 'variation') {
                    $known = $true
                }
            }
            if (-not $known) {
                $failures.Add("$label $linkColumn value '$linked' must be the SKU of a simple or variable row in this file.")
            }
        }
    }
}

if ($failures.Count -gt 0) {
    $failures | ForEach-Object { Write-Error $_ }
    exit 1
}

$sampleLines = @((ConvertTo-CatalogueLine -Row $(
    $header = New-Object System.Collections.Specialized.OrderedDictionary
    foreach ($column in $Columns) { $header[$column] = $column }
    $header
)))
foreach ($row in $rows) {
    $sampleLines += (ConvertTo-CatalogueLine -Row $row)
}

$templateLines = @((ConvertTo-CatalogueLine -Row $(
    $header = New-Object System.Collections.Specialized.OrderedDictionary
    foreach ($column in $Columns) { $header[$column] = $column }
    $header
)))

New-Item -ItemType Directory -Force -Path $importDir | Out-Null
$samplePath = Join-Path $importDir 'sample-products-DEMONSTRATION.csv'
$templatePath = Join-Path $importDir 'woocommerce-product-import-template.csv'
Write-CatalogueCsv -Path $samplePath -Lines $sampleLines
Write-CatalogueCsv -Path $templatePath -Lines $templateLines

$imported = Import-Csv -Path $samplePath
$templateImported = Import-Csv -Path $templatePath
if ($imported.Count -ne $rows.Count) {
    Write-Error "Sample CSV parsed $($imported.Count) rows; expected $($rows.Count)."
    exit 1
}
if (@($templateImported).Count -ne 0) {
    Write-Error 'Template CSV must contain a header and no product rows.'
    exit 1
}

Write-Output "Wrote $($rows.Count) demonstration rows to $samplePath"
Write-Output "Wrote header-only template to $templatePath"
Write-Output "Simple: $(@($rows | Where-Object { $_['Type'] -eq 'simple' }).Count)"
Write-Output "Variable parents: $(@($rows | Where-Object { $_['Type'] -eq 'variable' }).Count)"
Write-Output "Variations: $(@($rows | Where-Object { $_['Type'] -eq 'variation' }).Count)"
