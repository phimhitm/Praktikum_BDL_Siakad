<?php
// Proses Tambah / Hapus Data Master
$cekKolomMk = $pdo->prepare("
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'matakuliah'
      AND COLUMN_NAME = 'nidn_pengampu'
");
$cekKolomMk->execute();
if ((int) $cekKolomMk->fetchColumn() === 0) {
    $pdo->exec("
        ALTER TABLE matakuliah
        ADD COLUMN nidn_pengampu CHAR(10) NULL AFTER kode_prodi,
        ADD CONSTRAINT fk_mk_dosen_pengampu
            FOREIGN KEY (nidn_pengampu) REFERENCES dosen (nidn)
    ");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'tambah_mhs') {
            $stmt = $pdo->prepare("INSERT INTO mahasiswa (nim, nama, jenis_kelamin, angkatan, kode_prodi, dosen_wali) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                trim($_POST['nim'] ?? ''),
                trim($_POST['nama'] ?? ''),
                $_POST['jenis_kelamin'] ?? 'L',
                $_POST['angkatan'] ?? date('Y'),
                $_POST['kode_prodi'] ?? '',
                !empty($_POST['dosen_wali']) ? $_POST['dosen_wali'] : null
            ]);
            setFlash('success', 'Mahasiswa berhasil ditambahkan.');
        } elseif ($aksi === 'hapus_mhs') {
            $stmt = $pdo->prepare("DELETE FROM mahasiswa WHERE nim = ?");
            $stmt->execute([$_POST['nim'] ?? '']);
            setFlash('success', 'Data mahasiswa berhasil dihapus.');
        } elseif ($aksi === 'tambah_dosen') {
            $stmt = $pdo->prepare("INSERT INTO dosen (nidn, nama_dosen, email, kode_prodi) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                trim($_POST['nidn'] ?? ''),
                trim($_POST['nama_dosen'] ?? ''),
                trim($_POST['email'] ?? '') ?: null,
                $_POST['kode_prodi'] ?? ''
            ]);
            setFlash('success', 'Dosen berhasil ditambahkan.');
        } elseif ($aksi === 'hapus_dosen') {
            $nidnHapus = $_POST['nidn'] ?? '';
            $cekKrs = $pdo->prepare("SELECT COUNT(*) FROM krs WHERE nidn = ?");
            $cekKrs->execute([$nidnHapus]);
            $cekWali = $pdo->prepare("SELECT COUNT(*) FROM mahasiswa WHERE dosen_wali = ?");
            $cekWali->execute([$nidnHapus]);

            if ($cekKrs->fetchColumn() > 0 || $cekWali->fetchColumn() > 0) {
                setFlash('danger', 'Aksi ditolak: Dosen masih mengampu mata kuliah atau menjadi dosen wali mahasiswa.');
            } else {
                $stmt = $pdo->prepare("DELETE FROM dosen WHERE nidn = ?");
                $stmt->execute([$nidnHapus]);
                setFlash('success', 'Data dosen berhasil dihapus.');
            }
        } elseif ($aksi === 'tambah_mk') {
            $kodeMk = strtoupper(trim($_POST['kode_mk'] ?? ''));
            $namaMk = trim($_POST['nama_mk'] ?? '');
            $sks = filter_var($_POST['sks'] ?? null, FILTER_VALIDATE_INT);
            $semester = filter_var($_POST['semester'] ?? null, FILTER_VALIDATE_INT);
            $kodeProdi = $_POST['kode_prodi'] ?? '';
            $nidnPengampu = $_POST['nidn_pengampu'] ?? '';

            if ($kodeMk === '' || strlen($kodeMk) !== 7) {
                setFlash('danger', 'Kode mata kuliah harus terdiri dari 7 karakter.');
            } elseif ($namaMk === '') {
                setFlash('danger', 'Nama mata kuliah wajib diisi.');
            } elseif ($sks === false || $sks < 1 || $sks > 6) {
                setFlash('danger', 'SKS harus berupa angka antara 1 sampai 6.');
            } elseif ($semester === false || $semester < 1 || $semester > 8) {
                setFlash('danger', 'Semester harus berupa angka antara 1 sampai 8.');
            } elseif ($kodeProdi === '') {
                setFlash('danger', 'Program studi wajib dipilih.');
            } elseif ($nidnPengampu === '') {
                setFlash('danger', 'Dosen pengampu wajib dipilih.');
            } else {
                $cekDosen = $pdo->prepare("SELECT COUNT(*) FROM dosen WHERE nidn = ? AND kode_prodi = ?");
                $cekDosen->execute([$nidnPengampu, $kodeProdi]);
                if ((int) $cekDosen->fetchColumn() === 0) {
                    setFlash('danger', 'Dosen pengampu harus berasal dari program studi mata kuliah.');
                    header("Location: index.php?page=master");
                    exit;
                }

                $stmt = $pdo->prepare("
                    INSERT INTO matakuliah (kode_mk, nama_mk, sks, semester, kode_prodi, nidn_pengampu)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$kodeMk, $namaMk, $sks, $semester, $kodeProdi, $nidnPengampu]);
                setFlash('success', 'Mata kuliah berhasil ditambahkan.');
            }
        }
    } catch (PDOException $e) {
        if ($e->getCode() == '23000') {
            setFlash('danger', 'Aksi ditolak: Data masih memiliki keterkaitan (Foreign Key) atau duplikat kunci utama.');
        } else {
            setFlash('danger', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }
    header("Location: index.php?page=master");
    exit;
}

$cari = trim($_GET['cari'] ?? '');

// Ambil daftar mahasiswa via view publik + pencarian (mendukung NIM, nama, maupun nama prodi)
$sqlMhs = "SELECT * FROM v_mahasiswa_publik WHERE nama LIKE ? OR nim LIKE ? OR nama_prodi LIKE ? ORDER BY nim ASC";
$stmtMhs = $pdo->prepare($sqlMhs);
$stmtMhs->execute(["%$cari%", "%$cari%", "%$cari%"]);
$listMhs = $stmtMhs->fetchAll();

// Daftar mata kuliah beserta dosen pengampu
$listMk = $pdo->query("
    SELECT mk.kode_mk, mk.nama_mk, mk.sks, mk.semester, p.nama_prodi,
           COALESCE(dp.nama_dosen, dl.nama_dosen) AS nama_dosen
    FROM matakuliah mk
    INNER JOIN prodi p ON mk.kode_prodi = p.kode_prodi
    LEFT JOIN dosen dp ON mk.nidn_pengampu = dp.nidn
    LEFT JOIN krs k ON k.id_krs = (
        SELECT MIN(k2.id_krs) FROM krs k2 WHERE k2.kode_mk = mk.kode_mk
    )
    LEFT JOIN dosen dl ON k.nidn = dl.nidn
    ORDER BY mk.kode_mk
")->fetchAll();

// Beban mengajar dosen (minimal 2 MK berbeda, HAVING)
$listBebanDosen = $pdo->query("
    SELECT d.nidn, d.nama_dosen, p.nama_prodi, COUNT(DISTINCT k.kode_mk) AS jumlah_mk, COUNT(k.id_krs) AS jumlah_kelas, SUM(mk.sks) AS total_sks
    FROM dosen d
    INNER JOIN prodi p ON d.kode_prodi = p.kode_prodi
    INNER JOIN krs k ON d.nidn = k.nidn
    INNER JOIN matakuliah mk ON k.kode_mk = mk.kode_mk
    GROUP BY d.nidn, d.nama_dosen, p.nama_prodi
    HAVING COUNT(DISTINCT k.kode_mk) >= 2
    ORDER BY jumlah_mk DESC, total_sks DESC
")->fetchAll();

$allDosen = $pdo->query("
    SELECT d.*, p.nama_prodi, COUNT(DISTINCT k.kode_mk) AS jumlah_mk
    FROM dosen d
    INNER JOIN prodi p ON d.kode_prodi = p.kode_prodi
    LEFT JOIN krs k ON d.nidn = k.nidn
    GROUP BY d.nidn, d.nama_dosen, d.email, d.gaji, d.kode_prodi, p.nama_prodi
    ORDER BY d.nidn ASC
")->fetchAll();
$allProdi = $pdo->query("SELECT * FROM prodi")->fetchAll();
?>

<div class="page-header">
    <h3 class="page-title">Master Data Akademik</h3>
    <div class="quick-actions">
        <button type="button" class="btn btn-primary btn-sm" data-modal-target="modalTambahMhs">+ Tambah Mahasiswa</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-modal-target="modalTambahDosen">+ Tambah Dosen</button>
        <button type="button" class="btn btn-outline-primary btn-sm" data-modal-target="modalTambahMk">+ Tambah Mata Kuliah</button>
    </div>
</div>

<div class="tabs-bar" data-tab-group="master">
    <button type="button" class="tab-btn active" data-tab-target="all">Semua Bagian</button>
    <button type="button" class="tab-btn" data-tab-target="mahasiswa">Data Mahasiswa (<?= count($listMhs) ?>)</button>
    <button type="button" class="tab-btn" data-tab-target="dosen_master">Data Dosen (<?= count($allDosen) ?>)</button>
    <button type="button" class="tab-btn" data-tab-target="matakuliah">Mata Kuliah (<?= count($listMk) ?>)</button>
    <button type="button" class="tab-btn" data-tab-target="dosen">Beban Dosen (<?= count($listBebanDosen) ?>)</button>
</div>

<!-- Bagian 1: Mahasiswa -->
<div class="card mb-4 tab-panel" data-tab-panel="mahasiswa">
    <div class="card-header">
        <span>Data Mahasiswa</span>
    </div>
    <div class="card-body">
        <form method="GET" class="filter-form mb-3">
            <input type="hidden" name="page" value="master">
            <div class="form-group grow-1">
                <input type="text" id="searchMhsInput" name="cari" class="form-control form-control-sm" placeholder="Ketik untuk mencari NIM, Nama, atau Prodi secara langsung..." value="<?= htmlspecialchars($cari) ?>">
            </div>
            <div class="action-group">
                <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
                <a href="index.php?page=master" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>

        <div class="pill-bar">
            <div class="pill-group" id="statusFilterPills">
                <button type="button" class="filter-pill active" data-status-filter="">Semua Status</button>
                <button type="button" class="filter-pill" data-status-filter="Aktif">Aktif</button>
                <button type="button" class="filter-pill" data-status-filter="Cuti">Cuti</button>
                <button type="button" class="filter-pill" data-status-filter="Lulus">Lulus</button>
                <button type="button" class="filter-pill" data-status-filter="DO">DO</button>
            </div>
            <div class="pill-group" id="prodiFilterPills">
                <button type="button" class="filter-pill active" data-prodi-filter="">Semua Prodi</button>
                <?php foreach ($allProdi as $p): ?>
                    <button type="button" class="filter-pill" data-prodi-filter="<?= htmlspecialchars($p['nama_prodi']) ?>"><?= htmlspecialchars($p['kode_prodi']) ?></button>
                <?php endforeach; ?>
            </div>
            <span class="text-small text-muted" id="mhsCountLabel">Menampilkan <?= count($listMhs) ?> mahasiswa</span>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="tableMahasiswa" data-sortable>
                <thead>
                    <tr>
                        <th class="sortable">NIM</th>
                        <th class="sortable">Nama</th>
                        <th class="sortable">L/P</th>
                        <th class="sortable">Prodi</th>
                        <th class="sortable">Angkatan</th>
                        <th class="sortable">Dosen Wali</th>
                        <th class="sortable">Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listMhs as $m): ?>
                    <tr data-status="<?= htmlspecialchars($m['status']) ?>" data-prodi="<?= htmlspecialchars($m['nama_prodi']) ?>">
                        <td><span class="copy-chip" data-copy="<?= htmlspecialchars($m['nim']) ?>" title="Klik untuk menyalin NIM"><?= htmlspecialchars($m['nim']) ?></span></td>
                        <td class="fw-bold"><?= htmlspecialchars($m['nama']) ?></td>
                        <td><?= htmlspecialchars($m['jenis_kelamin']) ?></td>
                        <td><?= htmlspecialchars($m['nama_prodi']) ?></td>
                        <td><?= htmlspecialchars($m['angkatan']) ?></td>
                        <td><?= htmlspecialchars($m['dosen_wali'] ?? '-') ?></td>
                        <td><span class="badge <?= $m['status'] === 'Aktif' ? 'badge-success' : 'badge-secondary' ?>"><?= htmlspecialchars($m['status']) ?></span></td>
                        <td>
                            <div class="action-group">
                                <button type="button"
                                    class="btn btn-outline-secondary btn-sm js-detail-mhs"
                                    data-nim="<?= htmlspecialchars($m['nim']) ?>"
                                    data-nama="<?= htmlspecialchars($m['nama']) ?>"
                                    data-jk="<?= htmlspecialchars($m['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan') ?>"
                                    data-prodi="<?= htmlspecialchars($m['nama_prodi']) ?>"
                                    data-angkatan="<?= htmlspecialchars($m['angkatan']) ?>"
                                    data-wali="<?= htmlspecialchars($m['dosen_wali'] ?? '-') ?>"
                                    data-status="<?= htmlspecialchars($m['status']) ?>">Detail</button>
                                <a href="index.php?page=krs&nim=<?= urlencode($m['nim']) ?>" class="btn btn-info btn-sm">KRS</a>
                                <form method="POST" class="inline-form" data-confirm="Hapus mahasiswa <?= htmlspecialchars($m['nama']) ?> (<?= htmlspecialchars($m['nim']) ?>)?">
                                    <input type="hidden" name="aksi" value="hapus_mhs">
                                    <input type="hidden" name="nim" value="<?= htmlspecialchars($m['nim']) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr id="mhsEmptyFilterRow" data-empty-row style="display: none;">
                        <td colspan="8" class="text-center text-muted">Tidak ada mahasiswa yang cocok dengan filter.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <!-- Bagian 2: Mata Kuliah & Pengampu -->
    <div class="card tab-panel" data-tab-panel="matakuliah">
        <div class="card-header">
            <span>Mata Kuliah &amp; Pengampu</span>
            <button type="button" class="btn btn-primary btn-sm" data-modal-target="modalTambahMk">+ Tambah Mata Kuliah</button>
        </div>
        <div class="card-body card-body-flush">
            <div class="table-responsive">
                <table class="table table-hover" data-sortable>
                    <thead>
                        <tr>
                            <th class="sortable">Kode</th>
                            <th class="sortable">Mata Kuliah</th>
                            <th class="sortable">SKS</th>
                            <th class="sortable">Semester</th>
                            <th class="sortable">Prodi</th>
                            <th class="sortable">Dosen Pengampu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listMk)): ?>
                            <tr data-empty-row><td colspan="6" class="text-center text-muted">Belum ada mata kuliah.</td></tr>
                        <?php else: ?>
                            <?php foreach ($listMk as $mk): ?>
                            <tr>
                                <td><?= htmlspecialchars($mk['kode_mk']) ?></td>
                                <td><?= htmlspecialchars($mk['nama_mk']) ?></td>
                                <td><?= $mk['sks'] ?></td>
                                <td><?= $mk['semester'] ?></td>
                                <td><?= htmlspecialchars($mk['nama_prodi']) ?></td>
                                <td><?= htmlspecialchars($mk['nama_dosen'] ?? 'Belum ada') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Bagian 3: Beban Mengajar Dosen -->
    <div class="card tab-panel" data-tab-panel="dosen">
        <div class="card-header">
            <span>Beban Mengajar Dosen</span>
        </div>
        <div class="card-body card-body-flush">
            <div class="table-responsive">
                <table class="table table-hover" data-sortable>
                    <thead>
                        <tr>
                            <th class="sortable">NIDN</th>
                            <th class="sortable">Nama Dosen</th>
                            <th class="sortable">Jml MK</th>
                            <th class="sortable">Jml Kelas</th>
                            <th class="sortable">Total SKS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listBebanDosen)): ?>
                            <tr data-empty-row><td colspan="5" class="text-center text-muted">Belum ada dosen yang mengampu minimal 2 MK.</td></tr>
                        <?php else: ?>
                            <?php foreach ($listBebanDosen as $bd): ?>
                            <tr>
                                <td><span class="copy-chip" data-copy="<?= htmlspecialchars($bd['nidn']) ?>"><?= htmlspecialchars($bd['nidn']) ?></span></td>
                                <td><?= htmlspecialchars($bd['nama_dosen']) ?></td>
                                <td><span class="badge badge-primary"><?= $bd['jumlah_mk'] ?> MK</span></td>
                                <td><?= $bd['jumlah_kelas'] ?></td>
                                <td><?= $bd['total_sks'] ?> SKS</td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Bagian 4: Data Dosen (CRUD Dosen) -->
<div class="card mt-3 tab-panel" data-tab-panel="dosen_master">
    <div class="card-header">
        <span>Data Dosen</span>
        <button type="button" class="btn btn-primary btn-sm" data-modal-target="modalTambahDosen">+ Tambah Dosen</button>
    </div>
    <div class="card-body card-body-flush">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" data-sortable>
                <thead>
                    <tr>
                        <th class="sortable">NIDN</th>
                        <th class="sortable">Nama Dosen</th>
                        <th class="sortable">Email</th>
                        <th class="sortable">Prodi</th>
                        <th class="sortable text-center">MK Diampu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allDosen as $d): ?>
                    <tr>
                        <td><span class="copy-chip" data-copy="<?= htmlspecialchars($d['nidn']) ?>"><?= htmlspecialchars($d['nidn']) ?></span></td>
                        <td class="fw-bold"><?= htmlspecialchars($d['nama_dosen']) ?></td>
                        <td><?= htmlspecialchars($d['email'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($d['nama_prodi']) ?></td>
                        <td class="text-center"><span class="badge <?= $d['jumlah_mk'] > 0 ? 'badge-info' : 'badge-secondary' ?>"><?= $d['jumlah_mk'] ?> MK</span></td>
                        <td>
                            <form method="POST" class="inline-form" data-confirm="Hapus dosen <?= htmlspecialchars($d['nama_dosen']) ?> (<?= htmlspecialchars($d['nidn']) ?>)?">
                                <input type="hidden" name="aksi" value="hapus_dosen">
                                <input type="hidden" name="nidn" value="<?= htmlspecialchars($d['nidn']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Mata Kuliah -->
<div class="modal" id="modalTambahMk" role="dialog" aria-modal="true">
    <div class="modal-dialog">
        <form method="POST">
            <input type="hidden" name="aksi" value="tambah_mk">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Mata Kuliah Baru</h5>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">
                        <span>Kode Mata Kuliah (7 Karakter)</span>
                        <span class="text-small text-muted" id="kodeMkCharCounter">0 / 7</span>
                    </label>
                    <input type="text" name="kode_mk" id="inputKodeMk" maxlength="7" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Mata Kuliah</label>
                    <input type="text" name="nama_mk" maxlength="60" class="form-control" required>
                </div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label">SKS</label>
                        <input type="number" name="sks" min="1" max="6" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Semester</label>
                        <input type="number" name="semester" min="1" max="8" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Program Studi</label>
                    <select name="kode_prodi" id="prodiTambahMk" class="form-select" required>
                        <?php foreach ($allProdi as $p): ?>
                            <option value="<?= htmlspecialchars($p['kode_prodi']) ?>"><?= htmlspecialchars($p['nama_prodi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Dosen Pengampu</label>
                    <select name="nidn_pengampu" id="dosenTambahMk" class="form-select" required>
                        <?php foreach ($allDosen as $d): ?>
                            <option value="<?= htmlspecialchars($d['nidn']) ?>" data-kode-prodi="<?= htmlspecialchars($d['kode_prodi']) ?>">
                                <?= htmlspecialchars($d['nama_dosen']) ?> (<?= htmlspecialchars($d['kode_prodi']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="text-small text-muted" id="dosenTambahMkHint"></span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Dosen -->
<div class="modal" id="modalTambahDosen" role="dialog" aria-modal="true">
    <div class="modal-dialog">
        <form method="POST">
            <input type="hidden" name="aksi" value="tambah_dosen">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Dosen Baru</h5>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">NIDN (10 Karakter)</label>
                    <input type="text" name="nidn" maxlength="10" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Dosen</label>
                    <input type="text" name="nama_dosen" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="nama@kampus.ac.id">
                </div>
                <div class="form-group">
                    <label class="form-label">Program Studi</label>
                    <select name="kode_prodi" class="form-select" required>
                        <?php foreach ($allProdi as $p): ?>
                            <option value="<?= htmlspecialchars($p['kode_prodi']) ?>"><?= htmlspecialchars($p['nama_prodi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Mahasiswa -->
<div class="modal" id="modalTambahMhs" role="dialog" aria-modal="true">
    <div class="modal-dialog">
        <form method="POST">
            <input type="hidden" name="aksi" value="tambah_mhs">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Mahasiswa Baru</h5>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">
                        <span>NIM (9 Karakter)</span>
                        <span class="text-small text-muted" id="nimCharCounter">0 / 9</span>
                    </label>
                    <input type="text" name="nim" id="inputNimBaru" maxlength="9" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label">Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="form-select">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Angkatan</label>
                        <input type="number" name="angkatan" value="2025" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Program Studi</label>
                    <select name="kode_prodi" class="form-select" required>
                        <?php foreach ($allProdi as $p): ?>
                            <option value="<?= htmlspecialchars($p['kode_prodi']) ?>"><?= htmlspecialchars($p['nama_prodi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Dosen Wali</label>
                    <select name="dosen_wali" class="form-select">
                        <option value="">-- Pilih Dosen Wali --</option>
                        <?php foreach ($allDosen as $d): ?>
                            <option value="<?= htmlspecialchars($d['nidn']) ?>"><?= htmlspecialchars($d['nama_dosen']) ?> (<?= htmlspecialchars($d['kode_prodi']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Quick-View Detail Mahasiswa -->
<div class="modal" id="modalDetailMhs" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-header">
            <h5 class="modal-title" id="detailMhsTitle">Detail Mahasiswa</h5>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <div class="detail-list">
                <div class="detail-label">NIM</div><div id="detailNim">-</div>
                <div class="detail-label">Nama</div><div id="detailNama">-</div>
                <div class="detail-label">Jenis Kelamin</div><div id="detailJk">-</div>
                <div class="detail-label">Prodi</div><div id="detailProdi">-</div>
                <div class="detail-label">Angkatan</div><div id="detailAngkatan">-</div>
                <div class="detail-label">Dosen Wali</div><div id="detailWali">-</div>
                <div class="detail-label">Status</div><div id="detailStatus">-</div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-modal-close>Tutup</button>
            <a href="#" class="btn btn-primary btn-sm" id="detailKrsLink">Buka KRS &rarr;</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('searchMhsInput');
    var table = document.getElementById('tableMahasiswa');
    var countLabel = document.getElementById('mhsCountLabel');
    var emptyRow = document.getElementById('mhsEmptyFilterRow');
    var statusPills = document.querySelectorAll('#statusFilterPills .filter-pill');
    var prodiPills = document.querySelectorAll('#prodiFilterPills .filter-pill');
    var activeStatus = '';
    var activeProdi = '';

    function applyFilter() {
        if (!table) return;
        var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var rows = table.querySelectorAll('tbody tr:not([data-empty-row])');
        var visible = 0;

        rows.forEach(function (row) {
            var rowStatus = row.getAttribute('data-status') || '';
            var rowProdi = row.getAttribute('data-prodi') || '';
            var text = row.textContent.toLowerCase();
            var matchStatus = activeStatus === '' || rowStatus === activeStatus;
            var matchProdi = activeProdi === '' || rowProdi === activeProdi;
            var matchText = query === '' || text.indexOf(query) !== -1;
            var show = matchStatus && matchProdi && matchText;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (countLabel) {
            countLabel.textContent = 'Menampilkan ' + visible + ' dari ' + rows.length + ' mahasiswa';
        }
        if (emptyRow) {
            emptyRow.style.display = visible === 0 ? '' : 'none';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
    }

    statusPills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            statusPills.forEach(function (p) { p.classList.remove('active'); });
            pill.classList.add('active');
            activeStatus = pill.getAttribute('data-status-filter') || '';
            applyFilter();
        });
    });

    prodiPills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            prodiPills.forEach(function (p) { p.classList.remove('active'); });
            pill.classList.add('active');
            activeProdi = pill.getAttribute('data-prodi-filter') || '';
            applyFilter();
        });
    });

    // Hitung karakter NIM
    var nimInput = document.getElementById('inputNimBaru');
    var nimCounter = document.getElementById('nimCharCounter');
    if (nimInput && nimCounter) {
        nimInput.addEventListener('input', function () {
            nimCounter.textContent = nimInput.value.length + ' / 9';
        });
    }

    // Hitung karakter kode mata kuliah
    var kodeMkInput = document.getElementById('inputKodeMk');
    var kodeMkCounter = document.getElementById('kodeMkCharCounter');
    if (kodeMkInput && kodeMkCounter) {
        kodeMkInput.addEventListener('input', function () {
            kodeMkCounter.textContent = kodeMkInput.value.length + ' / 7';
        });
    }

    // Filter dosen pengampu berdasarkan program studi mata kuliah
    var prodiMkInput = document.getElementById('prodiTambahMk');
    var dosenMkInput = document.getElementById('dosenTambahMk');
    var dosenMkHint = document.getElementById('dosenTambahMkHint');
    if (prodiMkInput && dosenMkInput) {
        function filterDosenMk() {
            var kodeProdi = prodiMkInput.value;
            var firstVisible = null;
            var visibleCount = 0;
            dosenMkInput.querySelectorAll('option').forEach(function (option) {
                var cocok = option.getAttribute('data-kode-prodi') === kodeProdi;
                option.hidden = !cocok;
                option.disabled = !cocok;
                if (cocok) {
                    visibleCount++;
                    if (!firstVisible) firstVisible = option;
                }
            });
            if (firstVisible) {
                dosenMkInput.value = firstVisible.value;
            }
            if (dosenMkHint) {
                dosenMkHint.textContent = visibleCount > 0
                    ? visibleCount + ' dosen tersedia untuk prodi ini.'
                    : 'Tidak ada dosen pada prodi ini.';
            }
        }
        prodiMkInput.addEventListener('change', filterDosenMk);
        filterDosenMk();
    }

    // Modal detail mahasiswa
    var detailModal = document.getElementById('modalDetailMhs');
    document.querySelectorAll('.js-detail-mhs').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!detailModal) return;
            document.getElementById('detailNim').textContent = btn.getAttribute('data-nim');
            document.getElementById('detailNama').textContent = btn.getAttribute('data-nama');
            document.getElementById('detailJk').textContent = btn.getAttribute('data-jk');
            document.getElementById('detailProdi').textContent = btn.getAttribute('data-prodi');
            document.getElementById('detailAngkatan').textContent = btn.getAttribute('data-angkatan');
            document.getElementById('detailWali').textContent = btn.getAttribute('data-wali');
            document.getElementById('detailStatus').textContent = btn.getAttribute('data-status');
            document.getElementById('detailKrsLink').href = 'index.php?page=krs&nim=' + encodeURIComponent(btn.getAttribute('data-nim'));
            detailModal.classList.add('open');
        });
    });
});
</script>
