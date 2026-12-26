(function () {
    'use strict';

    let activeDriver = null;

    function isClientTourDisabled() {
        try {
            const params = new URLSearchParams(window.location.search);
            if (params.get('notour') === '1') return true;
            if (window.localStorage && window.localStorage.getItem('nutrilearn_tour_disabled') === '1') {
                return true;
            }
        } catch (_) {
            // Abaikan error storage pada mode privat ketat.
        }
        return false;
    }

    function isElementVisible(selector) {
        if (!selector) return true;
        const el = document.querySelector(selector);
        if (!el) return false;
        const rect = el.getBoundingClientRect();
        return rect.width > 0 && rect.height > 0;
    }

    function buildIntroSteps(role, isMobile) {
        const steps = [
            {
                popover: {
                    title: 'Selamat Datang di Nutrilearn',
                    description: 'Mari kenali fitur utama Nutrilearn dalam beberapa langkah singkat. Anda bisa melewati panduan ini kapan saja.',
                    align: 'center',
                },
            },
            {
                element: '[data-tour="imt-form"]',
                popover: {
                    title: 'Input Data Tubuh',
                    description: 'Mulai dengan mengisi jenis kelamin, umur, berat, dan tinggi badan agar sistem dapat menghitung kebutuhan gizi harian Anda.',
                    side: 'right',
                    align: 'start',
                },
            },
            {
                element: '[data-tour="imt-preview"]',
                popover: {
                    title: 'Hasil Analisis Gizi',
                    description: 'Status gizi dan perkiraan kebutuhan gizi harian Anda langsung tampil di sini sesuai data tubuh yang dimasukkan.',
                    side: 'left',
                    align: 'start',
                },
            },
            {
                element: '[data-tour="imt-button"]',
                popover: {
                    title: 'Ubah Data Tubuh',
                    description: 'Klik tombol ini kapan saja jika ingin memperbarui data tubuh tanpa menghapus menu yang sedang disusun.',
                    side: 'bottom',
                    align: 'center',
                },
            },
            {
                element: '[data-tour="akg-selector"]',
                popover: {
                    title: 'Profil Acuan Gizi (AKG)',
                    description: 'Pilihan ini menyesuaikan batas kebutuhan energi dan zat gizi harian sesuai kelompok umur serta jenis kelamin.',
                    side: 'bottom',
                    align: 'end',
                },
            },
        ];

        if (isMobile) {
            steps.push({
                element: '[data-tour="mobile-menu-btn"]',
                popover: {
                    title: 'Navigasi Fitur Utama',
                    description: 'Buka menu ini untuk berpindah antara Menu Composer, Scan Makanan, Chatbot Gizi, Riwayat Log, dan Kotak Saran.',
                    side: 'bottom',
                    align: 'start',
                },
            });
        } else {
            steps.push(
                {
                    element: '[data-tour="nav-core"]',
                    popover: {
                        title: 'Navigasi Fitur Utama',
                        description: 'Gunakan menu di samping untuk berpindah antara Menu Composer, Scan Makanan, Chatbot Gizi, Riwayat Log, dan Kotak Saran.',
                        side: 'right',
                        align: 'start',
                    },
                }
            );

            if (role === 'dosen' || role === 'admin') {
                steps.push({
                    element: '[data-tour="nav-dosen"]',
                    popover: {
                        title: 'Menu Dosen & Audit',
                        description: 'Lihat rekap asupan gizi mahasiswa, ekspor laporan Excel, dan kelola data pembelajaran makanan.',
                        side: 'right',
                        align: 'start',
                    },
                });
            }

            if (role === 'admin') {
                steps.push({
                    element: '[data-tour="nav-admin"]',
                    popover: {
                        title: 'Manajemen Akun',
                        description: 'Daftarkan email kampus, atur peran pengguna, dan pantau penggunaan harian.',
                        side: 'right',
                        align: 'start',
                    },
                });
            }

            steps.push({
                element: '[data-tour="replay-tour"]',
                popover: {
                    title: 'Putar Ulang Panduan',
                    description: 'Ingin melihat panduan ini lagi? Klik Panduan Penggunaan di sini atau tombol Panduan di bagian atas.',
                    side: 'right',
                    align: 'end',
                },
            });
        }

        return steps.filter((s) => !s.element || isElementVisible(s.element));
    }

    function buildComposeSteps() {
        const steps = [
            {
                element: '[data-tour="compose-search"]',
                popover: {
                    title: 'Cari Bahan Makanan',
                    description: 'Ketik nama makanan yang dikonsumsi, lalu klik + Tambah untuk memasukkannya ke daftar menu.',
                    side: 'bottom',
                    align: 'start',
                },
            },
            {
                element: '[data-tour="compose-list"]',
                popover: {
                    title: 'Atur Porsi & Simpan',
                    description: 'Sesuaikan berat tiap makanan dalam gram, pilih waktu makan, lalu klik Simpan Log.',
                    side: 'top',
                    align: 'start',
                },
            },
            {
                element: '[data-tour="compose-metrics"]',
                popover: {
                    title: 'Ringkasan Gizi Harian',
                    description: 'Pantau total energi, natrium, protein, dan kalium dari menu Anda dibandingkan kebutuhan harian.',
                    side: 'bottom',
                    align: 'center',
                },
            },
            {
                element: '[data-tour="compose-analysis"]',
                popover: {
                    title: 'Proporsi & Rincian Lengkap',
                    description: 'Lihat keseimbangan karbohidrat, protein, dan lemak, serta buka Data Lengkap untuk rincian zat gizi lainnya.',
                    side: 'left',
                    align: 'start',
                },
            },
        ];

        return steps.filter((s) => !s.element || isElementVisible(s.element));
    }

    function start(scope, options) {
        const opts = options || {};
        const force = Boolean(opts.force);
        const config = window.__NUTRILEARN_TOUR_CONFIG__ || {};

        if (!force && (config.skipGuidedTour || isClientTourDisabled())) {
            return false;
        }

        const driverFactory = window.driver && window.driver.js && window.driver.js.driver;
        if (typeof driverFactory !== 'function') {
            return false;
        }

        if (activeDriver) {
            try {
                activeDriver.destroy();
            } catch (_) {
                // ignore
            }
            activeDriver = null;
        }

        const isMobile = window.innerWidth < 1024;
        const role = config.role || 'mahasiswa';
        const steps = scope === 'compose'
            ? buildComposeSteps()
            : buildIntroSteps(role, isMobile);

        if (!steps.length) {
            return false;
        }

        const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let persisted = false;
        const notifyDone = () => {
            if (persisted) return;
            persisted = true;
            if (typeof opts.onComplete === 'function') {
                opts.onComplete(scope);
            }
        };

        activeDriver = driverFactory({
            showProgress: true,
            animate: !reducedMotion,
            duration: reducedMotion ? 0 : 260,
            smoothScroll: !reducedMotion,
            allowClose: true,
            overlayColor: '#0f172a',
            overlayOpacity: 0.48,
            stagePadding: 8,
            stageRadius: 14,
            popoverOffset: 12,
            popoverClass: 'nutrilearn-driver-popover',
            nextBtnText: 'Lanjut',
            prevBtnText: 'Kembali',
            doneBtnText: 'Selesai',
            progressText: '{{current}} dari {{total}}',
            steps: steps,
            onDestroyed: () => {
                activeDriver = null;
                notifyDone();
            },
        });

        activeDriver.drive();
        return true;
    }

    function destroy() {
        if (activeDriver) {
            try {
                activeDriver.destroy();
            } catch (_) {
                // ignore
            }
            activeDriver = null;
        }
    }

    window.NutrilearnTour = {
        start: start,
        destroy: destroy,
        isClientTourDisabled: isClientTourDisabled,
    };
})();
