<?php
require_once 'includes/functions.php';

$viewer = user();
$requestedUserId = (int)($_GET['u'] ?? 0);
$requestedCode = trim($_GET['id'] ?? ($_GET['code'] ?? ''));

// Tentukan target user yang sertifikatnya dilihat
$targetUserId = 0;
if ($requestedUserId > 0) {
    $targetUserId = $requestedUserId;
} elseif ($requestedCode !== '') {
    // Format kode: YK/2026/0001, YK-2026-0001, atau format encoded
    if (preg_match('/YK[\/\-\%2F]+\d{4}[\/\-\%2F]+(\d+)/i', $requestedCode, $matches)) {
        $targetUserId = (int)$matches[1];
    } elseif (preg_match('/YK[\/\-]?\d{4}[\/\-]?(\d+)/i', $requestedCode, $matches)) {
        $targetUserId = (int)$matches[1];
    } elseif (preg_match('/(\d+)$/', $requestedCode, $matches)) {
        $targetUserId = (int)$matches[1];
    }
} elseif ($viewer) {
    $targetUserId = (int)$viewer['id'];
} else {
    require_login();
}

$u = db_one("SELECT * FROM users WHERE id=?", [$targetUserId]);
if (!$u) {
    flash('error', 'Sertifikat tidak ditemukan atau pengguna tidak terdaftar.');
    redirect('explore.php');
}
$u = normalize_user($u);

$progress = get_user_progress_data($targetUserId);
$isSelf = $viewer && ((int)$viewer['id'] === (int)$u['id']);
$isEligible = $progress['is_eligible'];

// Jika dibuka dalam mode pratinjau oleh pemilik atau admin
if ((isset($_GET['preview']) || isset($_GET['demo'])) && ($viewer && ($viewer['role'] === 'admin' || $isSelf))) {
    $isEligible = true;
}

// Ambil riwayat materi dan tanggal kelulusan terakhir
$certDateRaw = null;
if ($progress['final_done'] && !empty($progress['submission']['graded_at'])) {
    $certDateRaw = $progress['submission']['graded_at'];
} else {
    try {
        $lastActivity = db_one(
            "SELECT MAX(attempted_at) as last_date 
             FROM quiz_attempts 
             WHERE user_id = ? AND passed = 1",
            [$targetUserId]
        );
        $certDateRaw = $lastActivity['last_date'] ?? null;
    } catch (Throwable $e) {
        $certDateRaw = null;
    }
}
if (!$certDateRaw) {
    $certDateRaw = $u['created_at'] ?? date('Y-m-d');
}
$certDate = date('d F Y', strtotime($certDateRaw));

// Daftar kategori materi yang diselesaikan
$skillsMastered = [];
try {
    $skillsMastered = db_all(
        "SELECT DISTINCT c.name, c.icon 
         FROM materials m 
         JOIN skill_categories c ON c.id = m.category_id 
         JOIN quizzes q ON q.material_id = m.id 
         JOIN quiz_attempts qa ON qa.quiz_id = q.id 
         WHERE qa.user_id = ? AND qa.passed = 1",
        [$targetUserId]
    );
} catch (Throwable $e) {
    $skillsMastered = [];
}

$page_title = 'E-Sertifikat Kelulusan: ' . $u['name'];
$certCode = $progress['certificate_code'];
$publicCertUrl = BASE_URL . '/certificate.php?code=' . urlencode($certCode);

// Deteksi host & IP LAN untuk smartphone camera scanning via local Wi-Fi
$hostHeader = $_SERVER['HTTP_HOST'] ?? 'localhost';
$lanIp = '';
if ($hostHeader === 'localhost' || $hostHeader === '127.0.0.1' || str_starts_with($hostHeader, '127.')) {
    $detected = @gethostbyname(@gethostname());
    if ($detected && $detected !== '127.0.0.1' && !str_starts_with($detected, '127.')) {
        $lanIp = $detected;
    }
}
$lanCertUrl = $lanIp ? str_replace($hostHeader, $lanIp, $publicCertUrl) : $publicCertUrl;
// Prioritaskan URL LAN jika di localhost agar ponsel di Wi-Fi yang sama bisa langsung membukanya
$scanUrl = (!empty($lanIp)) ? $lanCertUrl : $publicCertUrl;

include 'includes/header.php';
?>

<div class="cert-page-wrapper">
    <?php if (!$isEligible && $isSelf): ?>
        <!-- Tampilan Jika Pengguna Belum Menyelesaikan Syarat Sertifikat -->
        <div class="cert-incomplete-card panel reveal">
            <div class="cert-incomplete-icon">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <span class="eyebrow purple">PROGRAM PENGEMBANGAN PEMUDA</span>
            <h1>Sertifikat Belum Terbuka</h1>
            <p class="muted">
                E-Sertifikat Kelulusan Resmi YOUTHKRA diberikan kepada peserta yang telah menuntaskan seluruh modul materi dan tugas akhir proyek nyata.
            </p>

            <div class="cert-progress-box">
                <div class="cert-progress-head">
                    <span>Progress Kurikulum</span>
                    <b><?= $progress['overall_percent'] ?>% Selesai</b>
                </div>
                <div class="bar" style="height: 10px; margin: 10px 0 16px;">
                    <i style="width: <?= $progress['overall_percent'] ?>%;"></i>
                </div>

                <div class="cert-checklist">
                    <div class="cert-check-item <?= $progress['materials_done'] >= $progress['materials_total'] ? 'done' : 'pending' ?>">
                        <i class="fa-solid <?= $progress['materials_done'] >= $progress['materials_total'] ? 'fa-circle-check' : 'fa-circle-notch' ?>"></i>
                        <div>
                            <b>Kuis Materi Pembelajaran</b>
                            <small><?= $progress['materials_done'] ?> dari <?= $progress['materials_total'] ?> kuis materi berhasil lulus.</small>
                        </div>
                        <?php if ($progress['materials_done'] < $progress['materials_total']): ?>
                            <a href="explore.php" class="btn btn-sm btn-primary">Lanjut Kuis</a>
                        <?php endif; ?>
                    </div>

                    <div class="cert-check-item <?= $progress['final_done'] ? 'done' : 'pending' ?>">
                        <i class="fa-solid <?= $progress['final_done'] ? 'fa-circle-check' : 'fa-circle-notch' ?>"></i>
                        <div>
                            <b>Tugas Akhir (Final Project)</b>
                            <small>
                                <?php if ($progress['final_done']): ?>
                                    Tugas akhir telah dinilai resmi oleh admin (Nilai: <?= (int)$progress['submission']['score'] ?>).
                                <?php elseif ($progress['submission']): ?>
                                    Project telah dikirim dan sedang menunggu penilaian admin.
                                <?php else: ?>
                                    Belum mengirimkan karya tugas akhir.
                                <?php endif; ?>
                            </small>
                        </div>
                        <?php if (!$progress['final_done']): ?>
                            <a href="final-project.php" class="btn btn-sm btn-outline">Buka Tugas Akhir</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div style="margin-top: 24px; display: flex; gap: 10px; justify-content: center;">
                <a href="progress.php" class="btn btn-outline">
                    <i class="fa-solid fa-arrow-left"></i> Lihat Perkembangan Saya
                </a>
                <a href="explore.php" class="btn btn-primary">
                    Mulai Belajar Sekarang <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>

    <?php elseif (!$isEligible && !$isSelf): ?>
        <!-- Tampilan Publik jika Sertifikat belum valid -->
        <div class="cert-incomplete-card panel">
            <div class="cert-incomplete-icon" style="background:#fee2e2; color:#ef4444;">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <span class="eyebrow">VERIFIKASI SISTEM</span>
            <h1>Sertifikat Belum Diterbitkan</h1>
            <p class="muted">
                Pengguna <b><?= e($u['name']) ?></b> saat ini masih dalam proses menyelesaikan kurikulum dan belum memiliki sertifikat kelulusan aktif.
            </p>
            <div style="margin-top: 20px;">
                <a href="explore.php" class="btn btn-primary">Jelajahi Program Youthkra</a>
            </div>
        </div>

    <?php else: ?>
        <!-- Action Bar: Tombol Cetak / PDF, Pindai QR, Salin Link, Share WA -->
        <div class="cert-actions-bar no-print">
            <div class="cert-status-badge">
                <i class="fa-solid fa-circle-check"></i>
                <span>Sertifikat Sah & Terverifikasi Resmi</span>
            </div>

            <div class="cert-btn-group">
                <button type="button" class="btn btn-primary cert-btn-print" onclick="window.print()">
                    <i class="fa-solid fa-print"></i> Cetak / Simpan PDF
                </button>
                <button type="button" class="btn btn-outline cert-btn-scan-action" onclick="openQrModal()" title="Buka QR code untuk dipindai kamera HP">
                    <i class="fa-solid fa-qrcode"></i> Pindai / Scan QR
                </button>
                <button type="button" class="btn btn-outline cert-btn-dl-action" onclick="downloadCertQr('png')" title="Unduh gambar QR code sertifikat (PNG)">
                    <i class="fa-solid fa-download"></i> Unduh QR
                </button>
                <button type="button" class="btn btn-outline" onclick="copyCertLink('<?= e($publicCertUrl) ?>')">
                    <i class="fa-solid fa-link"></i> <span id="copyBtnText">Salin Tautan</span>
                </button>
                <button type="button" class="btn btn-outline cert-btn-confetti" data-confetti title="Rayakan Kelulusan dengan Konfeti!">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> <span>Rayakan</span>
                </button>
                <button type="button" class="btn btn-outline cert-btn-theme" data-theme-toggle title="Ganti Mode Terang / Gelap">
                    <i class="fa-solid fa-moon"></i> <span class="theme-toggle-label">Mode Tampilan</span>
                </button>
                <a href="https://api.whatsapp.com/send?text=<?= urlencode('Lihat E-Sertifikat Kelulusan Resmi YOUTHKRA atas nama ' . $u['name'] . ': ' . $publicCertUrl) ?>" 
                   target="_blank" class="btn btn-outline cert-btn-wa">
                    <i class="fa-brands fa-whatsapp"></i> Bagikan
                </a>
                <a href="progress.php" class="btn btn-outline">
                    <i class="fa-solid fa-arrow-left"></i> Perkembangan
                </a>
            </div>
        </div>

        <!-- CANVAS SERTIFIKAT RESMI (Format Standar A4 Landscape) -->
        <div class="cert-outer-wrapper">
            <div class="cert-paper" id="printableCertificate">
                <!-- Border Ganda Klasik Ornamen Emas -->
                <div class="cert-inner-frame">
                    <div class="cert-corner corner-tl"></div>
                    <div class="cert-corner corner-tr"></div>
                    <div class="cert-corner corner-bl"></div>
                    <div class="cert-corner corner-br"></div>

                    <!-- Watermark Latar Belakang -->
                    <div class="cert-watermark">YOUTHKRA</div>

                    <!-- Header Sertifikat -->
                    <div class="cert-header">
                        <div class="cert-logo-section">
                            <span class="cert-brand-mark"><img src="assets/icons/logo-mark.svg" alt="Youthkra" style="width:20px;height:20px;object-fit:contain;"></span>
                            <div class="cert-brand-text">
                                <b>YOUTHKRA</b>
                                <small>KABUPATEN KARANGANYAR</small>
                            </div>
                        </div>

                        <div class="cert-gov-title">
                            <h3>PEMERINTAH KABUPATEN KARANGANYAR</h3>
                            <p>PLATFORM PENGEMBANGAN POTENSI & KOMPETENSI TALENTA PEMUDA</p>
                        </div>

                        <div class="cert-badge-ribbon">
                            <i class="fa-solid fa-award"></i>
                        </div>
                    </div>

                    <div class="cert-divider-gold"></div>

                    <!-- Judul Utama Sertifikat & Barcode Nomor Seri Resmi -->
                    <div class="cert-title-section">
                        <h1 class="cert-main-heading">SERTIFIKAT KELULUSAN</h1>
                        <p class="cert-sub-heading">Certificate of Completion & Digital Excellence</p>
                        <div class="cert-serial-line">
                            <span class="cert-number">Nomor Sertifikat: <b><?= e($progress['certificate_code']) ?></b></span>
                            <div class="cert-barcode-box" title="Barcode Seri Resmi (Code 128): <?= e($progress['certificate_code']) ?>">
                                <?= render_code128_svg($progress['certificate_code'], 22, false, 210) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Penerima Sertifikat -->
                    <div class="cert-recipient-section">
                        <p class="cert-present-to">DIBERIKAN DENGAN BANGGA KEPADA:</p>
                        <h2 class="cert-recipient-name"><?= e($u['name']) ?></h2>
                        <div class="cert-recipient-line"></div>
                        <p class="cert-statement">
                            Atas keberhasilan, dedikasi, dan pencapaian kompetensi dalam menuntaskan seluruh kurikulum
                            pelatihan keahlian digital, uji evaluasi kuis, serta pembuktian portofolio tugas akhir pada platform 
                            <b>YOUTHKRA Karanganyar</b>.
                        </p>
                    </div>

                    <!-- Keahlian / Bidang yang Dikuasai -->
                    <?php if (!empty($skillsMastered)): ?>
                    <div class="cert-skills-strip">
                        <span class="cert-skills-label">Kompetensi yang Dikuasai:</span>
                        <div class="cert-skills-tags">
                            <?php foreach ($skillsMastered as $sm): ?>
                                <span class="cert-skill-pill">
                                    <i class="fa-solid <?= e($sm['icon']) ?>"></i> <?= e($sm['name']) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Footer & Tanda Tangan Resmi -->
                    <div class="cert-footer-section">
                        <!-- Verifikasi & Real Scannable QR Code -->
                        <div class="cert-qr-block">
                            <div class="cert-qr-box" id="certQrBox" onclick="openQrModal()" title="Klik untuk memperbesar / Uji Pindai QR Code">
                                <div id="certQrHolder" class="cert-qr-canvas-holder"></div>
                                <img id="certQrFallback" 
                                     src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&format=svg&data=<?= urlencode($scanUrl) ?>" 
                                     alt="QR Code Verifikasi Sertifikat" 
                                     class="cert-qr-img" 
                                     loading="eager" />
                            </div>
                            <div class="cert-qr-info">
                                <b><i class="fa-solid fa-shield-check"></i> VERIFIKASI RESMI</b>
                                <small>Terdaftar Sah di Youthkra</small>
                                <span class="cert-qr-id">ID: #<?= str_pad((string)$u['id'], 5, '0', STR_PAD_LEFT) ?></span>
                                <div class="cert-qr-mini-actions no-print">
                                    <span class="cert-qr-hint" onclick="openQrModal()" role="button" tabindex="0" title="Pindai dengan kamera ponsel untuk verifikasi langsung">
                                        <i class="fa-solid fa-camera"></i> Pindai
                                    </span>
                                    <span class="cert-qr-hint cert-qr-hint-dl" onclick="downloadCertQr('png')" role="button" tabindex="0" title="Unduh gambar QR Code (PNG)">
                                        <i class="fa-solid fa-download"></i> Unduh QR
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Stempel Tengah -->
                        <div class="cert-stamp-seal">
                            <div class="cert-seal-inner">
                                <i class="fa-solid fa-shield-halved"></i>
                                <span>YOUTHKRA</span>
                                <small>RESMI</small>
                            </div>
                        </div>

                        <!-- Tanda Tangan Pejabat / Pengelola -->
                        <div class="cert-sign-block">
                            <p class="cert-date">Karanganyar, <?= e($certDate) ?></p>
                            <div class="cert-signature-img">
                                <span class="cert-hand-sig">Youthkra Team</span>
                            </div>
                            <b class="cert-signer-name">Tim Pembina Pemuda</b>
                            <small class="cert-signer-role">Platform YOUTHKRA Karanganyar</small>
                        </div>
                    </div>

                    <!-- Security Bar dengan Link & Barcode Serial Tambahan -->
                    <div class="cert-security-bar">
                        <div class="cert-security-url">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>Keaslian dokumen ini dapat diverifikasi publik di: <b><?= e($publicCertUrl) ?></b></span>
                        </div>
                        <div class="cert-security-barcode-compact" title="Barcode Seri Resmi: <?= e($progress['certificate_code']) ?>">
                            <?= render_code128_svg($progress['certificate_code'], 16, false, 150) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Uji Pindai & Verifikasi Real-Time -->
<div id="certScanModal" class="cert-scan-modal-overlay" style="display:none;" onclick="if(event.target===this)closeQrModal()">
    <div class="cert-scan-modal-card">
        <div class="cert-scan-modal-header">
            <div class="cert-scan-modal-icon">
                <i class="fa-solid fa-qrcode"></i>
            </div>
            <div>
                <h3>Pindai QR Code & Barcode</h3>
                <p>Arahkan kamera smartphone atau aplikasi pemindai Anda ke kode di bawah untuk memverifikasi keaslian dokumen.</p>
            </div>
            <button type="button" class="cert-scan-modal-close" onclick="closeQrModal()" title="Tutup">&times;</button>
        </div>

        <div class="cert-scan-modal-body">
            <div class="cert-scan-qr-left">
                <div class="cert-scan-qr-large-wrap" title="Pindai QR Code ini dengan Kamera Ponsel">
                    <div id="certModalQrHolder" class="cert-modal-qr-frame"></div>
                    <img id="certModalQrFallback" 
                         src="https://api.qrserver.com/v1/create-qr-code/?size=260x260&format=svg&data=<?= urlencode($scanUrl) ?>" 
                         alt="QR Code Besar" 
                         class="cert-modal-qr-img" />
                </div>
                <div class="cert-scan-qr-dl-group">
                    <button type="button" class="btn btn-sm btn-primary cert-btn-dl-png" onclick="downloadCertQr('png')" title="Unduh gambar PNG 800x800px untuk CV / Dokumen">
                        <i class="fa-solid fa-image"></i> Unduh PNG
                    </button>
                    <button type="button" class="btn btn-sm btn-outline cert-btn-dl-svg" onclick="downloadCertQr('svg')" title="Unduh gambar vektor SVG tanpa pecah">
                        <i class="fa-solid fa-vector-square"></i> Unduh SVG
                    </button>
                </div>
            </div>

            <div class="cert-scan-details">
                <div class="cert-scan-serial-box">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                        <span class="cert-scan-meta-label">BARCODE SERI RESMI (CODE 128)</span>
                        <button type="button" class="cert-btn-mini-barcode-dl" onclick="downloadCertBarcode()" title="Unduh Barcode Nomor Seri (SVG)">
                            <i class="fa-solid fa-download"></i> Unduh Barcode
                        </button>
                    </div>
                    <div class="cert-modal-barcode-svg" id="certBarcodeSvgHolder" title="Barcode Serial: <?= e($progress['certificate_code']) ?>">
                        <?= render_code128_svg($progress['certificate_code'], 32, true, 260) ?>
                    </div>
                </div>

                <div class="cert-scan-url-box">
                    <span class="cert-scan-meta-label">TARGET TAUTAN VERIFIKASI RESMI</span>
                    <div class="cert-scan-url-display">
                        <code id="scanUrlDisplay"><?= e($scanUrl) ?></code>
                    </div>
                    <?php if (!empty($lanIp)): ?>
                        <div class="cert-scan-lan-hint">
                            <i class="fa-solid fa-wifi"></i>
                            <span><b>Wi-Fi LAN Terdeteksi:</b> Smartphone di jaringan Wi-Fi yang sama dapat langsung memindai dan membuka sertifikat ini via IP <code><?= e($lanIp) ?></code>.</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="cert-scan-actions">
                    <button type="button" class="btn btn-primary" onclick="downloadCertQr('png')">
                        <i class="fa-solid fa-download"></i> Unduh QR (PNG)
                    </button>
                    <a href="<?= e($scanUrl) ?>" target="_blank" class="btn btn-outline" id="btnTestOpenCert">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i> Buka Hasil Scan
                    </a>
                    <button type="button" class="btn btn-outline" onclick="copyCertLink('<?= e($scanUrl) ?>')">
                        <i class="fa-solid fa-copy"></i> Salin URL
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/qrcode.min.js"></script>
<script>
const scanUrl = <?= json_encode($scanUrl) ?>;
const certCodeSafe = <?= json_encode(preg_replace('/[^A-Za-z0-9_\-]/', '-', $progress['certificate_code'])) ?>;

document.addEventListener('DOMContentLoaded', function() {
    // Render local offline SVG QR Code pada box sertifikat
    if (window.YouthkraQR) {
        const rendered = YouthkraQR.render('certQrHolder', scanUrl, {
            margin: 1,
            errorLevel: 'M',
            darkColor: '#0f172a',
            lightColor: '#ffffff'
        });
        if (rendered) {
            const fallback = document.getElementById('certQrFallback');
            if (fallback) fallback.style.display = 'none';
        }

        // Render untuk modal dialog besar
        YouthkraQR.render('certModalQrHolder', scanUrl, {
            margin: 2,
            errorLevel: 'M',
            darkColor: '#0f172a',
            lightColor: '#ffffff'
        });
        const modalFallback = document.getElementById('certModalQrFallback');
        if (modalFallback) modalFallback.style.display = 'none';
    }
});

function openQrModal() {
    const modal = document.getElementById('certScanModal');
    if (modal) modal.style.display = 'flex';
}

function closeQrModal() {
    const modal = document.getElementById('certScanModal');
    if (modal) modal.style.display = 'none';
}

function downloadCertQr(format) {
    format = format || 'png';
    const filename = 'QR-Sertifikat-' + certCodeSafe;
    if (window.YouthkraQR && window.YouthkraQR.download) {
        window.YouthkraQR.download(scanUrl, filename, format, {
            size: 800,
            margin: 3,
            errorLevel: 'M',
            darkColor: '#0f172a',
            lightColor: '#ffffff'
        });
        showDownloadToast('QR Code (' + format.toUpperCase() + ') berhasil diunduh!');
    } else {
        const fallbackUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=600x600&data=' + encodeURIComponent(scanUrl);
        const a = document.createElement('a');
        a.href = fallbackUrl;
        a.target = '_blank';
        a.download = filename + '.png';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }
}

function downloadCertBarcode() {
    const holder = document.getElementById('certBarcodeSvgHolder');
    if (!holder) return;
    const svg = holder.querySelector('svg');
    if (!svg) return;
    const svgData = new XMLSerializer().serializeToString(svg);
    const blob = new Blob([svgData], { type: 'image/svg+xml;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'Barcode-Sertifikat-' + certCodeSafe + '.svg';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(() => URL.revokeObjectURL(url), 1000);
    showDownloadToast('Barcode Seri (SVG) berhasil diunduh!');
}

function showDownloadToast(msg) {
    let toast = document.getElementById('certDownloadToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'certDownloadToast';
        toast.className = 'cert-download-toast';
        document.body.appendChild(toast);
    }
    toast.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + msg;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 2800);
}

function copyCertLink(url) {
    navigator.clipboard.writeText(url).then(function() {
        const btn = document.getElementById('copyBtnText');
        if (btn) {
            btn.textContent = 'Tersalin!';
            setTimeout(() => { btn.textContent = 'Salin Tautan'; }, 2500);
        }
        showDownloadToast('Tautan verifikasi disalin!');
    });
}

// Otomatis luncurkan kembang api konfeti saat sertifikat resmi dibuka
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        if (window.celebrateFireworks) {
            window.celebrateFireworks();
        }
    }, 600);
});
</script>

<?php include 'includes/footer.php'; ?>
