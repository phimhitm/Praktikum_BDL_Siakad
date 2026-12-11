<?php
$taStat = $_GET['ta'] ?? '2025/2026';
$semStat = $_GET['sem'] ?? 'Ganjil';
$batasLulus = (isset($_GET['batas']) && $_GET['batas'] !== '') ? (float)$_GET['batas'] : BATAS_LULUS;

// Ringkasan per MK pada semester terpilih (LEFT JOIN dengan syarat di ON agar MK tanpa peserta tetap muncul)
$stmtStatMk = $pdo->prepare("
    SELECT 
        mk.kode_mk,
        mk.nama_mk,
        COUNT(k.id_krs) AS jumlah_peserta,
        MAX(k.nilai_angka) AS nilai_tertinggi,
        MIN(k.nilai_angka) AS nilai_terendah,
        SUM(CASE WHEN k.nilai_angka IS NOT NULL AND k.nilai_angka < ? THEN 1 ELSE 0 END) AS tidak_lulus
    FROM matakuliah mk
    LEFT JOIN krs k 
        ON mk.kode_mk = k.kode_mk 
        AND k.tahun_ajaran = ? 
        AND k.semester = ?
    GROUP BY mk.kode_mk, mk.nama_mk
    ORDER BY mk.kode_mk ASC
");
$stmtStatMk->execute([$batasLulus, $taStat, $semStat]);
$ringkasanMk = $stmtStatMk->fetchAll();

// Rata-rata nilai per MK semua semester (2 desimal)
$rataAllSem = $pdo->query("
    SELECT mk.kode_mk, mk.nama_mk, ROUND(AVG(k.nilai_angka), 2) AS rata_nilai
    FROM matakuliah mk
    INNER JOIN krs k ON mk.kode_mk = k.kode_mk
    WHERE k.nilai_angka IS NOT NULL
    GROUP BY mk.kode_mk, mk.nama_mk
    ORDER BY rata_nilai DESC
")->fetchAll();

// Daftar peserta suatu MK dengan filter angkatan
$allMk = $pdo->query("SELECT kode_mk, nama_mk FROM matakuliah ORDER BY kode_mk")->fetchAll();
$mkFilter = $_GET['mk_filter'] ?? ($allMk[0]['kode_mk'] ?? '');
$angkatanFilter = $_GET['angkatan_filter'] ?? '';

if ($angkatanFilter !== '') {
    $stmtPeserta = $pdo->prepare("
        SELECT m.nim, m.nama, m.angkatan, k.nilai_angka
        FROM krs k
        INNER JOIN mahasiswa m ON k.nim = m.nim
        WHERE k.kode_mk = ? AND m.angkatan = ?
        ORDER BY m.nim ASC
    ");
    $stmtPeserta->execute([$mkFilter, $angkatanFilter]);
} else {
    $stmtPeserta = $pdo->prepare("
        SELECT m.nim, m.nama, m.angkatan, k.nilai_angka
        FROM krs k
        INNER JOIN mahasiswa m ON k.nim = m.nim
        WHERE k.kode_mk = ?
        ORDER BY m.nim ASC
    ");
    $stmtPeserta->execute([$mkFilter]);
}
$daftarPeserta = $stmtPeserta->fetchAll();
?>

<h3 class="page-title">Statistik Mata Kuliah</h3>

<!-- Filter Semester & Batas Lulus -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="filter-form">
            <input type="hidden" name="page" value="statistik">
            <input type="hidden" name="mk_filter" value="<?= htmlspecialchars($mkFilter) ?>">
            <input type="hidden" name="angkatan_filter" value="<?= htmlspecialchars($angkatanFilter) ?>">
            <div class="form-group grow-1">
                <label class="form-label">Tahun Ajaran</label>
                <select name="ta" class="form-select" onchange="this.form.submit()">
                    <option value="2025/2026" <?= $taStat === '2025/2026' ? 'selected' : '' ?>>2025/2026</option>
                    <option value="2024/2025" <?= $taStat === '2024/2025' ? 'selected' : '' ?>>2024/2025</option>
                </select>
            </div>
            <div class="form-group grow-1">
                <label class="form-label">Semester</label>
                <select name="sem" class="form-select" onchange="this.form.submit()">
                    <option value="Ganjil" <?= $semStat === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                    <option value="Genap" <?= $semStat === 'Genap' ? 'selected' : '' ?>>Genap</option>
                </select>
            </div>
            <div class="form-group grow-1">
                <label class="form-label">
                    <span>Batas Lulus</span>
                    <span class="text-small text-muted">Preset: 55 / 65 / 70</span>
                </label>
                <input type="number" name="batas" id="inputBatasLulus" value="<?= htmlspecialchars((string)$batasLulus) ?>" class="form-control">
            </div>
            <div class="form-group">
                <div class="pill-group">
                    <button type="button" class="filter-pill js-batas-preset <?= $batasLulus == 55 ? 'active' : '' ?>" data-batas="55">55</button>
                    <button type="button" class="filter-pill js-batas-preset <?= $batasLulus == 65 ? 'active' : '' ?>" data-batas="65">65</button>
                    <button type="button" class="filter-pill js-batas-preset <?= $batasLulus == 70 ? 'active' : '' ?>" data-batas="70">70</button>
                    <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="grid grid-split-7-5 mb-4">
    <!-- Ringkasan per MK -->
    <div class="card">
        <div class="card-header">
            <span>Ringkasan per Mata Kuliah</span>
        </div>
        <div class="card-body card-body-flush">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" data-sortable>
                    <thead>
                        <tr>
                            <th class="sortable">Mata Kuliah</th>
                            <th class="sortable text-center">Peserta</th>
                            <th class="sortable text-center">Tertinggi</th>
                            <th class="sortable text-center">Terendah</th>
                            <th class="sortable text-center">Tdk Lulus (&lt;<?= htmlspecialchars((string)$batasLulus) ?>)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ringkasanMk as $r): ?>
                            <?php if ($r['jumlah_peserta'] == 0): ?>
                                <tr class="row-empty">
                                    <td>
                                        <?php
                                        $peserta = (int)$r['jumlah_peserta'];
                                        $tdkLulus = (int)$r['tidak_lulus'];
                                        $lulusPct = $peserta > 0 ? round((($peserta - $tdkLulus) / $peserta) * 100) : 0;
                                        ?>
                                        <?= htmlspecialchars($r['nama_mk']) ?>
                                        <span class="mini-progress" title="Kelulusan <?= $lulusPct ?>%">
                                            <span class="progress-fill <?= $lulusPct < 60 ? 'is-danger' : 'is-success' ?>" style="display:block; width: <?= $lulusPct ?>%;"></span>
                                        </span>
                                    </td>
                                    <td colspan="4" class="text-center">tidak ada peserta</td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td>
                                        <?php
                                        $peserta = (int)$r['jumlah_peserta'];
                                        $tdkLulus = (int)$r['tidak_lulus'];
                                        $lulusPct = $peserta > 0 ? round((($peserta - $tdkLulus) / $peserta) * 100) : 0;
                                        ?>
                                        <?= htmlspecialchars($r['nama_mk']) ?>
                                        <span class="mini-progress" title="Kelulusan <?= $lulusPct ?>%">
                                            <span class="progress-fill <?= $lulusPct < 60 ? 'is-danger' : 'is-success' ?>" style="display:block; width: <?= $lulusPct ?>%;"></span>
                                        </span>
                                    </td>
                                    <td class="text-center"><?= $r['jumlah_peserta'] ?></td>
                                    <td class="text-center"><?= $r['nilai_tertinggi'] !== null ? number_format((float)$r['nilai_tertinggi'], 2) : '-' ?></td>
                                    <td class="text-center"><?= $r['nilai_terendah'] !== null ? number_format((float)$r['nilai_terendah'], 2) : '-' ?></td>
                                    <td class="text-center fw-bold <?= $r['tidak_lulus'] > 0 ? 'text-danger' : '' ?>">
                                        <?= $r['tidak_lulus'] ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Rata-rata Semua Semester -->
    <div class="card">
        <div class="card-header">
            <span>Rata-rata Nilai (Semua Semester)</span>
            <div class="segmented" id="rataChartSort">
                <button type="button" class="seg-btn active" data-sort-mode="desc">Tertinggi</button>
                <button type="button" class="seg-btn" data-sort-mode="asc">Terendah</button>
                <button type="button" class="seg-btn" data-sort-mode="kode">Kode</button>
            </div>
        </div>
        <div class="card-body">
            <div class="chart-wrap">
                <canvas id="chartRataMk" class="chart-canvas"></canvas>
            </div>
            <div class="text-small text-muted" style="margin-top:8px;">Klik salah satu batang grafik untuk memfilter daftar peserta MK di bawah.</div>
        </div>
    </div>
</div>

<!-- Daftar Peserta Mata Kuliah -->
<div class="card">
    <div class="card-header">
        <span>Daftar Peserta Mata Kuliah</span>
    </div>
    <div class="card-body">
        <form method="GET" class="filter-form mb-3" id="formFilterPeserta">
            <input type="hidden" name="page" value="statistik">
            <input type="hidden" name="ta" value="<?= htmlspecialchars($taStat) ?>">
            <input type="hidden" name="sem" value="<?= htmlspecialchars($semStat) ?>">
            <input type="hidden" name="batas" value="<?= htmlspecialchars((string)$batasLulus) ?>">
            <div class="form-group grow-2">
                <select name="mk_filter" id="selectMkFilter" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($allMk as $mk): ?>
                        <option value="<?= htmlspecialchars($mk['kode_mk']) ?>" <?= $mk['kode_mk'] === $mkFilter ? 'selected' : '' ?>>
                            <?= htmlspecialchars($mk['kode_mk']) ?> - <?= htmlspecialchars($mk['nama_mk']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group grow-1">
                <select name="angkatan_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Angkatan</option>
                    <option value="2023" <?= $angkatanFilter === '2023' ? 'selected' : '' ?>>Angkatan 2023</option>
                    <option value="2024" <?= $angkatanFilter === '2024' ? 'selected' : '' ?>>Angkatan 2024</option>
                    <option value="2025" <?= $angkatanFilter === '2025' ? 'selected' : '' ?>>Angkatan 2025</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-sm">Filter Peserta</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover" data-sortable>
                <thead>
                    <tr>
                        <th class="sortable">NIM</th>
                        <th class="sortable">Nama Mahasiswa</th>
                        <th class="sortable">Angkatan</th>
                        <th class="sortable">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarPeserta)): ?>
                        <tr data-empty-row><td colspan="4" class="text-center text-muted">Tidak ada peserta ditemukan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($daftarPeserta as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['nim']) ?></td>
                            <td><?= htmlspecialchars($p['nama']) ?></td>
                            <td><?= htmlspecialchars($p['angkatan']) ?></td>
                            <td class="<?= ($p['nilai_angka'] !== null && $p['nilai_angka'] < $batasLulus) ? 'text-danger fw-bold' : '' ?>">
                                <?= $p['nilai_angka'] !== null ? number_format((float)$p['nilai_angka'], 2) : '-' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var rawRata = <?= json_encode($rataAllSem) ?>;
    var rataChart = renderBarChart('chartRataMk', {
        labels: rawRata.map(function (r) { return r.kode_mk; }),
        values: rawRata.map(function (r) { return r.rata_nilai; }),
        colors: ['#6366f1', '#3b49df', '#10b981', '#0ea5e9'],
        horizontal: true,
        unit: 'nilai',
        max: 100,
        height: 220,
        onClick: function (index, kodeMk) {
            var select = document.getElementById('selectMkFilter');
            var form = document.getElementById('formFilterPeserta');
            if (select && form) {
                select.value = kodeMk;
                form.submit();
            }
        }
    });

    document.querySelectorAll('#rataChartSort .seg-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#rataChartSort .seg-btn').forEach(function (b) {
                b.classList.remove('active');
            });
            btn.classList.add('active');
            var mode = btn.getAttribute('data-sort-mode');
            var sorted = rawRata.slice().sort(function (a, b) {
                if (mode === 'asc') return Number(a.rata_nilai) - Number(b.rata_nilai);
                if (mode === 'kode') return String(a.kode_mk).localeCompare(String(b.kode_mk));
                return Number(b.rata_nilai) - Number(a.rata_nilai);
            });
            if (rataChart) {
                rataChart.updateData(
                    sorted.map(function (r) { return r.kode_mk; }),
                    sorted.map(function (r) { return r.rata_nilai; })
                );
            }
        });
    });

    var batasInput = document.getElementById('inputBatasLulus');
    document.querySelectorAll('.js-batas-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!batasInput || !batasInput.form) return;
            batasInput.value = btn.getAttribute('data-batas');
            batasInput.form.submit();
        });
    });
});
</script>
