<x-import-workflow :step="$step" upload-heading="Unggah Berkas Excel (.xlsx)"
    upload-description="Kolom wajib: name, gender, birth_place, address, status, religion, child_order, phone, admission_date, admission_class, admission_status, data orang tua/wali, dan report_number. Identitas: nis atau nisn, atau kombinasi name + birth_date. Pencocokan: NISN → NIS → nama + tanggal lahir; nama ibu hanya memecah jika hasilnya lebih dari satu. Sel kosong atau tanda minus (-) tidak menimpa data lama saat mode perbarui. Default: siswa yang sudah ada dilewati."
    :preview-data="$previewData" :headers="array_keys($columnMap ?? [])" :preview-key="$previewKey"
    :import-result="$importResult">
    <x-slot name="form">{{ $this->form }}</x-slot>
    <x-slot name="history">{{ $this->table }}</x-slot>
</x-import-workflow>
