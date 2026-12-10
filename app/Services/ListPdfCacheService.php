<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use iio\libmergepdf\Driver\TcpdiDriver;
use iio\libmergepdf\Merger;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Builds and caches Graduands / Best Students PDF reports on disk.
 *
 * Full (unfiltered) reports are pre-warmed for near-instant downloads.
 * Filtered reports are generated once per filter set + data version, then reused.
 */
class ListPdfCacheService
{
    public const TYPE_GRADUANDS = 'graduands';

    public const TYPE_BEST_STUDENTS = 'best-students';

    public const TYPE_BEST_OVERALL = 'best-students-overall';

    public const TYPE_BEST_KIZUMBI = 'best-students-kizumbi';

    public const TYPE_BEST_LEADERSHIP_SPORTS = 'best-students-leadership-sports';

    /** Rows per DomPDF pass — keeps peak memory low on shared hosts. */
    protected const PDF_CHUNK_SIZE = 150;

    /**
     * Filename of the prepared graduation booklet under storage/app/graduation/static/.
     * Update this constant next ceremony if the booklet filename changes.
     */
    protected const STATIC_GRADUANDS_PDF = 'KITABU MAHAFALI 12 TAREHE 10 DESEMBA 2026.pdf';

    /**
     * Return a cached PDF download, generating the file on cache miss.
     *
     * Cache hits skip DomPDF and student-list work — only a file serve.
     */
    public function download(string $type, Request $request, GraduationData $data): BinaryFileResponse
    {
        $filters = $this->normalizeFilters($request);
        $meta = $this->metaFor($type);
        // PDF download link always resolves to this hashed cache path.
        $path = $this->cachePath($type, $filters);

        // When the prepared booklet exists at storage/app/graduation/static/,
        // serve it directly for the unfiltered Graduands PDF download.
        if ($type === self::TYPE_GRADUANDS && $this->filtersAreEmpty($filters)) {
            $static = $this->staticGraduandsPdfPath();
            if (is_file($static)) {
                return response()->download($static, basename($static), [
                    'Content-Type' => 'application/pdf',
                    'Cache-Control' => 'private, max-age=300',
                ]);
            }
        }

        if (! is_file($path)) {
            $this->raiseLimits();
            $rows = $this->rowsFor($type, $data, $filters);
            $this->writePdf($path, $meta, $rows, $filters);
        }

        return response()->download($path, $meta['filename'], [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Full path to the prepared graduation booklet PDF.
     */
    protected function staticGraduandsPdfPath(): string
    {
        return storage_path('app/graduation/static/'.self::STATIC_GRADUANDS_PDF);
    }

    /**
     * @param  array{q: string, level: string, programme: string, year: string}  $filters
     */
    protected function filtersAreEmpty(array $filters): bool
    {
        return ($filters['q'] ?? '') === ''
            && ($filters['level'] ?? '') === ''
            && ($filters['programme'] ?? '') === ''
            && ($filters['year'] ?? '') === '';
    }

    /**
     * Pre-generate the full (unfiltered) PDFs used by most taps.
     *
     * @return array<string, string> map of type => absolute file path
     */
    public function warmFullReports(GraduationData $data): array
    {
        $this->raiseLimits();
        $built = [];

        // Best students first (small) so a memory failure on graduands still leaves one cache.
        foreach ([
            self::TYPE_BEST_STUDENTS,
            self::TYPE_BEST_OVERALL,
            self::TYPE_BEST_KIZUMBI,
            self::TYPE_BEST_LEADERSHIP_SPORTS,
            self::TYPE_GRADUANDS,
        ] as $type) {
            $filters = $this->normalizeFilters(new Request());
            $rows = $this->rowsFor($type, $data, $filters);
            $meta = $this->metaFor($type);
            $path = $this->cachePath($type, $filters);
            $stable = $this->stableFullPath($type);

            if ($type === self::TYPE_GRADUANDS && is_file($this->staticGraduandsPdfPath())) {
                $static = $this->staticGraduandsPdfPath();
                File::ensureDirectoryExists(dirname($path));
                File::copy($static, $path);
                File::ensureDirectoryExists(dirname($stable));
                File::copy($static, $stable);
            } else {
                $this->writePdf($path, $meta, $rows, $filters);
                File::ensureDirectoryExists(dirname($stable));
                File::copy($path, $stable);
            }

            $built[$type] = $stable;
        }

        return $built;
    }

    /**
     * Delete all cached PDFs (call after bulk student imports).
     */
    public function clear(): void
    {
        $root = $this->cacheRoot();
        if (is_dir($root)) {
            File::deleteDirectory($root);
        }
        File::ensureDirectoryExists($root);
    }

    /**
     * @return array{q: string, level: string, programme: string, year: string}
     */
    public function normalizeFilters(Request $request): array
    {
        return [
            'q' => Str::lower(trim((string) $request->query('q', ''))),
            'level' => trim((string) $request->query('level', '')),
            'programme' => trim((string) $request->query('programme', '')),
            'year' => trim((string) $request->query('year', '')),
        ];
    }

    /**
     * Data version changes when list JSON files change, invalidating old cache keys.
     */
    public function dataVersion(): string
    {
        $paths = [
            storage_path('app/graduation/graduands.json'),
            storage_path('app/graduation/best-students.json'),
        ];

        $stamp = '0';
        foreach ($paths as $path) {
            if (is_file($path)) {
                $stamp .= '-'.filemtime($path);
            }
        }

        return $stamp;
    }

    protected function cacheRoot(): string
    {
        return storage_path('app/graduation/pdf-cache');
    }

    /**
     * Stable public-ish path for the full unfiltered report (easy CDN/sync target).
     */
    protected function stableFullPath(string $type): string
    {
        $names = [
            self::TYPE_BEST_STUDENTS => 'mocu-best-students.pdf',
            self::TYPE_BEST_OVERALL => 'mocu-best-students-overall.pdf',
            self::TYPE_BEST_KIZUMBI => 'mocu-best-students-kizumbi.pdf',
            self::TYPE_BEST_LEADERSHIP_SPORTS => 'mocu-best-students-leadership-sports.pdf',
            self::TYPE_GRADUANDS => 'mocu-graduands.pdf',
        ];
        $name = $names[$type] ?? 'mocu-report.pdf';

        return $this->cacheRoot().DIRECTORY_SEPARATOR.'full'.DIRECTORY_SEPARATOR.$name;
    }

    /**
     * @param  array{q: string, level: string, programme: string, year: string}  $filters
     */
    protected function cachePath(string $type, array $filters): string
    {
        $key = hash('sha256', json_encode([
            'type' => $type,
            'filters' => $filters,
            'version' => $this->dataVersion(),
        ], JSON_THROW_ON_ERROR));

        $dir = $this->cacheRoot().DIRECTORY_SEPARATOR.$type;

        return $dir.DIRECTORY_SEPARATOR.$key.'.pdf';
    }

    /**
     * @param  array{q: string, level: string, programme: string, year: string}  $filters
     */
    protected function rowsFor(string $type, GraduationData $data, array $filters): Collection
    {
        if ($type === self::TYPE_GRADUANDS) {
            $source = $data->graduands();
        } elseif ($type === self::TYPE_BEST_OVERALL) {
            $source = $data->overallBestStudents();
        } elseif ($type === self::TYPE_BEST_KIZUMBI) {
            $source = $data->kizumbiBestStudents();
        } elseif ($type === self::TYPE_BEST_LEADERSHIP_SPORTS) {
            $source = $data->leadershipSportsBestStudents();
        } else {
            $source = $data->mainCampusBestStudents();
        }

        return $this->filterPeople($source, $filters);
    }

    /**
     * @return array{title: string, eventTitle: string, sectionTitle: string, filename: string, showYear: bool, showAward: bool}
     */
    protected function metaFor(string $type): array
    {
        return match ($type) {
            self::TYPE_BEST_STUDENTS => [
                'title' => 'Best Students Report',
                'eventTitle' => 'Graduation Ceremony · 11 December 2026',
                'sectionTitle' => 'Best Students List',
                'filename' => 'mocu-best-students.pdf',
                'showYear' => false,
                'showAward' => true,
            ],
            self::TYPE_BEST_OVERALL => [
                'title' => 'Overall Best Students Report',
                'eventTitle' => 'Graduation Ceremony · 11 December 2026',
                'sectionTitle' => 'Overall Best Students',
                'filename' => 'mocu-best-students-overall.pdf',
                'showYear' => false,
                'showAward' => true,
            ],
            self::TYPE_BEST_KIZUMBI => [
                'title' => 'KICoB Best Students Report',
                'eventTitle' => 'Graduation Ceremony · 11 December 2026',
                'sectionTitle' => 'KICoB Best Students',
                'filename' => 'mocu-best-students-kizumbi.pdf',
                'showYear' => false,
                'showAward' => true,
            ],
            self::TYPE_BEST_LEADERSHIP_SPORTS => [
                'title' => 'Best in Leadership & Sports Report',
                'eventTitle' => 'Graduation Ceremony · 11 December 2026',
                'sectionTitle' => 'Best in Leadership & Sports',
                'filename' => 'mocu-best-students-leadership-sports.pdf',
                'showYear' => false,
                'showAward' => true,
            ],
            default => [
                'title' => 'Graduands Ceremony Report',
                'eventTitle' => 'Graduation Ceremony · 11 December 2026',
                'sectionTitle' => 'Graduands List',
                'filename' => 'mocu-graduands.pdf',
                'showYear' => false,
                'showAward' => true,
            ],
        };
    }

    /**
     * @param  array{title: string, eventTitle: string, sectionTitle: string, filename: string, showYear: bool, showAward: bool}  $meta
     * @param  array{q: string, level: string, programme: string, year: string}  $filters
     */
    /**
     * Keep limits modest — asking for 1G on a small VPS gets the process OOM-killed.
     */
    protected function raiseLimits(): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(900);
        }

        @ini_set('max_execution_time', '900');
        @ini_set('memory_limit', '384M');
    }

    /**
     * @param  array{title: string, eventTitle: string, sectionTitle: string, filename: string, showYear: bool, showAward: bool}  $meta
     * @param  array{q: string, level: string, programme: string, year: string}  $filters
     */
    protected function writePdf(string $path, array $meta, Collection $rows, array $filters): void
    {
        $this->raiseLimits();
        File::ensureDirectoryExists(dirname($path));

        if ($rows->count() <= self::PDF_CHUNK_SIZE) {
            file_put_contents($path, $this->renderPdfChunk($meta, $rows, $filters, [
                'stats' => $this->buildStats($rows),
                'isContinuation' => false,
                'rowOffset' => 0,
                'showWatermark' => $rows->count() <= 200,
                'forceShowReg' => $rows->contains(fn ($row) => ! empty($row->registration_number)),
            ]));

            return;
        }

        $tmpDir = $this->cacheRoot().DIRECTORY_SEPARATOR.'tmp';
        File::ensureDirectoryExists($tmpDir);
        $parts = [];
        $stats = $this->buildStats($rows);
        $logoSrc = $this->logoDataUri();
        $generatedAt = now()->format('d M Y H:i');
        $filterSummary = $this->filterSummary($filters);
        $showReg = $rows->contains(fn ($row) => ! empty($row->registration_number));

        try {
            $offset = 0;
            foreach ($rows->chunk(self::PDF_CHUNK_SIZE) as $chunkIndex => $chunk) {
                $this->raiseLimits();
                $partPath = $tmpDir.DIRECTORY_SEPARATOR.uniqid('pdf_'.$chunkIndex.'_', true).'.pdf';
                file_put_contents($partPath, $this->renderPdfChunk($meta, $chunk->values(), $filters, [
                    'stats' => $stats,
                    'isContinuation' => $chunkIndex > 0,
                    'rowOffset' => $offset,
                    'showWatermark' => false,
                    'logoSrc' => $chunkIndex === 0 ? $logoSrc : '',
                    'generatedAt' => $generatedAt,
                    'filterSummary' => $filterSummary,
                    'forceShowReg' => $showReg,
                ]));
                $parts[] = $partPath;
                $offset += $chunk->count();

                // Free DomPDF leftovers between chunks.
                gc_collect_cycles();
            }

            $this->mergePdfParts($parts, $path);
        } finally {
            foreach ($parts as $part) {
                if (is_file($part)) {
                    @unlink($part);
                }
            }
        }
    }

    /**
     * @param  array{title: string, eventTitle: string, sectionTitle: string, filename: string, showYear: bool, showAward: bool}  $meta
     * @param  array{q: string, level: string, programme: string, year: string}  $filters
     * @param  array{stats: array, isContinuation: bool, rowOffset: int, showWatermark?: bool, logoSrc?: string, generatedAt?: string, filterSummary?: string, forceShowReg?: bool}  $opts
     */
    protected function renderPdfChunk(array $meta, Collection $rows, array $filters, array $opts): string
    {
        $pdf = Pdf::loadView('SmartGradu_App.pdf.people-list', [
            'title' => $meta['title'],
            'eventTitle' => $meta['eventTitle'],
            'sectionTitle' => $meta['sectionTitle'],
            'rows' => $rows,
            'stats' => $opts['stats'],
            'filterSummary' => $opts['filterSummary'] ?? $this->filterSummary($filters),
            'generatedAt' => $opts['generatedAt'] ?? now()->format('d M Y H:i'),
            'showYear' => $meta['showYear'],
            'showAward' => $meta['showAward'],
            'logoSrc' => array_key_exists('logoSrc', $opts) ? $opts['logoSrc'] : $this->logoDataUri(),
            'showWatermark' => (bool) ($opts['showWatermark'] ?? false),
            'isContinuation' => (bool) ($opts['isContinuation'] ?? false),
            'rowOffset' => (int) ($opts['rowOffset'] ?? 0),
            'forceShowReg' => $opts['forceShowReg'] ?? null,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('dpi', 72)
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'DejaVu Sans');

        $binary = $pdf->output();
        unset($pdf);

        return $binary;
    }

    /**
     * @param  list<string>  $parts
     */
    protected function mergePdfParts(array $parts, string $path): void
    {
        if (count($parts) === 1) {
            File::move($parts[0], $path);

            return;
        }

        $merger = new Merger(new TcpdiDriver);
        foreach ($parts as $part) {
            $merger->addFile($part);
        }

        file_put_contents($path, $merger->merge());
        unset($merger);
        gc_collect_cycles();
    }

    /**
     * @param  array{q: string, level: string, programme: string, year: string}  $filters
     */
    protected function filterPeople(Collection $rows, array $filters): Collection
    {
        $q = $filters['q'];
        $level = $filters['level'];
        $programme = $filters['programme'];
        $year = $filters['year'];

        return $rows
            ->filter(function ($row) use ($q, $level, $programme, $year) {
                $hay = Str::lower(implode(' ', array_filter([
                    $row->full_name ?? '',
                    $row->programme_short ?? '',
                    $row->programme ?? '',
                    $row->gender ?? '',
                    $row->year_of_study ?? '',
                ])));

                if ($q !== '' && ! str_contains($hay, $q)) {
                    return false;
                }

                if ($level !== '' && strcasecmp((string) ($row->study_level ?? ''), $level) !== 0) {
                    return false;
                }

                if ($year !== '' && strcasecmp((string) ($row->year_of_study ?? ''), $year) !== 0) {
                    return false;
                }

                if ($programme !== '') {
                    $rowProgramme = (string) ($row->programme_short ?? '');
                    $isOverall = ($row->best_award ?? '') === 'overall';
                    $rowYear = Str::lower((string) ($row->year_of_study ?? ''));

                    if (strcasecmp($rowProgramme, $programme) !== 0
                        && ! ($isOverall && ($year === '' || $rowYear === 'third year'))) {
                        return false;
                    }
                }

                return true;
            })
            ->values();
    }

    protected function buildStats(Collection $rows): array
    {
        return [
            'total' => $rows->count(),
            'male' => $rows->filter(fn ($row) => strcasecmp((string) ($row->gender ?? ''), 'Male') === 0)->count(),
            'female' => $rows->filter(fn ($row) => strcasecmp((string) ($row->gender ?? ''), 'Female') === 0)->count(),
            'best' => $rows->filter(fn ($row) => ! empty($row->is_best_student))->count(),
            'programmes' => $rows->pluck('programme_short')->filter()->unique()->count(),
            'levels' => $rows->pluck('study_level')->filter()->unique()->count(),
        ];
    }

    /**
     * @param  array{q: string, level: string, programme: string, year: string}  $filters
     */
    protected function filterSummary(array $filters): string
    {
        $parts = [];
        $labels = ['level' => 'Level', 'programme' => 'Programme', 'year' => 'Year', 'q' => 'Search'];

        foreach ($labels as $key => $label) {
            if (($filters[$key] ?? '') !== '') {
                $parts[] = $label.': '.$filters[$key];
            }
        }

        return implode(' · ', $parts);
    }

    protected function logoDataUri(): string
    {
        // Prefer the smaller nav logo — the clear PNG is ~1.1MB and OOMs DomPDF on full lists.
        $candidates = [
            public_path('SmartGradu_App/assets/img/mocu_logo_nav.png'),
            public_path('SmartGradu_App/assets/img/mocu_logo_clear.png'),
        ];

        $path = '';
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $path = $candidate;
                break;
            }
        }

        if ($path === '') {
            return '';
        }

        $mime = str_ends_with(strtolower($path), '.png') ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }
}
