/**
 * Portal Peserta Didik - Kartu Pelajar Digital
 * Menangani modal pengajuan request cetak, pratinjau berkas, dan pencarian riwayat.
 * Semua aksi memakai event delegation + data attribute.
 */
document.addEventListener('DOMContentLoaded', function () {
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    var modalRequest = document.getElementById('modalRequestKartu');
    var modalPreview = document.getElementById('modalPreviewKartu');
    var formRequest = document.getElementById('formRequestKartu');
    var btnSubmit = document.getElementById('btnSubmitRequestKartu');
    var btnOpenHeader = document.getElementById('btnBukaModalRequestKartu');

    var modalTabSelect = document.getElementById('kpTabSelect');
    if (modalTabSelect) {
        modalTabSelect.addEventListener('change', function () {
            if (this.value) {
                window.location.href = this.value;
            }
        });
    }

    function openModal(el) {
        if (!el) return;
        el.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(el) {
        if (!el) return;
        el.classList.remove('open');
        if (!document.querySelector('.kp-modal-backdrop.open')) {
            document.body.style.overflow = '';
        }
    }

    function openRequestModal() {
        if (!modalRequest) return;
        if (btnOpenHeader && btnOpenHeader.disabled) return;
        openModal(modalRequest);
    }

    document.addEventListener('click', function (e) {
        var openBtn = e.target.closest('.js-open-request-kartu');
        if (openBtn) {
            if (openBtn.disabled) return;
            openRequestModal();
            return;
        }

        var closeRequest = e.target.closest('#btnTutupModalRequestKartu, #btnBatalModalRequestKartu');
        if (closeRequest) {
            closeModal(modalRequest);
            return;
        }

        var closePreview = e.target.closest('#btnTutupModalPreviewKartu');
        if (closePreview) {
            closeModal(modalPreview);
            return;
        }

        if (e.target === modalRequest) {
            closeModal(modalRequest);
            return;
        }
        if (e.target === modalPreview) {
            closeModal(modalPreview);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (modalPreview && modalPreview.classList.contains('open')) {
            closeModal(modalPreview);
            return;
        }
        if (modalRequest && modalRequest.classList.contains('open')) {
            closeModal(modalRequest);
        }
    });

    // Tampilkan/sembunyikan info QRIS atau rekening bank sesuai metode pembayaran
    var metodeSelect = document.getElementById('kpMetodePembayaran');
    var qrisBox = document.getElementById('kpQrisBox');
    var bankBox = document.getElementById('kpBankBox');
    var metodeDetail = document.getElementById('kpMetodeDetail');
    function syncMetode() {
        if (!metodeSelect) return;
        var isQris = metodeSelect.value === 'qris';
        var isTransfer = metodeSelect.value === 'transfer';
        if (qrisBox) {
            qrisBox.classList.toggle('kp-hidden', !isQris);
        }
        if (bankBox) {
            bankBox.classList.toggle('kp-hidden', !isTransfer);
        }
        if (metodeDetail) {
            metodeDetail.setAttribute(
                'placeholder',
                isQris
                    ? 'Contoh: QRIS BJB / QRIS sekolah'
                    : 'Contoh: BNI a.n. sekolah / DANA 08xxxxxxxxxx'
            );
        }
    }
    if (metodeSelect) {
        metodeSelect.addEventListener('change', syncMetode);
        syncMetode();
    }

    function validateUploadFile(input, label) {
        if (!input || !input.files || !input.files.length) return true;
        var file = input.files[0];
        var maxBytes = 4 * 1024 * 1024;
        if (file.size > maxBytes) {
            Swal.fire('Berkas Terlalu Besar', label + ' maksimal 4 MB.', 'warning');
            input.value = '';
            return false;
        }
        return true;
    }

    var buktiInput = document.getElementById('kpBuktiPembayaran');
    if (buktiInput) {
        buktiInput.addEventListener('change', function () {
            validateUploadFile(this, 'Ukuran bukti pembayaran');
        });
    }
    var fotoInput = document.getElementById('kpFotoUsulan');
    if (fotoInput) {
        fotoInput.addEventListener('change', function () {
            validateUploadFile(this, 'Ukuran foto peserta didik');
        });
    }

    if (formRequest) {
        formRequest.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Mengirim...';
            }

            try {
                var formData = new FormData(formRequest);
                var res = await fetch(formRequest.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });

                var data = {};
                try {
                    data = await res.json();
                } catch (parseErr) {
                    data = {};
                }

                if (res.ok && data.success) {
                    closeModal(modalRequest);
                    Swal.fire({
                        icon: 'success',
                        title: 'Pengajuan Terkirim',
                        text: data.message || 'Pengajuan berhasil dikirim dan menunggu verifikasi admin.',
                        timer: 2200,
                        showConfirmButton: false,
                    }).then(function () {
                        window.location.reload();
                    });
                    return;
                }

                var errorMsg = data.message || 'Pengajuan gagal diproses.';
                if (data.errors) {
                    var firstKey = Object.keys(data.errors)[0];
                    if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) {
                        errorMsg = data.errors[firstKey][0];
                    }
                }
                Swal.fire('Gagal', errorMsg, 'error');
            } catch (err) {
                Swal.fire('Error', 'Gagal menghubungi server. Periksa koneksi Anda.', 'error');
            } finally {
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Kirim Pengajuan';
                }
            }
        });
    }

    // Salin nomor rekening / e-wallet saat diklik atau disentuh
    async function copyTextToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch (clipboardErr) {
                // Lanjut ke fallback di bawah
            }
        }
        var textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.top = '-1000px';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        textarea.setSelectionRange(0, text.length);
        var success = false;
        try {
            success = document.execCommand('copy');
        } catch (execErr) {
            success = false;
        }
        document.body.removeChild(textarea);
        return success;
    }

    document.addEventListener('click', async function (e) {
        var copyBtn = e.target.closest('.js-copy-rekening');
        if (!copyBtn) return;
        e.preventDefault();

        var text = copyBtn.getAttribute('data-copy') || '';
        if (!text) return;

        var copied = await copyTextToClipboard(text);
        if (window.Swal) {
            Swal.fire({
                icon: copied ? 'success' : 'error',
                title: copied ? 'Nomor Rekening Disalin' : 'Gagal Menyalin',
                text: copied ? text : 'Salin manual nomor rekening: ' + text,
                timer: copied ? 1800 : undefined,
                showConfirmButton: !copied,
            });
        } else if (window.SAE && typeof window.SAE.toast === 'function') {
            window.SAE.toast(copied ? 'Nomor rekening disalin: ' + text : 'Gagal menyalin nomor rekening.', copied ? 'success' : 'error');
        }
    });

    // Pratinjau bukti pembayaran / foto usulan
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-preview-kartu');
        if (!btn || !modalPreview) return;
        var url = btn.getAttribute('data-url');
        var title = btn.getAttribute('data-title') || 'Pratinjau Berkas';
        if (!url) return;

        var titleEl = document.getElementById('kpPreviewTitle');
        var bodyEl = document.getElementById('kpPreviewBody');
        if (titleEl) {
            titleEl.innerHTML = '<i class="fas fa-image text-primary"></i> ' + title;
        }
        if (bodyEl) {
            bodyEl.innerHTML = '';
            var isPdf = /\.pdf(\?|$)/i.test(url);
            if (isPdf) {
                var frame = document.createElement('iframe');
                frame.src = url;
                frame.className = 'kp-preview-frame';
                frame.title = title;
                bodyEl.appendChild(frame);
            } else {
                var img = document.createElement('img');
                img.src = url;
                img.alt = title;
                img.className = 'kp-preview-img';
                bodyEl.appendChild(img);
            }
            var link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener';
            link.className = 'btn btn-outline btn-sm';
            link.innerHTML = '<i class="fas fa-up-right-from-square me-1"></i> Buka di Tab Baru';
            bodyEl.appendChild(link);
        }
        openModal(modalPreview);
    });

    // Pencarian riwayat request (client-side)
    var searchRiwayat = document.getElementById('kpSearchRiwayat');
    if (searchRiwayat) {
        var rows = Array.prototype.slice.call(document.querySelectorAll('tr[data-kp-search]'));
        var noResultRow = document.getElementById('kpRiwayatNoResult');

        var applySearch = function () {
            var keyword = searchRiwayat.value.trim().toLowerCase();
            var visibleCount = 0;
            rows.forEach(function (row) {
                var text = row.getAttribute('data-kp-search') || '';
                var match = !keyword || text.indexOf(keyword) !== -1;
                row.classList.toggle('kp-hidden', !match);
                if (match) visibleCount++;
            });
            if (noResultRow) {
                noResultRow.classList.toggle('kp-hidden', !(rows.length > 0 && visibleCount === 0));
            }
        };

        searchRiwayat.addEventListener('input', applySearch);
    }
});
