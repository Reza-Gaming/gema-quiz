<?php

namespace App\Services;

use App\Models\Quiz;

class WordQuestionTemplate
{
    public function build(Quiz $quiz): string
    {
        $body = '';

        $body .= $this->exampleQuestion([
            '1. Ibu kota Indonesia adalah ...',
            'A. Bandung',
            'B. Jakarta',
            'C. Surabaya',
            'D. Medan',
            'Jawaban B',
        ]);

        $body .= $this->exampleQuestion([
            '2. Jelaskan proses fotosintesis.',
        ]);

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" ' .
            'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<w:body>' . $body .
            '<w:sectPr>' .
            '<w:pgSz w:w="11906" w:h="16838"/>' .
            '<w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="708" w:footer="708" w:gutter="0"/>' .
            '</w:sectPr>' .
            '</w:body></w:document>';

        return DocxFile::create([
            '[Content_Types].xml'         => $this->contentTypesXml(),
            '_rels/.rels'                 => $this->rootRelationshipsXml(),
            'docProps/core.xml'           => $this->corePropertiesXml(),
            'docProps/app.xml'            => $this->appPropertiesXml(),
            'word/document.xml'           => $documentXml,
            'word/styles.xml'             => $this->stylesXml(),
            'word/_rels/document.xml.rels' => $this->documentRelationshipsXml(),
        ]);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function exampleQuestion(array $lines): string
    {
        $paragraphs = '';

        foreach ($lines as $line) {
            $paragraphs .= $this->paragraph($line, [
                'size'       => 21,
                'spaceAfter' => 40,
            ]);
        }

        return $paragraphs . $this->paragraph('', ['spaceAfter' => 80]);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function paragraph(string $text, array $options = []): string
    {
        $paragraphProperties = '<w:pPr>';

        if (! empty($options['keepNext'])) {
            $paragraphProperties .= '<w:keepNext/>';
        }

        if (! empty($options['border'])) {
            $paragraphProperties .= '<w:pBdr>';

            foreach (['top', 'left', 'bottom', 'right'] as $side) {
                $paragraphProperties .= '<w:' . $side . ' w:val="single" w:sz="6" w:space="6" w:color="' . $options['border'] . '"/>';
            }

            $paragraphProperties .= '</w:pBdr>';
        }

        if (! empty($options['shading'])) {
            $paragraphProperties .= '<w:shd w:val="clear" w:color="auto" w:fill="' . $options['shading'] . '"/>';
        }

        $paragraphProperties .= '<w:spacing w:after="' . ($options['spaceAfter'] ?? 120) . '"';

        if (isset($options['spaceBefore'])) {
            $paragraphProperties .= ' w:before="' . $options['spaceBefore'] . '"';
        }

        $paragraphProperties .= '/>';

        if (! empty($options['align'])) {
            $paragraphProperties .= '<w:jc w:val="' . $options['align'] . '"/>';
        }

        $paragraphProperties .= '</w:pPr>';

        return '<w:p>' . $paragraphProperties .
            '<w:r>' . $this->runProperties($options) . $this->runContent($text) . '</w:r>' .
            '</w:p>';
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function runProperties(array $options): string
    {
        $properties = '<w:rPr>';

        if (! empty($options['font'])) {
            $properties .= '<w:rFonts w:ascii="' . $options['font'] . '" w:hAnsi="' . $options['font'] . '" w:cs="' . $options['font'] . '"/>';
        }

        if (! empty($options['bold'])) {
            $properties .= '<w:b/><w:bCs/>';
        }

        if (! empty($options['italic'])) {
            $properties .= '<w:i/><w:iCs/>';
        }

        if (! empty($options['color'])) {
            $properties .= '<w:color w:val="' . $options['color'] . '"/>';
        }

        if (! empty($options['size'])) {
            $properties .= '<w:sz w:val="' . $options['size'] . '"/><w:szCs w:val="' . $options['size'] . '"/>';
        }

        $properties .= '</w:rPr>';

        return $properties;
    }

    private function runContent(string $text): string
    {
        $parts = preg_split('/\R/u', $text) ?: [$text];
        $content = '';

        foreach ($parts as $index => $part) {
            if ($index > 0) {
                $content .= '<w:br/>';
            }

            $content .= '<w:t xml:space="preserve">' . $this->escape($part) . '</w:t>';
        }

        return $content;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
            '<Default Extension="xml" ContentType="application/xml"/>' .
            '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>' .
            '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>' .
            '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>' .
            '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>' .
            '</Types>';
    }

    private function rootRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>' .
            '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>' .
            '</Relationships>';
    }

    private function documentRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
            '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">' .
            '<w:docDefaults>' .
            '<w:rPrDefault><w:rPr>' .
            '<w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:eastAsia="Calibri" w:cs="Calibri"/>' .
            '<w:sz w:val="22"/><w:szCs w:val="22"/>' .
            '</w:rPr></w:rPrDefault>' .
            '<w:pPrDefault><w:pPr><w:spacing w:after="120" w:line="276" w:lineRule="auto"/></w:pPr></w:pPrDefault>' .
            '</w:docDefaults>' .
            '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>' .
            '</w:styles>';
    }

    private function corePropertiesXml(): string
    {
        $timestamp = now()->toIso8601String();

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" ' .
            'xmlns:dc="http://purl.org/dc/elements/1.1/" ' .
            'xmlns:dcterms="http://purl.org/dc/terms/" ' .
            'xmlns:dcmitype="http://purl.org/dc/dcmitype/" ' .
            'xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">' .
            '<dc:title>Template Import Soal Word</dc:title>' .
            '<dc:creator>SMKS GEMA BANGSA</dc:creator>' .
            '<cp:lastModifiedBy>SMKS GEMA BANGSA</cp:lastModifiedBy>' .
            '<dcterms:created xsi:type="dcterms:W3CDTF">' . $timestamp . '</dcterms:created>' .
            '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $timestamp . '</dcterms:modified>' .
            '</cp:coreProperties>';
    }

    private function appPropertiesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" ' .
            'xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">' .
            '<Application>SMKS GEMA BANGSA Quiz Platform</Application>' .
            '</Properties>';
    }
}
