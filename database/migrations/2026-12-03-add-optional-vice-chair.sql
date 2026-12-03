-- Run once to add optional vice-chair details to candidate tickets.
ALTER TABLE candidates
    ADD COLUMN nama_wakil_ketua VARCHAR(100) NULL DEFAULT NULL AFTER nama,
    ADD COLUMN kelas_wakil_ketua VARCHAR(30) NULL DEFAULT NULL AFTER kelas;
