<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/fpdf/fpdf.php';

$user = require_role(['admin', 'pegawai', 'pengurus']);
$pdo  = get_pdo();

function pdf_encode(string $text): string
{
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
        if ($converted !== false) {
            return $converted;
        }
    }
    return $text;
}

function pdf_truncate(string $text, int $maxChars): string
{
    if (strlen($text) <= $maxChars) {
        return $text;
    }
    return rtrim(substr($text, 0, max(1, $maxChars - 3))) . '...';
}

$jurusanId = (string) ($_GET['jurusan_id'] ?? '');
$status    = (string) ($_GET['status'] ?? '');
$mode      = (string) ($_GET['mode'] ?? 'preview');
$outputDest = ($mode === 'download') ? 'D' : 'I';

$filterJurusanLabel = 'Semua Jurusan';
$filterStatusLabel  = 'Semua Status';

$sql = 'SELECT c.id, c.no_registrasi, c.nama_lengkap, c.nisn, c.sekolah_asal,
               c.nilai_rata_rata, c.status_verifikasi, c.created_at,
               j.kode_jurusan, j.nama_jurusan
        FROM calon_siswa c
        INNER JOIN jurusan j ON j.id = c.jurusan_id
        WHERE 1 = 1';
$params = [];

if ($jurusanId !== '' && ctype_digit($jurusanId)) {
    $jStmt = $pdo->prepare('SELECT kode_jurusan, nama_jurusan FROM jurusan WHERE id = :id LIMIT 1');
    $jStmt->execute([':id' => (int) $jurusanId]);
    $jRow = $jStmt->fetch();
    if ($jRow) {
        $sql .= ' AND c.jurusan_id = :jurusan_id';
        $params[':jurusan_id'] = (int) $jurusanId;
        $filterJurusanLabel = $jRow['kode_jurusan'] . ' - ' . $jRow['nama_jurusan'];
    }
}

if (in_array($status, ['Menunggu', 'Diterima', 'Ditolak'], true)) {
    $sql .= ' AND c.status_verifikasi = :status';
    $params[':status'] = $status;
    $filterStatusLabel = $status;
}

$sql .= ' ORDER BY c.created_at DESC, c.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

class LaporanPendaftarPDF extends FPDF
{
    public string $filterJurusan = 'Semua Jurusan';
    public string $filterStatus  = 'Semua Status';
    public string $printedBy     = '';
    public string $printedAt     = '';

    /** @var array<int, float> Total lebar = 273 mm (A4 Landscape 297 - 2*12 margin) */
    public array $colWidths = [10, 32, 52, 24, 50, 35, 16, 24, 30];

    public function Header(): void
    {
        // Kop surat institusi
        $this->SetTextColor(71, 85, 105);
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell(0, 5, pdf_encode('YAYASAN PENDIDIKAN TEKNOLOGI NUSANTARA'), 0, 1, 'C');

        $this->SetTextColor(30, 58, 95);
        $this->SetFont('Helvetica', 'B', 15);
        $this->Cell(0, 7, pdf_encode('SMK NUSANTARA SURABAYA'), 0, 1, 'C');

        $this->SetTextColor(71, 85, 105);
        $this->SetFont('Helvetica', '', 8.5);
        $this->Cell(0, 4.5, pdf_encode('Jl. Pendidikan Raya No. 123, Surabaya 60241 | Telp. (031) 555-0192 | Website: smknusantara.sch.id'), 0, 1, 'C');

        // Garis pemisah ganda (brand navy + accent amber)
        $yLine = $this->GetY() + 2;
        $this->SetDrawColor(30, 58, 95);
        $this->SetLineWidth(0.8);
        $this->Line(12, $yLine, 285, $yLine);

        $this->SetDrawColor(217, 119, 6);
        $this->SetLineWidth(0.35);
        $this->Line(12, $yLine + 1.2, 285, $yLine + 1.2);

        $this->SetLineWidth(0.2);
        $this->Ln(5);

        // Judul laporan & keterangan filter
        $this->SetTextColor(15, 23, 42);
        $this->SetFont('Helvetica', 'B', 12);
        $this->Cell(0, 6, pdf_encode('LAPORAN REKAPITULASI PENDAFTAR PPDB TAHUN AJARAN 2026/2027'), 0, 1, 'C');

        $this->SetTextColor(71, 85, 105);
        $this->SetFont('Helvetica', '', 8.5);
        $subtitle = sprintf('Filter Jurusan: %s   |   Status Verifikasi: %s', $this->filterJurusan, $this->filterStatus);
        $this->Cell(0, 5, pdf_encode($subtitle), 0, 1, 'C');
        $this->Ln(3);

        // Header kolom tabel berulang di setiap halaman
        $this->renderTableHeader();
    }

    public function renderTableHeader(): void
    {
        $headers = [
            'No',
            'No. Registrasi',
            'Nama Lengkap',
            'NISN',
            'Sekolah Asal',
            'Jurusan',
            'Nilai',
            'Status',
            'Tanggal Daftar',
        ];
        $aligns = ['C', 'C', 'L', 'C', 'L', 'L', 'R', 'C', 'C'];

        $this->SetFillColor(30, 58, 95);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor(30, 58, 95);
        $this->SetFont('Helvetica', 'B', 8.5);

        foreach ($headers as $idx => $label) {
            $this->Cell($this->colWidths[$idx], 8, pdf_encode($label), 1, 0, $aligns[$idx], true);
        }
        $this->Ln();

        // Reset gaya untuk baris data
        $this->SetTextColor(15, 23, 42);
        $this->SetDrawColor(226, 232, 240);
        $this->SetFont('Helvetica', '', 8.5);
    }

    public function Footer(): void
    {
        $this->SetY(-14);
        $this->SetDrawColor(226, 232, 240);
        $this->Line(12, $this->GetY(), 285, $this->GetY());
        $this->Ln(1.5);

        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(180, 6, pdf_encode('Dicetak oleh: ' . $this->printedBy . ' | Tanggal Cetak: ' . $this->printedAt), 0, 0, 'L');
        $this->Cell(0, 6, pdf_encode('Halaman ' . $this->PageNo() . ' dari {nb}'), 0, 0, 'R');
    }
}

$pdf = new LaporanPendaftarPDF('L', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->SetMargins(12, 12, 12);
$pdf->SetAutoPageBreak(true, 18);
$pdf->SetTitle('Laporan Rekapitulasi Pendaftar PPDB SMK Nusantara');
$pdf->SetAuthor('Panitia PPDB SMK Nusantara');

$pdf->filterJurusan = $filterJurusanLabel;
$pdf->filterStatus  = $filterStatusLabel;
$pdf->printedBy     = $user['nama_lengkap'] . ' (' . role_label($user['role']) . ')';
$pdf->printedAt     = format_tanggal_indo(date('Y-m-d')) . ' ' . date('H:i') . ' WIB';

$pdf->AddPage();

$totalCount    = count($rows);
$countDiterima = 0;
$countMenunggu = 0;
$countDitolak  = 0;
$sumNilai      = 0.0;

if ($totalCount === 0) {
    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->SetFont('Helvetica', 'I', 9.5);
    $pdf->Cell(array_sum($pdf->colWidths), 12, pdf_encode('Tidak ada data pendaftar yang sesuai dengan kriteria filter.'), 1, 1, 'C', true);
} else {
    $w = $pdf->colWidths;
    foreach ($rows as $idx => $row) {
        $isStriped = ($idx % 2 === 1);
        $pdf->SetFillColor($isStriped ? 248 : 255, $isStriped ? 250 : 255, $isStriped ? 252 : 255);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetFont('Helvetica', '', 8.5);

        $st = (string) $row['status_verifikasi'];
        if ($st === 'Diterima') {
            $countDiterima++;
        } elseif ($st === 'Ditolak') {
            $countDitolak++;
        } else {
            $countMenunggu++;
        }
        $sumNilai += (float) $row['nilai_rata_rata'];

        $jurusanText = $row['kode_jurusan'] . ' - ' . pdf_truncate((string) $row['nama_jurusan'], 18);

        $pdf->Cell($w[0], 7.5, (string) ($idx + 1), 1, 0, 'C', true);
        $pdf->Cell($w[1], 7.5, pdf_encode((string) $row['no_registrasi']), 1, 0, 'C', true);
        $pdf->Cell($w[2], 7.5, pdf_encode(pdf_truncate((string) $row['nama_lengkap'], 30)), 1, 0, 'L', true);
        $pdf->Cell($w[3], 7.5, pdf_encode((string) $row['nisn']), 1, 0, 'C', true);
        $pdf->Cell($w[4], 7.5, pdf_encode(pdf_truncate((string) $row['sekolah_asal'], 28)), 1, 0, 'L', true);
        $pdf->Cell($w[5], 7.5, pdf_encode($jurusanText), 1, 0, 'L', true);
        $pdf->Cell($w[6], 7.5, number_format((float) $row['nilai_rata_rata'], 2), 1, 0, 'R', true);

        // Warna teks khusus untuk status
        if ($st === 'Diterima') {
            $pdf->SetTextColor(21, 128, 61);
        } elseif ($st === 'Ditolak') {
            $pdf->SetTextColor(185, 28, 28);
        } else {
            $pdf->SetTextColor(180, 83, 9);
        }
        $pdf->SetFont('Helvetica', 'B', 8.5);
        $pdf->Cell($w[7], 7.5, pdf_encode($st), 1, 0, 'C', true);

        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->Cell($w[8], 7.5, pdf_encode(format_tanggal_indo((string) $row['created_at'])), 1, 1, 'C', true);
    }
}

$avgNilai = $totalCount > 0 ? ($sumNilai / $totalCount) : 0.0;

// Pastikan ringkasan & blok tanda tangan tidak terpotong di akhir halaman
if ($pdf->GetY() > 145) {
    $pdf->AddPage();
}

$pdf->Ln(6);
$startY = $pdf->GetY();

// Kotak Ringkasan Rekapitulasi (kiri)
$pdf->SetDrawColor(203, 213, 225);
$pdf->SetFillColor(241, 245, 249);
$pdf->SetTextColor(30, 58, 95);
$pdf->SetFont('Helvetica', 'B', 9.5);
$pdf->Cell(125, 7.5, pdf_encode('RINGKASAN REKAPITULASI PENDAFTAR'), 1, 1, 'L', true);

$pdf->SetFillColor(255, 255, 255);
$pdf->SetTextColor(15, 23, 42);
$pdf->SetFont('Helvetica', '', 8.5);

$recapRows = [
    ['Total Pendaftar Tercatat', $totalCount . ' siswa'],
    ['Status Diterima', $countDiterima . ' siswa'],
    ['Status Menunggu Verifikasi', $countMenunggu . ' siswa'],
    ['Status Ditolak', $countDitolak . ' siswa'],
    ['Rata-rata Nilai Rapor', number_format($avgNilai, 2)],
];
foreach ($recapRows as $rItem) {
    $pdf->Cell(85, 6.5, pdf_encode($rItem[0]), 1, 0, 'L', true);
    $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->Cell(40, 6.5, pdf_encode($rItem[1]), 1, 1, 'R', true);
    $pdf->SetFont('Helvetica', '', 8.5);
}

// Blok Tanda Tangan Panitia (kanan, sejajar dengan ringkasan)
$pdf->SetXY(200, $startY);
$pdf->SetTextColor(15, 23, 42);
$pdf->SetFont('Helvetica', '', 9);
$pdf->Cell(85, 5.5, pdf_encode('Surabaya, ' . format_tanggal_indo(date('Y-m-d'))), 0, 2, 'C');
$pdf->SetFont('Helvetica', 'B', 9);
$pdf->Cell(85, 5.5, pdf_encode('Ketua Panitia PPDB SMK Nusantara'), 0, 2, 'C');
$pdf->Ln(16);
$pdf->SetX(200);
$pdf->SetFont('Helvetica', 'BU', 9);
$pdf->Cell(85, 5.5, pdf_encode('Drs. Hendra Wijaya'), 0, 2, 'C');
$pdf->SetFont('Helvetica', '', 8.5);
$pdf->Cell(85, 5, pdf_encode('NIP. 19740512 200003 1 004'), 0, 1, 'C');

$filename = 'Laporan_Pendaftar_PPDB_' . date('Ymd_His') . '.pdf';

if (ob_get_level() > 0) {
    ob_end_clean();
}

$pdf->Output($outputDest, $filename);
exit;
