@extends('SmartGradu_App.layouts.app')

@section('title', 'Graduands | ' . config('app.name'))

@section('content')
@php
	$total = $graduands->count();
@endphp
<section class="sg-page-top sg-hero-graduands sg-app-pagehead">
	<div class="container">
		<div class="sg-pagehead-bar">
			@include('SmartGradu_App.partials.page-back')
			<div class="sg-section-title">
				<span class="sg-caption" data-i18n="captionCeremony">Ceremony Lists</span>
				<h1 data-i18n="graduands">Graduands</h1>
			</div>
			<div class="sg-pagehead-actions">
				@include('SmartGradu_App.partials.page-pdf', ['pdfUrl' => route('graduands.pdf')])
			</div>
		</div>
	</div>
</section>

<section class="sg-section sg-list-page">
	<div
		class="container"
		data-filter-root
		data-per-page="10"
		data-total-all="{{ $total }}"
		data-voice-root
		data-programmes-by-level='@json($programmesByLevel ?? [])'
	>
		<div class="sg-list-summary">
			<span class="sg-list-summary-icon"><i class="fa fa-graduation-cap"></i></span>
			<div class="sg-list-summary-main">
				<strong data-i18n="ceremonyList">Ceremony list</strong>
				<span><span data-i18n="showing">Showing</span> <b data-filter-count>{{ min(10, $total) }}</b> <span data-i18n="of">of</span> <b data-filter-total>{{ $total }}</b></span>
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
					<input type="text" id="q" class="form-control" data-filter-q data-typewriter data-i18n-placeholder="searchName" placeholder="" autocomplete="off">
				</div>
				<button type="button" class="sg-list-clear" data-filter-clear data-i18n="clear">Clear</button>
			</div>
			<div class="sg-list-filters sg-list-filters-2">
				<select id="study_level" class="form-control sg-select2" data-filter-level data-placeholder="All levels" data-sheet-title="Study level" data-i18n-data-placeholder="allLevels" data-i18n-sheet-title="studyLevel">
					<option value="">All levels</option>
					@foreach($studyLevels as $level)
						<option value="{{ $level }}">{{ $level }}</option>
					@endforeach
				</select>
				<select id="programme" class="form-control sg-select2" data-filter-programme data-placeholder="All programmes" data-sheet-title="Programme" data-i18n-data-placeholder="allProgrammes" data-i18n-sheet-title="programme">
					<option value="">All programmes</option>
					@foreach($programmes as $programme)
						<option value="{{ $programme }}">{{ $programme }}</option>
					@endforeach
				</select>
			</div>
		</div>

		<div class="sg-empty" data-filter-empty style="display:none;">
			<p data-i18n="noGraduandsMatch">No graduands match your filters.</p>
		</div>

		@if($graduands->isNotEmpty())
			<div class="sg-people-list">
				@foreach($graduands as $index => $graduand)
					<article
						class="sg-people-item sg-people-item-plain"
						data-filter-item
						data-voice-item
						data-name="{{ $graduand->full_name }}"
						data-level="{{ $graduand->study_level }}"
						data-programme="{{ $graduand->programme_short }}"
						data-search="{{ $graduand->full_name }} {{ $graduand->registration_number ?? '' }} {{ $graduand->programme_short }} {{ $graduand->programme }} {{ $graduand->gender }}"
					>
						<span class="sg-people-rank" data-row-num>{{ $index + 1 }}</span>
						<div class="sg-people-info">
							<div class="sg-people-top">
								<strong class="sg-people-name" data-voice-name>{{ $graduand->full_name }}</strong>
								<span class="sg-people-gender">{{ $graduand->gender }}</span>
							</div>
							@php
								$progShort = trim((string) ($graduand->programme_short ?? ''));
								$progLevel = trim((string) ($graduand->study_level ?? ''));
								$progName = trim((string) ($graduand->programme ?? ''));
								$progMeta = $progShort;
								if ($progShort !== '' && strcasecmp($progShort, $progLevel) === 0 && $progName !== '') {
									$progMeta = $progShort . ' · ' . $progName;
								} elseif ($progShort !== '' && $progLevel !== '') {
									$progMeta = $progShort . ' · ' . $progLevel;
								} elseif ($progLevel !== '') {
									$progMeta = $progLevel;
								}
							@endphp
							<span class="sg-people-reg-row">
								@if(!empty($graduand->registration_number))
									<span class="sg-people-reg">{{ $graduand->registration_number }}</span>
								@else
									<span class="sg-people-reg is-empty" aria-hidden="true"></span>
								@endif
								@if(!empty($graduand->is_best_student))
									<span class="sg-people-award">Best student</span>
								@endif
							</span>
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
