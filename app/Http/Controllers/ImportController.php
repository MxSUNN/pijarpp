<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Impor data (fase 1): program studi, mata kuliah, dosen, dan pengampu.
 *
 * Alur: unggah file -> diperiksa (belum menyimpan apa pun) -> laporan -> konfirmasi -> simpan.
 * Hanya untuk super admin (diatur di routes/web.php).
 */
class ImportController extends Controller
{
    private const MAX_COURSES_PER_LECTURER = 4;

    /** Definisi "tabel" yang dikenali. Dikenali dari baris header-nya, bukan dari nama file/sheet. */
    private const TABLES = [
        'program_studi' => [
            'required' => ['nama_prodi'],
            'headers'  => ['nama_prodi'],
        ],
        'matkul' => [
            'required' => ['kode_matkul', 'nama_matkul', 'sks', 'program_studi'],
            'headers'  => ['kode_matkul', 'nama_matkul', 'sks', 'program_studi'],
        ],
        'dosen' => [
            'required' => ['nama', 'email_kampus', 'program_studi'],
            'headers'  => ['nama', 'email_kampus', 'program_studi', 'institusi', 'kontak', 'nidn', 'aktif'],
        ],
        'pengampu' => [
            'required' => ['email_dosen', 'kode_matkul'],
            'headers'  => ['email_dosen', 'kode_matkul'],
        ],
    ];

    /* ------------------------------------------------------------------
     | Halaman
     * ------------------------------------------------------------------ */

    public function index()
    {
        return view('portal.import', [
            'report' => session('import_report'),
            'sheets' => array_keys(self::TABLES),
        ]);
    }

    /* ------------------------------------------------------------------
     | Unduh template
     * ------------------------------------------------------------------ */

    public function template(string $format, ?string $sheet = null)
    {
        if ($format === 'csv') {
            abort_unless($sheet && isset(self::TABLES[$sheet]), 404);

            // Pemisah titik koma + BOM supaya terbuka rapi di Excel versi Indonesia.
            $csv = "\xEF\xBB\xBF" . implode(';', self::TABLES[$sheet]['headers']) . "\r\n";

            return response($csv, 200, [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $sheet . '.csv"',
            ]);
        }

        abort_unless($format === 'xlsx', 404);

        $book = new Spreadsheet();
        $book->getProperties()->setTitle('Template Impor Data PIJAR-SUAR')->setCreator('PIJAR-SUAR');

        /* ---------- Rincian tiap sheet: warna, kolom, keterangan, contoh ---------- */
        $detail = [
            'program_studi' => [
                'tab' => '1F7A4D',
                'label' => 'Program studi',
                'note' => 'Daftar nama program studi yang baku. Nama ini menjadi acuan untuk sheet matkul dan dosen.',
                'columns' => [
                    'nama_prodi' => ['Wajib', 'Nama program studi, harus unik', 'Business Information System', 34],
                ],
            ],
            'matkul' => [
                'tab' => '2F6FB0',
                'label' => 'Mata kuliah',
                'note' => 'Satu baris untuk satu mata kuliah. Mata kuliah dicocokkan lewat kode_matkul.',
                'columns' => [
                    'kode_matkul' => ['Wajib', 'Kode mata kuliah, unik', 'IS30613', 18],
                    'nama_matkul' => ['Wajib', 'Nama mata kuliah', 'Sistem Operasi', 36],
                    'sks' => ['Wajib', 'Angka 1 sampai 10', '3', 10],
                    'program_studi' => ['Wajib', 'Pilih dari daftar, sama persis dengan sheet program_studi', 'Business Information System', 34],
                ],
            ],
            'dosen' => [
                'tab' => 'E98A35',
                'label' => 'Dosen',
                'note' => 'Satu baris untuk satu dosen. Dosen dicocokkan lewat email_kampus.',
                'columns' => [
                    'nama' => ['Wajib', 'Nama lengkap beserta gelar', 'Budi Santoso, M.Kom.', 30],
                    'email_kampus' => ['Wajib', 'Email kampus, unik (dipakai sebagai kunci)', 'budi.santoso@kampus.ac.id', 32],
                    'program_studi' => ['Wajib', 'Pilih dari daftar, sama persis dengan sheet program_studi', 'Business Information System', 34],
                    'institusi' => ['Opsional', 'Nama institusi', 'Universitas Contoh', 26],
                    'kontak' => ['Opsional', 'Nomor telepon atau kontak lain', '081234567890', 20],
                    'nidn' => ['Opsional', 'Nomor Induk Dosen Nasional', '0012345678', 18],
                    'aktif' => ['Opsional', 'Isi ya atau tidak. Kosong = aktif untuk dosen baru', 'ya', 10],
                ],
            ],
            'pengampu' => [
                'tab' => '7C4DB3',
                'label' => 'Pengampu',
                'note' => 'Satu baris untuk satu pasangan dosen dan mata kuliah. Maksimal 4 mata kuliah per dosen.',
                'columns' => [
                    'email_dosen' => ['Wajib', 'Email kampus dosen, harus ada di sheet dosen', 'budi.santoso@kampus.ac.id', 34],
                    'kode_matkul' => ['Wajib', 'Kode mata kuliah, harus ada di sheet matkul', 'IS30613', 18],
                ],
            ],
        ];

        $thin = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D5E0DA']];

        /* ---------- Sheet PETUNJUK (tidak ikut dibaca saat impor) ---------- */
        $guide = $book->getActiveSheet();
        $guide->setTitle('PETUNJUK');
        $guide->getTabColor()->setRGB('14452E');
        $guide->setShowGridlines(false);

        foreach (['A' => 18, 'B' => 18, 'C' => 12, 'D' => 52, 'E' => 34] as $col => $w) {
            $guide->getColumnDimension($col)->setWidth($w);
        }

        $guide->setCellValue('A1', 'TEMPLATE IMPOR DATA PIJAR-SUAR');
        $guide->mergeCells('A1:E1');
        $guide->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '14452E']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $guide->getRowDimension(1)->setRowHeight(40);

        $guide->setCellValue('A2', 'Isi sheet program_studi, matkul, dosen, dan pengampu. Baris pertama (judul kolom) jangan diubah. Sheet PETUNJUK ini tidak ikut dibaca saat impor.');
        $guide->mergeCells('A2:E2');
        $guide->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => '4D5F55']],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $guide->getRowDimension(2)->setRowHeight(34);

        // Tabel kolom per sheet
        $guide->setCellValue('A4', 'KOLOM PADA SETIAP SHEET');
        $guide->getStyle('A4')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('14452E');

        $row = 5;
        $guide->fromArray([['Sheet', 'Kolom', 'Status', 'Keterangan', 'Contoh isi']], null, 'A' . $row);
        $guide->getStyle("A{$row}:E{$row}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F7A4D']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $guide->getRowDimension($row)->setRowHeight(26);
        $row++;

        foreach ($detail as $sheetName => $d) {
            $first = true;

            foreach ($d['columns'] as $col => [$status, $desc, $example]) {
                $guide->fromArray([[$first ? $sheetName : '', $col, $status, $desc, $example]], null, 'A' . $row);

                $guide->getStyle("A{$row}")->getFont()->setBold(true)->getColor()->setRGB($d['tab']);
                $guide->getStyle("C{$row}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => $status === 'Wajib' ? '9A1B1B' : '56625A']],
                ]);
                $guide->getStyle("A{$row}:E{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
                $guide->getStyle("A{$row}:E{$row}")->getBorders()->getBottom()->applyFromArray($thin);

                if ($first) {
                    $guide->getStyle("A{$row}:E{$row}")->getBorders()->getTop()->applyFromArray(['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $d['tab']]]);
                }

                $first = false;
                $row++;
            }
        }

        $row += 1;
        $guide->setCellValue('A' . $row, 'ATURAN PENTING');
        $guide->getStyle('A' . $row)->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('14452E');
        $row++;

        $rules = [
            'Nama program studi pada sheet matkul dan dosen harus sama persis dengan sheet program_studi.',
            'Mata kuliah dicocokkan lewat kode_matkul, dosen dicocokkan lewat email_kampus.',
            'Satu dosen maksimal mengampu 4 mata kuliah, dan program studi dosen dengan mata kuliah harus sama.',
            'Impor ulang aman: data yang sudah ada diperbarui, bukan digandakan.',
            'Untuk dosen yang tercantum pada sheet pengampu, daftar mata kuliahnya diganti sesuai isi file ini.',
            'Setelah diunggah, sistem memeriksa file terlebih dahulu dan menampilkan laporan. Data baru disimpan setelah Anda menekan Konfirmasi.',
            'Arahkan kursor ke judul kolom pada setiap sheet untuk melihat catatan pengisian.',
        ];

        foreach ($rules as $i => $text) {
            $guide->setCellValue('A' . $row, ($i + 1) . '.  ' . $text);
            $guide->mergeCells("A{$row}:E{$row}");
            $guide->getStyle("A{$row}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
            $guide->getStyle("A{$row}:E{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($i % 2 ? 'FFFFFF' : 'F4F8F6');
            $guide->getRowDimension($row)->setRowHeight(30);
            $row++;
        }

        /* ---------- Sheet data ---------- */
        foreach (self::TABLES as $name => $def) {
            $d = $detail[$name];

            $ws = $book->createSheet();
            $ws->setTitle($name);
            $ws->getTabColor()->setRGB($d['tab']);

            // Baris pertama tetap berisi judul kolom apa adanya (dipakai untuk mengenali sheet)
            $ws->fromArray([$def['headers']], null, 'A1');
            $ws->getRowDimension(1)->setRowHeight(30);

            foreach ($def['headers'] as $i => $header) {
                $colLetter = Coordinate::stringFromColumnIndex($i + 1);
                $info = $d['columns'][$header] ?? ['Opsional', '', '', 20];
                $required = $info[0] === 'Wajib';

                $ws->getColumnDimension($colLetter)->setWidth($info[3]);

                // Kolom wajib: hijau tua. Kolom opsional: hijau muda.
                $ws->getStyle("{$colLetter}1")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => $required ? 'FFFFFF' : '14452E']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $required ? $d['tab'] : 'DDEBE3']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => $thin],
                ]);

                // Catatan pengisian saat kursor diarahkan ke judul kolom
                $comment = $ws->getComment("{$colLetter}1");
                $comment->getText()->createTextRun(($required ? 'WAJIB' : 'OPSIONAL') . "\n" . $info[1] . ($info[2] !== '' ? "\nContoh: " . $info[2] : ''));
                $comment->setWidth('260px')->setHeight('90px');

                // Area isian: garis tipis dan teks rata kiri sampai baris 500
                $ws->getStyle("{$colLetter}2:{$colLetter}500")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'C9D6CE']]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // Kolom berisi angka panjang (kode, kontak, NIDN) disimpan sebagai teks agar tidak berubah
                if (in_array($header, ['kode_matkul', 'kontak', 'nidn'], true)) {
                    $ws->getStyle("{$colLetter}2:{$colLetter}500")->getNumberFormat()->setFormatCode('@');
                }

                // Pilihan isian
                if ($header === 'sks') {
                    $v = $ws->getDataValidation("{$colLetter}2:{$colLetter}500");
                    $v->setType(DataValidation::TYPE_WHOLE)->setOperator(DataValidation::OPERATOR_BETWEEN)
                        ->setFormula1('1')->setFormula2('10')->setAllowBlank(true)
                        ->setShowErrorMessage(true)->setErrorTitle('SKS tidak valid')->setError('Isi angka 1 sampai 10.');
                }

                if ($header === 'aktif') {
                    $v = $ws->getDataValidation("{$colLetter}2:{$colLetter}500");
                    $v->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
                        ->setFormula1('"ya,tidak"')
                        ->setShowErrorMessage(true)->setErrorTitle('Pilihan tidak valid')->setError('Pilih ya atau tidak.');
                }

                if ($header === 'program_studi' && $name !== 'program_studi') {
                    $v = $ws->getDataValidation("{$colLetter}2:{$colLetter}500");
                    $v->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
                        ->setFormula1('program_studi!$A$2:$A$200')
                        ->setShowErrorMessage(true)->setErrorTitle('Program studi tidak dikenal')
                        ->setError('Pilih dari daftar pada sheet program_studi.');
                }
            }

            $ws->freezePane('A2');
        }

        $book->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, 'template-import-pijar-suar.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /* ------------------------------------------------------------------
     | Langkah 1: periksa file (belum menyimpan data)
     * ------------------------------------------------------------------ */

    public function preview(Request $request)
    {
        $request->validate([
            'files'   => 'required|array|min:1|max:10',
            'files.*' => 'file|max:5120|mimes:xlsx,xls,csv,txt',
        ], [
            'files.required' => 'Pilih minimal satu file.',
            'files.*.mimes'  => 'File harus berformat .xlsx, .xls, atau .csv.',
            'files.*.max'    => 'Ukuran satu file maksimal 5 MB.',
        ]);

        if (! Schema::hasColumn('lecturers', 'email')) {
            return back()->withErrors([
                'files' => 'Kolom email dosen belum ada di database. Jalankan "php artisan migrate" terlebih dahulu.',
            ]);
        }

        $tables = array_fill_keys(array_keys(self::TABLES), []);
        $readErrors = [];
        $notes = [];

        foreach ($request->file('files') as $file) {
            try {
                $sheets = $this->readFile($file);
            } catch (\Throwable $e) {
                $readErrors[] = $file->getClientOriginalName() . ': file tidak dapat dibaca (' . $e->getMessage() . ').';
                continue;
            }

            foreach ($sheets as $sheet) {
                $meta = $this->classify($sheet['rows']);

                if (! $meta) {
                    $notes[] = $sheet['label'] . ': judul kolom tidak dikenali, bagian ini dilewati.';
                    continue;
                }

                foreach (array_slice($sheet['rows'], $meta['start']) as $offset => $raw) {
                    $row = [];

                    foreach ($meta['header'] as $col => $name) {
                        if ($name === '') {
                            continue;
                        }
                        $row[$name] = $this->cell($raw[$col] ?? null);
                    }

                    if (implode('', $row) === '') {
                        continue; // baris kosong
                    }

                    $row['_src'] = $sheet['label'];
                    $row['_row'] = $meta['start'] + $offset + 1;

                    $tables[$meta['type']][] = $row;
                }
            }
        }

        $result = $this->analyze($tables);
        $errors = array_merge($readErrors, $result['errors']);

        if (! array_filter($tables) && ! $readErrors) {
            $errors[] = 'Tidak ada data yang dapat dibaca. Pastikan baris pertama memakai judul kolom dari template.';
        }

        if ($errors) {
            session()->forget('import_token');
        } else {
            $token = Str::random(40);
            Storage::disk('local')->put("imports/{$token}.json", json_encode($tables, JSON_UNESCAPED_UNICODE));
            session(['import_token' => $token]);
        }

        return redirect()->route('portal.import')->with('import_report', [
            'errors'   => $errors,
            'warnings' => array_merge($notes, $result['warnings']),
            'summary'  => $result['summary'],
            'can_save' => ! $errors,
        ]);
    }

    /* ------------------------------------------------------------------
     | Langkah 2: konfirmasi dan simpan
     * ------------------------------------------------------------------ */

    public function commit(Request $request)
    {
        $token = session('import_token');

        if (! $token || ! preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return redirect()->route('portal.import')
                ->withErrors(['files' => 'Sesi import tidak ditemukan. Unggah dan periksa file lagi.']);
        }

        $path = "imports/{$token}.json";

        if (! Storage::disk('local')->exists($path)) {
            return redirect()->route('portal.import')
                ->withErrors(['files' => 'Data import sudah kedaluwarsa. Unggah dan periksa file lagi.']);
        }

        $tables = json_decode(Storage::disk('local')->get($path), true) ?: [];

        // Periksa ulang terhadap kondisi database saat ini
        $result = $this->analyze($tables);

        if ($result['errors']) {
            session()->forget('import_token');

            return redirect()->route('portal.import')
                ->withErrors(['files' => 'Data di sistem berubah sejak pemeriksaan. Unggah dan periksa file lagi.']);
        }

        $plan = $result['plan'];

        DB::transaction(function () use ($plan) {
            $now = now();

            // Mata kuliah (dicocokkan lewat kode_matkul)
            foreach ($plan['courses'] as $c) {
                $values = [
                    'study_program' => $c['program'],
                    'course_name'   => $c['name'],
                    'credits'       => $c['credits'],
                    'updated_at'    => $now,
                ];

                $exists = DB::table('courses')->where('course_code', $c['code'])->exists();

                if ($exists) {
                    DB::table('courses')->where('course_code', $c['code'])->update($values);
                } else {
                    DB::table('courses')->insert($values + [
                        'course_code' => $c['code'],
                        'created_at'  => $now,
                    ]);
                }
            }

            // Dosen (dicocokkan lewat email)
            $lecturerIds = [];

            foreach ($plan['lecturers'] as $l) {
                $id = DB::table('lecturers')->whereRaw('LOWER(email) = ?', [$l['email']])->value('id');

                $values = [
                    'name'          => $l['name'],
                    'study_program' => $l['program'],
                    'updated_at'    => $now,
                ];

                // Kolom opsional hanya diisi kalau ada isinya, supaya data lama tidak terhapus
                foreach (['institution', 'contact', 'nidn'] as $field) {
                    if ($l[$field] !== '') {
                        $values[$field] = $l[$field];
                    }
                }

                if ($id) {
                    if ($l['active'] !== null) {
                        $values['is_active'] = $l['active'];
                    }

                    DB::table('lecturers')->where('id', $id)->update($values);
                } else {
                    $id = DB::table('lecturers')->insertGetId($values + [
                        'email'      => $l['email'],
                        'is_active'  => $l['active'] ?? true,
                        'created_at' => $now,
                    ]);
                }

                $lecturerIds[$l['email']] = $id;
            }

            // Pengampu: daftar mata kuliah dosen yang tercantum diganti sesuai file
            foreach ($plan['pairs'] as $email => $codes) {
                $lecturerId = $lecturerIds[$email]
                    ?? DB::table('lecturers')->whereRaw('LOWER(email) = ?', [$email])->value('id');

                DB::table('course_lecturer')->where('lecturer_id', $lecturerId)->delete();

                foreach ($codes as $code) {
                    $courseId = DB::table('courses')->where('course_code', $code)->value('id');

                    DB::table('course_lecturer')->insert([
                        'course_id'   => $courseId,
                        'lecturer_id' => $lecturerId,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                }
            }
        });

        $ringkasan = collect($result['summary'])
            ->map(fn ($value, $label) => "{$label}: {$value}")
            ->implode(', ');

        \App\Support\ActivityLogger::audit($request, 'create', 'import', 'Impor data. ' . $ringkasan);

        Storage::disk('local')->delete($path);
        session()->forget('import_token');

        return redirect()->route('portal.import')
            ->with('success', 'Import selesai. ' . $ringkasan);
    }

    /* ------------------------------------------------------------------
     | Pembacaan file
     * ------------------------------------------------------------------ */

    /** @return array<int, array{label: string, rows: array}> */
    private function readFile($file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $name = $file->getClientOriginalName();

        if ($ext === 'csv' || $ext === 'txt') {
            return [['label' => $name, 'rows' => $this->readCsv($file->getRealPath())]];
        }

        $reader = IOFactory::createReader($ext === 'xls' ? 'Xls' : 'Xlsx');
        $reader->setReadDataOnly(true);
        $book = $reader->load($file->getRealPath());

        $sheets = [];

        foreach ($book->getWorksheetIterator() as $ws) {
            if (strtolower($ws->getTitle()) === 'petunjuk') {
                continue;
            }

            $sheets[] = [
                'label' => $name . ' / ' . $ws->getTitle(),
                'rows'  => $ws->toArray(null, true, false, false),
            ];
        }

        return $sheets;
    }

    private function readCsv(string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        // Excel versi Indonesia memakai titik koma, yang lain memakai koma
        $firstLine = strtok($content, "\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $rows = [];

        while (($row = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            $rows[] = $row;
        }

        fclose($stream);

        return $rows;
    }

    /** Cari baris header lalu tentukan jenis tabelnya. */
    private function classify(array $rows): ?array
    {
        foreach ($rows as $i => $row) {
            $cells = array_map(fn ($c) => $this->headerKey($c), $row);

            if (implode('', $cells) === '') {
                continue;
            }

            foreach (self::TABLES as $type => $def) {
                if (! array_diff($def['required'], $cells)) {
                    return ['type' => $type, 'header' => $cells, 'start' => $i + 1];
                }
            }

            return null;
        }

        return null;
    }

    private function headerKey(mixed $value): string
    {
        $value = (string) $value;
        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);
        $value = mb_strtolower(trim($value));

        return preg_replace('/[\s\-]+/u', '_', $value);
    }

    private function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_float($value) && floor($value) == $value) {
            $value = (int) $value;
        }

        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }

    /* ------------------------------------------------------------------
     | Pemeriksaan data (tidak menyimpan apa pun)
     * ------------------------------------------------------------------ */

    private function analyze(array $tables): array
    {
        $tables += array_fill_keys(array_keys(self::TABLES), []);

        $errors = [];
        $warnings = [];

        $at = fn (array $r) => ($r['_src'] ?? '?') . ', baris ' . ($r['_row'] ?? '?');
        $key = fn (string $v) => mb_strtolower(trim($v));

        // --- Program studi baku: dari sheet program_studi + yang sudah ada di sistem
        $prodi = [];

        foreach ($tables['program_studi'] as $r) {
            $name = $r['nama_prodi'] ?? '';
            if ($name !== '') {
                $prodi[$key($name)] ??= $name;
            }
        }

        $existing = DB::table('courses')->whereNotNull('study_program')->pluck('study_program')
            ->merge(DB::table('lecturers')->whereNotNull('study_program')->pluck('study_program'));

        foreach ($existing as $name) {
            $name = trim((string) $name);
            if ($name !== '') {
                $prodi[$key($name)] ??= $name;
            }
        }

        // --- Mata kuliah
        $existingCourses = [];

        foreach (DB::table('courses')->get(['course_code', 'study_program']) as $c) {
            $existingCourses[mb_strtoupper(trim((string) $c->course_code))] = (string) $c->study_program;
        }

        $courses = [];
        $newCourses = 0;
        $updatedCourses = 0;

        foreach ($tables['matkul'] as $r) {
            $code = $r['kode_matkul'] ?? '';
            $name = $r['nama_matkul'] ?? '';
            $sks = $r['sks'] ?? '';
            $program = $r['program_studi'] ?? '';

            if ($code === '' || $name === '' || $sks === '' || $program === '') {
                $errors[] = $at($r) . ': kode_matkul, nama_matkul, sks, dan program_studi wajib diisi.';
                continue;
            }

            if (! ctype_digit($sks) || (int) $sks < 1 || (int) $sks > 10) {
                $errors[] = $at($r) . ": sks '{$sks}' harus berupa angka 1 sampai 10.";
                continue;
            }

            if (! isset($prodi[$key($program)])) {
                $errors[] = $at($r) . ": program studi '{$program}' tidak dikenal. Tambahkan di sheet program_studi.";
                continue;
            }

            $ck = mb_strtoupper($code);

            if (isset($courses[$ck])) {
                $errors[] = $at($r) . ": kode_matkul '{$code}' muncul lebih dari sekali di file.";
                continue;
            }

            $canon = $prodi[$key($program)];
            $courses[$ck] = ['code' => $code, 'name' => $name, 'credits' => (int) $sks, 'program' => $canon];

            if (isset($existingCourses[$ck])) {
                $updatedCourses++;

                if ($key($existingCourses[$ck]) !== $key($canon)) {
                    $warnings[] = $at($r) . ": program studi matkul {$code} akan berubah dari '{$existingCourses[$ck]}' menjadi '{$canon}'.";
                }
            } else {
                $newCourses++;
            }
        }

        // --- Dosen
        $existingLecturers = [];

        foreach (DB::table('lecturers')->whereNotNull('email')->get(['email', 'study_program']) as $l) {
            $existingLecturers[mb_strtolower(trim((string) $l->email))] = (string) $l->study_program;
        }

        $lecturers = [];
        $newLecturers = 0;
        $updatedLecturers = 0;

        foreach ($tables['dosen'] as $r) {
            $name = $r['nama'] ?? '';
            $email = mb_strtolower($r['email_kampus'] ?? '');
            $program = $r['program_studi'] ?? '';

            if ($name === '' || $email === '' || $program === '') {
                $errors[] = $at($r) . ': nama, email_kampus, dan program_studi wajib diisi.';
                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = $at($r) . ": email_kampus '{$email}' tidak valid.";
                continue;
            }

            if (! isset($prodi[$key($program)])) {
                $errors[] = $at($r) . ": program studi '{$program}' tidak dikenal. Tambahkan di sheet program_studi.";
                continue;
            }

            if (isset($lecturers[$email])) {
                $errors[] = $at($r) . ": email_kampus '{$email}' muncul lebih dari sekali di file.";
                continue;
            }

            $raw = mb_strtolower($r['aktif'] ?? '');

            if ($raw === '') {
                $active = null; // dosen baru: aktif; dosen lama: status tidak diubah
            } elseif (in_array($raw, ['1', 'ya', 'y', 'aktif', 'true', 'yes'], true)) {
                $active = true;
            } elseif (in_array($raw, ['0', 'tidak', 't', 'nonaktif', 'false', 'no'], true)) {
                $active = false;
            } else {
                $errors[] = $at($r) . ": kolom aktif '{$raw}' tidak dikenal. Isi ya atau tidak (atau kosongkan).";
                continue;
            }

            $lecturers[$email] = [
                'name'        => $name,
                'email'       => $email,
                'program'     => $prodi[$key($program)],
                'institution' => $r['institusi'] ?? '',
                'contact'     => $r['kontak'] ?? '',
                'nidn'        => $r['nidn'] ?? '',
                'active'      => $active,
            ];

            if (isset($existingLecturers[$email])) {
                $updatedLecturers++;
            } else {
                $newLecturers++;
            }
        }

        // --- Pengampu
        $lecturerProgram = [];

        foreach ($existingLecturers as $email => $program) {
            $lecturerProgram[$email] = $key($program);
        }
        foreach ($lecturers as $email => $l) {
            $lecturerProgram[$email] = $key($l['program']);
        }

        $courseProgram = [];

        foreach ($existingCourses as $code => $program) {
            $courseProgram[$code] = $key($program);
        }
        foreach ($courses as $code => $c) {
            $courseProgram[$code] = $key($c['program']);
        }

        $pairs = [];

        foreach ($tables['pengampu'] as $r) {
            $email = mb_strtolower($r['email_dosen'] ?? '');
            $code = $r['kode_matkul'] ?? '';

            if ($email === '' || $code === '') {
                $errors[] = $at($r) . ': email_dosen dan kode_matkul wajib diisi.';
                continue;
            }

            $ck = mb_strtoupper($code);

            if (! isset($lecturerProgram[$email])) {
                $errors[] = $at($r) . ": dosen dengan email '{$email}' tidak ada di sheet dosen maupun di sistem.";
                continue;
            }

            if (! isset($courseProgram[$ck])) {
                $errors[] = $at($r) . ": kode_matkul '{$code}' tidak ada di sheet matkul maupun di sistem.";
                continue;
            }

            if ($lecturerProgram[$email] !== $courseProgram[$ck]) {
                $errors[] = $at($r) . ": program studi dosen '{$email}' dan matkul '{$code}' tidak sama.";
                continue;
            }

            if (isset($pairs[$email][$ck])) {
                $warnings[] = $at($r) . ": pasangan {$email} dan {$code} muncul lebih dari sekali, diabaikan.";
                continue;
            }

            $pairs[$email][$ck] = $code;
        }

        $totalPairs = 0;

        foreach ($pairs as $email => $list) {
            $totalPairs += count($list);

            if (count($list) > self::MAX_COURSES_PER_LECTURER) {
                $errors[] = "Dosen {$email} mengampu " . count($list) . ' mata kuliah (maksimal ' . self::MAX_COURSES_PER_LECTURER . ').';
            }
        }

        return [
            'errors'   => $errors,
            'warnings' => $warnings,
            'summary'  => [
                'Mata kuliah baru'                      => $newCourses,
                'Mata kuliah diperbarui'                => $updatedCourses,
                'Dosen baru'                            => $newLecturers,
                'Dosen diperbarui'                      => $updatedLecturers,
                'Dosen dengan daftar matkul diganti'    => count($pairs),
                'Pasangan dosen-matkul'                 => $totalPairs,
            ],
            'plan'     => [
                'courses'   => array_values($courses),
                'lecturers' => array_values($lecturers),
                'pairs'     => $pairs,
            ],
        ];
    }
}
