<div id="contentModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4">
    <div class="bg-slate-900 border border-slate-800 w-full max-w-lg rounded-2xl p-6 shadow-2xl">
        
        <div class="flex items-center justify-between pb-4 border-b border-slate-800">
            <h3 class="text-lg font-bold text-white">Tambah Konten Baru</h3>
            <button onclick="closeModal()" class="text-slate-400 hover:text-white">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="{{ route('contents.store') }}" method="POST" class="mt-4 space-y-4">
            @csrf

            <!-- Judul Video -->
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-400 mb-1">Judul Video</label>
                <input type="text" name="title" required placeholder="Contoh: Highlight Promo Agustus" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
            </div>

            <!-- Pilih Cabang -->
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-400 mb-1">Cabang</label>
                <select name="branch_id" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                    <option value="">-- Pilih Cabang --</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Pilih Editor & Target TikTok -->
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-400 mb-1">Editor</label>
                    <select name="editor_id" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                        <option value="">-- Pilih Editor --</option>
                        @foreach($editors as $editor)
                            <option value="{{ $editor->id }}">{{ $editor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-400 mb-1">Target TikTok</label>
                    <input type="text" name="tiktok_account" placeholder="@akun_tiktok" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                </div>
            </div>

            <!-- Status Konten -->
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-400 mb-1">Status Awal</label>
                <select name="status" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                    <option value="RAW_RECEIVED">RAW RECEIVED</option>
                    <option value="ON_PROCESS">ON PROCESS</option>
                    <option value="IN_REVIEW">IN REVIEW</option>
                    <option value="STOCK">STOCK</option>
                    <option value="UPLOADED">UPLOADED</option>
                </select>
            </div>

            <!-- Catatan / Brief -->
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-400 mb-1">Catatan Brief (Opsional)</label>
                <textarea name="notes" rows="3" placeholder="Tambahkan instruksi khusus..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500"></textarea>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-800">
                <button type="button" onclick="closeModal()" class="px-4 py-2 text-sm font-medium text-slate-400 hover:text-white transition">Batal</button>
                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-medium text-sm rounded-xl transition">Simpan Konten</button>
            </div>
        </form>

    </div>
</div>