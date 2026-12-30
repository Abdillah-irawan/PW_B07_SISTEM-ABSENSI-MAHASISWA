-- Fitur pengajuan izin/sakit. Jalankan SEKALI di phpMyAdmin (pilih databasenya, tab SQL, Go).

-- Pengajuan izin / sakit dengan bukti (berkas disimpan di folder storage/bukti, bukan di database).
CREATE TABLE IF NOT EXISTS pengajuan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sesi_id INT NOT NULL,
  mahasiswa_id INT NOT NULL,
  jenis ENUM('izin','sakit') NOT NULL,
  alasan VARCHAR(500) NOT NULL,
  berkas_nama VARCHAR(150) NULL,
  berkas_path VARCHAR(80) NULL,
  berkas_mime VARCHAR(100) NULL,
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  catatan_dosen VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  diputuskan_at DATETIME NULL,
  UNIQUE KEY uniq_pengajuan (sesi_id, mahasiswa_id),
  FOREIGN KEY (sesi_id) REFERENCES sesi(id) ON DELETE CASCADE,
  FOREIGN KEY (mahasiswa_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
