# =============================================================================
# Pemindai WIA (Windows Image Acquisition) untuk E-Arsip.
#
# Dipanggil oleh app/helpers/scanner.php melalui PowerShell. Tidak untuk
# dijalankan manual oleh pengguna umum.
#
#   List : menampilkan daftar scanner, satu per baris: "<index><TAB><nama>"
#   Scan : memindai dari scanner pada indeks tertentu dan menyimpan JPEG.
# =============================================================================
param(
    [ValidateSet('List', 'Scan')]
    [string]$Action = 'List',

    [int]$DeviceIndex = 0,

    [int]$Dpi = 200,

    [ValidateSet('color', 'gray')]
    [string]$Mode = 'color',

    [string]$OutputFile = ''
)

$ErrorActionPreference = 'Stop'

function Write-Failure {
    param([string]$Message)
    [Console]::Error.WriteLine($Message)
}

try {
    $deviceManager = New-Object -ComObject WIA.DeviceManager
} catch {
    Write-Failure ('WIA tidak tersedia: ' + $_.Exception.Message)
    exit 1
}

# Kumpulkan scanner (WIA ScannerDeviceType = 1).
$scanners = @()
foreach ($info in $deviceManager.DeviceInfos) {
    try {
        if ([int]$info.Type -ne 1) {
            continue
        }
    } catch {
        continue
    }

    $name = ''
    try {
        foreach ($prop in $info.Properties) {
            if ([string]$prop.Name -eq 'Name') {
                $name = [string]$prop.Value
                break
            }
        }
    } catch {
        $name = ''
    }

    if ([string]::IsNullOrWhiteSpace($name)) {
        $name = 'Scanner ' + [string]$info.DeviceID
    }

    $scanners += [pscustomobject]@{
        Info = $info
        Name = $name
    }
}

if ($Action -eq 'List') {
    for ($i = 0; $i -lt $scanners.Count; $i++) {
        [Console]::Out.WriteLine(("{0}`t{1}" -f $i, $scanners[$i].Name))
    }
    exit 0
}

if ([string]::IsNullOrWhiteSpace($OutputFile)) {
    Write-Failure 'OutputFile wajib diisi.'
    exit 2
}

if ($DeviceIndex -lt 0 -or $DeviceIndex -ge $scanners.Count) {
    Write-Failure 'Scanner tidak ditemukan pada indeks yang diminta.'
    exit 3
}

try {
    $device = $scanners[$DeviceIndex].Info.Connect()
} catch {
    Write-Failure ('Gagal terhubung ke scanner: ' + $_.Exception.Message)
    exit 4
}

$item = $null
try {
    $item = $device.Items.Item(1)
} catch {
    try {
        $item = $device.Items[1]
    } catch {
        Write-Failure 'Scanner tidak memiliki sumber gambar.'
        exit 5
    }
}

# Terapkan resolusi dan mode warna bila scanner mendukung properti tersebut.
foreach ($prop in $item.Properties) {
    try {
        switch -Regex ([string]$prop.Name) {
            '^(Horizontal|Vertical) Resolution$' {
                $prop.Value = [int]$Dpi
            }
            '^Current Intent$' {
                if ($Mode -eq 'gray') {
                    $prop.Value = 2
                } else {
                    $prop.Value = 1
                }
            }
        }
    } catch {
        # Properti opsional; abaikan bila perangkat menolak nilai tertentu.
    }
}

# Format JPEG WIA.
$jpegFormat = '{B96B3CAE-0728-11D3-9D7B-0000F81EF32E}'

$image = $null
$usedJpeg = $false

try {
    $image = $item.Transfer($jpegFormat)
    $usedJpeg = $true
} catch {
    try {
        $image = $item.Transfer()
        $usedJpeg = $false
    } catch {
        Write-Failure ('Gagal memindai dokumen: ' + $_.Exception.Message)
        exit 6
    }
}

try {
    if ($usedJpeg) {
        $image.SaveFile($OutputFile)
    } else {
        # Transfer default WIA biasanya BMP; konversi ke JPEG agar konsisten.
        $tempImage = [System.IO.Path]::Combine(
            [System.IO.Path]::GetTempPath(),
            [System.IO.Path]::GetRandomFileName() + '.bmp'
        )
        $image.SaveFile($tempImage)

        Add-Type -AssemblyName System.Drawing
        $bitmap = [System.Drawing.Image]::FromFile($tempImage)
        $bitmap.Save($OutputFile, [System.Drawing.Imaging.ImageFormat]::Jpeg)
        $bitmap.Dispose()
        Remove-Item $tempImage -Force -ErrorAction SilentlyContinue
    }
} catch {
    Write-Failure ('Gagal menyimpan hasil pindai: ' + $_.Exception.Message)
    exit 7
}

exit 0
