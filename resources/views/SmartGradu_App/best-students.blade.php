@extends('SmartGradu_App.layouts.app')

@section('title', 'Best Students | ' . config('app.name'))

@section('content')
@php
	$total = $students->count();
@endphp
<section class="sg-page-top sg-hero-best sg-app-pagehead">
	<div class="container">
		<div class="sg-pagehead-bar">
			@include('SmartGradu_App.partials.page-back')
			<div class="sg-section-title">
				<span class="sg-caption" data-i18n="captionBest">Top Performers</span>
				<h1 data-i18n="bestStudents">Best Students</h1>
			</div>
			<div class="sg-pagehead-actions">
				@include('SmartGradu_App.partials.page-pdf', ['pdfUrl' => route('best-students.pdf')])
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
		data-programmes-by-level='@json($programmesByLevel ?? [])'
	>
		<div class="sg-best-campus-nav" role="navigation" aria-label="Best students pages">
			<h2 class="sg-best-campus-title" data-i18n="openSpecialList">Open a special list</h2>
			<div class="sg-best-campus-banners">
				<a href="{{ route('best-students.overall') }}" class="sg-best-campus-banner">
					<img
						class="sg-best-campus-banner-img"
						src="{{ asset('SmartGradu_App/assets/img/mocu_image2.jpeg') }}"
						alt=""
						loading="lazy"
					>
					<span class="sg-best-campus-banner-shade" aria-hidden="true"></span>
					<span class="sg-best-campus-banner-body">
						<span class="sg-best-campus-banner-kicker"><i class="fa fa-trophy" aria-hidden="true"></i></span>
						<strong data-i18n="overallBestShort">Overall Best</strong>
						<small class="sg-best-campus-banner-cta">
							<span data-i18n="viewList">Click to view list</span>
							<i class="fa fa-angle-right" aria-hidden="true"></i>
						</small>
					</span>
				</a>
				<a href="{{ route('best-students.kizumbi') }}" class="sg-best-campus-banner">
					<img
						class="sg-best-campus-banner-img"
						src="{{ asset('SmartGradu_App/assets/img/graduation_image.jpeg') }}"
						alt=""
						loading="lazy"
					>
					<span class="sg-best-campus-banner-shade" aria-hidden="true"></span>
					<span class="sg-best-campus-banner-body">
						<span class="sg-best-campus-banner-kicker"><i class="fa fa-star" aria-hidden="true"></i></span>
						<strong data-i18n="kicobBest">KICoB Best</strong>
						<small class="sg-best-campus-banner-cta">
							<span data-i18n="viewList">Click to view list</span>
							<i class="fa fa-angle-right" aria-hidden="true"></i>
						</small>
					</span>
				</a>
				<a href="{{ route('best-students.leadership-sports') }}" class="sg-best-campus-banner sg-best-campus-banner-wide">
					<img
						class="sg-best-campus-banner-img"
						src="{{ asset('SmartGradu_App/assets/img/sports_banner.JPG') }}"
						alt=""
						loading="lazy"
					>
					<span class="sg-best-campus-banner-shade" aria-hidden="true"></span>
					<span class="sg-best-campus-banner-body">
						<span class="sg-best-campus-banner-kicker"><i class="fa fa-futbol-o" aria-hidden="true"></i></span>
						<strong data-i18n="leadershipSportsBest">Best in Leadership &amp; Sports</strong>
						<small class="sg-best-campus-banner-cta">
							<span data-i18n="viewList">Click to view list</span>
							<i class="fa fa-angle-right" aria-hidden="true"></i>
						</small>
					</span>
				</a>
			</div>
		</div>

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
							id="best_q"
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
				<div class="sg-list-filters sg-list-filters-3">
					<select id="best_level" class="form-control sg-select2" data-filter-level data-placeholder="All levels" data-sheet-title="Study level" data-i18n-data-placeholder="allLevels" data-i18n-sheet-title="studyLevel">
						<option value="">All levels</option>
						@foreach($studyLevels as $level)
							<option value="{{ $level }}">{{ $level }}</option>
						@endforeach
					</select>
					<select id="best_programme" class="form-control sg-select2" data-filter-programme data-placeholder="All programmes" data-sheet-title="Programme" data-i18n-data-placeholder="allProgrammes" data-i18n-sheet-title="programme">
						<option value="">All programmes</option>
						@foreach($programmes as $programme)
							<option value="{{ $programme }}">{{ $programme }}</option>
						@endforeach
					</select>
					<select id="best_year" class="form-control sg-select2" data-filter-year data-placeholder="All years" data-sheet-title="Year of study" data-i18n-data-placeholder="allYears" data-i18n-sheet-title="yearOfStudy">
						<option value="">All years</option>
						@foreach($yearsOfStudy as $year)
							<option value="{{ $year }}">{{ $year }}</option>
						@endforeach
					</select>
				</div>
			</div>

			<div class="sg-empty" data-filter-empty style="display:none;">
				<p data-i18n="noBestMatch">No best students match your filters.</p>
			</div>

			<div class="sg-people-list">
				@foreach($students as $index => $student)
					@php
						$award = $student->best_award ?? 'programme';
						$isOverall = $award === 'overall';
						$isKizumbi = $award === 'kizumbi';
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
						data-award="{{ $award }}"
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
								@if($isOverall)
									<span class="sg-people-award" data-i18n="overall">Overall</span>
								@elseif($isKizumbi)
									<span class="sg-people-award">KICoB</span>
								@else
									<span class="sg-people-award" data-i18n="bestStudentBadge">Best student</span>
								@endif
							</span>
							@include('SmartGradu_App.partials.people-programme-meta', [
								'row' => $student,
								'showYear' => true,
							])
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
