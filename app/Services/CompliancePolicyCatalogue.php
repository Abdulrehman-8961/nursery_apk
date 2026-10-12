<?php

namespace App\Services;

use App\Models\CompliancePolicy;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class CompliancePolicyCatalogue
{
    public function seedForNursery(int $nurseryId, ?int $userId = null): void
    {
        foreach ($this->templates() as $template) {
            CompliancePolicy::firstOrCreate(
                ['nursery_id' => $nurseryId, 'slug' => Str::slug($template['title'])],
                [
                    'category' => $template['category'],
                    'title' => $template['title'],
                    'content' => ['text' => $template['content']],
                    'version' => '1.0',
                    'effective_date' => config('compliance_policies.effective_date'),
                    'last_reviewed_at' => config('compliance_policies.last_reviewed_at'),
                    'next_review_at' => config('compliance_policies.next_review_at'),
                    'status' => 'current',
                    'is_applicable' => true,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]
            );
        }
    }

    public function templates(): array
    {
        $templates = [];
        $fallbacks = config('compliance_policies.fallbacks', []);

        foreach (config('compliance_policies.categories', []) as $category => $definition) {
            $sourcePolicies = $this->extractPolicies($definition['source'], $definition['policies']);
            foreach ($definition['policies'] as $title) {
                $content = $sourcePolicies[$title] ?? $fallbacks[$title] ?? null;
                if (!$content) {
                    throw new RuntimeException("Policy template content is missing for {$title}.");
                }
                $templates[] = compact('category', 'title', 'content');
            }
        }

        return $templates;
    }

    private function extractPolicies(string $filename, array $titles): array
    {
        $path = base_path('requirements/03_compliance_policies/' . $filename);
        if (!File::exists($path)) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }

        try {
            $xml = $zip->getFromName('word/document.xml');
        } finally {
            $zip->close();
        }

        if (!$xml) {
            return [];
        }

        $document = new DOMDocument();
        $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS);
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = [];
        foreach ($xpath->query('//w:body//w:p') as $paragraph) {
            $parts = [];
            foreach ($xpath->query('.//w:t', $paragraph) as $textNode) {
                $parts[] = $textNode->textContent;
            }
            $text = trim(implode('', $parts));
            if ($text === '') {
                continue;
            }
            $isList = $xpath->query('./w:pPr/w:numPr', $paragraph)->length > 0;
            $paragraphs[] = ['text' => $text, 'is_list' => $isList];
        }

        $positions = [];
        foreach ($titles as $title) {
            foreach ($paragraphs as $index => $paragraph) {
                if ($paragraph['text'] === $title && (($paragraphs[$index + 1]['text'] ?? null) === 'Purpose')) {
                    $positions[$title] = $index;
                    break;
                }
            }
        }

        $output = [];
        foreach ($titles as $title) {
            if (!array_key_exists($title, $positions)) {
                continue;
            }
            $start = $positions[$title] + 1;
            $laterPositions = array_filter($positions, fn (int $index) => $index > $positions[$title]);
            $end = $laterPositions ? min($laterPositions) : count($paragraphs);
            $lines = [];
            for ($index = $start; $index < $end; $index++) {
                $text = $paragraphs[$index]['text'];
                if ($text === 'Review Information') {
                    break;
                }
                $lines[] = ($paragraphs[$index]['is_list'] ? '- ' : '') . $text;
            }
            $output[$title] = trim(implode("\n", $lines));
        }

        return $output;
    }
}
