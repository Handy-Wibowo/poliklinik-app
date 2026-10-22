<x-layouts.app title="Periksa Pasien">

    {{-- Header --}}
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('periksa-pasien.index') }}"
            class="flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 text-slate-500 hover:bg-slate-200 transition">
            <i class="fas fa-arrow-left text-xs"></i>
        </a>
        <h2 class="text-xl font-bold text-slate-800">
            Periksa Pasien
        </h2>
    </div>

    {{-- Card --}}
    <div class="card bg-base-100 shadow-md rounded-2xl border border-slate-200">
        <div class="card-body p-7">

            <form action="{{ route('periksa-pasien.store') }}" method="POST" id="formPeriksa">
                @csrf

                {{-- Relasi ke daftar poli --}}
                <input type="hidden" name="id_daftar_poli" value="{{ $id }}">

                {{-- Daftar obat terpilih: [{"id":..,"jumlah":..}] (diisi JavaScript) --}}
                <input type="hidden" name="obat_json" id="obatJson" value="[]">

                {{-- Pilih Obat --}}
                <div class="mb-5">
                    <label class="label pb-1">
                        <span class="text-sm font-semibold text-gray-700">
                            Pilih Obat
                        </span>
                    </label>

                    <select id="pilihObat"
                        class="select w-full rounded-lg text-sm @error('obat_json') select-error @enderror">
                        <option value="" selected>
                            -- Pilih Obat --
                        </option>

                        @foreach($obats as $obat)
                        <option value="{{ $obat->id }}"
                            data-nama="{{ $obat->nama_obat }}"
                            data-harga="{{ (int) $obat->harga }}">
                            {{ $obat->nama_obat }}@if($obat->kemasan) ({{ $obat->kemasan }})@endif
                        </option>
                        @endforeach
                    </select>

                    @error('obat_json')
                    <label class="label pt-1">
                        <span class="text-xs text-red-500">
                            {{ $message }}
                        </span>
                    </label>
                    @enderror
                </div>

                {{-- Obat Terpilih --}}
                <div class="mb-5">
                    <label class="label pb-1">
                        <span class="text-sm font-semibold text-gray-700">
                            Obat Terpilih
                        </span>
                    </label>

                    <div class="border-2 border-slate-200 rounded-lg divide-y divide-slate-100">
                        <ul id="obatTerpilih" class="text-sm text-slate-700">
                            <li id="obatKosong" class="px-4 py-3 text-slate-400">
                                Belum ada obat dipilih
                            </li>
                        </ul>
                    </div>
                </div>

                {{-- Subtotal Obat --}}
                <div class="mb-5">
                    <label class="label pb-1">
                        <span class="text-sm font-semibold text-gray-700">
                            Subtotal Obat
                        </span>
                    </label>

                    <p id="totalHarga" class="text-2xl font-bold text-[#2d4499]">
                        Rp 0
                    </p>

                    <p class="text-xs text-slate-500 mt-1">
                        Biaya jasa pemeriksaan Rp 150.000 ditambahkan otomatis oleh server.
                    </p>
                </div>

                {{-- Catatan --}}
                <div class="mb-6">
                    <label class="label pb-1">
                        <span class="text-sm font-semibold text-gray-700">
                            Catatan (Optional)
                        </span>
                    </label>

                    <textarea name="catatan" rows="4" placeholder="Masukkan catatan..."
                        class="textarea w-full rounded-lg text-sm @error('catatan') textarea-error @enderror">{{ old('catatan') }}</textarea>

                    @error('catatan')
                    <label class="label pt-1">
                        <span class="text-xs text-red-500">
                            {{ $message }}
                        </span>
                    </label>
                    @enderror
                </div>

                {{-- Buttons --}}
                <div class="flex gap-3">
                    <button type="submit"
                        class="flex items-center gap-2 px-6 py-2.5 bg-[#2d4499] hover:bg-[#1e2d6b] text-white rounded-lg text-sm font-semibold transition">
                        <i class="fas fa-save"></i>
                        Simpan
                    </button>

                    <a href="{{ route('periksa-pasien.index') }}"
                        class="flex items-center gap-2 px-6 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-500 rounded-lg text-sm font-semibold transition">
                        Batal
                    </a>
                </div>

            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const select      = document.getElementById('pilihObat');
            const list        = document.getElementById('obatTerpilih');
            const totalEl     = document.getElementById('totalHarga');
            const obatJsonEl  = document.getElementById('obatJson');

            if (!select || !list || !totalEl || !obatJsonEl) return;

            // id obat => { nama, harga, jumlah }
            const terpilih = new Map();

            function rupiah(nilai) {
                return 'Rp ' + Number(nilai).toLocaleString('id-ID');
            }

            function render() {
                list.innerHTML = '';

                if (terpilih.size === 0) {
                    const kosong = document.createElement('li');
                    kosong.id = 'obatKosong';
                    kosong.className = 'px-4 py-3 text-slate-400';
                    kosong.textContent = 'Belum ada obat dipilih';
                    list.appendChild(kosong);
                }

                terpilih.forEach(function (obat, id) {
                    const item = document.createElement('li');
                    item.className = 'flex items-center justify-between gap-3 px-4 py-3';

                    const info = document.createElement('div');
                    info.className = 'flex flex-col min-w-0';

                    const nama = document.createElement('span');
                    nama.className = 'font-semibold text-slate-800';
                    nama.textContent = obat.nama;

                    const harga = document.createElement('span');
                    harga.className = 'text-xs text-slate-500';
                    harga.setAttribute('data-subtotal-id', id);
                    harga.textContent = labelBaris(obat);

                    info.appendChild(nama);
                    info.appendChild(harga);

                    // Input jumlah per baris resep
                    const jumlahWrap = document.createElement('div');
                    jumlahWrap.className = 'flex items-center gap-2';

                    const labelJumlah = document.createElement('label');
                    labelJumlah.className = 'text-xs text-slate-500';
                    labelJumlah.textContent = 'Jumlah';
                    labelJumlah.setAttribute('for', 'jumlah-' + id);

                    const jumlah = document.createElement('input');
                    jumlah.type = 'number';
                    jumlah.id = 'jumlah-' + id;
                    jumlah.min = '1';
                    jumlah.step = '1';
                    jumlah.value = obat.jumlah;
                    jumlah.className = 'input input-bordered input-sm w-20 rounded-lg text-sm text-center';
                    jumlah.setAttribute('data-jumlah-id', id);
                    jumlah.setAttribute('aria-label', 'Jumlah ' + obat.nama);

                    jumlahWrap.appendChild(labelJumlah);
                    jumlahWrap.appendChild(jumlah);

                    const hapus = document.createElement('button');
                    hapus.type = 'button';
                    hapus.className = 'flex items-center justify-center w-8 h-8 rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-500 transition';
                    hapus.setAttribute('data-id', id);
                    hapus.setAttribute('aria-label', 'Hapus ' + obat.nama);
                    hapus.innerHTML = '<i class="fas fa-xmark text-xs"></i>';

                    item.appendChild(info);
                    item.appendChild(jumlahWrap);
                    item.appendChild(hapus);
                    list.appendChild(item);
                });

                renderTotal();
            }

            function labelBaris(obat) {
                return rupiah(obat.harga) + ' x ' + obat.jumlah
                    + ' = ' + rupiah(Number(obat.harga) * Number(obat.jumlah));
            }

            // Hanya memperbarui subtotal dan payload, tanpa membangun ulang daftar,
            // supaya fokus input jumlah tidak hilang saat pengguna mengetik.
            function renderTotal() {
                let total = 0;

                terpilih.forEach(function (obat) {
                    total += Number(obat.harga) * Number(obat.jumlah);
                });

                totalEl.textContent = rupiah(total);

                // Kirim bentuk [{id, jumlah}] supaya server tahu kuantitasnya.
                obatJsonEl.value = JSON.stringify(
                    Array.from(terpilih, function (entry) {
                        return { id: Number(entry[0]), jumlah: Number(entry[1].jumlah) };
                    })
                );
            }

            select.addEventListener('change', function () {
                const id = select.value;

                if (!id) return;

                // Sudah dipilih sebelumnya: jumlahnya ditambah satu
                if (terpilih.has(id)) {
                    terpilih.get(id).jumlah += 1;
                } else {
                    const option = select.options[select.selectedIndex];
                    terpilih.set(id, {
                        nama: option.dataset.nama || option.textContent.trim(),
                        harga: parseInt(option.dataset.harga || '0', 10) || 0,
                        jumlah: 1
                    });
                }

                render();
                select.value = '';
            });

            // Perubahan jumlah: perbarui subtotal baris + total, tanpa render ulang
            list.addEventListener('input', function (event) {
                const input = event.target.closest('input[data-jumlah-id]');

                if (!input) return;

                const id = input.getAttribute('data-jumlah-id');
                const obat = terpilih.get(id);

                if (!obat) return;

                // Nilai kosong / 0 / negatif dianggap 1 supaya total tidak rusak
                let nilai = parseInt(input.value, 10);
                if (isNaN(nilai) || nilai < 1) nilai = 1;

                obat.jumlah = nilai;

                const label = list.querySelector('span[data-subtotal-id="' + id + '"]');
                if (label) label.textContent = labelBaris(obat);

                renderTotal();
            });

            list.addEventListener('click', function (event) {
                const tombol = event.target.closest('button[data-id]');

                if (!tombol) return;

                terpilih.delete(tombol.getAttribute('data-id'));
                render();
            });

            render();
        })();
    </script>
    @endpush

</x-layouts.app>
