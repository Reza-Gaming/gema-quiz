<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class WordQuestionImporter
{
    public const DEFAULT_SCORE = 10.0;

    private const MAX_QUESTIONS = 500;

    private const MAX_SCORE = 1000.0;

    /**
     * @return array{questions: array<int, array<string, mixed>>, errors: array<int, string>}
     */
    public function parse(string $path): array
    {
        $documentXml = DocxFile::readEntry($path, 'word/document.xml');

        if ($documentXml === null) {
            return [
                'questions' => [],
                'errors'    => ['File Word tidak dapat dibaca. Pastikan file berformat .docx (Word 2007 atau lebih baru), bukan .doc lama.'],
            ];
        }

        // Baca relasi dokumen untuk mencocokkan rId gambar ke file media di Word
        $relationshipsXml = DocxFile::readEntry($path, 'word/_rels/document.xml.rels') ?? '';
        $imageMap = $this->extractImageRelations($relationshipsXml);

        // Ekstrak file media dari arsip docx dan simpan sementara ke public storage
        $savedImages = $this->extractAndStoreMediaFiles($path, $imageMap);

        try {
            $items = $this->extractParagraphsAndDrawings($documentXml, $savedImages);
        } catch (Throwable $exception) {
            return [
                'questions' => [],
                'errors'    => ['Isi dokumen Word tidak valid: ' . $exception->getMessage()],
            ];
        }

        if ($items === []) {
            return [
                'questions' => [],
                'errors'    => ['Dokumen Word tidak berisi teks soal yang dapat dibaca.'],
            ];
        }

        return $this->parseItems($items);
    }

    /**
     * Ekstrak relasi rId => target path gambar dari word/_rels/document.xml.rels
     *
     * @return array<string, string>
     */
    private function extractImageRelations(string $relsXml): array
    {
        if (trim($relsXml) === '') {
            return [];
        }

        $document = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($relsXml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded) {
            return [];
        }

        $map = [];
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('rel', 'http://schemas.openxmlformats.org/package/2006/relationships');

        $nodes = $xpath->query('//rel:Relationship');
        if ($nodes !== false) {
            foreach ($nodes as $node) {
                if (! $node instanceof DOMElement) {
                    continue;
                }
                $id = $node->getAttribute('Id');
                $target = $node->getAttribute('Target');
                $type = $node->getAttribute('Type');

                if (str_contains($type, 'image') || preg_match('/\.(png|jpe?g|gif|webp|bmp)$/i', $target)) {
                    // Normalisasi path target, biasanya berupa "media/image1.png" atau "../media/image1.png"
                    $normalizedTarget = ltrim(str_replace(['../', '\\'], ['', '/'], $target), '/');
                    if (! str_starts_with($normalizedTarget, 'word/')) {
                        $normalizedTarget = 'word/' . ltrim($normalizedTarget, '/');
                    }
                    $map[$id] = $normalizedTarget;
                }
            }
        }

        return $map;
    }

    /**
     * Ekstrak file media dari arsip docx dan simpan ke disk public/questions/import
     *
     * @param array<string, string> $imageMap
     * @return array<string, string> rId => storage_relative_path
     */
    private function extractAndStoreMediaFiles(string $path, array $imageMap): array
    {
        if ($imageMap === []) {
            return [];
        }

        $allEntries = DocxFile::readAllEntries($path);
        $saved = [];

        foreach ($imageMap as $rId => $entryPath) {
            $normalizedTarget = ltrim(str_replace('\\', '/', $entryPath), '/');

            // Cari binary image di allEntries
            $content = $allEntries[$normalizedTarget] ?? null;
            if ($content === null) {
                // Coba variasi tanpa awalan word/
                $sub = preg_replace('#^word/#', '', $normalizedTarget);
                $content = $allEntries[$sub] ?? null;
            }

            if ($content !== null) {
                $ext = pathinfo($normalizedTarget, PATHINFO_EXTENSION) ?: 'png';
                $filename = 'imported_' . Str::random(24) . '.' . strtolower($ext);
                $storagePath = 'questions/' . $filename;

                Storage::disk('public')->put($storagePath, $content);
                $saved[$rId] = $storagePath;
            }
        }

        return $saved;
    }

    /**
     * @param array<string, string> $savedImages
     * @return array<int, array{type: 'text'|'image', value: string}>
     */
    private function extractParagraphsAndDrawings(string $documentXml, array $savedImages): array
    {
        $document = new DOMDocument();

        $previousUseErrors = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($documentXml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseErrors);

        if (! $loaded) {
            throw new RuntimeException('struktur XML dokumen rusak.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
        $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $xpath->registerNamespace('v', 'urn:schemas-microsoft-com:vml');

        $paragraphs = $xpath->query('//w:body//w:p');

        if ($paragraphs === false) {
            throw new RuntimeException('paragraf dokumen tidak ditemukan.');
        }

        $items = [];

        foreach ($paragraphs as $paragraph) {
            if (! $paragraph instanceof DOMElement) {
                continue;
            }

            // Ekstrak teks paragraf
            $text = '';
            $fragments = $xpath->query('.//w:t | .//w:tab | .//w:br | .//w:cr', $paragraph);
            if ($fragments !== false) {
                foreach ($fragments as $fragment) {
                    $text .= match ($fragment->localName) {
                        't'   => $fragment->textContent,
                        'tab' => ' ',
                        default => "\n",
                    };
                }
            }

            $text = $this->normalizeLine($text);

            if ($text !== '') {
                foreach (preg_split('/\R/u', $text) ?: [] as $part) {
                    $part = $this->normalizeLine($part);
                    if ($part !== '') {
                        $items[] = ['type' => 'text', 'value' => $part];
                    }
                }
            }

            // Ekstrak gambar di dalam paragraf ini (DrawingML blip atau VML imagedata)
            $blips = $xpath->query('.//a:blip[@r:embed] | .//v:imagedata[@r:id]', $paragraph);
            if ($blips !== false) {
                foreach ($blips as $blip) {
                    if (! $blip instanceof DOMElement) {
                        continue;
                    }
                    $rId = $blip->getAttribute('r:embed');
                    if ($rId === '') {
                        $rId = $blip->getAttribute('r:id');
                    }

                    if ($rId !== '' && isset($savedImages[$rId])) {
                        $items[] = ['type' => 'image', 'value' => $savedImages[$rId]];
                    }
                }
            }
        }

        return $items;
    }

    /**
     * @param  array<int, array{type: 'text'|'image', value: string}>  $items
     * @return array{questions: array<int, array<string, mixed>>, errors: array<int, string>}
     */
    private function parseItems(array $items): array
    {
        $questions = [];
        $errors = [];
        $current = null;

        $hasExplicitMarkers = false;

        foreach ($items as $item) {
            if ($item['type'] === 'text' && preg_match('/^soal(?:\s+(?:ke|no\.?))?\s*[-–]?\s*\d+\b/iu', $item['value'])) {
                $hasExplicitMarkers = true;
                break;
            }
        }

        foreach ($items as $index => $item) {
            $lineNumber = $index + 1;

            if ($item['type'] === 'image') {
                if ($current !== null) {
                    // Simpan path gambar ke soal aktif
                    if (empty($current['image_path'])) {
                        $current['image_path'] = $item['value'];
                    }
                }
                continue;
            }

            $line = $item['value'];
            $start = $this->matchQuestionStart($line, $hasExplicitMarkers);

            if ($start !== null) {
                if ($current !== null) {
                    $finished = $this->finalizeQuestion($current, $errors);
                    if ($finished !== null) {
                        $questions[] = $finished;
                    }
                }

                if (count($questions) >= self::MAX_QUESTIONS) {
                    $errors[] = 'Dokumen berisi lebih dari ' . self::MAX_QUESTIONS . ' soal. Impor dibatasi agar proses tetap cepat.';
                    $current = null;
                    break;
                }

                $current = [
                    'number'             => $start['number'],
                    'line'               => $lineNumber,
                    'type'               => null,
                    'score_weight'       => null,
                    'question_text'      => $start['text'],
                    'image_path'         => null,
                    'options'            => [],
                    'correct_raw'        => null,
                    'grading_guidelines' => null,
                ];

                continue;
            }

            if ($current === null) {
                continue;
            }

            if (preg_match('/^tipe(?:\s+soal)?\s*[:=\-–]\s*(.+)$/iu', $line, $matches)) {
                $type = $this->normalizeType($matches[1]);
                if ($type === null) {
                    $errors[] = "Soal {$current['number']} (baris {$lineNumber}): tipe soal '{$matches[1]}' tidak dikenali. Gunakan PG atau Esai.";
                } else {
                    $current['type'] = $type;
                }
                continue;
            }

            if (preg_match('/^bobot(?:\s+(?:poin|skor|nilai))?\s*[:=\-–]\s*(.+)$/iu', $line, $matches)) {
                $score = $this->parseScore($matches[1]);
                if ($score === null) {
                    $errors[] = "Soal {$current['number']} (baris {$lineNumber}): bobot '{$matches[1]}' tidak valid. Gunakan angka, contoh 10.";
                } else {
                    $current['score_weight'] = $score;
                }
                continue;
            }

            if (preg_match('/^(?:kunci|jawaban)(?:\s+jawaban)?\s*[:=\-–]?\s*(.+)$/iu', $line, $matches)) {
                $answer = trim($matches[1]);
                if ($answer !== '') {
                    if ($current['options'] !== [] || $current['type'] === 'multiple_choice') {
                        $current['correct_raw'] = $answer;
                    } else {
                        $current['grading_guidelines'] = $this->appendText($current['grading_guidelines'], $answer);
                    }
                    continue;
                }
            }

            if (preg_match('/^panduan(?:\s+(?:penilaian|jawaban|koreksi))?\s*[:=\-–]\s*(.*)$/iu', $line, $matches)) {
                $current['grading_guidelines'] = $this->appendText($current['grading_guidelines'], $matches[1]);
                continue;
            }

            if (preg_match('/^pertanyaan(?:\s+soal)?\s*[:=\-–]\s*(.*)$/iu', $line, $matches)) {
                $current['question_text'] = $this->appendText($current['question_text'], $matches[1]);
                continue;
            }

            // Opsi jawaban A, B, C, D, ...
            if ($current['type'] !== 'essay' && $this->matchOption($line, $label, $optionText)) {
                if (isset($current['options'][$label])) {
                    $current['options'][$label] = $this->appendText($current['options'][$label], $optionText);
                } else {
                    $current['options'][$label] = $optionText;
                }
                continue;
            }

            if ($current['type'] !== 'essay' && $current['options'] !== []) {
                $lastLabel = array_key_last($current['options']);
                $current['options'][$lastLabel] = $this->appendText($current['options'][$lastLabel], $line);
            } else {
                // Jika teks berupa garis titik-titik jawaban esai (misal: "..................."), abaikan
                if (preg_match('/^\.{4,}$/', trim($line))) {
                    continue;
                }
                $current['question_text'] = $this->appendText($current['question_text'], $line);
            }
        }

        if ($current !== null) {
            $finished = $this->finalizeQuestion($current, $errors);
            if ($finished !== null) {
                $questions[] = $finished;
            }
        }

        if ($questions === [] && $errors === []) {
            $errors[] = 'Tidak ada soal yang terbaca. Pastikan setiap soal diawali nomor urut, misalnya "1. ...", "2. ...".';
        }

        return compact('questions', 'errors');
    }

    /**
     * @return array{number: int, text: string}|null
     */
    private function matchQuestionStart(string $line, bool $hasExplicitMarkers): ?array
    {
        if (preg_match('/^soal(?:\s+(?:ke|no\.?))?\s*[-–]?\s*(\d+)[\s.:;\-–)]*(.*)$/iu', $line, $matches)) {
            return [
                'number' => (int) $matches[1],
                'text'   => trim($matches[2]),
            ];
        }

        if (! $hasExplicitMarkers && preg_match('/^(\d+)[\s.:;\-–)]+(.*)$/u', $line, $matches)) {
            return [
                'number' => (int) $matches[1],
                'text'   => trim($matches[2]),
            ];
        }

        return null;
    }

    private function matchOption(string $line, ?string &$label, ?string &$text): bool
    {
        if (preg_match('/^([A-Fa-f])[\s.:;\-–)]+(.*)$/u', $line, $matches)) {
            $label = strtoupper($matches[1]);
            $text = trim($matches[2]);

            return true;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $question
     * @param  array<int, string>    $errors
     * @return array<string, mixed>|null
     */
    private function finalizeQuestion(array $question, array &$errors): ?array
    {
        $number = $question['number'];
        $line = $question['line'];
        $questionText = trim((string) $question['question_text']);
        $type = $question['type'];
        $options = $question['options'];
        $imagePath = $question['image_path'] ?? null;

        if ($questionText === '') {
            $errors[] = "Soal {$number} (baris {$line}): teks pertanyaan masih kosong.";

            return null;
        }

        if ($type === null) {
            $type = $options !== [] ? 'multiple_choice' : 'essay';
        }

        $score = $question['score_weight'] ?? self::DEFAULT_SCORE;

        if ($score < 0.1 || $score > self::MAX_SCORE) {
            $errors[] = "Soal {$number} (baris {$line}): bobot harus antara 0,1 dan " . self::MAX_SCORE . '.';

            return null;
        }

        if ($type === 'multiple_choice') {
            if (count($options) < 2) {
                $errors[] = "Soal {$number} (baris {$line}): soal PG harus memiliki minimal 2 opsi jawaban (A, B, C, ...).";

                return null;
            }

            $correctRaw = trim((string) $question['correct_raw']);

            if ($correctRaw === '') {
                $errors[] = "Soal {$number} (baris {$line}): jawaban belum diisi. Tambahkan baris seperti \"Jawaban B\".";

                return null;
            }

            $correctLabel = $this->resolveCorrectLabel($correctRaw, $options);

            if ($correctLabel === null) {
                $errors[] = "Soal {$number} (baris {$line}): kunci \"{$correctRaw}\" tidak cocok dengan opsi yang tersedia.";

                return null;
            }

            ksort($options);
            $optionList = [];

            foreach ($options as $lbl => $optionText) {
                $optionText = trim((string) $optionText);

                if ($optionText === '') {
                    $errors[] = "Soal {$number} (baris {$line}): opsi {$lbl} masih kosong.";

                    return null;
                }

                $optionList[] = [
                    'label'      => $lbl,
                    'text'       => $optionText,
                    'is_correct' => $lbl === $correctLabel,
                ];
            }

            return [
                'number'             => $number,
                'type'               => 'multiple_choice',
                'question_text'      => $questionText,
                'image_path'         => $imagePath,
                'score_weight'       => round((float) $score, 2),
                'grading_guidelines' => null,
                'options'            => $optionList,
                'correct_label'      => $correctLabel,
            ];
        }

        return [
            'number'             => $number,
            'type'               => 'essay',
            'question_text'      => $questionText,
            'image_path'         => $imagePath,
            'score_weight'       => round((float) $score, 2),
            'grading_guidelines' => trim((string) $question['grading_guidelines']) ?: null,
            'options'            => [],
            'correct_label'      => null,
        ];
    }

    /**
     * @param  array<string, string>  $options
     */
    private function resolveCorrectLabel(string $raw, array $options): ?string
    {
        $raw = trim($raw);

        if (preg_match('/^([A-Fa-f])(?:\b|[.)])/u', $raw, $matches)) {
            $label = strtoupper($matches[1]);

            if (isset($options[$label])) {
                return $label;
            }
        }

        $normalized = mb_strtolower(trim($raw, " \t\n\r\0\x0B.:;-–"));

        foreach ($options as $label => $text) {
            if (mb_strtolower(trim((string) $text)) === $normalized) {
                return $label;
            }
        }

        return null;
    }

    private function normalizeType(string $value): ?string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/[^a-z ]+/', ' ', $value) ?? $value;
        $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);

        if ($value === 'pg' || $value === 'mc' || str_contains($value, 'pilihan ganda') || str_contains($value, 'multiple')) {
            return 'multiple_choice';
        }

        if (str_contains($value, 'esai') || str_contains($value, 'esay') || str_contains($value, 'essay') || str_contains($value, 'uraian')) {
            return 'essay';
        }

        return null;
    }

    private function parseScore(string $value): ?float
    {
        $value = str_replace(',', '.', $value);

        if (! preg_match('/\d+(?:\.\d+)?/', $value, $matches)) {
            return null;
        }

        $score = (float) $matches[0];

        if ($score < 0.1 || $score > self::MAX_SCORE) {
            return null;
        }

        return round($score, 2);
    }

    private function appendText(?string $existing, ?string $addition): string
    {
        $existing = trim((string) $existing);
        $addition = trim((string) $addition);

        if ($addition === '') {
            return $existing;
        }

        if ($existing === '') {
            return $addition;
        }

        return $existing . "\n" . $addition;
    }

    private function normalizeLine(string $text): string
    {
        $text = str_replace(["\u{00A0}", "\u{200B}", "\u{FEFF}", "\r"], [' ', '', '', ''], $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;

        return trim($text);
    }
}
