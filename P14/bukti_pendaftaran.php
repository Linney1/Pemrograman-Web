<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/fpdf/fpdf.php';

$user = require_login();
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

$requestedId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$mode        = (string) ($_GET['mode'] ?? 'preview');
$outputDest  = ($mode === 'download') ? 'D' : 'I';

$isStaff = in_array($user['role'], ['admin', 'pegawai', 'pengurus'], true);

if ($requestedId) {
    $stmt = $pdo->prepare(
        'SELECT c.*, j.kode_jurusan, j.nama_jurusan, v.nama_lengkap AS verifier_name
         FROM calon_siswa c
         INNER JOIN jurusan j ON j.id = c.jurusan_id
         LEFT JOIN users v ON v.id = c.verified_by
         WHERE c.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $requestedId]);
    $student = $stmt->fetch();
} elseif ($user['role'] === 'siswa') {
    $stmt = $pdo->prepare(
        'SELECT c.*, j.kode_jurusan, j.nama_jurusan, v.nama_lengkap AS verifier_name
         FROM calon_siswa c
         INNER JOIN jurusan j ON j.id = c.jurusan_id
         LEFT JOIN users v ON v.id = c.verified_by
         WHERE c.user_id = :uid
         ORDER BY c.id DESC
         LIMIT 1'
    );
    $stmt->execute([':uid' => $user['id']]);
    $student = $stmt->fetch();
} else {
    set_flash('warning', 'Pilih salah satu pendaftar untuk mencetak bukti pendaftaran.');
    redirect_to('pendaftar.php');
}

if (!$student) {
    set_flash('danger', 'Data pendaftaran tidak ditemukan.');
    redirect_to($isStaff ? 'pendaftar.php' : 'dashboard_siswa.php');
}

// Proteksi kepemilikan: siswa hanya boleh mencetak bukti miliknya sendiri.
if (!$isStaff && (int) ($student['user_id'] ?? 0) !== (int) $user['id']) {
    render_access_denied(['admin', 'pegawai', 'pengurus', 'pemilik data'], $user);
}

class BuktiPendaftaranPDF extends FPDF
{
    public string $printedAt = '';

    public function Header(): void
    {
        $this->SetTextColor(71, 85, 105);
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell(0, 5, pdf_encode('YAYASAN PENDIDIKAN TEKNOLOGI NUSANTARA'), 0, 1, 'C');

        $this->SetTextColor(30, 58, 95);
        $this->SetFont('Helvetica', 'B', 15);
        $this->Cell(0, 7, pdf_encode('SMK NUSANTARA SURABAYA'), 0, 1, 'C');

        $this->SetTextColor(71, 85, 105);
        $this->SetFont('Helvetica', '', 8.5);
        $this->Cell(0, 4.5, pdf_encode('Jl. Pendidikan Raya No. 123, Surabaya 60241 | Telp. (031) 555-0192 | smknusantara.sch.id'), 0, 1, 'C');

        $yLine = $this->GetY() + 2;
        $this->SetDrawColor(30, 58, 95);
        $this->SetLineWidth(0.8);
        $this->Line(15, $yLine, 195, $yLine);

        $this->SetDrawColor(217, 119, 6);
        $this->SetLineWidth(0.35);
        $this->Line(15, $yLine + 1.2, 195, $yLine + 1.2);

        $this->SetLineWidth(0.2);
        $this->Ln(6);

        $this->SetTextColor(15, 23, 42);
        $this->SetFont('Helvetica', 'B', 13);
        $this->Cell(0, 6.5, pdf_encode('BUKTI PENDAFTARAN PESERTA DIDIK BARU (PPDB)'), 0, 1, 'C');

        $this->SetTextColor(71, 85, 105);
        $this->SetFont('Helvetica', '', 9);
        $this->Cell(0, 5, pdf_encode('Tahun Ajaran 2026/2027'), 0, 1, 'C');
        $this->Ln(4);
    }

    public function Footer(): void
    {
        $this->SetY(-16);
        $this->SetDrawColor(226, 232, 240);
        $this->Line(15, $this->GetY(), 195, $this->GetY());
        $this->Ln(1.5);

        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(130, 6, pdf_encode('Dokumen resmi PPDB Online SMK Nusantara | Dicetak: ' . $this->printedAt), 0, 0, 'L');
        $this->Cell(0, 6, pdf_encode('Halaman ' . $this->PageNo() . ' dari {nb}'), 0, 0, 'R');
    }
}

$pdf = new BuktiPendaftaranPDF('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->SetMargins(15, 14, 15);
$pdf->SetAutoPageBreak(true, 20);
$pdf->SetTitle('Bukti Pendaftaran ' . $student['no_registrasi']);
$pdf->SetAuthor('Panitia PPDB SMK Nusantara');
$pdf->printedAt = format_tanggal_indo(date('Y-m-d')) . ' ' . date('H:i') . ' WIB';

$pdf->AddPage();

// Banner Nomor Registrasi & Status
$statusText = (string) $student['status_verifikasi'];
$pdf->SetFillColor(241, 245, 249);
$pdf->SetDrawColor(203, 213, 225);
$pdf->SetTextColor(30, 58, 95);
$pdf->SetFont('Helvetica', 'B', 10.5);
$pdf->Cell(125, 10, pdf_encode('  NO. REGISTRASI: ' . $student['no_registrasi']), 1, 0, 'L', true);

if ($statusText === 'Diterima') {
    $pdf->SetFillColor(220, 252, 231);
    $pdf->SetTextColor(21, 128, 61);
} elseif ($statusText === 'Ditolak') {
    $pdf->SetFillColor(254, 226, 226);
    $pdf->SetTextColor(185, 28, 28);
} else {
    $pdf->SetFillColor(254, 243, 199);
    $pdf->SetTextColor(180, 83, 9);
}
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(55, 10, pdf_encode('STATUS: ' . strtoupper($statusText)), 1, 1, 'C', true);
$pdf->Ln(5);

// Bagian Biodata (kiri) + Pas Foto 3x4 (kanan)
$sectionStartY = $pdf->GetY();

$pdf->SetTextColor(30, 58, 95);
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(140, 7, pdf_encode('A. DATA CALON SISWA'), 'B', 1, 'L');
$pdf->Ln(2);

$biodataRows = [
    'Nama Lengkap'      => (string) $student['nama_lengkap'],
    'NISN'              => (string) $student['nisn'],
    'Jenis Kelamin'     => (string) $student['jenis_kelamin'],
    'Tempat, Tgl Lahir' => $student['tempat_lahir'] . ', ' . format_tanggal_indo((string) $student['tanggal_lahir']),
    'Agama'             => (string) $student['agama'],
    'No. HP / WhatsApp' => (string) $student['no_hp'],
    'Sekolah Asal'      => (string) $student['sekolah_asal'],
    'Nilai Rata-rata'   => number_format((float) $student['nilai_rata_rata'], 2),
    'Jurusan Pilihan'   => $student['kode_jurusan'] . ' - ' . $student['nama_jurusan'],
];

foreach ($biodataRows as $label => $val) {
    $pdf->SetTextColor(71, 85, 105);
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->Cell(42, 7, pdf_encode($label), 0, 0, 'L');
    $pdf->Cell(4, 7, ':', 0, 0, 'C');
    $pdf->SetTextColor(15, 23, 42);
    $pdf->SetFont('Helvetica', $label === 'Nama Lengkap' || $label === 'Jurusan Pilihan' ? 'B' : '', 9.5);
    $pdf->Cell(94, 7, pdf_encode($val), 0, 1, 'L');
}

// Alamat dengan MultiCell
$pdf->SetTextColor(71, 85, 105);
$pdf->SetFont('Helvetica', '', 9.5);
$pdf->Cell(42, 6.5, pdf_encode('Alamat Lengkap'), 0, 0, 'L');
$pdf->Cell(4, 6.5, ':', 0, 0, 'C');
$pdf->SetTextColor(15, 23, 42);
$pdf->MultiCell(94, 6.5, pdf_encode((string) $student['alamat']), 0, 'L');

$afterBiodataY = $pdf->GetY();

// Kotak Pas Foto 3x4 (30mm x 40mm) di sisi kanan
$photoX = 162;
$photoY = $sectionStartY + 8;
$photoW = 30;
$photoH = 40;

$photoRendered = false;
if (!empty($student['pas_foto'])) {
    $candidate = __DIR__ . '/uploads/foto/' . basename((string) $student['pas_foto']);
    if (is_file($candidate)) {
        $imgInfo = @getimagesize($candidate);
        if ($imgInfo !== false && in_array($imgInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            $pdf->SetDrawColor(203, 213, 225);
            $pdf->Rect($photoX - 1, $photoY - 1, $photoW + 2, $photoH + 2);
            $pdf->Image($candidate, $photoX, $photoY, $photoW, $photoH);
            $photoRendered = true;
        }
    }
}

if (!$photoRendered) {
    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetDrawColor(148, 163, 184);
    $pdf->Rect($photoX, $photoY, $photoW, $photoH, 'DF');
    $pdf->SetTextColor(100, 116, 139);
    $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->SetXY($photoX, $photoY + 13);
    $pdf->Cell($photoW, 5, pdf_encode('PAS FOTO'), 0, 2, 'C');
    $pdf->SetFont('Helvetica', '', 8);
    $pdf->Cell($photoW, 5, pdf_encode('3 x 4 cm'), 0, 2, 'C');
    $pdf->SetFont('Helvetica', 'I', 7);
    $pdf->Cell($photoW, 5, pdf_encode('(Belum Diunggah)'), 0, 2, 'C');
}

// Lanjutkan di bawah area biodata / foto
$pdf->SetY(max($afterBiodataY, $photoY + $photoH + 6) + 4);

// Bagian B: Informasi Verifikasi
$pdf->SetTextColor(30, 58, 95);
$pdf->SetDrawColor(203, 213, 225);
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(0, 7, pdf_encode('B. STATUS VERIFIKASI PANITIA'), 'B', 1, 'L');
$pdf->Ln(2);

$pdf->SetFillColor(248, 250, 252);
$pdf->SetTextColor(71, 85, 105);
$pdf->SetFont('Helvetica', '', 9);
$pdf->Cell(48, 7, pdf_encode('Tanggal Pendaftaran'), 1, 0, 'L', true);
$pdf->SetTextColor(15, 23, 42);
$pdf->Cell(132, 7, pdf_encode(format_tanggal_indo((string) $student['created_at'])), 1, 1, 'L');

$pdf->SetTextColor(71, 85, 105);
$pdf->Cell(48, 7, pdf_encode('Status Verifikasi'), 1, 0, 'L', true);
$pdf->SetFont('Helvetica', 'B', 9);
$pdf->SetTextColor(15, 23, 42);
$pdf->Cell(132, 7, pdf_encode($statusText), 1, 1, 'L');

$pdf->SetFont('Helvetica', '', 9);
$pdf->SetTextColor(71, 85, 105);
$pdf->Cell(48, 7, pdf_encode('Petugas Verifikator'), 1, 0, 'L', true);
$pdf->SetTextColor(15, 23, 42);
$pdf->Cell(132, 7, pdf_encode(!empty($student['verifier_name']) ? (string) $student['verifier_name'] : 'Belum diverifikasi'), 1, 1, 'L');

$catatan = !empty($student['catatan_verifikasi'])
    ? (string) $student['catatan_verifikasi']
    : 'Berkas pendaftaran sedang menunggu pemeriksaan panitia PPDB SMK Nusantara.';

$pdf->SetTextColor(71, 85, 105);
$pdf->Cell(0, 7, pdf_encode('Catatan Verifikasi:'), 'LTR', 1, 'L', true);
$pdf->SetTextColor(15, 23, 42);
$pdf->MultiCell(0, 6, pdf_encode($catatan), 'LBR', 'L');

$pdf->Ln(6);

// Bagian C: Ketentuan Daftar Ulang
$pdf->SetTextColor(30, 58, 95);
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(0, 7, pdf_encode('C. KETENTUAN DAFTAR ULANG'), 'B', 1, 'L');
$pdf->Ln(2);

$pdf->SetTextColor(71, 85, 105);
$pdf->SetFont('Helvetica', '', 8.8);
$notes = [
    '1. Simpan dan cetak bukti pendaftaran ini untuk ditunjukkan saat proses daftar ulang di SMK Nusantara.',
    '2. Calon siswa dengan status DITERIMA wajib membawa fotokopi Ijazah/SKL, Kartu Keluarga, dan Akta Kelahiran.',
    '3. Informasi jadwal daftar ulang dan pembagian kelas diumumkan melalui portal PPDB SMK Nusantara.',
];
foreach ($notes as $note) {
    $pdf->MultiCell(0, 5.5, pdf_encode($note), 0, 'L');
}

$pdf->Ln(10);

// Blok Tanda Tangan Ganda
$sigY = $pdf->GetY();
$pdf->SetTextColor(15, 23, 42);
$pdf->SetFont('Helvetica', '', 9);
$pdf->Cell(90, 5.5, pdf_encode('Calon Peserta Didik,'), 0, 0, 'C');
$pdf->Cell(90, 5.5, pdf_encode('Surabaya, ' . format_tanggal_indo(date('Y-m-d'))), 0, 1, 'C');

$pdf->Cell(90, 5.5, '', 0, 0, 'C');
$pdf->SetFont('Helvetica', 'B', 9);
$pdf->Cell(90, 5.5, pdf_encode('Panitia PPDB SMK Nusantara'), 0, 1, 'C');

$pdf->Ln(18);

$pdf->SetFont('Helvetica', 'BU', 9);
$pdf->Cell(90, 5.5, pdf_encode((string) $student['nama_lengkap']), 0, 0, 'C');
$pdf->Cell(90, 5.5, pdf_encode('Drs. Hendra Wijaya'), 0, 1, 'C');

$pdf->SetFont('Helvetica', '', 8.5);
$pdf->Cell(90, 5, pdf_encode('NISN: ' . $student['nisn']), 0, 0, 'C');
$pdf->Cell(90, 5, pdf_encode('NIP. 19740512 200003 1 004'), 0, 1, 'C');

$safeReg  = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $student['no_registrasi']);
$filename = 'Bukti_Pendaftaran_' . $safeReg . '.pdf';

if (ob_get_level() > 0) {
    ob_end_clean();
}

$pdf->Output($outputDest, $filename);
exit;
