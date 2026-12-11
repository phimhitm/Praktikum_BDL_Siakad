<?php
$allMhs = $pdo->query("SELECT nim, nama, kode_prodi, angkatan FROM mahasiswa ORDER BY nim")->fetchAll();
$nimTerpilih = $_GET['nim'] ?? ($allMhs[0]['nim'] ?? '');
$taTerpilih = $_GET['ta'] ?? '2025/2026';
$semTerpilih = $_GET['sem'] ?? 'Ganjil';

// Handle Form KRS & Nilai
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $nimPost = $_POST['nim'] ?? '';
    $taPost = $_POST['tahun_ajaran'] ?? '';
    $semPost = $_POST['semester'] ?? '';

    if ($aksi === 'tambah_krs') {
        $kodeMk = $_POST['kode_mk'] ?? '';
        $nidn = $_POST['nidn'] ?? '';

        try {
            $pdo->beginTransaction();

            // 1. Cek duplikat di semester & tahun ajaran yang sama
            $cekDup = $pdo->prepare("SELECT COUNT(*) FROM krs WHERE nim = ? AND kode_mk = ? AND tahun_ajaran = ? AND semester = ?");
            $cekDup->execute([$nimPost, $kodeMk, $taPost, $semPost]);
            if ($cekDup->fetchColumn() > 0) {
                throw new Exception("Mata kuliah sudah diambil pada semester ini (duplikat ditolak).");
            }

            // 2. Cek batas maksimal 24 SKS
            $cekSks = $pdo->prepare("
                SELECT COALESCE(SUM(mk.sks), 0)
                FROM krs k
                JOIN matakuliah mk ON k.kode_mk = mk.kode_mk
                WHERE k.nim = ? AND k.tahun_ajaran = ? AND k.semester = ?
            ");
            $cekSks->execute([$nimPost, $taPost, $semPost]);
            $sksSaatIni = (int)$cekSks->fetchColumn();

            $stmtMkBaru = $pdo->prepare("SELECT sks FROM matakuliah WHERE kode_mk = ?");
            $stmtMkBaru->execute([$kodeMk]);
            $sksBaru = (int)$stmtMkBaru->fetchColumn();

            if (($sksSaatIni + $sksBaru) > BATAS_SKS) {
                throw new Exception("Gagal: Total SKS akan menjadi " . ($sksSaatIni + $sksBaru) . " SKS (melebihi batas " . BATAS_SKS . " SKS).");
            }

            // 3. Insert KRS dengan nilai_angka = NULL
            $ins = $pdo->prepare("INSERT INTO krs (nim, kode_mk, nidn, tahun_ajaran, semester, nilai_angka) VALUES (?, ?, ?, ?, ?, NULL)");
            $ins->execute([$nimPost, $kodeMk, $nidn, $taPost, $semPost]);

            $pdo->commit();
            setFlash('success', 'Mata kuliah berhasil ditambahkan ke KRS.');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setFlash('danger', $e->getMessage());
        }
    } elseif ($aksi === 'ubah_nilai') {
        try {
            $idKrs = $_POST['id_krs'] ?? '';
            $nilaiRaw = trim($_POST['nilai_angka'] ?? '');
            $nilai = $nilaiRaw === '' ? null : (float)$nilaiRaw;
            if ($nilai !== null && ($nilai < 0 || $nilai > 100)) {
                throw new Exception('Nilai angka harus berada di antara 0 sampai 100.');
            }
            $upd = $pdo->prepare("UPDATE krs SET nilai_angka = ? WHERE id_krs = ?");
            $upd->execute([$nilai, $idKrs]);
            setFlash('success', 'Nilai berhasil diperbarui.');
        } catch (Exception $e) {
            setFlash('danger', 'Gagal memperbarui nilai: ' . $e->getMessage());
        }
    } elseif ($aksi === 'hapus_krs') {
        try {
            $del = $pdo->prepare("DELETE FROM krs WHERE id_krs = ?");
            $del->execute([$_POST['id_krs'] ?? '']);
            setFlash('success', 'Mata kuliah dihapus dari KRS.');
        } catch (Exception $e) {
            setFlash('danger', 'Gagal menghapus KRS: ' . $e->getMessage());
        }
    }

    header("Location: index.php?page=krs&nim=" . urlencode($nimPost) . "&ta=" . urlencode($taPost) . "&sem=" . urlencode($semPost));
    exit;
}

// Ambil profil mahasiswa terpilih
$stmtProfil = $pdo->prepare("SELECT m.*, p.nama_prodi FROM mahasiswa m JOIN prodi p ON m.kode_prodi = p.kode_prodi WHERE m.nim = ?");
$stmtProfil->execute([$nimTerpilih]);
$profil = $stmtProfil->fetch();

// Ambil daftar KRS mahasiswa pada semester terpilih dari view v_krs_lengkap
$stmtKrs = $pdo->prepare("SELECT * FROM v_krs_lengkap WHERE nim = ? AND tahun_ajaran = ? AND semester = ? ORDER BY kode_mk");
$stmtKrs->execute([$nimTerpilih, $taTerpilih, $semTerpilih]);
$daftarKrs = $stmtKrs->fetchAll();

// Total SKS per semester & Rata-rata tertimbang SKS
$stmtRekap = $pdo->prepare("
    SELECT 
        COALESCE(SUM(mk.sks), 0) AS total_sks,
        ROUND(SUM(k.nilai_angka * mk.sks) / NULLIF(SUM(CASE WHEN k.nilai_angka IS NOT NULL THEN mk.sks ELSE 0 END), 0), 2) AS rata_tertimbang
    FROM krs k
    INNER JOIN matakuliah mk ON k.kode_mk = mk.kode_mk
    WHERE k.nim = ? AND k.tahun_ajaran = ? AND k.semester = ?
");
$stmtRekap->execute([$nimTerpilih, $taTerpilih, $semTerpilih]);
$rekap = $stmtRekap->fetch();

$allMk = $pdo->query("SELECT * FROM matakuliah ORDER BY kode_mk")->fetchAll();
$allDosen = $pdo->query("SELECT * FROM dosen ORDER BY nama_dosen")->fetchAll();
?>

<?php
$prevNim = '';
$nextNim = '';
foreach ($allMhs as $idx => $mItem) {
    if ($mItem['nim'] === $nimTerpilih) {
        $prevNim = $allMhs[$idx - 1]['nim'] ?? '';
        $nextNim = $allMhs[$idx + 1]['nim'] ?? '';
        break;
    }
}
?>
<div class="page-header">
    <h3 class="page-title">Kartu Rencana Studi</h3>
    <div class="quick-actions">
        <?php if ($prevNim !== ''): ?>
            <a href="?page=krs&nim=<?= urlencode($prevNim) ?>&ta=<?= urlencode($taTerpilih) ?>&sem=<?= urlencode($semTerpilih) ?>" class="btn btn-outline-secondary btn-sm">&larr; Mhs Sebelumnya</a>
        <?php endif; ?>
        <?php if ($nextNim !== ''): ?>
            <a href="?page=krs&nim=<?= urlencode($nextNim) ?>&ta=<?= urlencode($taTerpilih) ?>&sem=<?= urlencode($semTerpilih) ?>" class="btn btn-outline-secondary btn-sm">Mhs Berikutnya &rarr;</a>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Mahasiswa & Semester -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="filter-form">
            <input type="hidden" name="page" value="krs">
            <div class="form-group grow-2">
                <label class="form-label">Pilih Mahasiswa</label>
                <select name="nim" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($allMhs as $m): ?>
                        <option value="<?= htmlspecialchars($m['nim']) ?>" <?= $m['nim'] === $nimTerpilih ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['nim']) ?> - <?= htmlspecialchars($m['nama']) ?> (<?= htmlspecialchars($m['kode_prodi']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group grow-1">
                <label class="form-label">Tahun Ajaran</label>
                <select name="ta" class="form-select" onchange="this.form.submit()">
                    <option value="2025/2026" <?= $taTerpilih === '2025/2026' ? 'selected' : '' ?>>2025/2026</option>
                    <option value="2024/2025" <?= $taTerpilih === '2024/2025' ? 'selected' : '' ?>>2024/2025</option>
                </select>
            </div>
            <div class="form-group grow-1">
                <label class="form-label">Semester</label>
                <select name="sem" class="form-select" onchange="this.form.submit()">
                    <option value="Ganjil" <?= $semTerpilih === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                    <option value="Genap" <?= $semTerpilih === 'Genap' ? 'selected' : '' ?>>Genap</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<?php if ($profil): ?>
<div class="grid grid-split-4-8">
    <!-- Kolom Kiri: Kartu Profil & Ringkasan SKS/Nilai -->
    <div>
        <div class="card profile-card mb-3">
            <div class="avatar-circle">
                <?= htmlspecialchars(strtoupper(substr($profil['nama'], 0, 2))) ?>
            </div>
            <h4 style="margin-bottom: 6px;"><?= htmlspecialchars($profil['nama']) ?></h4>
            <div class="text-muted text-small" style="margin-bottom:4px;">
                NIM <span class="copy-chip" data-copy="<?= htmlspecialchars($profil['nim']) ?>" title="Klik untuk menyalin"><?= htmlspecialchars($profil['nim']) ?></span>
            </div>
            <div class="text-muted text-small">Prodi <?= htmlspecialchars($profil['nama_prodi']) ?></div>
            <div class="text-muted text-small">Angkatan <?= htmlspecialchars($profil['angkatan']) ?></div>
        </div>

        <div class="grid grid-2">
            <?php
            $sksRatio = BATAS_SKS > 0 ? min(100, round(($rekap['total_sks'] / BATAS_SKS) * 100)) : 0;
            $sksBarClass = $rekap['total_sks'] >= BATAS_SKS ? 'is-danger' : ($rekap['total_sks'] >= 20 ? 'is-warning' : '');
            ?>
            <div class="card card-accent-primary">
                <div class="card-body">
                    <div style="margin-bottom:6px;">
                        <span class="text-small text-muted">Total SKS</span>
                    </div>
                    <div class="kpi-value text-primary" style="font-size:1.5rem;">
                        <?= $rekap['total_sks'] ?> <span class="text-small text-muted" style="font-weight:500;">/ <?= BATAS_SKS ?></span>
                    </div>
                    <div class="progress-track" title="<?= $sksRatio ?>% dari batas maksimal">
                        <div class="progress-fill <?= $sksBarClass ?>" style="width: <?= $sksRatio ?>%;"></div>
                    </div>
                </div>
            </div>
            <div class="card card-accent-success">
                <div class="card-body">
                    <div style="margin-bottom:6px;">
                        <span class="text-small text-muted">Rata Tertimbang</span>
                    </div>
                    <div class="kpi-value text-success" style="font-size:1.5rem;">
                        <?= $rekap['rata_tertimbang'] !== null ? number_format((float)$rekap['rata_tertimbang'], 2) : '-' ?>
                    </div>
                    <div class="kpi-hint">Skala 0 &ndash; 100</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Tabel KRS -->
    <div class="card">
        <div class="card-header">
            <span>Kartu Rencana Studi (<?= htmlspecialchars($taTerpilih) ?> - <?= htmlspecialchars($semTerpilih) ?>)</span>
            <button type="button" class="btn btn-primary btn-sm" data-modal-target="modalTambahKrs">+ Tambah MK</button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" data-sortable>
                    <thead>
                        <tr>
                            <th class="sortable">Kode</th>
                            <th class="sortable">Mata Kuliah</th>
                            <th class="sortable">SKS</th>
                            <th class="sortable">Nilai</th>
                            <th class="sortable">Huruf</th>
                            <th class="no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarKrs)): ?>
                            <tr data-empty-row><td colspan="6" class="text-center text-muted" style="padding: 18px;">Belum ada mata kuliah diambil pada semester ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($daftarKrs as $row): ?>
                            <?php
                            $nilaiAngkaRow = $row['nilai_angka'];
                            if ($nilaiAngkaRow === null) {
                                $huruf = 'T';
                                $hurufClass = 'badge-secondary';
                            } elseif ($nilaiAngkaRow >= 80) {
                                $huruf = 'A';
                                $hurufClass = 'badge-success';
                            } elseif ($nilaiAngkaRow >= 70) {
                                $huruf = 'B';
                                $hurufClass = 'badge-primary';
                            } elseif ($nilaiAngkaRow >= 55) {
                                $huruf = 'C';
                                $hurufClass = 'badge-warning';
                            } elseif ($nilaiAngkaRow >= 40) {
                                $huruf = 'D';
                                $hurufClass = 'badge-danger';
                            } else {
                                $huruf = 'E';
                                $hurufClass = 'badge-danger';
                            }
                            ?>
                            <tr>
                                <td><span class="copy-chip" data-copy="<?= htmlspecialchars($row['kode_mk']) ?>" title="Klik untuk menyalin"><?= htmlspecialchars($row['kode_mk']) ?></span></td>
                                <td>
                                    <?= htmlspecialchars($row['nama_mk']) ?><br>
                                    <span class="text-small text-muted"><?= htmlspecialchars($row['nama_dosen']) ?></span>
                                </td>
                                <td><?= $row['sks'] ?></td>
                                <td><?= $row['nilai_angka'] !== null ? number_format((float)$row['nilai_angka'], 2) : '-' ?></td>
                                <td><span class="badge <?= $hurufClass ?>"><?= htmlspecialchars($huruf) ?></span></td>
                                <td class="no-print">
                                    <div class="action-group">
                                        <button type="button" class="btn btn-warning btn-sm" data-modal-target="modalNilai<?= $row['id_krs'] ?>">Ubah nilai</button>
                                        <form method="POST" class="inline-form" data-confirm="Hapus mata kuliah <?= htmlspecialchars($row['nama_mk']) ?> dari KRS?">
                                            <input type="hidden" name="aksi" value="hapus_krs">
                                            <input type="hidden" name="id_krs" value="<?= $row['id_krs'] ?>">
                                            <input type="hidden" name="nim" value="<?= htmlspecialchars($nimTerpilih) ?>">
                                            <input type="hidden" name="tahun_ajaran" value="<?= htmlspecialchars($taTerpilih) ?>">
                                            <input type="hidden" name="semester" value="<?= htmlspecialchars($semTerpilih) ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($daftarKrs)): ?>
                    <tfoot>
                        <tr>
                            <th colspan="2" class="text-end">Total SKS</th>
                            <th><?= $rekap['total_sks'] ?></th>
                            <th colspan="3"></th>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
            </div>
            <div class="formula-note">
                <strong>Rumus rata-rata tertimbang:</strong> &Sigma;(nilai &times; sks) / &Sigma;sks (Nilai kosong/NULL tidak dihitung).
            </div>
            <div class="action-group mt-3 no-print">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">Cetak KRS</button>
                <a href="?page=akademik&nim=<?= urlencode($nimTerpilih) ?>#transkrip" class="btn btn-primary btn-sm">Lihat Transkrip &rarr;</a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ubah Nilai (diletakkan di luar tabel agar layout modal rapi) -->
<?php foreach ($daftarKrs as $row): ?>
<div class="modal" id="modalNilai<?= $row['id_krs'] ?>" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-sm">
        <form method="POST">
            <input type="hidden" name="aksi" value="ubah_nilai">
            <input type="hidden" name="id_krs" value="<?= $row['id_krs'] ?>">
            <input type="hidden" name="nim" value="<?= htmlspecialchars($nimTerpilih) ?>">
            <input type="hidden" name="tahun_ajaran" value="<?= htmlspecialchars($taTerpilih) ?>">
            <input type="hidden" name="semester" value="<?= htmlspecialchars($semTerpilih) ?>">
            <div class="modal-header">
                <h5 class="modal-title">Input Nilai: <?= htmlspecialchars($row['kode_mk']) ?></h5>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">
                        <span>Nilai Angka (0 - 100)</span>
                        <span class="text-small text-muted">Geser atau ketik</span>
                    </label>
                    <input type="range" min="0" max="100" step="1" class="range-slider js-nilai-slider" value="<?= htmlspecialchars((string)($row['nilai_angka'] ?? 75)) ?>">
                    <input type="number" step="0.01" min="0" max="100" name="nilai_angka" class="form-control js-nilai-input" value="<?= htmlspecialchars((string)($row['nilai_angka'] ?? '')) ?>">
                    <div class="pill-group" style="margin-top:4px;">
                        <button type="button" class="filter-pill js-preset-nilai" data-val="85">A (85)</button>
                        <button type="button" class="filter-pill js-preset-nilai" data-val="75">B (75)</button>
                        <button type="button" class="filter-pill js-preset-nilai" data-val="60">C (60)</button>
                        <button type="button" class="filter-pill js-preset-nilai" data-val="45">D (45)</button>
                    </div>
                </div>
                <div class="preview-box js-nilai-preview">
                    <span>Huruf: <strong class="js-preview-huruf">-</strong> | Bobot: <strong class="js-preview-bobot">-</strong></span>
                    <span class="badge badge-secondary js-preview-status">-</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm js-clear-nilai">Set Tunda</button>
                <button type="button" class="btn btn-secondary btn-sm" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Nilai</button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<!-- Modal Tambah MK ke KRS -->
<div class="modal" id="modalTambahKrs" role="dialog" aria-modal="true">
    <div class="modal-dialog">
        <form method="POST">
            <input type="hidden" name="aksi" value="tambah_krs">
            <input type="hidden" name="nim" value="<?= htmlspecialchars($nimTerpilih) ?>">
            <input type="hidden" name="tahun_ajaran" value="<?= htmlspecialchars($taTerpilih) ?>">
            <input type="hidden" name="semester" value="<?= htmlspecialchars($semTerpilih) ?>">
            <div class="modal-header">
                <h5 class="modal-title">Ambil Mata Kuliah (<?= htmlspecialchars($taTerpilih) ?> <?= htmlspecialchars($semTerpilih) ?>)</h5>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Mata Kuliah</label>
                    <select name="kode_mk" id="selectTambahMk" class="form-select" required>
                        <?php foreach ($allMk as $mk): ?>
                            <option value="<?= htmlspecialchars($mk['kode_mk']) ?>" data-sks="<?= (int)$mk['sks'] ?>">
                                <?= htmlspecialchars($mk['kode_mk']) ?> - <?= htmlspecialchars($mk['nama_mk']) ?> (<?= $mk['sks'] ?> SKS)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Dosen Pengampu</label>
                    <select name="nidn" class="form-select" required>
                        <?php foreach ($allDosen as $d): ?>
                            <option value="<?= htmlspecialchars($d['nidn']) ?>"><?= htmlspecialchars($d['nama_dosen']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="preview-box" id="sksPreviewBox">
                    <span>Simulasi Total SKS:</span>
                    <strong id="sksPreviewText"><?= $rekap['total_sks'] ?> / <?= BATAS_SKS ?> SKS</strong>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary" id="btnSubmitKrs">Tambahkan ke KRS</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function konversiNilai(val) {
        if (val === '' || isNaN(Number(val))) return { huruf: 'T', bobot: '-' };
        var n = Number(val);
        if (n < 0 || n > 100) return { huruf: 'Tidak valid', bobot: '-' };
        if (n >= 80) return { huruf: 'A', bobot: '4.00' };
        if (n >= 70) return { huruf: 'B', bobot: '3.00' };
        if (n >= 55) return { huruf: 'C', bobot: '2.00' };
        if (n >= 40) return { huruf: 'D', bobot: '1.00' };
        return { huruf: 'E', bobot: '0.00' };
    }

    document.querySelectorAll('.modal').forEach(function (modal) {
        var input = modal.querySelector('.js-nilai-input');
        var slider = modal.querySelector('.js-nilai-slider');
        var hurufEl = modal.querySelector('.js-preview-huruf');
        var bobotEl = modal.querySelector('.js-preview-bobot');
        var statusEl = modal.querySelector('.js-preview-status');
        var clearBtn = modal.querySelector('.js-clear-nilai');
        var presets = modal.querySelectorAll('.js-preset-nilai');
        if (!input || !hurufEl || !bobotEl) return;

        function updatePreview() {
            var raw = input.value.trim();
            var res = konversiNilai(raw);
            hurufEl.textContent = res.huruf;
            bobotEl.textContent = res.bobot;
            if (slider && raw !== '' && !isNaN(Number(raw))) {
                slider.value = Math.max(0, Math.min(100, Math.round(Number(raw))));
            }
            if (statusEl) {
                if (raw === '') {
                    statusEl.textContent = 'Tunda';
                    statusEl.className = 'badge badge-secondary js-preview-status';
                } else if (Number(raw) >= <?= (int)BATAS_LULUS ?>) {
                    statusEl.textContent = 'Lulus';
                    statusEl.className = 'badge badge-success js-preview-status';
                } else {
                    statusEl.textContent = 'Tdk Lulus';
                    statusEl.className = 'badge badge-danger js-preview-status';
                }
            }
        }

        input.addEventListener('input', updatePreview);
        if (slider) {
            slider.addEventListener('input', function () {
                input.value = slider.value;
                updatePreview();
            });
        }
        presets.forEach(function (btn) {
            btn.addEventListener('click', function () {
                input.value = btn.getAttribute('data-val');
                updatePreview();
            });
        });
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                input.value = '';
                updatePreview();
                input.focus();
            });
        }
        updatePreview();
    });

    // Simulasi total SKS saat memilih MK di modal Tambah MK
    var currentSks = <?= (int)$rekap['total_sks'] ?>;
    var maxSks = <?= (int)BATAS_SKS ?>;
    var selectMk = document.getElementById('selectTambahMk');
    var sksBox = document.getElementById('sksPreviewBox');
    var sksText = document.getElementById('sksPreviewText');
    var btnSubmit = document.getElementById('btnSubmitKrs');

    function updateSksPreview() {
        if (!selectMk || !sksBox || !sksText || !btnSubmit) return;
        var opt = selectMk.options[selectMk.selectedIndex];
        var mkSks = opt ? parseInt(opt.getAttribute('data-sks') || '0', 10) : 0;
        var nextTotal = currentSks + mkSks;
        var over = nextTotal > maxSks;

        sksText.textContent = nextTotal + ' / ' + maxSks + ' SKS' + (over ? ' (Melebihi batas!)' : '');
        sksBox.classList.toggle('is-danger', over);
        btnSubmit.disabled = over;
    }

    if (selectMk) {
        selectMk.addEventListener('change', updateSksPreview);
        updateSksPreview();
    }
});
</script>
<?php endif; ?>
