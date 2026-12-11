<x-import-workflow :step="$step" upload-heading="Unggah Berkas Excel (.xlsx)"
    upload-description="Kolom: name, subject_group, description, is_active. Code dan kelas otomatis."
    :preview-data="$previewData" :headers="array_keys($columnMap ?? [])" :preview-key="$previewKey"
    :import-result="$importResult">
    <x-slot name="form">{{ $this->form }}</x-slot>
    <x-slot name="history">{{ $this->table }}</x-slot>
</x-import-workflow>
