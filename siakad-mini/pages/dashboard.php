<?php
// Ringkasan entitas
$totMhs = $pdo->query("SELECT COUNT(*) FROM mahasiswa")->fetchColumn();
$totDosen = $pdo->query("SELECT COUNT(*) FROM dosen")->fetchColumn();
$totMk = $pdo->query("SELECT COUNT(*) FROM matakuliah")->fetchColumn();
$totKrs = $pdo->query("SELECT COUNT(*) FROM krs WHERE tahun_ajaran = '2025/2026' AND semester = 'Ganjil'")->fetchColumn();

// Grafik jumlah mahasiswa per prodi
$stmtProdi = $pdo->query("
    SELECT p.kode_prodi, p.nama_prodi, COUNT(m.nim) AS jumlah_mahasiswa
    FROM prodi p
    LEFT JOIN mahasiswa m ON p.kode_prodi = m.kode_prodi
    GROUP BY p.kode_prodi, p.nama_prodi
    ORDER BY jumlah_mahasiswa DESC
");
$dataProdi = $stmtProdi->fetchAll();
?>

<div class="page-header">
    <h3 class="page-title">Dashboard Akademik</h3>
    <div class="quick-actions">
        <a href="?page=master" class="btn btn-primary btn-sm">+ Kelola Mahasiswa</a>
        <a href="?page=krs" class="btn btn-outline-secondary btn-sm">Input KRS &amp; Nilai</a>
        <a href="?page=statistik" class="btn btn-outline-secondary btn-sm">Statistik MK</a>
    </div>
</div>

<div class="grid grid-4 mb-4">
    <a href="?page=master" class="card card-interactive card-accent-primary">
        <div class="card-body">
            <div class="text-muted text-small">Total Mahasiswa</div>
            <div class="kpi-value text-primary" data-countup="<?= (int)$totMhs ?>"><?= $totMhs ?></div>
            <div class="kpi-hint">Kelola data mahasiswa &rarr;</div>
        </div>
    </a>
    <a href="?page=master" class="card card-interactive card-accent-success">
        <div class="card-body">
            <div class="text-muted text-small">Total Dosen</div>
            <div class="kpi-value text-success" data-countup="<?= (int)$totDosen ?>"><?= $totDosen ?></div>
            <div class="kpi-hint">Lihat beban mengajar &rarr;</div>
        </div>
    </a>
    <a href="?page=statistik" class="card card-interactive card-accent-warning">
        <div class="card-body">
            <div class="text-muted text-small">Mata Kuliah</div>
            <div class="kpi-value text-warning" data-countup="<?= (int)$totMk ?>"><?= $totMk ?></div>
            <div class="kpi-hint">Lihat statistik nilai &rarr;</div>
        </div>
    </a>
    <a href="?page=krs" class="card card-interactive card-accent-info">
        <div class="card-body">
            <div class="text-muted text-small">KRS 2025/2026 Ganjil</div>
            <div class="kpi-value text-info" data-countup="<?= (int)$totKrs ?>"><?= $totKrs ?></div>
            <div class="kpi-hint">Kelola KRS &amp; nilai &rarr;</div>
        </div>
    </a>
</div>

<div class="grid grid-split-7-5">
    <div class="card">
        <div class="card-header">
            <span>Jumlah Mahasiswa per Program Studi</span>
            <div class="segmented" id="prodiChartSwitch">
                <button type="button" class="seg-btn active" data-chart-mode="bar">Batang</button>
                <button type="button" class="seg-btn" data-chart-mode="donut">Donut</button>
            </div>
        </div>
        <div class="card-body">
            <div class="chart-wrap">
                <canvas id="chartProdi" class="chart-canvas"></canvas>
            </div>
            <div class="text-small text-muted" style="margin-top:8px;">Arahkan kursor ke grafik atau klik untuk membuka daftar mahasiswa prodi terkait.</div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <span>Rincian per Prodi</span>
        </div>
        <div class="card-body card-body-flush">
            <div class="table-responsive">
                <table class="table table-hover" id="tableProdi">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Program Studi</th>
                            <th class="text-end">Jumlah Mhs</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dataProdi as $idx => $row): ?>
                        <tr data-prodi-index="<?= $idx ?>" style="cursor: pointer;" onclick="window.location='?page=master&cari=<?= urlencode($row['nama_prodi']) ?>'">
                            <td><span class="copy-chip" data-copy="<?= htmlspecialchars($row['kode_prodi']) ?>" title="Klik untuk menyalin"><?= htmlspecialchars($row['kode_prodi']) ?></span></td>
                            <td><?= htmlspecialchars($row['nama_prodi']) ?></td>
                            <td class="text-end fw-bold"><?= $row['jumlah_mahasiswa'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var prodiRows = document.querySelectorAll('#tableProdi tbody tr');
    var chart = renderBarChart('chartProdi', {
        labels: <?= json_encode(array_column($dataProdi, 'nama_prodi')) ?>,
        values: <?= json_encode(array_column($dataProdi, 'jumlah_mahasiswa')) ?>,
        colors: ['#3b49df', '#10b981', '#f59e0b', '#0ea5e9'],
        unit: 'mahasiswa',
        height: 240,
        onHover: function (index) {
            prodiRows.forEach(function (tr, i) {
                tr.classList.toggle('row-highlight', i === index);
            });
        },
        onClick: function (index, label) {
            window.location = '?page=master&cari=' + encodeURIComponent(label);
        }
    });

    prodiRows.forEach(function (tr, idx) {
        tr.addEventListener('mouseenter', function () {
            if (chart) chart.highlight(idx);
        });
        tr.addEventListener('mouseleave', function () {
            if (chart) chart.highlight(-1);
        });
    });

    document.querySelectorAll('#prodiChartSwitch .seg-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#prodiChartSwitch .seg-btn').forEach(function (b) {
                b.classList.remove('active');
            });
            btn.classList.add('active');
            if (chart) {
                chart.setMode(btn.getAttribute('data-chart-mode') || 'bar');
            }
        });
    });
});
</script>
