@extends('SmartGradu_App.layouts.app')

@section('title', 'Kizumbi Best Students | ' . config('app.name'))

@section('content')
@php
	$total = $students->count();
@endphp
<section class="sg-page-top sg-hero-best sg-app-pagehead">
	<div class="container">
		<div class="sg-pagehead-bar">
			<a href="{{ route('best-students') }}" class="sg-back" aria-label="Go back">
				<i class="fa fa-angle-left" aria-hidden="true"></i>
			</a>
			<div class="sg-section-title">
				<span class="sg-caption" data-i18n="captionBest">Top Performers</span>
				<h1 class="sg-pagehead-title-wrap" data-i18n="kizumbiBestStudents">Kizumbi Best Students</h1>
			</div>
			<div class="sg-pagehead-actions">
				@include('SmartGradu_App.partials.page-pdf', ['pdfUrl' => route('best-students.kizumbi.pdf')])
			</div>
		</div>
	</div>
</section>

<section class="sg-section sg-list-page sg-best-page">
	<div
		class="container"
		data-filter-root
		data-per-page="8"
		data-total-all="{{ $total }}"
		data-voice-root
	>
		@if($students->isEmpty())
			<div class="sg-empty">
				<p data-i18n="noBestYet">Best students will appear here soon.</p>
			</div>
		@else
			<div class="sg-list-summary">
				<span class="sg-list-summary-icon"><i class="fa fa-star"></i></span>
				<div class="sg-list-summary-main">
					<strong data-i18n="topPerformers">Top Performers</strong>
					<span><span data-i18n="showing">Showing</span> <b data-filter-count>{{ min(8, $total) }}</b> <span data-i18n="of">of</span> <b data-filter-total>{{ $total }}</b></span>
				</div>
			</div>

			@include('SmartGradu_App.partials.list-voice')

			<div class="sg-list-tools">
				<div class="sg-list-search-row">
					<div class="sg-list-search sg-list-search-tw">
						<i class="fa fa-search" aria-hidden="true"></i>
						<div class="sg-search-ghost" data-typewriter-ghost aria-hidden="true">
							<span class="sg-search-prefix" data-i18n="searchPrefix">Search:</span>
							<span class="sg-search-tw" data-typewriter-text></span>
						</div>
						<input
							type="text"
							id="kizumbi_q"
							class="form-control"
							data-filter-q
							data-typewriter
							data-i18n-placeholder="searchName"
							placeholder=""
							autocomplete="off"
						>
					</div>
					<button type="button" class="sg-list-clear" data-filter-clear data-i18n="clear">Clear</button>
				</div>
			</div>

			<div class="sg-empty" data-filter-empty style="display:none;">
				<p data-i18n="noBestMatch">No best students match your filters.</p>
			</div>

			<div class="sg-people-list">
				@foreach($students as $index => $student)
					@php
						$year = $student->year_of_study ?? '';
					@endphp
					<article
						class="sg-people-item sg-people-item-plain"
						data-filter-item
						data-voice-item
						data-name="{{ $student->full_name }}"
						data-year="{{ $year }}"
						data-level="{{ $student->study_level }}"
						data-programme="{{ $student->programme_short }}"
						data-award="{{ $student->best_award ?? 'programme' }}"
						data-gpa="{{ $student->gpa ?? '' }}"
						data-search="{{ $student->full_name }} {{ $student->registration_number ?? '' }} {{ $student->programme }} {{ $student->programme_short }} {{ $student->gender }} {{ $year }}"
					>
						<span class="sg-people-rank" data-row-num>{{ $index + 1 }}</span>
						<div class="sg-people-info">
							<div class="sg-people-top">
								<strong class="sg-people-name" data-voice-name>{{ $student->full_name }}</strong>
								<span class="sg-people-gender">{{ $student->gender }}</span>
							</div>
							<span class="sg-people-reg-row">
								@if(!empty($student->registration_number))
									<span class="sg-people-reg">{{ $student->registration_number }}</span>
								@else
									<span class="sg-people-reg is-empty" aria-hidden="true"></span>
								@endif
								<span class="sg-people-award">KICoB</span>
							</span>
							@php
								$progShort = trim((string) ($student->programme_short ?? ''));
								$progLevel = trim((string) ($student->study_level ?? ''));
								$progName = trim((string) ($student->programme ?? ''));
								if ($progShort !== '' && strcasecmp($progShort, $progLevel) === 0 && $progName !== '') {
									$progMeta = $progShort . ' · ' . $progName;
								} else {
									$progMeta = $progShort;
									if ($progLevel !== '') {
										$progMeta .= ($progMeta !== '' ? ' · ' : '') . $progLevel;
									}
								}
								if ($year !== '') {
									$progMeta .= ($progMeta !== '' ? ' · ' : '') . $year;
								}
							@endphp
							<span class="sg-people-meta">{{ $progMeta }}</span>
						</div>
					</article>
				@endforeach
			</div>

			<div class="sg-load-more-wrap" data-load-more-wrap style="display:none;">
				<button type="button" class="sg-load-more" data-load-more data-i18n-load-more="loadMore">Load more</button>
			</div>
		@endif
	</div>
</section>
@endsection
