<?php
// app/views/pemesanan/slides/slide_1_member.php
?>

<div class="card wizard-card slide-panel" data-slide="1">

    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">

        <span class="fw-bold text-dark">Slide 1 — Data Member</span>

        <div class="btn-group btn-group-sm">

            <button type="button" class="btn btn-custom active" id="btnModeMemberAda">
                Pilih Member
            </button>

            <button type="button" class="btn btn-outline-secondary" id="btnModeMemberBaru">
                <i class="fa-solid fa-user-plus me-1"></i>
                Member Baru
            </button>

        </div>

    </div>

    <div class="card-body p-4 p-md-5">

        <input type="hidden" name="member_mode" id="memberMode" value="existing">

        <input type="hidden" name="new_member_id" id="newMemberId" value="">

        <!-- MODE MEMBER LAMA -->
        <div id="panelMemberAda">

            <div class="row g-3">

                <div class="col-md-6 position-relative">

                    <label class="form-label fw-semibold">
                        Cari Member (Nama / PIC / No. Telepon)
                    </label>

                    <input type="text" id="cariMember" class="form-control" autocomplete="off"
                        placeholder="Ketik nama member, PIC, atau no. HP...">

                    <div id="hasilCariMember" class="member-search-results d-none"></div>

                </div>

                <div class="col-md-6">

                    <label class="form-label fw-semibold">
                        Pilih Member <span class="text-danger">*</span>
                    </label>

                    <select name="id_member" id="selectMember" class="form-select">

                        <option value="">-- Pilih Member --</option>

                        <?php foreach ($members as $m): ?>

                        <?php
                            $namaLengkap = (string) ($m['nama_lengkap'] ?? '');
                            $namaPic = (string) ($m['nama_pic'] ?? '');
                            $noTelepon = (string) ($m['no_telepon'] ?? '');

                            $labelTampil = $namaLengkap
                                . ($namaPic !== '' ? ' (PIC: ' . $namaPic . ')' : '')
                                . ($noTelepon !== '' ? ' - ' . $noTelepon : '');

                            $searchText = strtolower(
                                $namaLengkap . ' ' . $namaPic . ' ' . $noTelepon
                            );
                            ?>

                        <option value="<?= (int) $m['id']; ?>"
                            data-search="<?= htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8'); ?>">

                            <?= htmlspecialchars($labelTampil, ENT_QUOTES, 'UTF-8'); ?>

                        </option>

                        <?php endforeach; ?>

                    </select>

                    <div id="memberKosongAlert" class="form-text text-danger d-none mt-1">
                        Member tidak ditemukan. Silakan gunakan mode Member Baru.
                    </div>

                </div>

            </div>

        </div>


        <!-- MODE MEMBER BARU -->
        <div id="panelMemberBaru" class="d-none">
            <div class="alert alert-info py-2">
                <i class="fa-solid fa-circle-info me-1"></i>
                Lengkapi data berikut. Member akan disimpan ketika tombol Lanjut diklik.
            </div>
            <div class="row g-3">
                <!-- KOLOM KIRI -->
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" id="newMemberNama" name="new_member[nama_lengkap]" class="form-control"
                            maxlength="100" placeholder="Nama lengkap / instansi">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama PIC <span class="text-danger">*</span></label>
                        <input type="text" id="newMemberPic" name="new_member[nama_pic]" class="form-control"
                            maxlength="100" placeholder="Nama penanggung jawab">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">No. Telepon <span class="text-danger">*</span></label>
                        <input type="text" id="newMemberTelp" name="new_member[no_telepon]" class="form-control"
                            maxlength="20" inputmode="numeric" pattern="[0-9]*"
                            oninput="this.value = this.value.replace(/[^0-9]/g, '')" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat <span class="text-danger">*</span></label>
                        <textarea id="newMemberAlamat" name="new_member[alamat]" class="form-control" rows="2"
                            placeholder="Alamat pengiriman / instansi"></textarea>
                    </div>
                </div>
                <!-- KOLOM KANAN -->
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" id="newMemberEmail" name="new_member[email]" class="form-control"
                            maxlength="100" placeholder="email@contoh.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keterangan</label>
                        <textarea id="newMemberKeterangan" name="new_member[keterangan]" class="form-control" rows="2"
                            placeholder="Keterangan tambahan"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status</label>
                        <select id="newMemberStatus" name="new_member[status]" class="form-select">
                            <option value="Aktif" selected>Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>
            <div id="infoMemberBaru" class="alert alert-success mt-3 mb-0 d-none">
                <i class="fa-solid fa-circle-check me-1"></i>
                Member berhasil disimpan:
                <strong id="namaMemberBaruTersimpan"></strong>
            </div>
            <div id="pesanMemberBaru" class="alert d-none mt-3 mb-0"></div>
        </div>

    </div>


    <!-- FOOTER -->
    <div class="card-footer bg-light px-4 py-3 d-flex justify-content-end">

        <button type="button" class="btn btn-custom px-4 btn-next-slide" id="btnLanjutMember" data-next="2">
            Lanjut ke Model Pakaian
            <i class="fa-solid fa-arrow-right ms-1"></i>
        </button>

    </div>

</div>


<script>
document.addEventListener('DOMContentLoaded', function() {

    // ==========================================
    // ELEMENT
    // ==========================================

    const memberMode = document.getElementById('memberMode');
    const panelMemberAda = document.getElementById('panelMemberAda');
    const panelMemberBaru = document.getElementById('panelMemberBaru');

    const btnModeAda = document.getElementById('btnModeMemberAda');
    const btnModeBaru = document.getElementById('btnModeMemberBaru');

    const inputCari = document.getElementById('cariMember');
    const selectMember = document.getElementById('selectMember');
    const hasilCari = document.getElementById('hasilCariMember');
    const alertKosong = document.getElementById('memberKosongAlert');

    const newMemberId = document.getElementById('newMemberId');

    const btnLanjut = document.getElementById('btnLanjutMember');

    const pesanMember = document.getElementById('pesanMemberBaru');
    const infoMember = document.getElementById('infoMemberBaru');
    const namaMemberTersimpan = document.getElementById('namaMemberBaruTersimpan');

    if (!memberMode || !btnLanjut) return;

    let sedangMenyimpan = false;

    // ==========================================
    // GANTI MODE MEMBER
    // ==========================================

    function toggleModeMember(mode) {

        const isExisting = mode === 'existing';

        memberMode.value = mode;

        panelMemberAda.classList.toggle('d-none', !isExisting);
        panelMemberBaru.classList.toggle('d-none', isExisting);

        btnModeAda.classList.toggle('btn-custom', isExisting);
        btnModeAda.classList.toggle('active', isExisting);
        btnModeAda.classList.toggle('btn-outline-secondary', !isExisting);

        btnModeBaru.classList.toggle('btn-custom', !isExisting);
        btnModeBaru.classList.toggle('active', !isExisting);
        btnModeBaru.classList.toggle('btn-outline-secondary', isExisting);

        pesanMember.classList.add('d-none');

        if (isExisting) {
            newMemberId.value = '';
            infoMember.classList.add('d-none');
        } else {
            selectMember.value = '';
            inputCari.value = '';
            hasilCari.classList.add('d-none');
            alertKosong.classList.add('d-none');
        }
    }

    btnModeAda.addEventListener('click', function() {
        toggleModeMember('existing');
    });

    btnModeBaru.addEventListener('click', function() {
        toggleModeMember('new');
    });


    // ==========================================
    // PENCARIAN MEMBER
    // ==========================================

    inputCari.addEventListener('input', function() {

        const keyword = this.value.trim().toLowerCase();

        hasilCari.innerHTML = '';

        if (!keyword) {
            hasilCari.classList.add('d-none');
            alertKosong.classList.add('d-none');
            return;
        }

        const options = Array.from(selectMember.options).slice(1);

        const ditemukan = options.filter(option =>
            (option.dataset.search || '').includes(keyword)
        );

        ditemukan.forEach(option => {

            const item = document.createElement('button');

            item.type = 'button';
            item.className = 'member-search-item w-100 text-start';
            item.textContent = option.textContent.trim();

            item.addEventListener('click', function() {

                selectMember.value = option.value;
                inputCari.value = option.textContent.trim();

                hasilCari.classList.add('d-none');
                alertKosong.classList.add('d-none');

                selectMember.dispatchEvent(new Event('change'));

            });

            hasilCari.appendChild(item);

        });

        hasilCari.classList.toggle('d-none', ditemukan.length === 0);
        alertKosong.classList.toggle('d-none', ditemukan.length > 0);

    });


    // ==========================================
    // TAMPILKAN PESAN
    // ==========================================

    function tampilkanPesan(pesan, tipe = 'danger') {

        pesanMember.textContent = pesan;
        pesanMember.className = 'alert alert-' + tipe + ' mt-3 mb-0';

    }


    document.querySelectorAll('#panelMemberBaru input, #panelMemberBaru textarea, #panelMemberBaru select')
        .forEach((input) => {
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();

                    const fields = Array.from(
                        document.querySelectorAll(
                            '#panelMemberBaru input:not([type="hidden"]), #panelMemberBaru textarea, #panelMemberBaru select'
                        )
                    ).filter(el => !el.disabled && el.offsetParent !== null);

                    const index = fields.indexOf(this);

                    if (index !== -1 && index < fields.length - 1) {
                        fields[index + 1].focus();
                    }
                }
            });
        });

    // ==========================================
    // SIMPAN MEMBER BARU
    // ==========================================

    async function simpanMemberBaru() {

        if (sedangMenyimpan) return null;

        const nama = document.getElementById('newMemberNama').value.trim();
        const telp = document.getElementById('newMemberTelp').value.replace(/\D/g, '');
        const alamat = document.getElementById('newMemberAlamat').value.trim();

        if (!nama) {
            tampilkanPesan('Nama lengkap wajib diisi.');
            document.getElementById('newMemberNama').focus();
            return null;
        }

        if (!document.getElementById('newMemberPic').value.trim()) {
            tampilkanPesan('Nama PIC wajib diisi.');
            document.getElementById('newMemberPic').focus();
            return null;
        }

        if (!telp) {
            tampilkanPesan('Nomor telepon wajib diisi.');
            document.getElementById('newMemberTelp').focus();
            return null;
        }

        if (!document.getElementById('newMemberEmail').value.trim()) {
            tampilkanPesan('Email wajib diisi.');
            document.getElementById('newMemberEmail').focus();
            return null;
        }

        if (!alamat) {
            tampilkanPesan('Alamat wajib diisi.');
            document.getElementById('newMemberAlamat').focus();
            return null;
        }

        if (!document.getElementById('newMemberStatus').value) {
            tampilkanPesan('Status wajib dipilih.');
            document.getElementById('newMemberStatus').focus();
            return null;
        }

        const formData = new FormData();

        formData.append('new_member[nama_lengkap]', nama);
        formData.append('new_member[nama_pic]', document.getElementById('newMemberPic').value.trim());
        formData.append('new_member[no_telepon]', telp);
        formData.append('new_member[email]', document.getElementById('newMemberEmail').value.trim());
        formData.append('new_member[alamat]', alamat);
        formData.append('new_member[keterangan]', document.getElementById('newMemberKeterangan').value
            .trim());
        formData.append('new_member[status]', document.getElementById('newMemberStatus').value);

        sedangMenyimpan = true;
        btnLanjut.disabled = true;

        btnLanjut.innerHTML =
            '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan Member...';

        try {

            const response = await fetch(
                'index.php?action=pemesanan_simpan_member_baru', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success || !result.data?.id) {
                throw new Error(result.message || 'Gagal menyimpan member.');
            }

            newMemberId.value = result.data.id;
            document.dispatchEvent(new CustomEvent('member:changed'));

            infoMember.classList.remove('d-none');
            namaMemberTersimpan.textContent = nama;

            tampilkanPesan('Member berhasil disimpan.', 'success');

            return result.data.id;

        } catch (error) {

            tampilkanPesan(error.message || 'Terjadi kesalahan saat menyimpan member.');

            return null;

        } finally {

            sedangMenyimpan = false;
            btnLanjut.disabled = false;

            btnLanjut.innerHTML =
                'Lanjut ke Model Pakaian <i class="fa-solid fa-arrow-right ms-1"></i>';

        }
    }


    // ==========================================
    // TOMBOL LANJUT KE SLIDE 2
    // ==========================================

    btnLanjut.addEventListener('click', async function() {

        if (sedangMenyimpan) return;

        if (memberMode.value === 'existing') {

            if (!selectMember.value) {
                alert('Silakan pilih member terlebih dahulu.');
                selectMember.focus();
                return;
            }

        } else {

            if (!newMemberId.value) {

                const id = await simpanMemberBaru();

                if (!id) return;

            }

        }

        // Gunakan navigasi wizard utama
        if (typeof window.showSlide === 'function') {

            window.showSlide(2);

        } else {

            tampilkanPesan(
                'Fungsi navigasi showSlide() belum tersedia.',
                'warning'
            );

        }

    });

});
</script>